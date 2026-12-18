<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Menghitung statistik & seri grafik periode Mingguan, Bulanan, dan Tahunan
 * secara konsisten untuk seluruh role (Admin, Manager, Finance, Kasir).
 */
class PeriodStatisticsService
{
    public const PERIODS = ['weekly', 'monthly', 'yearly'];

    public function resolvePeriod(Request $request): string
    {
        $p = strtolower(trim((string) $request->query('period', 'weekly')));

        return in_array($p, self::PERIODS, true) ? $p : 'weekly';
    }

    public function optionalPeriod(Request $request): string
    {
        $p = strtolower(trim((string) $request->query('period', '')));

        return in_array($p, self::PERIODS, true) ? $p : '';
    }

    /**
     * @return array{period: string, start: Carbon, end: Carbon, from: string, to: string, label: string, range_label: string}
     */
    public function dateRangeForPeriod(string $period): array
    {
        $meta = $this->periodMeta(in_array($period, self::PERIODS, true) ? $period : 'weekly');

        return [
            'period' => $meta['period'],
            'start' => $meta['start'],
            'end' => $meta['end'],
            'from' => $meta['start']->toDateString(),
            'to' => $meta['end']->toDateString(),
            'label' => $meta['period_label'],
            'range_label' => $meta['range_label'],
        ];
    }

    /**
     * @param  list<int>  $outletIds
     * @return array{
     *     period: string,
     *     period_label: string,
     *     range_label: string,
     *     bars: list<array{day: string, date: string, full_date: string, value: float, count: int, label: string}>,
     *     total: float,
     *     count: int,
     *     rejected_count: int,
     *     reservations_count: int,
     *     guests_count: int
     * }
     */
    public function paymentStats(array $outletIds, string $period): array
    {
        $meta = $this->periodMeta($period);
        [$start, $end] = [$meta['start'], $meta['end']];
        $tz = config('reservation.timezone', 'Asia/Jakarta');

        $buckets = $this->initBuckets($meta);
        $paidTotal = 0.0;
        $paidCount = 0;
        $rejectedCount = 0;

        if ($outletIds !== []) {
            $payments = Payment::query()
                ->whereIn('payment_status', ['paid', 'rejected'])
                ->whereRaw('COALESCE(verified_at, created_at) BETWEEN ? AND ?', [$start, $end])
                ->whereHas('reservation', function (Builder $r) use ($outletIds): void {
                    $r->whereIn('outlets_id', $outletIds);
                })
                ->with(['reservation:reservations_id,reservation_status'])
                ->get(['payments_id', 'reservations_id', 'amount', 'payment_status', 'verified_at', 'created_at']);

            foreach ($payments as $p) {
                if ($p->payment_status === 'rejected') {
                    $rejectedCount++;
                    continue;
                }
                if ($p->reservation?->reservation_status === 'cancelled') {
                    continue;
                }

                $at = Carbon::parse($p->verified_at ?? $p->created_at)->timezone($tz);
                $idx = $this->bucketIndex($period, $meta, $at);
                $amt = (float) $p->amount;
                if ($idx !== null && isset($buckets[$idx])) {
                    $buckets[$idx]['value'] += $amt;
                    $buckets[$idx]['count']++;
                }
                $paidTotal += $amt;
                $paidCount++;
            }

            $resQuery = Reservation::query()
                ->whereIn('outlets_id', $outletIds)
                ->whereDate('reservation_date', '>=', $start->toDateString())
                ->whereDate('reservation_date', '<=', $end->toDateString())
                ->whereNotIn('reservation_status', ['cancelled', 'expired', 'draft']);
            $reservationsCount = (clone $resQuery)->count();
            $guestsCount = (int) (clone $resQuery)->sum('guest_count');
        } else {
            $reservationsCount = 0;
            $guestsCount = 0;
        }

        foreach ($buckets as &$b) {
            $b['label'] = $this->rupiahShort((float) $b['value']);
        }
        unset($b);

        return [
            'period' => $period,
            'period_label' => $meta['period_label'],
            'range_label' => $meta['range_label'],
            'bars' => array_values($buckets),
            'total' => $paidTotal,
            'total_short' => $this->rupiahShort($paidTotal),
            'count' => $paidCount,
            'rejected_count' => $rejectedCount,
            'reservations_count' => $reservationsCount,
            'guests_count' => $guestsCount,
        ];
    }

    /**
     * Statistik kedatangan & check-in untuk Kasir berdasarkan periode Mingguan / Bulanan / Tahunan.
     *
     * @param  list<int>  $outletIds
     */
    public function cashierVisitStats(array $outletIds, string $period): array
    {
        $meta = $this->periodMeta($period);
        [$start, $end] = [$meta['start'], $meta['end']];
        $tz = config('reservation.timezone', 'Asia/Jakarta');

        $buckets = $this->initBuckets($meta);
        $totalReservations = 0;
        $arrivedReservations = 0;
        $noShowReservations = 0;
        $totalGuests = 0;

        if ($outletIds !== []) {
            $rows = Reservation::query()
                ->whereIn('outlets_id', $outletIds)
                ->whereDate('reservation_date', '>=', $start->toDateString())
                ->whereDate('reservation_date', '<=', $end->toDateString())
                ->whereIn('reservation_status', ['confirmed', 'partially_arrived', 'checked_in', 'completed', 'no_show'])
                ->get(['reservations_id', 'reservation_date', 'reservation_status', 'guest_count']);

            foreach ($rows as $row) {
                $at = Carbon::parse($row->reservation_date->toDateString(), $tz);
                $idx = $this->bucketIndex($period, $meta, $at);

                $totalReservations++;
                if (in_array($row->reservation_status, ['partially_arrived', 'checked_in', 'completed'], true)) {
                    $arrivedReservations++;
                    $totalGuests += (int) $row->guest_count;
                } elseif ($row->reservation_status === 'no_show') {
                    $noShowReservations++;
                }

                if ($idx !== null && isset($buckets[$idx])) {
                    $buckets[$idx]['value'] += 1;
                    $buckets[$idx]['count'] += (int) $row->guest_count;
                }
            }
        }

        foreach ($buckets as &$b) {
            $b['label'] = ((int) $b['value']) . ' rsv';
        }
        unset($b);

        return [
            'period' => $period,
            'period_label' => $meta['period_label'],
            'range_label' => $meta['range_label'],
            'bars' => array_values($buckets),
            'total' => (float) $totalReservations,
            'total_short' => $totalReservations . ' reservasi',
            'count' => $arrivedReservations,
            'no_show_count' => $noShowReservations,
            'guests_count' => $totalGuests,
        ];
    }

    /** @return array{period: string, start: Carbon, end: Carbon, period_label: string, range_label: string} */
    private function periodMeta(string $period): array
    {
        $tz = config('reservation.timezone', 'Asia/Jakarta');
        $loc = app()->getLocale();
        $now = now($tz);

        if ($period === 'yearly') {
            $start = $now->copy()->startOfYear();
            $end = $now->copy()->endOfYear();

            return [
                'period' => 'yearly',
                'start' => $start,
                'end' => $end,
                'period_label' => $loc === 'en' ? 'Yearly' : 'Tahunan',
                'range_label' => ($loc === 'en' ? 'Year ' : 'Tahun ') . $start->year,
            ];
        }

        if ($period === 'monthly') {
            $start = $now->copy()->startOfMonth();
            $end = $now->copy()->endOfMonth();

            return [
                'period' => 'monthly',
                'start' => $start,
                'end' => $end,
                'period_label' => $loc === 'en' ? 'Monthly' : 'Bulanan',
                'range_label' => $start->copy()->locale($loc)->translatedFormat('F Y'),
            ];
        }

        $start = $now->copy()->startOfWeek(Carbon::MONDAY);
        $end = $start->copy()->addDays(6)->endOfDay();

        return [
            'period' => 'weekly',
            'start' => $start,
            'end' => $end,
            'period_label' => $loc === 'en' ? 'Weekly' : 'Mingguan',
            'range_label' => $start->copy()->locale($loc)->translatedFormat('d M')
                . ' – '
                . $end->copy()->locale($loc)->translatedFormat('d M Y'),
        ];
    }

    /** @param array{period: string, start: Carbon, end: Carbon} $meta */
    private function initBuckets(array $meta): array
    {
        $loc = app()->getLocale();
        $buckets = [];

        if ($meta['period'] === 'yearly') {
            for ($m = 1; $m <= 12; $m++) {
                $d = $meta['start']->copy()->month($m)->startOfMonth();
                $buckets[$m] = [
                    'day' => $d->copy()->locale($loc)->translatedFormat('M'),
                    'date' => (string) $d->year,
                    'full_date' => $d->format('Y-m'),
                    'value' => 0.0,
                    'count' => 0,
                    'label' => '—',
                ];
            }

            return $buckets;
        }

        if ($meta['period'] === 'monthly') {
            $daysInMonth = $meta['start']->daysInMonth;
            $ranges = [
                1 => [1, 7],
                2 => [8, 14],
                3 => [15, 21],
                4 => [22, 28],
            ];
            if ($daysInMonth > 28) {
                $ranges[5] = [29, $daysInMonth];
            }
            foreach ($ranges as $w => [$fromDay, $toDay]) {
                $buckets[$w] = [
                    'day' => ($loc === 'en' ? 'Wk ' : 'Mgg ') . $w,
                    'date' => "{$fromDay}–{$toDay}",
                    'full_date' => $meta['start']->format('Y-m') . "-{$fromDay}..{$toDay}",
                    'value' => 0.0,
                    'count' => 0,
                    'label' => '—',
                ];
            }

            return $buckets;
        }

        for ($i = 0; $i < 7; $i++) {
            $d = $meta['start']->copy()->addDays($i);
            $buckets[$i] = [
                'iso_day' => $d->dayOfWeekIso,
                'day' => $d->copy()->locale($loc)->translatedFormat('D'),
                'date' => $d->format('d/m'),
                'full_date' => $d->toDateString(),
                'value' => 0.0,
                'count' => 0,
                'label' => '—',
            ];
        }

        return $buckets;
    }

    /** @param array{period: string, start: Carbon, end: Carbon} $meta */
    private function bucketIndex(string $period, array $meta, Carbon $at): ?int
    {
        if ($period === 'yearly') {
            return (int) $at->month;
        }
        if ($period === 'monthly') {
            return (int) floor(($at->day - 1) / 7) + 1;
        }

        $diff = (int) $meta['start']->copy()->startOfDay()->diffInDays($at->copy()->startOfDay(), false);

        return ($diff >= 0 && $diff < 7) ? $diff : null;
    }

    public function rupiahShort(float $n): string
    {
        [$dec, $thou] = app()->getLocale() === 'en' ? ['.', ','] : [',', '.'];

        if ($n >= 1_000_000_000) {
            return 'Rp' . number_format($n / 1_000_000_000, 1, $dec, $thou) . ' ' . __('manager.unit_billion');
        }
        if ($n >= 1_000_000) {
            return 'Rp' . number_format($n / 1_000_000, 1, $dec, $thou) . ' ' . __('manager.unit_million');
        }

        return 'Rp' . number_format($n, 0, $dec, $thou);
    }
}
