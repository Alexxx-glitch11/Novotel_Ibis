<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\AuditLog;
use App\Models\CancellationRequest;
use App\Models\CheckIn;
use App\Models\Outlet;
use App\Models\Reservation;
use App\Services\OutletAccess;
use App\Services\ReservationAvailability;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function index(Request $request, OutletAccess $outletAccess): View
    {
        $outletId = $this->resolveOutletId($request, $outletAccess);
        $tz = config('reservation.timezone', 'Asia/Jakarta');
        $today = now($tz)->toDateString();

        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');
        $areaId = (int) $request->query('area', 0);

        $todayBase = $this->scopedReservationQuery($request, $outletAccess, $outletId)
            ->whereDate('reservation_date', $today);
        $upcomingBase = $this->scopedReservationQuery($request, $outletAccess, $outletId)
            ->whereDate('reservation_date', '>=', $today);

        $metrics = [
            'today_total' => (clone $todayBase)->whereIn('reservation_status', ['confirmed', 'partially_arrived', 'checked_in', 'completed'])->count(),
            'upcoming_two_hours' => $this->upcomingTwoHourCount(clone $todayBase, $tz),
            'not_checked_in' => (clone $upcomingBase)->whereIn('reservation_status', ['confirmed', 'partially_arrived'])->count(),
            'checked_in' => (clone $upcomingBase)->whereIn('reservation_status', ['checked_in', 'completed'])->count(),
            'pending_cancellations' => $this->pendingCancellationCount($request, $outletAccess, $outletId),
        ];

        $arrivalsQuery = (clone $upcomingBase)
            ->with(['outlet', 'tables.area', 'latestPayment', 'checkIns.checkedInBy'])
            ->whereIn('reservation_status', ['confirmed', 'partially_arrived', 'checked_in'])
            ->when(in_array($status, ['confirmed', 'partially_arrived', 'checked_in'], true), fn (Builder $q) => $q->where('reservation_status', $status))
            ->when($areaId > 0, fn (Builder $q) => $q->whereHas('tables', fn (Builder $t) => $t->where('areas_id', $areaId)))
            ->when($search !== '', fn (Builder $q) => $this->applySearch($q, $search))
            ->orderBy('reservation_date')
            ->orderBy('start_time')
            ->orderBy('reservations_id');

        $upcomingReservations = $arrivalsQuery->limit(8)->get();

        $recentHistory = $this->applyHistoryFilters(
            $this->historyBaseQuery($request, $outletAccess, $outletId, '', ''),
            'all',
            '',
        )->limit(6)->get();
        $recentIds = $recentHistory->pluck('reservations_id')->all();
        $statusLogsByReservation = $recentIds
            ? AuditLog::with('user')
                ->where('entity_type', 'reservation')
                ->whereIn('entity_id', $recentIds)
                ->whereIn('action', ['reservation_completed', 'reservation_marked_no_show'])
                ->orderByDesc('created_at')
                ->get()
                ->groupBy('entity_id')
            : collect();

        $selectedReservation = $this->resolveSelectedReservation($request, $outletAccess, $outletId, $upcomingReservations->first());
        $areas = $this->areasForScope($request, $outletAccess, $outletId);
        $activeOutlet = $this->activeOutletModel($request, $outletAccess, $outletId);

        $effectiveOutletIds = $outletId > 0
            ? [$outletId]
            : ($outletAccess->isGlobal($request->user())
                ? Outlet::pluck('outlets_id')->map(fn ($id) => (int) $id)->all()
                : $outletAccess->outletIds($request->user()));
        $periodService = app(\App\Services\PeriodStatisticsService::class);
        $periodStats = $periodService->cashierVisitStats($effectiveOutletIds, $periodService->resolvePeriod($request));

        return view('cashier.dashboard', compact(
            'metrics',
            'upcomingReservations',
            'recentHistory',
            'statusLogsByReservation',
            'selectedReservation',
            'areas',
            'search',
            'status',
            'areaId',
            'outletId',
            'activeOutlet',
            'periodStats',
        ));
    }

    public function reservations(Request $request, OutletAccess $outletAccess): View
    {
        $outletId = $this->resolveOutletId($request, $outletAccess);
        $tz = config('reservation.timezone', 'Asia/Jakarta');
        $today = now($tz)->toDateString();

        $periodService = app(\App\Services\PeriodStatisticsService::class);
        $activePeriod = $periodService->optionalPeriod($request);
        $date = trim((string) $request->query('date', ''));
        $hasExactDate = $date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1;
        if (! $hasExactDate) {
            $date = '';
        }
        $periodRange = (! $hasExactDate && $activePeriod !== '') ? $periodService->dateRangeForPeriod($activePeriod) : null;
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');
        $areaId = (int) $request->query('area', 0);

        $dayBase = $this->scopedReservationQuery($request, $outletAccess, $outletId)
            ->when(
                $hasExactDate,
                fn (Builder $q) => $q->whereDate('reservation_date', $date),
                fn (Builder $q) => $periodRange
                    ? $q->whereBetween('reservation_date', [$periodRange['from'], $periodRange['to']])
                    : $q->whereDate('reservation_date', '>=', $today),
            );

        $todayForTwoHour = $this->scopedReservationQuery($request, $outletAccess, $outletId)
            ->whereDate('reservation_date', $hasExactDate ? $date : $today);

        $metrics = [
            'day_total' => (clone $dayBase)->whereIn('reservation_status', ['confirmed', 'partially_arrived', 'checked_in', 'completed'])->count(),
            'not_checked_in' => (clone $dayBase)->whereIn('reservation_status', ['confirmed', 'partially_arrived'])->count(),
            'checked_in' => (clone $dayBase)->whereIn('reservation_status', ['checked_in', 'completed'])->count(),
            'upcoming_two_hours' => (! $hasExactDate || $date === $today)
                ? $this->upcomingTwoHourCount(clone $todayForTwoHour, $tz)
                : (clone $dayBase)->whereIn('reservation_status', ['confirmed', 'partially_arrived'])->count(),
        ];

        $reservationsQuery = (clone $dayBase)
            ->with(['outlet', 'tables.area', 'latestPayment', 'checkIns.checkedInBy'])
            ->when($status === 'all', fn (Builder $q) => $q->where('reservation_status', '!=', 'draft'))
            ->when(in_array($status, ['confirmed', 'partially_arrived', 'checked_in', 'completed', 'pending_payment', 'cancelled', 'no_show', 'expired'], true), fn (Builder $q) => $q->where('reservation_status', $status))
            ->when($areaId > 0, fn (Builder $q) => $q->whereHas('tables', fn (Builder $t) => $t->where('areas_id', $areaId)))
            ->when($search !== '', fn (Builder $q) => $this->applySearch($q, $search))
            ->orderByDesc('created_at')
            ->orderByDesc('reservations_id');

        $reservations = $reservationsQuery->paginate(6)->withQueryString();
        $selectedReservation = $this->resolveSelectedReservation($request, $outletAccess, $outletId, $reservations->getCollection()->first());
        $areas = $this->areasForScope($request, $outletAccess, $outletId);
        $activeOutlet = $this->activeOutletModel($request, $outletAccess, $outletId);
        $dateLabel = $hasExactDate
            ? Carbon::parse($date)->locale(app()->getLocale())->translatedFormat('d M Y')
            : ($periodRange ? $periodRange['range_label'] : 'Jadwal Aktif');
        $isToday = ! $hasExactDate && ! $periodRange;

        return view('cashier.reservations', compact(
            'metrics',
            'reservations',
            'selectedReservation',
            'areas',
            'date',
            'dateLabel',
            'isToday',
            'activePeriod',
            'search',
            'status',
            'areaId',
            'outletId',
            'activeOutlet',
        ));
    }

    public function showReservation(
        Request $request,
        Reservation $reservation,
        OutletAccess $outletAccess,
        ReservationAvailability $availability,
    ): View {
        $outletAccess->assertCanAccess($request->user(), (int) $reservation->outlets_id);

        $reservation->load([
            'outlet',
            'tables.area',
            'items',
            'eventContent',
            'latestPayment.verifiedBy',
            'qrToken',
            'checkIns.checkedInBy',
            'cancellationRequests.reviewedBy',
        ]);

        $outletId = $this->resolveOutletId($request, $outletAccess);
        $eventTotal = max(0.0, round((float) $reservation->subtotal - (float) $reservation->items->sum('line_total'), 2));

        $assignableTables = $reservation->reservation_date
            ? $availability->unoccupiedTables(
                (int) $reservation->outlets_id,
                null,
                $reservation->reservation_date->toDateString(),
                (string) $reservation->start_time,
                (string) $reservation->end_time,
                (int) $reservation->reservations_id,
            )
            : collect();
        $assignableTablesByArea = $assignableTables
            ->sortBy('table_code', SORT_NATURAL | SORT_FLAG_CASE)
            ->groupBy(fn ($t) => $t->area?->name ?? 'Area');
        $assignableAreas = Area::query()
            ->where('outlets_id', (int) $reservation->outlets_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $qrVerifiedForBatch = CheckInController::isQrVerifiedForBatch($request, (int) $reservation->reservations_id);
        $assignedIds = $reservation->tables->pluck('tables_id')->map(fn ($id) => (int) $id)->all();
        $walkInFreeTables = $assignableTables->whereNotIn('tables_id', $assignedIds)->values();
        $walkInFreeTableCount = $walkInFreeTables->count();
        $walkInFreeSeatCount = (int) $walkInFreeTables->sum('capacity');
        $canAssignTables = $availability->canCashierAssignTables($reservation);
        $maxSingleTableCapacity = $availability->maxSingleTableCapacity((int) $reservation->outlets_id);

        return view('cashier.reservation-show', compact(
            'reservation',
            'eventTotal',
            'outletId',
            'assignableTablesByArea',
            'assignableAreas',
            'qrVerifiedForBatch',
            'walkInFreeTableCount',
            'walkInFreeSeatCount',
            'canAssignTables',
            'maxSingleTableCapacity',
        ));
    }

    public function qr(Request $request, OutletAccess $outletAccess): View
    {
        return $this->history($request, $outletAccess);
    }

    public function history(Request $request, OutletAccess $outletAccess): View
    {
        $outletId = $this->resolveOutletId($request, $outletAccess);
        $tz = config('reservation.timezone', 'Asia/Jakarta');
        $today = now($tz)->toDateString();

        [$from, $to, $hasDateRange, $status, $search] = $this->historyFilters($request);

        $scopedReservations = fn (): Builder => $this->historyBaseQuery($request, $outletAccess, $outletId, $from, $to);

        $checkinRelationBase = CheckIn::query()->whereHas('reservation', function (Builder $q) use ($request, $outletAccess, $outletId, $hasDateRange, $from, $to): void {
            $outletAccess->scope($q, $request->user());
            if ($outletId !== null) {
                $q->where('outlets_id', $outletId);
            }
            if ($hasDateRange) {
                $q->whereBetween('reservation_date', [$from ?: $to, $to ?: $from]);
            }
        });

        $metrics = [
            'checked_in_total' => $scopedReservations()->whereIn('reservation_status', ['checked_in', 'completed', 'partially_arrived'])->count(),
            'completed_total' => $scopedReservations()->where('reservation_status', 'completed')->count(),
            'checkin_logs_total' => (clone $checkinRelationBase)->count(),
            'checkin_logs_today' => (clone $checkinRelationBase)->whereDate('checked_in_at', $today)->count(),
            'cancellations_total' => $scopedReservations()->where(function (Builder $q): void {
                $q->whereIn('reservation_status', ['cancelled', 'no_show'])
                    ->orWhereHas('cancellationRequests', fn (Builder $c) => $c->where('requested_by', 'cashier')->whereIn('status', ['pending', 'approved']));
            })->count(),
        ];

        $reservations = $this->applyHistoryFilters($scopedReservations(), $status, $search)
            ->paginate(10)
            ->withQueryString();

        $pageIds = $reservations->getCollection()->pluck('reservations_id')->all();
        $statusLogsByReservation = $pageIds
            ? AuditLog::with('user')
                ->where('entity_type', 'reservation')
                ->whereIn('entity_id', $pageIds)
                ->whereIn('action', ['reservation_completed', 'reservation_marked_no_show'])
                ->orderByDesc('created_at')
                ->get()
                ->groupBy('entity_id')
            : collect();

        $activeOutlet = $this->activeOutletModel($request, $outletAccess, $outletId);
        $dateLabel = $hasDateRange
            ? Carbon::parse($from ?: $to)->locale(app()->getLocale())->translatedFormat('d M Y') . (($to !== '' && $to !== $from) ? ' – ' . Carbon::parse($to)->locale(app()->getLocale())->translatedFormat('d M Y') : '')
            : (app()->getLocale() === 'en' ? 'All dates' : 'Semua tanggal');

        $activePeriod = app(\App\Services\PeriodStatisticsService::class)->optionalPeriod($request);

        return view('cashier.history', compact(
            'metrics',
            'reservations',
            'statusLogsByReservation',
            'from',
            'to',
            'dateLabel',
            'activePeriod',
            'status',
            'search',
            'outletId',
            'activeOutlet',
        ));
    }

    public function exportHistory(Request $request, OutletAccess $outletAccess): StreamedResponse
    {
        $outletId = $this->resolveOutletId($request, $outletAccess);
        [$from, $to, $hasDateRange, $status, $search] = $this->historyFilters($request);

        $rows = $this->applyHistoryFilters(
            $this->historyBaseQuery($request, $outletAccess, $outletId, $from, $to),
            $status,
            $search,
        )->lazy(200);

        $filename = 'riwayat-kasir-rrms-' . ($hasDateRange ? ($from ?: $to) . '-' . ($to ?: $from) : now('Asia/Jakarta')->format('Ymd-His')) . '.csv';

        return response()->streamDownload(function () use ($rows): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, [
                'Kode Reservasi',
                'Nama Tamu',
                'Outlet',
                'Meja',
                'Tanggal',
                'Jam',
                'Tamu Hadir',
                'Status',
                'Petugas Kasir (Check-in)',
                'Waktu Check-in Terakhir',
                'Diverifikasi Finance',
                'Catatan Check-in',
            ], ';');

            foreach ($rows as $row) {
                $arrived = (int) ($row->checkIns->max('cumulative_guest_count') ?? 0);
                $lastCheckIn = $row->checkIns->sortByDesc('checked_in_at')->first();
                $tables = $row->tables->map(fn ($t) => $t->table_code . ($t->area ? ' (' . $t->area->name . ')' : ''))->implode(', ');
                $cashierNames = $row->checkIns->map(fn ($ci) => $ci->checkedInBy?->name)->filter()->unique()->implode(', ');
                $notes = $row->checkIns->map(fn ($ci) => $ci->notes)->filter()->implode(' | ');

                fputcsv($stream, array_map($this->safeCsvValue(...), [
                    (string) $row->reservation_code,
                    (string) $row->customer_name,
                    (string) ($row->outlet?->name ?? '—'),
                    $tables !== '' ? $tables : 'Tanpa kursi',
                    $row->reservation_date?->format('Y-m-d') ?? '—',
                    substr((string) $row->start_time, 0, 5),
                    $arrived . ' / ' . $row->guest_count,
                    (string) $row->reservation_status,
                    $cashierNames !== '' ? $cashierNames : '—',
                    $lastCheckIn?->checked_in_at?->format('Y-m-d H:i') ?? '—',
                    $row->latestPayment?->verifiedBy?->name ?? '—',
                    $notes !== '' ? $notes : '—',
                ]), ';');
            }

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{0: string, 1: string, 2: bool, 3: string, 4: string} */
    private function historyFilters(Request $request): array
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), ['after_or_equal:from'])],
        ]);
        $periodService = app(\App\Services\PeriodStatisticsService::class);
        $activePeriod = $periodService->optionalPeriod($request);
        $from = $filters['from'] ?? '';
        $to = $filters['to'] ?? '';
        if ($activePeriod !== '' && $from === '' && $to === '') {
            $pr = $periodService->dateRangeForPeriod($activePeriod);
            $from = $pr['from'];
            $to = $pr['to'];
        }
        $hasDateRange = $from !== '' || $to !== '';

        $status = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));
        if ($search === '' && $request->filled('lookup')) {
            $search = trim((string) $request->query('lookup', ''));
        }

        return [$from, $to, $hasDateRange, $status, $search];
    }

    private function historyBaseQuery(
        Request $request,
        OutletAccess $outletAccess,
        ?int $outletId,
        string $from,
        string $to,
    ): Builder {
        return $this->scopedReservationQuery($request, $outletAccess, $outletId)
            ->where(function (Builder $q): void {
                $q->whereIn('reservation_status', ['confirmed', 'partially_arrived', 'checked_in', 'completed', 'no_show'])
                    ->orWhereHas('checkIns')
                    ->orWhereHas('cancellationRequests', fn (Builder $c) => $c->where('requested_by', 'cashier'))
                    ->orWhere(function (Builder $sub): void {
                        $sub->where('reservation_status', 'cancelled')
                            ->whereHas('latestPayment', fn (Builder $p) => $p->where('payment_status', 'paid'));
                    });
            })
            ->when($from !== '' || $to !== '', fn (Builder $q) => $q->whereBetween('reservation_date', [$from ?: $to, $to ?: $from]));
    }

    private function applyHistoryFilters(Builder $query, string $status, string $search): Builder
    {
        return $query
            ->with([
                'outlet',
                'tables.area',
                'latestPayment.verifiedBy',
                'checkIns.checkedInBy',
                'cancellationRequests.reviewedBy',
            ])
            ->when(
                in_array($status, ['checked_in', 'completed', 'partially_arrived', 'confirmed', 'no_show', 'cancelled'], true),
                fn (Builder $q) => $q->where('reservation_status', $status),
            )
            ->when($search !== '', function (Builder $q) use ($search): void {
                $term = '%' . addcslashes($search, '%_\\') . '%';
                $q->where(function (Builder $match) use ($term): void {
                    $match->where('reservation_code', 'like', $term)
                        ->orWhere('customer_name', 'like', $term)
                        ->orWhereHas('checkIns.checkedInBy', fn (Builder $u) => $u->where('name', 'like', $term))
                        ->orWhereHas('payments.verifiedBy', fn (Builder $u) => $u->where('name', 'like', $term))
                        ->orWhereHas('cancellationRequests.reviewedBy', fn (Builder $u) => $u->where('name', 'like', $term));
                });
            })
            ->orderByDesc('updated_at')
            ->orderByDesc('reservations_id');
    }

    private function safeCsvValue(string $value): string
    {
        return preg_match('/^\s*[=+\-@]/u', $value) ? "'" . $value : $value;
    }

    public function cancellations(Request $request, OutletAccess $outletAccess): View
    {
        $outletId = $this->resolveOutletId($request, $outletAccess);
        $user = $request->user();
        $allowedOutletIds = null;
        if (! $outletAccess->isGlobal($user)) {
            $allowedOutletIds = $outletAccess->outletIds($user);
        }

        $statusFilter = (string) $request->query('status', 'pending');
        $queryText = trim((string) $request->query('q', ''));
        $action = (string) $request->query('action', '');

        // Base query untuk daftar permintaan pembatalan
        $baseCancellationQuery = CancellationRequest::with([
            'reservation.outlet',
            'reservation.tables.area',
            'reservation.latestPayment',
            'reviewedBy',
        ]);

        if ($allowedOutletIds !== null) {
            $baseCancellationQuery->whereHas('reservation', fn ($q) => $q->whereIn('outlets_id', $allowedOutletIds));
        }

        if ($outletId) {
            $baseCancellationQuery->whereHas('reservation', fn ($q) => $q->where('outlets_id', $outletId));
        }

        // Hitung badge total per status untuk navigasi tab
        $pendingCount = (clone $baseCancellationQuery)->where('status', 'pending')->count();
        $approvedCount = (clone $baseCancellationQuery)->where('status', 'approved')->count();
        $rejectedCount = (clone $baseCancellationQuery)->where('status', 'rejected')->count();
        $allCount = (clone $baseCancellationQuery)->count();

        // Ambil daftar yang difilter
        $cancellationsQuery = clone $baseCancellationQuery;
        if (in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) {
            $cancellationsQuery->where('status', $statusFilter);
        }
        $cancellations = $cancellationsQuery->latest('created_at')->latest('cancellation_requests_id')->get();

        // Tentukan mode: ajukan baru (create) atau lihat detail (detail)
        $isCreateMode = $action === 'new'
            || $request->filled('reservation')
            || ($queryText !== '' && ! $request->filled('selected'));

        // Item terpilih
        $selectedId = (int) $request->query('selected', 0);
        $selectedRequest = null;
        if (! $isCreateMode) {
            $selectedRequest = $cancellations->firstWhere('cancellation_requests_id', $selectedId)
                ?? $cancellations->first();

            // Jika user memilih item spesifik tapi status filternya beda, cari langsung
            if (! $selectedRequest && $selectedId > 0) {
                $selectedRequest = (clone $baseCancellationQuery)->whereKey($selectedId)->first();
            }

            // Jika daftar kosong dan tidak ada item terpilih, otomatis alihkan ke mode buat
            if (! $selectedRequest && $cancellations->isEmpty() && ! $request->filled('status')) {
                $isCreateMode = true;
            }
        }

        // Reservasi target untuk pengajuan baru
        $selectedReservation = null;
        if ($isCreateMode) {
            if ($request->filled('reservation')) {
                $selectedReservation = $this->scopedReservationQuery($request, $outletAccess, $outletId)
                    ->with(['outlet', 'tables.area', 'latestPayment', 'cancellationRequests.reviewedBy'])
                    ->whereKey($request->integer('reservation'))
                    ->first();
            } elseif ($queryText !== '') {
                $selectedReservation = $this->scopedReservationQuery($request, $outletAccess, $outletId)
                    ->with(['outlet', 'tables.area', 'latestPayment', 'cancellationRequests.reviewedBy'])
                    ->where(function (Builder $q) use ($queryText): void {
                        $q->whereRaw('LOWER(reservation_code) = ?', [mb_strtolower($queryText)])
                            ->orWhere('reservation_code', 'like', "%{$queryText}%")
                            ->orWhere('customer_name', 'like', "%{$queryText}%");
                    })
                    ->orderByDesc('created_at')
                    ->orderByDesc('reservations_id')
                    ->first();
            }
        }

        $searchInput = $queryText !== ''
            ? $queryText
            : ($selectedReservation ? ($selectedReservation->reservation_code . ' • ' . $selectedReservation->customer_name) : '');

        $activeOutlet = $outletId ? Outlet::find($outletId) : null;

        return view('cashier.cancellations', compact(
            'cancellations',
            'selectedRequest',
            'selectedReservation',
            'isCreateMode',
            'statusFilter',
            'pendingCount',
            'approvedCount',
            'rejectedCount',
            'allCount',
            'searchInput',
            'queryText',
            'outletId',
            'activeOutlet'
        ));
    }

    public function storeCancellation(Request $request, OutletAccess $outletAccess): RedirectResponse
    {
        $data = $request->validate([
            'reservations_id' => ['required', 'integer', 'exists:reservations,reservations_id'],
            'reason' => ['required', 'string', 'max:1000'],
            'manager_note' => ['nullable', 'string', 'max:1000'],
        ], [
            'reservations_id.required' => 'Pilih atau cari reservasi terlebih dahulu.',
            'reason.required' => 'Alasan pembatalan wajib diisi.',
        ]);

        [$reservation, $cancellation] = DB::transaction(function () use ($request, $outletAccess, $data): array {
            $locked = Reservation::whereKey((int) $data['reservations_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $outletAccess->assertCanAccess($request->user(), (int) $locked->outlets_id);

            if (! in_array($locked->reservation_status, ['pending_payment', 'confirmed'], true)) {
                throw ValidationException::withMessages([
                    'reason' => 'Pengajuan pembatalan hanya berlaku untuk reservasi berstatus Menunggu Pembayaran atau Terkonfirmasi (status saat ini: ' . $locked->reservation_status . ').',
                ]);
            }

            if ($locked->cancellationRequests()->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages([
                    'reason' => 'Permintaan pembatalan untuk reservasi ini sudah ada dan sedang menunggu keputusan Manager.',
                ]);
            }

            $reasonText = trim($data['reason']);
            $noteText = trim((string) ($data['manager_note'] ?? ''));
            $combinedReason = $noteText !== '' ? ($reasonText . "\n\nCatatan Kasir: " . $noteText) : $reasonText;

            $cancellation = CancellationRequest::create([
                'reservations_id' => $locked->reservations_id,
                'requested_by' => 'cashier',
                'reason' => $combinedReason,
                'status' => 'pending',
                'created_at' => now(),
            ]);

            AuditLog::create([
                'users_id' => $request->user()?->users_id,
                'action' => 'cancellation_requested_by_cashier',
                'entity_type' => 'cancellation_request',
                'entity_id' => $cancellation->cancellation_requests_id,
                'new_values' => [
                    'reservation_code' => $locked->reservation_code,
                    'requested_by' => 'cashier',
                    'status' => 'pending',
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return [$locked, $cancellation];
        });

        return redirect()
            ->route('cashier.cancellations.index', array_filter([
                'selected' => $cancellation->cancellation_requests_id,
                'outlet' => $request->input('outlet'),
            ]))
            ->with('success', 'Permintaan pembatalan untuk ' . $reservation->reservation_code . ' telah dikirim ke Manager.');
    }

    private function resolveOutletId(Request $request, OutletAccess $outletAccess): ?int
    {
        $outlet = $request->query('outlet');
        $user = $request->user();
        if ($outletAccess->isGlobal($user)) {
            return is_numeric($outlet) && (int) $outlet > 0 ? (int) $outlet : null;
        }
        $outletIds = $outletAccess->outletIds($user);
        if ($outlet === null || $outlet === '' || $outlet === 'all') {
            return null;
        }
        abort_unless(is_numeric($outlet) && in_array((int) $outlet, $outletIds, true), 404);

        return (int) $outlet;
    }

    private function scopedReservationQuery(Request $request, OutletAccess $outletAccess, ?int $outletId): Builder
    {
        $query = Reservation::query();
        $outletAccess->scope($query, $request->user());
        if ($outletId !== null) {
            $query->where('outlets_id', $outletId);
        }

        return $query;
    }

    private function applySearch(Builder $query, string $search): void
    {
        $query->where(function (Builder $q) use ($search): void {
            $q->where('reservation_code', 'like', "%{$search}%")
                ->orWhere('customer_name', 'like', "%{$search}%");
        });
    }

    private function resolveSelectedReservation(
        Request $request,
        OutletAccess $outletAccess,
        ?int $outletId,
        ?Reservation $fallback,
    ): ?Reservation {
        if ($request->filled('reservation')) {
            $found = $this->scopedReservationQuery($request, $outletAccess, $outletId)
                ->with(['outlet', 'tables.area', 'latestPayment', 'qrToken', 'checkIns.checkedInBy'])
                ->whereKey($request->integer('reservation'))
                ->first();
            if ($found) {
                return $found;
            }
        }

        if ($fallback) {
            $fallback->loadMissing(['outlet', 'tables.area', 'latestPayment', 'qrToken', 'checkIns.checkedInBy']);
        }

        return $fallback;
    }

    private function upcomingTwoHourCount(Builder $todayBase, string $tz): int
    {
        $now = now($tz);
        $from = $now->format('H:i:s');
        $twoHoursLater = $now->copy()->addHours(2);
        $to = $twoHoursLater->isSameDay($now) ? $twoHoursLater->format('H:i:s') : '23:59:59';

        return $todayBase
            ->whereIn('reservation_status', ['confirmed', 'partially_arrived'])
            ->where('start_time', '>=', $from)
            ->where('start_time', '<=', $to)
            ->count();
    }

    private function pendingCancellationCount(Request $request, OutletAccess $outletAccess, ?int $outletId): int
    {
        $allowedIds = $outletAccess->isGlobal($request->user())
            ? null
            : $outletAccess->outletIds($request->user());

        return CancellationRequest::query()
            ->where('status', 'pending')
            ->whereHas('reservation', function (Builder $q) use ($allowedIds, $outletId): void {
                if ($allowedIds !== null) {
                    $q->whereIn('outlets_id', $allowedIds ?: [0]);
                }
                if ($outletId !== null) {
                    $q->where('outlets_id', $outletId);
                }
            })
            ->count();
    }

    private function areasForScope(Request $request, OutletAccess $outletAccess, ?int $outletId)
    {
        $query = Area::query()
            ->with('outlet:outlets_id,name')
            ->where('is_active', true)
            ->orderBy('name')
            ->orderBy('outlets_id');
        if ($outletId !== null) {
            $query->where('outlets_id', $outletId);
        } elseif (! $outletAccess->isGlobal($request->user())) {
            $ids = $outletAccess->outletIds($request->user());
            $query->whereIn('outlets_id', $ids ?: [0]);
        }

        $areas = $query->get(['areas_id', 'outlets_id', 'name']);
        $multipleOutlets = $outletId === null && $areas->pluck('outlets_id')->unique()->count() > 1;
        if ($multipleOutlets) {
            $areas->each(function (Area $area): void {
                $outletName = (string) ($area->outlet?->name ?? '');
                $shortOutlet = str_contains(mb_strtolower($outletName), 'ibis')
                    ? 'ibis'
                    : (str_contains(mb_strtolower($outletName), 'novotel') ? 'Novotel' : ($outletName ?: 'Outlet'));
                $area->name = $area->name . ' (' . $shortOutlet . ')';
            });
        }

        return $areas;
    }

    private function activeOutletModel(Request $request, OutletAccess $outletAccess, ?int $outletId): ?Outlet
    {
        if ($outletId !== null) {
            return Outlet::find($outletId);
        }

        if (! $outletAccess->isGlobal($request->user())) {
            $ids = $outletAccess->outletIds($request->user());
            if (count($ids) === 1) {
                return Outlet::find($ids[0]);
            }
        }

        return null;
    }
}
