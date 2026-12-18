<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\CancellationRequest;
use App\Models\Outlet;
use App\Models\Payment;
use App\Models\Reservation;
use App\Services\OutletAccess;
use App\Services\PeriodStatisticsService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, OutletAccess $outletAccess): View
    {
        $timezone = config('reservation.timezone', 'Asia/Jakarta');
        $today = Carbon::today($timezone);
        $currentWeekStart = $today->copy()->startOfWeek(Carbon::MONDAY);
        $currentWeekEnd = $currentWeekStart->copy()->addDays(6);
        $previousWeekStart = $currentWeekStart->copy()->subWeek();
        $previousWeekEnd = $currentWeekStart->copy()->subDay();
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd = $today->copy()->endOfMonth();
        $yearStart = $today->copy()->startOfYear();
        $yearEnd = $today->copy()->endOfYear();

        $isEn = app()->getLocale() === 'en';
        $rangeOptions = [
            'weekly' => $isEn ? 'Weekly (This week)' : 'Mingguan (Minggu ini)',
            'previous_week' => __('manager.report_previous_week'),
            'monthly' => $isEn ? 'Monthly (This month)' : 'Bulanan (Bulan ini)',
            'yearly' => $isEn ? 'Yearly (This year)' : 'Tahunan (Tahun ini)',
        ];

        $periodService = app(PeriodStatisticsService::class);
        $rawPeriod = strtolower(trim((string) $request->query('period', '')));
        $rawRange = (string) $request->query('date_range', '');
        $rawFrom = trim((string) $request->query('from', ''));
        $rawTo = trim((string) $request->query('to', ''));
        $customFrom = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawFrom) === 1 ? $rawFrom : '';
        $customTo = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawTo) === 1 ? $rawTo : '';
        $hasCustomDates = $customFrom !== '' || $customTo !== '';

        if ($hasCustomDates) {
            $selectedRange = 'custom';
            $fromStr = $customFrom !== '' ? $customFrom : $customTo;
            $toStr = $customTo !== '' ? $customTo : $customFrom;
            if ($fromStr > $toStr) {
                [$fromStr, $toStr] = [$toStr, $fromStr];
            }
            $startDate = Carbon::createFromFormat('Y-m-d', $fromStr, $timezone)->startOfDay();
            $endDate = Carbon::createFromFormat('Y-m-d', $toStr, $timezone)->endOfDay();
        } else {
            if (in_array($rawPeriod, PeriodStatisticsService::PERIODS, true)) {
                $selectedRange = $rawPeriod;
            } elseif (array_key_exists($rawRange, $rangeOptions)) {
                $selectedRange = $rawRange;
            } elseif ($rawRange === ($previousWeekStart->toDateString() . '_' . $previousWeekEnd->toDateString())) {
                $selectedRange = 'previous_week';
            } else {
                $selectedRange = 'weekly';
            }

            [$startDate, $endDate] = match ($selectedRange) {
                'previous_week' => [$previousWeekStart->copy()->startOfDay(), $previousWeekEnd->copy()->endOfDay()],
                'monthly' => [$monthStart->copy()->startOfDay(), $monthEnd->copy()->endOfDay()],
                'yearly' => [$yearStart->copy()->startOfDay(), $yearEnd->copy()->endOfDay()],
                default => [$currentWeekStart->copy()->startOfDay(), $currentWeekEnd->copy()->endOfDay()],
            };
        }

        $fromDateValue = $startDate->toDateString();
        $toDateValue = $endDate->toDateString();

        $outletQuery = Outlet::where('is_active', true)->ordered();
        $outletAccess->scope($outletQuery, $request->user());
        $outlets = $outletQuery->get();
        $selectedOutlet = (string) $request->query('outlet', 'all');
        $allowedOutletIds = null;
        if (! $outletAccess->isGlobal($request->user())) {
            $allowedOutletIds = $outletAccess->outletIds($request->user());
            abort_if($selectedOutlet !== 'all' && ! in_array((int) $selectedOutlet, $allowedOutletIds, true), 404);
        } elseif ($selectedOutlet !== 'all' && ! $outlets->contains('outlets_id', (int) $selectedOutlet)) {
            $selectedOutlet = 'all';
        }

        $effectiveOutletIds = $selectedOutlet !== 'all'
            ? [(int) $selectedOutlet]
            : ($allowedOutletIds ?? $outlets->pluck('outlets_id')->map(fn ($id) => (int) $id)->all());

        $reservationQuery = Reservation::query()
            ->whereBetween('reservation_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->when($effectiveOutletIds !== [], fn (Builder $query) => $query->whereIn('outlets_id', $effectiveOutletIds));
        $paymentQuery = Payment::query()
            ->whereRaw('DATE(COALESCE(verified_at, created_at)) BETWEEN ? AND ?', [$startDate->toDateString(), $endDate->toDateString()])
            ->whereHas('reservation', function (Builder $query) use ($effectiveOutletIds): void {
                $query->where('reservation_status', '<>', 'cancelled')
                    ->when($effectiveOutletIds !== [], fn (Builder $reservation) => $reservation->whereIn('outlets_id', $effectiveOutletIds));
            });

        // Revenue is always based on verified Paid payments; pending/rejected/cancelled reservations are excluded.
        $paidPayments = (clone $paymentQuery)->where('payment_status', 'paid');
        $paidPaymentsCount = (clone $paidPayments)->count();
        $paidNonZeroCount = (clone $paidPayments)->where('amount', '>', 0)->count();
        $totalRevenue = (float) (clone $paidPayments)->sum('amount');
        $totalReservations = (clone $reservationQuery)->count();
        $confirmedReservations = (clone $reservationQuery)
            ->whereIn('reservation_status', ['confirmed', 'partially_arrived', 'checked_in', 'completed'])
            ->count();
        $averageTransaction = $paidNonZeroCount > 0 ? $totalRevenue / $paidNonZeroCount : 0;
        $displayRevenueText = $periodService->rupiahShort($totalRevenue);
        $displayPaidCount = $paidPaymentsCount;
        $displayTotalRes = $totalReservations;
        $displayConfirmedRes = $confirmedReservations;
        $displayAvgText = $averageTransaction >= 1_000_000
            ? $periodService->rupiahShort($averageTransaction)
            : 'Rp' . number_format($averageTransaction, 0, ',', '.');
        $chartTotalText = $displayRevenueText;

        $dailyStats = [];
        if (in_array($selectedRange, ['weekly', 'monthly', 'yearly'], true)) {
            $pStats = $periodService->paymentStats($effectiveOutletIds, $selectedRange);
            $maxDayRevenue = max(1.0, (float) collect($pStats['bars'])->max('value'));
            foreach ($pStats['bars'] as $bar) {
                $rev = (float) ($bar['value'] ?? 0);
                $dailyStats[] = [
                    'day' => $bar['day'],
                    'date' => $bar['date'],
                    'full_date' => $bar['full_date'],
                    'revenue' => $rev,
                    'percent' => $rev > 0 ? max(14, (int) round($rev / $maxDayRevenue * 100)) : 8,
                    'bg' => 'bg-[#e0e7ff]',
                ];
            }
        } else {
            $revenueByDate = (clone $paidPayments)
                ->selectRaw('DATE(COALESCE(verified_at, created_at)) as day, SUM(amount) as total')
                ->groupByRaw('DATE(COALESCE(verified_at, created_at))')
                ->pluck('total', 'day');
            $spanDays = (int) $startDate->copy()->startOfDay()->diffInDays($endDate->copy()->startOfDay()) + 1;
            $maxDayRevenue = 1.0;

            if ($spanDays <= 14) {
                for ($i = 0; $i < $spanDays; $i++) {
                    $dayObj = $startDate->copy()->addDays($i);
                    $rev = (float) ($revenueByDate[$dayObj->toDateString()] ?? 0);
                    $dailyStats[] = [
                        'day' => $dayObj->locale(app()->getLocale())->isoFormat('ddd'),
                        'date' => $dayObj->format('d/m'),
                        'full_date' => $dayObj->toDateString(),
                        'revenue' => $rev,
                        'percent' => 8,
                        'bg' => 'bg-[#e0e7ff]',
                    ];
                    $maxDayRevenue = max($maxDayRevenue, $rev);
                }
            } elseif ($spanDays <= 62) {
                $cursor = $startDate->copy()->startOfDay();
                $endDay = $endDate->copy()->startOfDay();
                $wk = 1;
                while ($cursor->lte($endDay)) {
                    $bucketEnd = $cursor->copy()->addDays(6);
                    if ($bucketEnd->gt($endDay)) {
                        $bucketEnd = $endDay->copy();
                    }
                    $rev = 0.0;
                    $d = $cursor->copy();
                    while ($d->lte($bucketEnd)) {
                        $rev += (float) ($revenueByDate[$d->toDateString()] ?? 0);
                        $d->addDay();
                    }
                    $dailyStats[] = [
                        'day' => ($isEn ? 'Wk ' : 'Mgg ') . $wk,
                        'date' => $cursor->format('d/m') . '–' . $bucketEnd->format('d/m'),
                        'full_date' => $cursor->toDateString() . '..' . $bucketEnd->toDateString(),
                        'revenue' => $rev,
                        'percent' => 8,
                        'bg' => 'bg-[#e0e7ff]',
                    ];
                    $maxDayRevenue = max($maxDayRevenue, $rev);
                    $cursor = $bucketEnd->copy()->addDay();
                    $wk++;
                }
            } else {
                $cursor = $startDate->copy()->startOfMonth();
                $endMonth = $endDate->copy()->startOfMonth();
                while ($cursor->lte($endMonth)) {
                    $mStart = $cursor->copy()->startOfMonth();
                    $mEnd = $cursor->copy()->endOfMonth();
                    $rev = 0.0;
                    foreach ($revenueByDate as $dayStr => $amt) {
                        if ($dayStr >= $mStart->toDateString() && $dayStr <= $mEnd->toDateString()) {
                            $rev += (float) $amt;
                        }
                    }
                    $dailyStats[] = [
                        'day' => $cursor->copy()->locale(app()->getLocale())->translatedFormat('M'),
                        'date' => (string) $cursor->year,
                        'full_date' => $cursor->format('Y-m'),
                        'revenue' => $rev,
                        'percent' => 8,
                        'bg' => 'bg-[#e0e7ff]',
                    ];
                    $maxDayRevenue = max($maxDayRevenue, $rev);
                    $cursor->addMonth();
                }
            }

            foreach ($dailyStats as &$stat) {
                $stat['percent'] = $stat['revenue'] > 0 ? max(14, (int) round($stat['revenue'] / $maxDayRevenue * 100)) : 8;
            }
            unset($stat);
        }

        $outletBreakdown = [];
        $tableSummary = [];
        foreach ($outlets->when($selectedOutlet !== 'all', fn ($collection) => $collection->where('outlets_id', (int) $selectedOutlet)) as $outlet) {
            $outletReservations = Reservation::query()
                ->where('outlets_id', $outlet->outlets_id)
                ->whereBetween('reservation_date', [$startDate->toDateString(), $endDate->toDateString()]);
            $outletPayments = Payment::query()
                ->where('payment_status', 'paid')
                ->whereRaw('DATE(COALESCE(verified_at, created_at)) BETWEEN ? AND ?', [$startDate->toDateString(), $endDate->toDateString()])
                ->whereHas('reservation', fn (Builder $query) =>
                    $query->where('outlets_id', $outlet->outlets_id)
                        ->where('reservation_status', '<>', 'cancelled')
                );
            $outletRevenue = (float) (clone $outletPayments)->sum('amount');
            $outletPaidCount = (clone $outletPayments)->count();
            $outletName = $outlet->name;

            $outletBreakdown[] = [
                'name' => $outletName,
                'revenue_formatted' => $periodService->rupiahShort($outletRevenue),
                'revenue_raw' => $outletRevenue,
                'percent' => $totalRevenue > 0 ? (int) round($outletRevenue / $totalRevenue * 100) : 0,
                'bar_color' => str_contains(mb_strtolower($outletName), 'ibis') ? 'bg-[#10b981]' : 'bg-[#14123f]',
            ];
            $tableSummary[] = [
                'outlet' => $outletName,
                'reservations' => (clone $outletReservations)->count(),
                'cancellations' => CancellationRequest::query()->whereHas('reservation', fn (Builder $query) =>
                    $query->where('outlets_id', $outlet->outlets_id)->whereBetween('reservation_date', [$startDate->toDateString(), $endDate->toDateString()])
                )->count(),
                'paid_count' => $outletPaidCount,
                'revenue_formatted' => 'Rp' . number_format($outletRevenue, 0, ',', '.'),
                'revenue_raw' => $outletRevenue,
            ];
        }

        $selectedPaymentStatus = 'paid';
        $activePeriod = in_array($selectedRange, ['weekly', 'monthly', 'yearly'], true) ? $selectedRange : '';
        $spanDaysForTitle = (int) $startDate->copy()->startOfDay()->diffInDays($endDate->copy()->startOfDay()) + 1;
        $chartHeading = match (true) {
            $selectedRange === 'yearly' || ($selectedRange === 'custom' && $spanDaysForTitle > 62) => $isEn ? 'Monthly revenue' : 'Pendapatan per bulan',
            $selectedRange === 'monthly' || ($selectedRange === 'custom' && $spanDaysForTitle > 14) => $isEn ? 'Weekly revenue' : 'Pendapatan per minggu',
            default => __('manager.report_daily_revenue'),
        };

        return view('manager.reports.index', compact(
            'outlets', 'selectedOutlet', 'selectedRange', 'rangeOptions', 'selectedPaymentStatus', 'activePeriod',
            'fromDateValue', 'toDateValue', 'chartHeading',
            'displayRevenueText', 'displayPaidCount', 'displayTotalRes', 'displayConfirmedRes',
            'displayAvgText', 'chartTotalText', 'dailyStats', 'outletBreakdown', 'tableSummary', 'startDate', 'endDate'
        ));
    }

    public function export(Request $request, OutletAccess $outletAccess): StreamedResponse
    {
        $data = $this->index($request, $outletAccess)->getData();
        $filename = 'laporan-manager-' . $data['startDate']->format('Ymd') . '-' . $data['endDate']->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($data): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Jenis ringkasan', 'Tanggal mulai', 'Tanggal selesai', 'Tanggal', 'Outlet', 'Reservasi', 'Pembatalan', 'Transaksi Paid', 'Pendapatan Paid'], ';');
            $safe = fn (string $value): string => preg_match('/^\s*[=+\-@]/u', $value) ? "'" . $value : $value;
            $periodStart = $data['startDate']->toDateString();
            $periodEnd = $data['endDate']->toDateString();
            $outletLabel = $data['selectedOutlet'] === 'all'
                ? __('manager.report_all_outlets')
                : (string) ($data['outlets']->firstWhere('outlets_id', (int) $data['selectedOutlet'])?->name ?? '—');

            foreach ($data['dailyStats'] as $stat) {
                fputcsv($stream, [
                    $safe(__('manager.report_daily_revenue')),
                    $periodStart,
                    $periodEnd,
                    $stat['full_date'],
                    $safe($outletLabel),
                    '', '', '',
                    (string) $stat['revenue'],
                ], ';');
            }

            foreach ($data['tableSummary'] as $row) {
                fputcsv($stream, [
                    $safe(__('manager.report_reservation_summary')),
                    $periodStart,
                    $periodEnd,
                    '',
                    $safe((string) $row['outlet']),
                    (string) $row['reservations'],
                    (string) $row['cancellations'],
                    (string) $row['paid_count'],
                    (string) $row['revenue_raw'],
                ], ';');
            }

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
