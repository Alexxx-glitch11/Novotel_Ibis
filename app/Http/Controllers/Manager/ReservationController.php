<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\Reservation;
use App\Services\OutletAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReservationController extends Controller
{
    private const STATUSES = [
        'draft', 'pending_payment', 'confirmed', 'partially_arrived', 'checked_in',
        'completed', 'cancelled', 'expired', 'no_show',
    ];

    public function index(Request $request): View|RedirectResponse
    {
        $filters = $this->filters($request);
        $outletsQuery = Outlet::where('is_active', true)->ordered();
        app(OutletAccess::class)->scope($outletsQuery, $request->user());
        $outlets = $outletsQuery->get();
        if ($filters['outlet'] === 'all' && $outlets->count() === 1 && $filters['allowed_outlet_ids'] !== null && count($filters['allowed_outlet_ids']) === 1) {
            $filters['outlet'] = (string) $outlets->first()->outlets_id;
        }
        $activeOutletIds = $outlets->pluck('outlets_id')->map(fn ($id) => (int) $id)->all();

        $lookup = trim((string) $request->query('lookup', ''));
        if ($lookup !== '') {
            $found = Reservation::query()
                ->when($filters['allowed_outlet_ids'] !== null, fn (Builder $q) => $q->whereIn('outlets_id', $filters['allowed_outlet_ids']))
                ->when($filters['allowed_outlet_ids'] === null && $activeOutletIds !== [], fn (Builder $q) => $q->whereIn('outlets_id', $activeOutletIds))
                ->when(strlen($lookup) === 64, fn (Builder $q) => $q->whereHas('qrToken', fn (Builder $t) => $t->where('token', $lookup)))
                ->when(strlen($lookup) !== 64, fn (Builder $q) => $q->whereRaw('LOWER(reservation_code) = ?', [mb_strtolower($lookup)]))
                ->first();

            if (! $found) {
                $msg = app()->getLocale() === 'en'
                    ? 'QR or reservation code "' . e(mb_substr($lookup, 0, 40)) . '" was not found.'
                    : 'QR atau kode reservasi "' . e(mb_substr($lookup, 0, 40)) . '" tidak ditemukan.';

                return redirect()
                    ->route('manager.reservations.index', array_filter([
                        'outlet' => $filters['outlet'] !== 'all' ? $filters['outlet'] : null,
                    ]))
                    ->withErrors(['lookup' => $msg]);
            }

            return redirect()->route('manager.reservations.show', ['reservation' => $found->reservations_id]);
        }

        $base = $this->baseQuery($filters, $activeOutletIds);

        $stats = [
            'total' => (clone $base)->count(),
            'waiting' => (clone $base)->where('reservation_status', 'pending_payment')->count(),
            'confirmed' => (clone $base)->whereIn('reservation_status', ['confirmed', 'partially_arrived', 'checked_in', 'completed'])->count(),
            'arrived' => (clone $base)->whereIn('reservation_status', ['partially_arrived', 'checked_in', 'completed'])->count(),
        ];

        $reservations = $this->applyFilters(clone $base, $filters)
            ->with(['outlet', 'tables.area', 'latestPayment'])
            ->orderByDesc('created_at')
            ->orderByDesc('reservations_id')
            ->paginate(6)
            ->withQueryString();

        $lastUpdated = (clone $base)->max('updated_at');
        $dateStart = $filters['from'] ?: $filters['to'];
        $dateLabel = $dateStart !== ''
            ? Carbon::parse($dateStart)->locale(app()->getLocale())->translatedFormat('d M Y') . ($filters['to'] !== '' && $filters['to'] !== $dateStart ? ' – ' . Carbon::parse($filters['to'])->locale(app()->getLocale())->translatedFormat('d M Y') : '')
            : (app()->getLocale() === 'en' ? 'Today & upcoming' : 'Hari ini & mendatang');

        return view('manager.reservations.index', [
            'outlets' => $outlets,
            'filters' => $filters,
            'stats' => $stats,
            'reservations' => $reservations,
            'dateLabel' => $dateLabel,
            'lastUpdated' => $lastUpdated ? Carbon::parse($lastUpdated)->locale(app()->getLocale())->translatedFormat('H.i') : null,
            'reservationStatuses' => self::STATUSES,
        ]);
    }

    public function show(Request $request, Reservation $reservation, OutletAccess $outletAccess): View
    {
        $outletAccess->assertCanAccess($request->user(), (int) $reservation->outlets_id);
        $reservation->load([
            'outlet',
            'tables.area',
            'items',
            'latestPayment',
            'checkIns.checkedInBy',
            'cancellationRequests.reviewedBy',
        ]);

        $cancellation = $reservation->cancellationRequests->sortByDesc('created_at')->first();

        return view('manager.reservations.show', [
            'reservation' => $reservation,
            'cancellation' => $cancellation,
            'reservationStatus' => __('manager.res_status_' . $reservation->reservation_status),
            'paymentStatus' => $reservation->latestPayment
                ? __('manager.pay_status_' . $reservation->latestPayment->payment_status)
                : __('manager.res_no_payment'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $outletsQuery = Outlet::where('is_active', true)->ordered();
        app(OutletAccess::class)->scope($outletsQuery, $request->user());
        $activeOutletIds = $outletsQuery->pluck('outlets_id')->map(fn ($id) => (int) $id)->all();
        $rows = $this->applyFilters($this->baseQuery($filters, $activeOutletIds), $filters)
            ->with(['outlet', 'tables', 'latestPayment'])
            ->orderByDesc('created_at')
            ->orderByDesc('reservations_id')
            ->lazy(500);

        return response()->streamDownload(function () use ($rows): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, [
                __('manager.res_col_code_guest'),
                __('manager.res_col_outlet_table'),
                __('manager.res_col_schedule'),
                __('manager.res_col_guests'),
                __('manager.res_col_payment'),
                __('manager.res_col_status'),
            ], ';');

            foreach ($rows as $reservation) {
                fputcsv($stream, array_map($this->safeCsvValue(...), [
                    $reservation->reservation_code . ' / ' . $reservation->customer_name,
                    $reservation->outlet?->name . ' / ' . $reservation->tables->pluck('table_code')->join(', '),
                    $reservation->reservation_date->format('Y-m-d') . ' ' . substr((string) $reservation->start_time, 0, 5),
                    (string) $reservation->guest_count,
                    $reservation->latestPayment ? __('manager.pay_status_' . $reservation->latestPayment->payment_status) : __('manager.res_no_payment'),
                    __('manager.res_status_' . $reservation->reservation_status),
                ]), ';');
            }

            fclose($stream);
        }, 'reservasi-manager-' . ($filters['from'] ? $filters['from'] . '-' . ($filters['to'] ?: $filters['from']) : now(config('reservation.timezone', 'Asia/Jakarta'))->toDateString()) . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function filters(Request $request): array
    {
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), ['after_or_equal:from'])],
            'outlet' => ['nullable', 'regex:/^(all|[0-9]+)$/'],
            'status' => ['nullable', Rule::in(['all', ...self::STATUSES])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $user = $request->user();
        $allowedOutletIds = null;
        if (! app(OutletAccess::class)->isGlobal($user)) {
            $allowedOutletIds = app(OutletAccess::class)->outletIds($user);
            abort_if(isset($filters['outlet']) && $filters['outlet'] !== 'all' && ! in_array((int) $filters['outlet'], $allowedOutletIds, true), 404);
        }

        $periodService = app(\App\Services\PeriodStatisticsService::class);
        $activePeriod = $periodService->optionalPeriod($request);
        $from = $filters['from'] ?? ($filters['date'] ?? '');
        $to = $filters['to'] ?? ($filters['date'] ?? '');
        if ($activePeriod !== '' && $from === '' && $to === '') {
            $pr = $periodService->dateRangeForPeriod($activePeriod);
            $from = $pr['from'];
            $to = $pr['to'];
        }

        return [
            'date' => $filters['date'] ?? '',
            'from' => $from,
            'to' => $to,
            'period' => $activePeriod,
            'outlet' => $filters['outlet'] ?? 'all',
            'allowed_outlet_ids' => $allowedOutletIds,
            'status' => $filters['status'] ?? 'all',
            'q' => trim($filters['q'] ?? ''),
        ];
    }

    /** @param list<int> $activeOutletIds */
    private function baseQuery(array $filters, array $activeOutletIds = []): Builder
    {
        $today = now(config('reservation.timezone', 'Asia/Jakarta'))->toDateString();

        return Reservation::query()
            ->when($filters['from'] !== '' || $filters['to'] !== '', fn (Builder $q) => $q->whereBetween('reservation_date', [$filters['from'] ?: $filters['to'], $filters['to'] ?: $filters['from']]))
            ->when($filters['from'] === '' && $filters['to'] === '', fn (Builder $q) => $q->whereDate('reservation_date', '>=', $today))
            ->when($filters['outlet'] !== 'all', fn (Builder $q) => $q->where('outlets_id', (int) $filters['outlet']))
            ->when($filters['outlet'] === 'all' && $filters['allowed_outlet_ids'] !== null, fn (Builder $q) => $q->whereIn('outlets_id', $filters['allowed_outlet_ids']))
            ->when($filters['outlet'] === 'all' && $filters['allowed_outlet_ids'] === null && $activeOutletIds !== [], fn (Builder $q) => $q->whereIn('outlets_id', $activeOutletIds));
    }

    private function applyFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['status'] !== 'all', fn (Builder $q) => $q->where('reservation_status', $filters['status']))
            ->when($filters['q'] !== '', function (Builder $q) use ($filters): void {
                $term = '%' . addcslashes($filters['q'], '%_\\') . '%';
                $q->where(function (Builder $match) use ($term): void {
                    $match->where('reservation_code', 'like', $term)
                        ->orWhere('customer_name', 'like', $term)
                        ->orWhere('customer_phone', 'like', $term)
                        ->orWhere('customer_email', 'like', $term)
                        ->orWhereHas('tables', fn (Builder $tables) => $tables->where('table_code', 'like', $term));
                });
            });
    }

    private function safeCsvValue(string $value): string
    {
        return preg_match('/^\s*[=+\-@]/u', $value) ? "'" . $value : $value;
    }
}
