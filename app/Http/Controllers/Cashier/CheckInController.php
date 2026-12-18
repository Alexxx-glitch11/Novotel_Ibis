<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CheckIn;
use App\Models\Reservation;
use App\Models\ReservationQrToken;
use App\Services\OutletAccess;
use App\Services\ReservationAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckInController extends Controller
{
    public const QR_BATCH_TTL_SECONDS = 900;

    public static function qrBatchSessionKey(int $reservationId): string
    {
        return 'cashier_qr_batch_verified.' . $reservationId;
    }

    public static function isQrVerifiedForBatch(Request $request, int $reservationId): bool
    {
        $ts = (int) $request->session()->get(self::qrBatchSessionKey($reservationId), 0);

        return $ts > 0 && (now()->timestamp - $ts) <= self::QR_BATCH_TTL_SECONDS;
    }

    public function scan(Request $request, OutletAccess $outletAccess): RedirectResponse
    {
        $input = trim((string) $request->input('qr_token', ''));
        $request->merge(['qr_token' => $input]);
        $request->validate([
            'qr_token' => ['required', 'string', 'min:3', 'max:100'],
            'expected_reservation_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $reservation = null;
        $qr = null;
        $byToken = strlen($input) === 64;

        if ($byToken) {
            $qr = ReservationQrToken::with('reservation')
                ->where('token', $input)
                ->first();
            $reservation = $qr?->reservation;
        }

        if (! $reservation) {
            $reservation = Reservation::with('qrToken')
                ->whereRaw('LOWER(reservation_code) = ?', [mb_strtolower($input)])
                ->first();
            $qr = $reservation?->qrToken;
            $byToken = false;
        }

        if (! $reservation) {
            throw ValidationException::withMessages([
                'qr_token' => 'QR atau kode reservasi tidak ditemukan.',
            ]);
        }

        $outletAccess->assertCanAccess($request->user(), (int) $reservation->outlets_id);
        $reservation->load(['outlet', 'tables.area', 'checkIns', 'latestPayment', 'qrToken']);
        $qr = $reservation->qrToken ?? $qr;

        $expectedId = $request->integer('expected_reservation_id');
        if ($expectedId > 0 && (int) $reservation->reservations_id !== $expectedId) {
            $expected = Reservation::find($expectedId);
            if ($expected) {
                $outletAccess->assertCanAccess($request->user(), (int) $expected->outlets_id);

                return redirect()
                    ->route('cashier.reservations.show', ['reservation' => $expected->reservations_id])
                    ->with('checkin_qr_mismatch', [
                        'scanned_id' => $reservation->reservations_id,
                        'scanned_code' => $reservation->reservation_code,
                        'scanned_name' => $reservation->customer_name,
                    ])
                    ->withErrors([
                        'qr_token' => "QR Tidak Cocok! QR yang dipindai milik reservasi lain ({$reservation->reservation_code} a.n. {$reservation->customer_name}), bukan rombongan {$expected->customer_name} ({$expected->reservation_code}).",
                    ]);
            }
        }

        $arrivedCount = (int) ($reservation->checkIns->max('cumulative_guest_count') ?? 0);
        $guestCount = (int) $reservation->guest_count;

        if (
            $reservation->reservation_status === 'checked_in'
            || ($guestCount > 0 && $arrivedCount >= $guestCount)
            || $reservation->reservation_status === 'completed'
        ) {
            $request->session()->forget(self::qrBatchSessionKey((int) $reservation->reservations_id));

            AuditLog::create([
                'users_id' => $request->user()?->users_id,
                'action' => 'reservation_checkin_rejected_quota_full',
                'entity_type' => 'reservation',
                'entity_id' => $reservation->reservations_id,
                'new_values' => [
                    'reservation_code' => $reservation->reservation_code,
                    'guest_count' => $guestCount,
                    'arrived_count' => $arrivedCount,
                    'reservation_status' => $reservation->reservation_status,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            $rejectionReason = ($guestCount > 0 && $arrivedCount >= $guestCount)
                ? "QR Ditolak Otomatis — Kuota reservasi {$reservation->reservation_code} sudah penuh ({$arrivedCount}/{$guestCount} tamu telah masuk). Tamu di luar jumlah reservasi tidak dapat masuk menggunakan QR ini; silakan arahkan ke pemesanan biasa (walk-in)."
                : "QR Ditolak Otomatis — Kunjungan reservasi {$reservation->reservation_code} sudah ditutup ({$arrivedCount}/{$guestCount} tamu). Tamu tambahan silakan diarahkan ke pemesanan biasa (walk-in).";

            return redirect()
                ->route('cashier.reservations.show', ['reservation' => $reservation->reservations_id])
                ->with('checkin_quota_rejected', [
                    'reason' => $rejectionReason,
                    'arrived_count' => $arrivedCount,
                    'guest_count' => $guestCount,
                    'rejected_at' => now(config('reservation.timezone', 'Asia/Jakarta'))->format('H.i'),
                ])
                ->withErrors(['qr_token' => $rejectionReason]);
        }

        if (($reason = $this->checkInIneligibleReason($reservation, $qr, $byToken)) !== null) {
            return redirect()
                ->route('cashier.reservations.show', ['reservation' => $reservation->reservations_id])
                ->withErrors(['qr_token' => $reason]);
        }

        $remaining = max(0, $guestCount - $arrivedCount);
        $nextBatch = $reservation->checkIns->count() + 1;
        $request->session()->put(self::qrBatchSessionKey((int) $reservation->reservations_id), now()->timestamp);
        $request->session()->put('cashier_checkin_reservation_id', (int) $reservation->reservations_id);

        return redirect(
            route('cashier.reservations.show', ['reservation' => $reservation->reservations_id]) . '#checkin-card'
        )->with(
            'checkin_scan_success',
            "QR Terverifikasi untuk Kloter ke-{$nextBatch}! Masukkan jumlah rombongan yang baru tiba sekarang (sisa kuota {$remaining} dari {$guestCount} orang).",
        );
    }

    public function record(Request $request, Reservation $reservation, OutletAccess $outletAccess): RedirectResponse
    {
        $outletAccess->assertCanAccess($request->user(), (int) $reservation->outlets_id);

        if (! self::isQrVerifiedForBatch($request, (int) $reservation->reservations_id)) {
            throw ValidationException::withMessages([
                'guest_count_arrived' => 'Wajib memindai QR reservasi tamu terlebih dahulu untuk memverifikasi rombongan yang baru datang.',
            ]);
        }

        $data = $request->validate([
            'guest_count_arrived' => ['required', 'integer', 'min:1', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $batchNumber = 1;
        $arrivedNow = (int) $data['guest_count_arrived'];
        $cumulative = 0;

        DB::transaction(function () use ($request, $reservation, $outletAccess, $data, &$batchNumber, &$cumulative, $arrivedNow): void {
            $locked = Reservation::whereKey($reservation->getKey())->lockForUpdate()->firstOrFail();
            $outletAccess->assertCanAccess($request->user(), (int) $locked->outlets_id);
            $locked->load(['latestPayment', 'qrToken']);

            if (($reason = $this->checkInIneligibleReason($locked, $locked->qrToken, false)) !== null) {
                throw ValidationException::withMessages([
                    'guest_count_arrived' => $reason,
                ]);
            }

            $previous = (int) $locked->checkIns()->max('cumulative_guest_count');
            $batchNumber = (int) $locked->checkIns()->count() + 1;
            $remainingBefore = max(0, (int) $locked->guest_count - $previous);
            $cumulative = $previous + $arrivedNow;
            if ($cumulative > (int) $locked->guest_count) {
                $excess = $cumulative - (int) $locked->guest_count;
                throw ValidationException::withMessages([
                    'guest_count_arrived' => "Melebihi sisa kuota reservasi! Sisa kuota hanya {$remainingBefore} orang (dari total {$locked->guest_count} orang). Kelebihan {$excess} orang silakan diarahkan ke pemesanan biasa (walk-in).",
                ]);
            }

            $checkIn = CheckIn::create([
                'reservations_id' => $locked->reservations_id,
                'users_id_checked_in_by' => $request->user()->users_id,
                'guest_count_arrived' => $arrivedNow,
                'cumulative_guest_count' => $cumulative,
                'checked_in_at' => now(config('reservation.timezone')),
                'notes' => $data['notes'] ?? null,
            ]);
            $oldStatus = $locked->reservation_status;
            $newStatus = $cumulative === (int) $locked->guest_count ? 'checked_in' : 'partially_arrived';
            $locked->update(['reservation_status' => $newStatus]);

            AuditLog::create([
                'users_id' => $request->user()->users_id,
                'action' => 'reservation_checkin_recorded',
                'entity_type' => 'check_in',
                'entity_id' => $checkIn->check_ins_id,
                'old_values' => ['reservation_status' => $oldStatus, 'cumulative_guest_count' => $previous],
                'new_values' => [
                    'reservation_code' => $locked->reservation_code,
                    'reservation_status' => $newStatus,
                    'batch_number' => $batchNumber,
                    'guest_count_arrived' => $arrivedNow,
                    'cumulative_guest_count' => $cumulative,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        $request->session()->forget(self::qrBatchSessionKey((int) $reservation->reservations_id));
        $request->session()->put('cashier_checkin_reservation_id', (int) $reservation->reservations_id);

        $reservation->refresh()->load(['tables.area', 'eventContent']);
        $tableDirection = $reservation->tables->isNotEmpty()
            ? 'Arahkan rombongan ini ke Meja ' . $reservation->tables->map(fn ($t) => $t->table_code . ($t->area ? ' (' . $t->area->name . ')' : ''))->implode(', ') . '.'
            : (($reservation->eventContent && ! $reservation->eventContent->requires_table)
                ? 'Arahkan tamu ke area event.'
                : 'Tetapkan meja rombongan pada panel kiri lalu arahkan tamu ke meja.');

        if ($cumulative >= (int) $reservation->guest_count) {
            $msg = "Kloter ke-{$batchNumber} (+{$arrivedNow} orang) tercatat — KUOTA PENUH ({$cumulative}/{$reservation->guest_count} tamu hadir). {$tableDirection} Scan QR tambahan otomatis akan ditolak.";
        } else {
            $remAfter = (int) $reservation->guest_count - $cumulative;
            $msg = "Kloter ke-{$batchNumber} (+{$arrivedNow} orang) tercatat — total {$cumulative}/{$reservation->guest_count} hadir (sisa kuota {$remAfter} orang). {$tableDirection}";
        }

        return $this->redirectAfterCheckIn($request, $reservation, $msg);
    }

    public function complete(Request $request, Reservation $reservation, OutletAccess $outletAccess): RedirectResponse
    {
        DB::transaction(function () use ($request, $reservation, $outletAccess): void {
            $locked = Reservation::whereKey($reservation->getKey())->lockForUpdate()->firstOrFail();
            $outletAccess->assertCanAccess($request->user(), (int) $locked->outlets_id);

            if (! in_array($locked->reservation_status, ['checked_in', 'partially_arrived'], true)) {
                throw ValidationException::withMessages([
                    'reservation_status' => 'Hanya reservasi yang sudah atau sebagian hadir yang dapat ditandai selesai.',
                ]);
            }

            $oldStatus = $locked->reservation_status;
            $locked->update(['reservation_status' => 'completed']);
            $locked->qrToken()->update(['is_active' => false]);

            AuditLog::create([
                'users_id' => $request->user()->users_id,
                'action' => 'reservation_completed',
                'entity_type' => 'reservation',
                'entity_id' => $locked->reservations_id,
                'old_values' => ['reservation_status' => $oldStatus],
                'new_values' => [
                    'reservation_code' => $locked->reservation_code,
                    'reservation_status' => 'completed',
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        $request->session()->forget(self::qrBatchSessionKey((int) $reservation->reservations_id));

        return $this->redirectAfterCheckIn(
            $request,
            $reservation,
            __('portal.checkout_success', ['code' => $reservation->reservation_code]),
        );
    }

    public function markNoShow(Request $request, Reservation $reservation, OutletAccess $outletAccess): RedirectResponse
    {
        DB::transaction(function () use ($request, $reservation, $outletAccess): void {
            $locked = Reservation::whereKey($reservation->getKey())->lockForUpdate()->firstOrFail();
            $outletAccess->assertCanAccess($request->user(), (int) $locked->outlets_id);

            if ($locked->reservation_status !== 'confirmed') {
                throw ValidationException::withMessages([
                    'reservation_status' => 'Status No-show hanya berlaku untuk reservasi Terkonfirmasi yang belum check-in.',
                ]);
            }

            $today = now(config('reservation.timezone', 'Asia/Jakarta'))->toDateString();
            if ($locked->reservation_date && $locked->reservation_date->toDateString() > $today) {
                throw ValidationException::withMessages([
                    'reservation_status' => 'Status No-show hanya dapat ditandai pada hari jadwal reservasi atau setelahnya (tidak dapat menandai jadwal yang belum tiba).',
                ]);
            }

            if ($locked->cancellationRequests()->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages([
                    'reservation_status' => 'Reservasi ini memiliki permintaan pembatalan yang sedang menunggu keputusan Manager.',
                ]);
            }

            $locked->update(['reservation_status' => 'no_show']);
            $locked->qrToken()->update(['is_active' => false]);

            AuditLog::create([
                'users_id' => $request->user()->users_id,
                'action' => 'reservation_marked_no_show',
                'entity_type' => 'reservation',
                'entity_id' => $locked->reservations_id,
                'old_values' => ['reservation_status' => 'confirmed'],
                'new_values' => [
                    'reservation_code' => $locked->reservation_code,
                    'reservation_status' => 'no_show',
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return $this->redirectAfterCheckIn(
            $request,
            $reservation,
            'Reservasi ' . $reservation->reservation_code . ' ditandai tidak hadir (No-show).',
        );
    }

    public function assignTables(
        Request $request,
        Reservation $reservation,
        OutletAccess $outletAccess,
        ReservationAvailability $availability,
    ): RedirectResponse {
        $data = $request->validate([
            'mode' => ['required', 'in:auto,manual'],
            'area_id' => ['nullable', 'integer'],
            'table_ids' => ['nullable', 'array'],
            'table_ids.*' => ['integer'],
        ]);

        $assignedLabel = '';
        $assignedSeats = 0;

        DB::transaction(function () use ($request, $reservation, $outletAccess, $availability, $data, &$assignedLabel, &$assignedSeats): void {
            $locked = Reservation::with(['tables.area', 'eventContent'])
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $outletAccess->assertCanAccess($request->user(), (int) $locked->outlets_id);

            if (in_array($locked->reservation_status, ['cancelled', 'completed', 'no_show', 'expired'], true)) {
                throw ValidationException::withMessages([
                    'table_ids' => 'Meja tidak dapat diubah pada reservasi yang sudah ditutup atau dibatalkan.',
                ]);
            }

            if ($locked->eventContent && ($locked->eventContent->allows_seat_booking || $locked->eventContent->uses_custom_layout)) {
                throw ValidationException::withMessages([
                    'table_ids' => 'Reservasi event dengan pilihan kursi atau denah khusus tidak dapat diubah melalui penetapan meja reguler.',
                ]);
            }

            if (! $availability->canCashierAssignTables($locked)) {
                throw ValidationException::withMessages([
                    'table_ids' => 'Kasir tidak dapat mengganti tempat duduk yang sudah dipilih pelanggan. Penetapan atau penggabungan meja hanya diizinkan bila jumlah tamu melebihi kapasitas kursi meja tunggal yang tersedia.',
                ]);
            }

            $unoccupied = $availability->unoccupiedTables(
                (int) $locked->outlets_id,
                null,
                $locked->reservation_date->toDateString(),
                (string) $locked->start_time,
                (string) $locked->end_time,
                (int) $locked->reservations_id,
            );

            $guestCount = (int) $locked->guest_count;

            if ($data['mode'] === 'auto') {
                $preferredAreaId = ! empty($data['area_id']) ? (int) $data['area_id'] : null;
                $chosen = $availability->pickTablesForGroup($unoccupied, $guestCount, $preferredAreaId, true);
                if ($chosen->isEmpty()) {
                    throw ValidationException::withMessages([
                        'table_ids' => "Tidak cukup meja kosong pada jadwal ini untuk menampung {$guestCount} tamu.",
                    ]);
                }
            } else {
                $requestedIds = collect($data['table_ids'] ?? [])
                    ->map(fn ($id) => (int) $id)
                    ->filter(fn ($id) => $id > 0)
                    ->unique()
                    ->values();

                if ($requestedIds->isEmpty()) {
                    throw ValidationException::withMessages([
                        'table_ids' => 'Pilih minimal satu meja untuk ditetapkan.',
                    ]);
                }

                $unoccupiedMap = $unoccupied->keyBy('tables_id');
                $chosen = $requestedIds->map(fn ($id) => $unoccupiedMap->get($id))->filter()->values();

                if ($chosen->count() !== $requestedIds->count()) {
                    throw ValidationException::withMessages([
                        'table_ids' => 'Sebagian meja yang dipilih sudah terpakai atau tidak tersedia pada jadwal ini.',
                    ]);
                }

                $totalCapacity = (int) $chosen->sum('capacity');
                if ($totalCapacity < $guestCount) {
                    throw ValidationException::withMessages([
                        'table_ids' => "Total kapasitas meja terpilih ({$totalCapacity} kursi) masih kurang dari jumlah tamu ({$guestCount} orang).",
                    ]);
                }
            }

            $oldCodes = $locked->tables->pluck('table_code')->values()->all();
            // Lock selected table rows and re-verify occupancy to prevent concurrent double-booking
            $chosenIds = $chosen->pluck('tables_id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            \App\Models\Table::whereIn('tables_id', $chosenIds)->orderBy('tables_id')->lockForUpdate()->get();
            $freshUnoccupiedIds = $availability->unoccupiedTables(
                (int) $locked->outlets_id,
                null,
                $locked->reservation_date->toDateString(),
                (string) $locked->start_time,
                (string) $locked->end_time,
                (int) $locked->reservations_id,
            )->pluck('tables_id')->map(fn ($id) => (int) $id)->all();
            if (array_diff($chosenIds, $freshUnoccupiedIds) !== []) {
                throw ValidationException::withMessages([
                    'table_ids' => 'Sebagian meja baru saja terpakai oleh transaksi lain. Silakan pilih ulang.',
                ]);
            }

            $locked->tables()->sync($chosenIds);
            $newCodes = $chosen->pluck('table_code')->values()->all();

            $assignedLabel = $chosen->map(fn ($t) => $t->table_code . ($t->area ? ' (' . $t->area->name . ')' : ''))->implode(', ');
            $assignedSeats = (int) $chosen->sum('capacity');

            AuditLog::create([
                'users_id' => $request->user()->users_id,
                'action' => 'reservation_tables_assigned',
                'entity_type' => 'reservation',
                'entity_id' => $locked->reservations_id,
                'old_values' => ['tables' => $oldCodes],
                'new_values' => [
                    'reservation_code' => $locked->reservation_code,
                    'mode' => $data['mode'],
                    'tables' => $newCodes,
                    'total_capacity' => $assignedSeats,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        $prefix = $data['mode'] === 'auto' ? 'Meja berhasil dipilihkan otomatis: ' : 'Penetapan meja berhasil disimpan: ';

        return $this->redirectAfterCheckIn(
            $request,
            $reservation,
            $prefix . 'Meja ' . $assignedLabel . " (total {$assignedSeats} kursi).",
        );
    }

    private function redirectAfterCheckIn(
        Request $request,
        Reservation $reservation,
        string $message = 'Kedatangan tamu berhasil dicatat.',
    ): RedirectResponse {
        $refererPath = (string) parse_url((string) $request->headers->get('referer', ''), PHP_URL_PATH);
        parse_str((string) parse_url((string) $request->headers->get('referer', ''), PHP_URL_QUERY), $refererQuery);
        $outlet = $request->input('outlet') ?? ($refererQuery['outlet'] ?? null);

        if (preg_match('#^/cashier/reservasi/\d+#', $refererPath) === 1) {
            return redirect()
                ->route('cashier.reservations.show', array_filter([
                    'reservation' => $reservation->reservations_id,
                    'outlet' => $outlet,
                ], fn ($v) => $v !== null && $v !== ''))
                ->with('success', $message);
        }

        $routeName = match (true) {
            str_starts_with($refererPath, '/cashier/riwayat'),
            str_starts_with($refererPath, '/cashier/pindai-qr') => 'cashier.history.index',
            str_starts_with($refererPath, '/cashier/reservasi') => 'cashier.reservations.index',
            default => 'cashier.dashboard',
        };

        return redirect()
            ->route($routeName, array_filter([
                'reservation' => $reservation->reservations_id,
                'outlet' => $outlet,
                'date' => $refererQuery['date'] ?? null,
                'status' => $refererQuery['status'] ?? null,
                'area' => $refererQuery['area'] ?? null,
                'q' => $refererQuery['q'] ?? null,
            ], fn ($v) => $v !== null && $v !== ''))
            ->with('success', $message);
    }

    private function checkInIneligibleReason(Reservation $reservation, ?ReservationQrToken $qr, bool $requireActiveQr = true): ?string
    {
        if ($requireActiveQr && (! $qr || ! $qr->is_active)) {
            return 'QR reservasi tidak aktif.';
        }

        if ($reservation->reservation_status === 'checked_in') {
            return 'Seluruh rombongan pada reservasi ini sudah check-in.';
        }

        if ($reservation->reservation_status === 'cancelled') {
            return 'Reservasi ini sudah dibatalkan.';
        }

        if (! in_array($reservation->reservation_status, ['confirmed', 'partially_arrived'], true)) {
            return 'Reservasi belum dikonfirmasi atau belum siap check-in.';
        }

        if ($reservation->latestPayment()->value('payment_status') !== 'paid') {
            return 'Pembayaran belum dikonfirmasi Finance.';
        }

        if ($reservation->cancellationRequests()->where('status', 'pending')->exists()) {
            return 'Reservasi ini memiliki permintaan pembatalan yang sedang menunggu keputusan Manager.';
        }

        $tz = config('reservation.timezone', 'Asia/Jakarta');
        $now = now($tz);
        $isToday = $reservation->reservation_date
            && $reservation->reservation_date->toDateString() === $now->toDateString();
        $withinQrWindow = $qr && $qr->valid_from && $qr->valid_until
            && $now->greaterThanOrEqualTo($qr->valid_from)
            && $now->lessThanOrEqualTo($qr->valid_until);

        if (! $isToday && ! $withinQrWindow) {
            return 'Check-in hanya berlaku pada hari jadwal reservasi ('
                . ($reservation->reservation_date?->format('d M Y') ?? '-')
                . ').';
        }

        return null;
    }
}
