@extends('layouts.finance')

@section('title', __('finance.reports_title'))

@section('content')
@php
    $formatShort = function (float $amount): string {
        if ($amount >= 1_000_000_000) {
            return 'Rp' . number_format($amount / 1_000_000_000, 1, ',', '.') . ' M';
        }
        if ($amount >= 1_000_000) {
            return 'Rp' . number_format($amount / 1_000_000, 1, ',', '.') . ' jt';
        }
        return 'Rp' . number_format($amount, 0, ',', '.');
    };
@endphp

<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-[26px] font-semibold leading-[34px] text-[#212b3b]">{{ __('finance.reports_title') }}</h1>
        <p class="mt-1 text-sm text-[#6e7a8f]">{{ __('finance.reports_subtitle') }}</p>
    </div>
    @include('partials.period-quick-filter', ['activePeriod' => (empty($customFrom) && in_array($period, ['weekly', 'monthly', 'yearly'], true)) ? $period : '', 'includeAll' => false])
</div>

{{-- Filter + Export Bar --}}
<section class="mt-5 rounded-xl border border-[#e0e5f0] bg-white p-4">
    @if ($errors->any())
        <div class="mb-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">{{ $errors->first() }}</div>
    @endif
    <div class="flex flex-wrap items-end gap-3">
    <form method="GET" action="{{ route('finance.reports.index') }}" class="flex min-w-0 flex-1 flex-wrap items-end gap-3">
        <label class="block min-w-[175px] flex-1 text-[11px] font-semibold text-[#596579]">{{ __('finance.period') }}
        <select name="period" aria-label="{{ __('finance.period') }}"
                class="mt-1 block h-[42px] w-full rounded-lg border border-[#e0e5f0] bg-white px-3 text-[13px] font-medium text-[#212b3b] focus:border-[#21265d] focus:outline-none">
            <option value="weekly" @selected(empty($customFrom) && $period === 'weekly')>Mingguan (Minggu ini)</option>
            <option value="monthly" @selected(empty($customFrom) && $period === 'monthly')>Bulanan (Bulan ini)</option>
            <option value="yearly" @selected(empty($customFrom) && $period === 'yearly')>Tahunan (Tahun ini)</option>
            <option value="7" @selected(empty($customFrom) && $period === '7')>{{ __('finance.last_7_days') }}</option>
            <option value="30" @selected(empty($customFrom) && $period === '30')>{{ __('finance.period_30_days') }}</option>
            <option value="today" @selected(empty($customFrom) && $period === 'today')>{{ __('finance.today') }}</option>
            @if (! empty($customFrom))
                <option value="{{ $period }}" selected>Rentang kalender pilihan</option>
            @endif
        </select>
        </label>
        <label class="block min-w-[165px] flex-1 text-[11px] font-semibold text-[#596579]">{{ __('finance.outlet') }}
        <select name="outlet" aria-label="{{ __('finance.outlet') }}"
                class="mt-1 block h-[42px] w-full rounded-lg border border-[#e0e5f0] bg-white px-3 text-[13px] font-medium text-[#212b3b] focus:border-[#21265d] focus:outline-none">
            <option value="">{{ __('finance.all_outlets_filter') }}</option>
            @foreach ($outlets as $o)
                <option value="{{ $o->outlets_id }}" @selected((string) $outletId === (string) $o->outlets_id)>{{ $o->name }}</option>
            @endforeach
        </select>
        </label>
        <label class="block min-w-[140px] text-[11px] font-medium text-[#6e7a8f]">{{ __('finance.from_date') }}
            <input type="date" name="from" value="{{ $customFrom ?? '' }}" class="mt-1 block h-[42px] w-full rounded-lg border border-[#e0e5f0] bg-white px-3 text-[13px] text-[#212b3b]">
        </label>
        <label class="block min-w-[140px] text-[11px] font-medium text-[#6e7a8f]">{{ __('finance.to_date') }}
            <input type="date" name="to" value="{{ $customTo ?? '' }}" class="mt-1 block h-[42px] w-full rounded-lg border border-[#e0e5f0] bg-white px-3 text-[13px] text-[#212b3b]">
        </label>
        <button type="submit" class="h-[42px] shrink-0 whitespace-nowrap rounded-lg border border-[#e0e5f0] bg-white px-4 text-xs font-medium text-[#212b3b] hover:bg-slate-50">{{ __('finance.apply_filters') }}</button>
    </form>

    <a href="{{ route('finance.reports.export', request()->only('period', 'outlet', 'from', 'to')) }}"
       class="inline-flex h-[42px] shrink-0 whitespace-nowrap items-center justify-center gap-2 rounded-lg bg-[#21265d] px-4 text-xs font-medium text-white hover:bg-[#171c4f]">
        <span>↓</span>
        <span>{{ __('finance.export_report') }}</span>
    </a>
    </div>
</section>

{{-- 4 Metric Cards --}}
<section class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-xl border border-[#e2e8f0] bg-white p-4 shadow-xs">
        <div class="flex items-start gap-3">
            <span class="grid size-[38px] shrink-0 place-items-center rounded-[10px] bg-[#e3f5eb] text-[#147a4f]">
                @include('partials.backend-icon', ['name' => 'wallet', 'class' => 'size-[18px]'])
            </span>
            <div>
                <p class="text-xs font-medium text-[#6e7a8f]">{{ __('finance.verified_income') }}</p>
                <p class="mt-0.5 text-[22px] font-bold tabular-nums text-[#212b3b]">{{ $formatShort($verifiedRevenue) }}</p>
            </div>
        </div>
        <p class="mt-3 text-[11px] text-[#6e7a8f]">{{ __('finance.paid_only') }}</p>
    </div>

    <div class="rounded-xl border border-[#e2e8f0] bg-white p-4 shadow-xs">
        <div class="flex items-start gap-3">
            <span class="grid size-[38px] shrink-0 place-items-center rounded-[10px] bg-[#e8edff] text-[#21265d]">
                @include('partials.backend-icon', ['name' => 'check', 'class' => 'size-[18px]'])
            </span>
            <div>
                <p class="text-xs font-medium text-[#6e7a8f]">{{ __('finance.paid_transactions') }}</p>
                <p class="mt-0.5 text-[22px] font-bold tabular-nums text-[#212b3b]">{{ $paidCount }}</p>
            </div>
        </div>
        <p class="mt-3 text-[11px] text-[#6e7a8f]">{{ ! empty($customFrom) ? ($chartFrom->format('d/m/Y') . ' – ' . $chartTo->format('d/m/Y')) : match ($period) {
            'today' => __('finance.today'),
            'weekly' => 'Mingguan (Minggu ini)',
            'monthly' => 'Bulanan (Bulan ini)',
            'yearly' => 'Tahunan (Tahun ini)',
            '30' => __('finance.last_30_days'),
            default => __('finance.last_7_days'),
        } }}</p>
    </div>

    <div class="rounded-xl border border-[#e2e8f0] bg-white p-4 shadow-xs">
        <div class="flex items-start gap-3">
            <span class="grid size-[38px] shrink-0 place-items-center rounded-[10px] bg-[#fff2db] text-[#9e5c14]">
                @include('partials.backend-icon', ['name' => 'clock', 'class' => 'size-[18px]'])
            </span>
            <div>
                <p class="text-xs font-medium text-[#6e7a8f]">{{ __('finance.waiting') }}</p>
                <p class="mt-0.5 text-[22px] font-bold tabular-nums text-[#212b3b]">{{ $pendingCount }}</p>
            </div>
        </div>
        <p class="mt-3 text-[11px] text-[#6e7a8f]">{{ __('finance.proof_awaiting_finance') }}</p>
    </div>

    <div class="rounded-xl border border-[#e2e8f0] bg-white p-4 shadow-xs">
        <div class="flex items-start gap-3">
            <span class="grid size-[38px] shrink-0 place-items-center rounded-[10px] bg-[#ffe8e5] text-[#ab3333]">
                @include('partials.backend-icon', ['name' => 'alert', 'class' => 'size-[18px]'])
            </span>
            <div>
                <p class="text-xs font-medium text-[#6e7a8f]">{{ __('finance.follow_up') }}</p>
                <p class="mt-0.5 text-[22px] font-bold tabular-nums text-[#212b3b]">{{ $rejectedCount }}</p>
            </div>
        </div>
        <p class="mt-3 text-[11px] text-[#6e7a8f]">{{ __('finance.follow_up_review') }}</p>
    </div>
</section>

{{-- Chart + Outlet Summary --}}
<section class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,730fr)_minmax(300px,376fr)]">
    {{-- Revenue Trend Bar Chart --}}
    <div class="rounded-[10px] border border-[#e0e5f0] bg-white p-5">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="text-[17px] font-semibold text-[#212b3b]">{{ __('finance.verified_income') }}</h2>
                <p class="mt-0.5 text-xs text-[#6e7a8f]">{{ $chartTrendLabel ?? __('finance.weekly_trend') }} · {{ $chartFrom->format('d/m/Y') }} – {{ $chartTo->format('d/m/Y') }}</p>
            </div>
            <p class="text-lg font-semibold text-[#21265d]">{{ $formatShort($verifiedRevenue) }}</p>
        </div>

        <div class="mt-6 flex h-[170px] items-end justify-between gap-1.5 border-b border-slate-100 pb-2 pt-4 sm:gap-3">
            @foreach ($bars as $bar)
                @php
                    $barTone = $bar['value'] <= 0
                        ? 'bg-slate-200/80'
                        : ($bar['is_today'] ? 'bg-[#21265d]' : 'bg-[#4f46e5]/80 hover:bg-[#21265d]');
                @endphp
                <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1.5">
                    <span class="truncate text-[9px] font-medium tabular-nums text-slate-500">{{ $bar['value'] > 0 ? $bar['short'] : '—' }}</span>
                    <div class="w-full max-w-[36px] rounded-t-md transition-colors {{ $barTone }}"
                         style="height: {{ $bar['value'] > 0 ? max(12, min(78, (int) round($bar['height_pct'] * 0.78))) : 5 }}%"
                         title="{{ $bar['day'] }} {{ $bar['date'] }} · Rp{{ number_format($bar['value'], 0, ',', '.') }}"></div>
                </div>
            @endforeach
        </div>
        <div class="mt-2.5 flex justify-between gap-1.5 text-center text-[10px] font-medium text-slate-500 sm:gap-3">
            @foreach ($bars as $bar)
                <span class="min-w-0 flex-1"><span class="block truncate">{{ $bar['day'] }}</span><span class="block truncate text-[9px] text-slate-400">{{ $bar['date'] }}</span></span>
            @endforeach
        </div>
    </div>

    {{-- Ringkasan per outlet --}}
    <div class="flex flex-col rounded-[10px] border border-[#e0e5f0] bg-white p-5">
        <h2 class="text-[17px] font-semibold text-[#212b3b]">{{ __('finance.outlet_summary') }}</h2>
        <p class="mt-0.5 text-xs text-[#6e7a8f]">{{ __('finance.verified_payments') }}</p>

        <div class="mt-5 divide-y divide-[#e0e5f0]">
            @foreach ($outletSummary as $item)
                <div class="flex items-center justify-between gap-3 py-3.5 first:pt-0">
                    <div class="flex items-center gap-3">
                        <span class="grid size-[38px] shrink-0 place-items-center rounded-[10px] text-sm font-semibold text-[#21265d] {{ $item['is_ibis'] ? 'bg-[#e3f5eb]' : 'bg-[#e8edff]' }}">
                            {{ $item['initial'] }}
                        </span>
                        <div>
                            <p class="text-[13px] font-semibold text-[#212b3b]">{{ $item['name'] }}</p>
                            <p class="text-[11px] text-[#6e7a8f]">{{ $item['count'] }} transaksi</p>
                        </div>
                    </div>
                    <p class="text-[13px] font-semibold text-[#212b3b]">{{ $formatShort($item['total']) }}</p>
                </div>
            @endforeach
        </div>

        <div class="mt-auto border-t border-[#e0e5f0] pt-4">
            <p class="text-[11px] text-[#6e7a8f]">{{ __('finance.paid_recorded') }}</p>
            <p class="mt-1 text-xs font-semibold text-[#21265d]">{{ $paidCount }} transaksi • {{ $formatShort($verifiedRevenue) }}</p>
        </div>
    </div>
</section>

{{-- Recent Transactions --}}
<section class="mt-5 rounded-[10px] border border-[#e0e5f0] bg-white p-5">
    <h2 class="text-[17px] font-semibold text-[#212b3b]">{{ __('finance.recent_transactions') }}</h2>
    <p class="mt-0.5 text-xs text-[#6e7a8f]">{{ __('finance.payment_status_amount') }}</p>

    <div class="mt-4 overflow-x-auto">
        <table class="w-full border-collapse text-left">
            <thead>
                <tr class="rounded bg-[#f6f8fc] text-[10px] font-semibold uppercase tracking-wide text-[#6e7a8f]">
                    <th class="px-3 py-2.5">{{ __('finance.reservation_guest') }}</th>
                    <th class="px-3 py-2.5">Outlet</th>
                    <th class="px-3 py-2.5">Metode</th>
                    <th class="px-3 py-2.5">{{ __('finance.amount') }}</th>
                    <th class="px-3 py-2.5">Waktu</th>
                    <th class="px-3 py-2.5">{{ __('finance.status') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#e0e5f0] text-[11px]">
                @forelse ($recentTransactions as $tx)
                    @php
                        $badge = match ($tx->payment_status) {
                            'paid' => ['Paid', 'bg-[#e3f5eb] text-[#147a4f]'],
                            'rejected' => ['Ditolak', 'bg-[#ffe8e8] text-[#ab3333]'],
                            'pending_verification' => ['Menunggu', 'bg-[#fff2db] text-[#9e5c14]'],
                            default => ['Unpaid', 'bg-slate-100 text-slate-600'],
                        };
                    @endphp
                    <tr class="hover:bg-[#f6f8fc]">
                        <td class="px-3 py-3.5 font-medium text-[#212b3b]">
                            {{ $tx->reservation?->reservation_code ?? '—' }} • {{ $tx->reservation?->customer_name ?? '—' }}
                        </td>
                        <td class="px-3 py-3.5 text-[#212b3b]">{{ $tx->reservation?->outlet?->name ?? '—' }}</td>
                        <td class="px-3 py-3.5 text-[#6e7a8f]">{{ str_replace('_', ' ', ucfirst((string) $tx->payment_method)) }}</td>
                        <td class="px-3 py-3.5 font-medium text-[#212b3b]">Rp{{ number_format((float) $tx->amount, 0, ',', '.') }}</td>
                        <td class="px-3 py-3.5 text-[#6e7a8f]">{{ ($tx->verified_at ?? $tx->proof_uploaded_at ?? $tx->created_at)?->format('H.i') ?? '—' }} WIB</td>
                        <td class="px-3 py-3.5">
                            <span class="inline-flex rounded-full px-3 py-0.5 text-[10px] font-semibold {{ $badge[1] }}">{{ $badge[0] }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-xs text-[#6e7a8f]">{{ __('finance.no_transactions') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
