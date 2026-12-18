<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Table extends Model
{
    use SoftDeletes;
    public const VISIBILITY_PUBLIC = 'public';
    public const VISIBILITY_EVENT_ONLY = 'event_only';
    public const VISIBILITY_BOTH = 'both';

    public const UNIT_TABLE = 'table';
    public const UNIT_SEAT = 'seat';

    public const MAX_BATCH = 300;

    protected $table = 'tables';

    protected $primaryKey = 'tables_id';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'outlets_id',
        'areas_id',
        'outlet_contents_id',
        'visibility',
        'booking_unit',
        'table_code',
        'capacity',
        'min_capacity',
        'position_x',
        'position_y',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'min_capacity' => 'integer',
            'position_x' => 'decimal:2',
            'position_y' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class, 'outlets_id', 'outlets_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'areas_id', 'areas_id');
    }

    public function eventContent(): BelongsTo
    {
        return $this->belongsTo(OutletContent::class, 'outlet_contents_id', 'outlet_contents_id')->withTrashed();
    }

    public function reservations(): BelongsToMany
    {
        return $this->belongsToMany(Reservation::class, 'reservation_tables', 'tables_id', 'reservations_id');
    }

    public function reservationHolds(): BelongsToMany
    {
        return $this->belongsToMany(ReservationHold::class, 'reservation_hold_items', 'tables_id', 'reservation_holds_id');
    }

    /**
     * Reservasi aktif yang masih menahan meja/kursi ini (belum selesai, dibatalkan, no-show, atau kedaluwarsa).
     */
    public function hasActiveReservations(): bool
    {
        $today = now(config('reservation.timezone', 'Asia/Jakarta'))->toDateString();

        return $this->reservations()
            ->where(function ($q) use ($today): void {
                $q->whereIn('reservations.reservation_status', ['partially_arrived', 'checked_in'])
                    ->orWhere(function ($future) use ($today): void {
                        $future->whereDate('reservations.reservation_date', '>=', $today)
                            ->where(function ($s): void {
                                $s->where('reservations.reservation_status', 'confirmed')
                                    ->orWhere(function ($p): void {
                                        $p->where('reservations.reservation_status', 'pending_payment')
                                            ->where(function ($d): void {
                                                $d->whereNull('reservations.payment_due_at')
                                                    ->orWhere('reservations.payment_due_at', '>', now());
                                            });
                                    });
                            });
                    });
            })
            ->exists();
    }

    /**
     * Hold sementara yang masih aktif dan belum melewati batas waktu.
     */
    public function hasActiveHolds(): bool
    {
        return $this->reservationHolds()
            ->where('reservation_holds.status', 'active')
            ->where('reservation_holds.expires_at', '>', now())
            ->exists();
    }

    /**
     * True bila meja/kursi sedang terpakai oleh reservasi aktif atau hold aktif.
     */
    public function hasActiveBookings(): bool
    {
        return $this->hasActiveReservations() || $this->hasActiveHolds();
    }

    public function isSeatUnit(): bool
    {
        return $this->booking_unit === self::UNIT_SEAT;
    }

    public function visibilityLabel(): string
    {
        return match ($this->visibility) {
            self::VISIBILITY_EVENT_ONLY => 'Khusus Event',
            self::VISIBILITY_BOTH => 'Publik & Event',
            default => 'Publik',
        };
    }

    /**
     * Format a collection of held or reserved tables (with optional pivot->booked_seats)
     * into a detailed human-readable summary, e.g. "Meja A kursi nomor 4 dan 5, Meja B kursi nomor 1 dan 2".
     */
    public static function formatSelectionDetail(iterable $tables, bool $isSeatBooking = false): string
    {
        $sorted = collect($tables)->sortBy('table_code', SORT_NATURAL | SORT_FLAG_CASE)->values();
        if ($sorted->isEmpty()) {
            return '';
        }

        $seatGroups = [];
        $otherParts = [];

        foreach ($sorted as $t) {
            $bookedSeats = (int) ($t->pivot->booked_seats ?? 0);
            $isIndividualSeat = $isSeatBooking && ($t->isSeatUnit() || ($bookedSeats === 1 && (int) $t->capacity === 1));

            if ($isIndividualSeat && preg_match('/^([A-Za-z]+)[- ]?(\d+)$/', (string) $t->table_code, $m)) {
                $prefix = strtoupper($m[1]);
                $seatGroups[$prefix][] = ltrim($m[2], '0') ?: $m[2];
                continue;
            }

            if ($isIndividualSeat && preg_match('/^(\d+)[- ]?([A-Za-z]+)$/', (string) $t->table_code, $m)) {
                $prefix = strtoupper($m[2]);
                $seatGroups[$prefix][] = ltrim($m[1], '0') ?: $m[1];
                continue;
            }

            if ($isIndividualSeat) {
                $otherParts[] = 'Kursi ' . $t->table_code;
                continue;
            }

            if ($isSeatBooking && $bookedSeats > 0) {
                $otherParts[] = __('ui.table_word') . ' ' . $t->table_code . ' (' . $bookedSeats . ' kursi)';
                continue;
            }

            $otherParts[] = __('ui.table_word') . ' ' . $t->table_code;
        }

        $parts = [];
        foreach ($seatGroups as $prefix => $nums) {
            $count = count($nums);
            $joined = match (true) {
                $count === 1 => $nums[0],
                $count === 2 => $nums[0] . ' dan ' . $nums[1],
                default => implode(', ', array_slice($nums, 0, -1)) . ', dan ' . $nums[$count - 1],
            };
            $parts[] = __('ui.table_word') . ' ' . $prefix . ' kursi nomor ' . $joined;
        }

        return implode(', ', array_merge($parts, $otherParts));
    }

    /**
     * Tentukan label grup baris untuk tampilan grid (mendukung awalan huruf A1 maupun akhiran huruf 1A).
     */
    public static function rowGroupLabel(string $code): string
    {
        if (preg_match('/^([A-Za-z]+)/', $code, $m)) {
            return strtoupper($m[1]);
        }
        if (preg_match('/\d[-_ ]?([A-Za-z]+)$/', $code, $m)) {
            return strtoupper($m[1]);
        }

        return 'Meja';
    }

    /**
     * Ekspansi ekspresi kode meja/kursi secara masal dalam sekali input:
     * - Banyak seri dipisah koma/titik-koma/baris baru: "A1-20, B1-20, C1-20"
     * - Kebalikan (angka di depan, huruf di belakang): "1A-20, 1B-20, 1C-20" atau "1A-20A"
     * - Matriks 2D cepat: "A-C:1-20", "A1-C20", "1-20:A-C", atau "1A-20C"
     * - Rentang tunggal / angka saja: "01-45", "RT-01 - RT-10"
     *
     * @return list<string>
     */
    public static function expandCodes(string $input): array
    {
        $segments = preg_split('/[,;\r\n]+/', $input) ?: [];
        $limit = self::MAX_BATCH + 1;
        $all = [];

        foreach ($segments as $rawSeg) {
            $seg = trim($rawSeg);
            if ($seg === '') {
                continue;
            }

            foreach (self::expandSingleSegment($seg, $limit - count($all)) as $code) {
                $all[$code] = $code;
                if (count($all) >= $limit) {
                    return array_values($all);
                }
            }
        }

        if ($all !== []) {
            return array_values($all);
        }

        $fallback = strtoupper(trim($input));

        return preg_match('/[A-Z0-9]/', $fallback) === 1 ? [$fallback] : [];
    }

    /** @return list<string> */
    private static function expandSingleSegment(string $seg, int $cap): array
    {
        $cap = max(1, $cap);

        // 1. Matriks 2D huruf:angka -> "A-C:1-20"
        if (preg_match('/^([A-Za-z])\s*-\s*([A-Za-z])\s*:\s*(\d+)\s*-\s*(\d+)$/', $seg, $m)) {
            return self::buildLetterNumberMatrix($m[1], $m[2], $m[3], $m[4], true, $cap) ?: [strtoupper($seg)];
        }

        // 2. Matriks 2D angka:huruf (kebalikan) -> "1-20:A-C"
        if (preg_match('/^(\d+)\s*-\s*(\d+)\s*:\s*([A-Za-z])\s*-\s*([A-Za-z])$/', $seg, $m)) {
            return self::buildLetterNumberMatrix($m[3], $m[4], $m[1], $m[2], false, $cap) ?: [strtoupper($seg)];
        }

        // 3. Format kebalikan angka+huruf -> "1A-20", "1A-20A", "01A-20", "1A-1F", "1A-20C"
        if (preg_match('/^(\d+)([A-Za-z]+)\s*-\s*(\d+)([A-Za-z]*)$/', $seg, $m)) {
            $startStr = $m[1];
            $suf1 = strtoupper($m[2]);
            $endStr = $m[3];
            $suf2 = strtoupper($m[4]);
            $n1 = (int) $startStr;
            $n2 = (int) $endStr;
            $padLen = strlen($startStr) > 1 && str_starts_with($startStr, '0') ? strlen($startStr) : 0;

            if (($suf2 === '' || $suf1 === $suf2) && $n2 >= $n1) {
                $out = [];
                for ($i = $n1; $i <= $n2 && count($out) < $cap; $i++) {
                    $num = $padLen > 0 ? str_pad((string) $i, $padLen, '0', STR_PAD_LEFT) : (string) $i;
                    $out[] = $num . $suf1;
                }

                return $out;
            }

            if ($suf2 !== '' && strlen($suf1) === 1 && strlen($suf2) === 1) {
                $built = self::buildLetterNumberMatrix($suf1, $suf2, $startStr, $endStr, false, $cap);
                if ($built !== []) {
                    return $built;
                }
            }
        }

        // 4. Format huruf+angka -> "A1-20", "A1-A20", "RT-01-RT-10", "01-45", atau matriks "A1-C20"
        if (preg_match('/^([A-Za-z\-_]*?)(\d+)\s*-\s*([A-Za-z\-_]*?)(\d+)$/', $seg, $m)) {
            $pre1 = $m[1];
            $startStr = $m[2];
            $pre2 = $m[3];
            $endStr = $m[4];
            $n1 = (int) $startStr;
            $n2 = (int) $endStr;
            $padLen = strlen($startStr) > 1 && str_starts_with($startStr, '0') ? strlen($startStr) : 0;

            if (($pre2 === '' || strcasecmp($pre1, $pre2) === 0) && $n2 >= $n1) {
                $out = [];
                for ($i = $n1; $i <= $n2 && count($out) < $cap; $i++) {
                    $num = $padLen > 0 ? str_pad((string) $i, $padLen, '0', STR_PAD_LEFT) : (string) $i;
                    $out[] = strtoupper($pre1) . $num;
                }

                return $out;
            }

            if (strlen($pre1) === 1 && strlen($pre2) === 1 && ctype_alpha($pre1) && ctype_alpha($pre2)) {
                $built = self::buildLetterNumberMatrix($pre1, $pre2, $startStr, $endStr, true, $cap);
                if ($built !== []) {
                    return $built;
                }
            }
        }

        return [strtoupper($seg)];
    }

    /** @return list<string> */
    private static function buildLetterNumberMatrix(string $l1, string $l2, string $startStr, string $endStr, bool $letterFirst, int $cap): array
    {
        $c1 = ord(strtoupper($l1));
        $c2 = ord(strtoupper($l2));
        $n1 = (int) $startStr;
        $n2 = (int) $endStr;
        if ($c2 < $c1 || $n2 < $n1) {
            return [];
        }

        $padLen = strlen($startStr) > 1 && str_starts_with($startStr, '0') ? strlen($startStr) : 0;
        $out = [];
        for ($ch = $c1; $ch <= $c2; $ch++) {
            $letter = chr($ch);
            for ($i = $n1; $i <= $n2; $i++) {
                $num = $padLen > 0 ? str_pad((string) $i, $padLen, '0', STR_PAD_LEFT) : (string) $i;
                $out[] = $letterFirst ? ($letter . $num) : ($num . $letter);
                if (count($out) >= $cap) {
                    return $out;
                }
            }
        }

        return $out;
    }
}
