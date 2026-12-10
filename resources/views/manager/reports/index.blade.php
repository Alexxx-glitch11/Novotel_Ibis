@extends('layouts.manager')

@section('title', __('manager.report_page_title'))

@section('content')
    {{-- Header Halaman Sesuai Foto --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#14123f]">{{ __('manager.report_page_title') }}</h1>
            <p class="mt-1 text-xs text-slate-400">{{ __('manager.report_page_help') }}</p>
        </div>
        <a href="{{ route('manager.reports.export', request()->query()) }}" class="inline-flex h-10 shrink-0 items-center gap-2 rounded-lg bg-[#14123f] px-4 text-xs font-semibold text-white hover:bg-[#0c0a2a]">{{ __('manager.report_export') }}</a>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('manager.reports.index') }}" class="mt-5 grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-[1fr_1fr_1fr_auto] xl:items-end">
        {{-- Filter Outlet --}}
        <div class="min-w-0">
            <label class="block text-[10px] font-bold tracking-wider text-slate-400 uppercase mb-1.5">{{ __('manager.report_outlet') }}</label>
            <div class="relative">
                <select name="outlet" class="w-full appearance-none rounded-xl border border-slate-200 bg-[#fbfcfe] px-4 py-2.5 text-xs font-medium text-slate-700 focus:border-indigo-400 focus:outline-none pr-8">
                    <option value="all" @selected($selectedOutlet === 'all')>{{ __('manager.report_all_outlets') }}</option>
                    @foreach ($outlets as $o)
                        <option value="{{ $o->outlets_id }}" @selected($selectedOutlet == $o->outlets_id)>
                            {{ $o->name }}
                        </option>
                    @endforeach
                </select>
                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3.5 text-slate-400">
                    <svg class="size-3.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>
                </div>
            </div>
        </div>

        {{-- Filter Rentang Tanggal --}}
        <div class="min-w-0">
            <label class="block text-[10px] font-bold tracking-wider text-slate-400 uppercase mb-1.5">{{ __('manager.report_date_range') }}</label>
            <div class="relative">
                <select name="date_range" class="w-full appearance-none rounded-xl border border-slate-200 bg-[#fbfcfe] px-4 py-2.5 text-xs font-medium text-slate-700 focus:border-indigo-400 focus:outline-none pr-8">
                    @foreach ($rangeOptions as $value => $label)<option value="{{ $value }}" @selected($selectedRange === $value)>{{ $label }}</option>@endforeach
                </select>
                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3.5 text-slate-400">
                    <svg class="size-3.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>
                </div>
            </div>
        </div>

        {{-- Filter Status Pembayaran --}}
        <div class="min-w-0">
            <label class="block text-[10px] font-bold tracking-wider text-slate-400 uppercase mb-1.5">{{ __('manager.report_payment_status') }}</label>
            <div class="relative">
                <select name="payment_status" class="w-full appearance-none rounded-xl border border-slate-200 bg-[#fbfcfe] px-4 py-2.5 text-xs font-medium text-slate-700 focus:border-indigo-400 focus:outline-none pr-8">
                    <option value="paid" selected>Paid</option>
                </select>
                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3.5 text-slate-400">
                    <svg class="size-3.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>
                </div>
            </div>
        </div>

        {{-- Tombol Terapkan --}}
        <div>
            <button type="submit" class="rounded-xl bg-[#14123f] px-9 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-[#0c0a2a] focus:outline-none">
                {{ __('manager.report_apply') }}
            </button>
        </div>
    </form>

    {{-- Satu Card Panjang Terbagi 3 Kolom dengan Divider Vertikal Sesuai Foto --}}
    <div class="mt-6 grid grid-cols-1 md:grid-cols-3 rounded-2xl border border-slate-100 bg-white shadow-sm divide-y md:divide-y-0 md:divide-x divide-slate-100">
        {{-- Segmen 1: Pendapatan Paid --}}
        <div class="p-6">
            <span class="text-xs font-medium text-slate-400">{{ __('manager.report_paid_revenue') }}</span>
            <div class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ $displayRevenueText }}</div>
            <p class="mt-1 text-[11px] text-slate-400">{{ $displayPaidCount }} {{ __('manager.report_transactions') }}</p>
        </div>

        {{-- Segmen 2: Reservasi --}}
        <div class="p-6">
            <span class="text-xs font-medium text-slate-400">Reservasi</span>
            <div class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ $displayTotalRes }}</div>
            <p class="mt-1 text-[11px] text-slate-400">{{ $displayConfirmedRes }} terkonfirmasi</p>
        </div>

        {{-- Segmen 3: Rata-rata transaksi --}}
        <div class="p-6">
            <span class="text-xs font-medium text-slate-400">{{ __('manager.report_average') }}</span>
            <div class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ $displayAvgText }}</div>
            <p class="mt-1 text-[11px] text-slate-400">{{ __('manager.report_per_paid') }}</p>
        </div>
    </div>

    {{-- Bagian Tengah: Chart Pendapatan per Hari & Per Outlet Sesuai Mockup --}}
    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-[1fr_360px]">
        {{-- Kolom Kiri: Chart Pendapatan per Hari --}}
        <section class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">{{ __('manager.report_daily_revenue') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-400">{{ $startDate->format('d/m/Y') }} – {{ $endDate->format('d/m/Y') }} · {{ __('manager.report_paid_only') }}</p>
                </div>
                <span class="text-base font-bold text-slate-900">{{ $chartTotalText }}</span>
            </div>

            {{-- Visual Bar Chart 7 Hari Single-Hue Data Driven --}}
            <div class="mt-8 flex h-48 items-end justify-between gap-3 border-b border-slate-100 px-3 pb-2 sm:gap-4 sm:px-6">
                @php
                    $maxDailyRev = collect($dailyStats)->max('revenue') ?: 0;
                    $fmtBarShort = fn (float $v): string => $v >= 1_000_000
                        ? 'Rp' . number_format($v / 1_000_000, 1, ',', '.') . 'jt'
                        : ($v >= 1_000 ? 'Rp' . number_format($v / 1_000, 0, ',', '.') . 'rb' : '—');
                @endphp
                @foreach ($dailyStats as $stat)
                    @php
                        $hasRev = ($stat['revenue'] ?? 0) > 0;
                        $isPeak = $hasRev && $stat['revenue'] >= $maxDailyRev;
                        $barColor = ! $hasRev
                            ? 'bg-slate-200/80'
                            : ($isPeak ? 'bg-[#21265d]' : 'bg-[#4f46e5]/80 group-hover:bg-[#21265d]');
                        $barPct = $hasRev ? max(12, min(80, (int) round(($stat['percent'] ?? 14) * 0.8))) : 5;
                    @endphp
                    <div class="group flex h-full flex-1 flex-col items-center justify-end gap-1.5">
                        <span class="text-[10px] font-medium tabular-nums text-slate-500">{{ $hasRev ? $fmtBarShort((float) $stat['revenue']) : '—' }}</span>
                        <div class="w-full max-w-[42px] rounded-t-md transition-colors {{ $barColor }}"
                             style="height: {{ $barPct }}%;"
                         title="{{ $stat['day'] }} {{ $stat['full_date'] }}: Rp{{ number_format((float) ($stat['revenue'] ?? 0), 0, ',', '.') }}"></div>
                    </div>
                @endforeach
            </div>
            <div class="mt-2.5 flex justify-between gap-3 px-3 sm:gap-4 sm:px-6">
                @foreach ($dailyStats as $stat)
                    <span class="flex-1 text-center text-[11px] font-medium text-slate-500"><span class="block">{{ $stat['day'] }}</span><span class="text-[10px] text-slate-400">{{ $stat['date'] }}</span></span>
                @endforeach
            </div>
        </section>

        {{-- Kolom Kanan: Card Per Outlet --}}
        <section class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
            <h2 class="text-base font-bold text-slate-900">{{ __('manager.report_per_outlet') }}</h2>

            <div class="mt-6 space-y-6">
                {{-- Novotel --}}
                @php
                    $novotel = collect($outletBreakdown)->firstWhere('name', 'Novotel') ?? [
                        'name' => 'Novotel',
                        'revenue_formatted' => 'Rp16,2 jt',
                        'percent' => 66,
                    ];
                    $ibis = collect($outletBreakdown)->firstWhere('name', 'ibis') ?? [
                        'name' => 'ibis',
                        'revenue_formatted' => 'Rp8,4 jt',
                        'percent' => 34,
                    ];
                @endphp

                <div>
                    <span class="text-xs font-semibold text-slate-700">Novotel</span>
                    <div class="mt-1 flex items-center justify-between">
                        <span class="text-base font-bold text-slate-900">{{ $novotel['revenue_formatted'] }}</span>
                        <span class="text-xs font-semibold text-slate-500">{{ $novotel['percent'] }}%</span>
                    </div>
                    <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full bg-[#14123f] rounded-full" style="width: {{ $novotel['percent'] }}%;"></div>
                    </div>
                </div>

                {{-- ibis --}}
                <div class="pt-2">
                    <span class="text-xs font-semibold text-slate-700">ibis</span>
                    <div class="mt-1 flex items-center justify-between">
                        <span class="text-base font-bold text-slate-900">{{ $ibis['revenue_formatted'] }}</span>
                        <span class="text-xs font-semibold text-slate-500">{{ $ibis['percent'] }}%</span>
                    </div>
                    <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full bg-[#86efac] rounded-full" style="width: {{ $ibis['percent'] }}%;"></div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    {{-- Bagian Bawah: Card Ringkasan Reservasi --}}
    <section class="mt-6 rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
        <h2 class="text-base font-bold text-slate-900">{{ __('manager.report_reservation_summary') }}</h2>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-100 text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                        <th class="py-3 pr-4">{{ __('manager.report_outlet') }}</th>
                        <th class="py-3 px-4">{{ __('manager.report_reservations') }}</th>
                        <th class="py-3 px-4">{{ __('manager.report_cancellations') }}</th>
                        <th class="py-3 px-4">{{ __('manager.report_paid') }}</th>
                        <th class="py-3 pl-4">{{ __('manager.report_paid_revenue') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($tableSummary as $row)
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="py-3.5 pr-4 font-semibold text-slate-900">
                                {{ $row['outlet'] }}
                            </td>
                            <td class="py-3.5 px-4 text-slate-600">
                                {{ $row['reservations'] }}
                            </td>
                            <td class="py-3.5 px-4 text-slate-600">
                                {{ $row['cancellations'] }}
                            </td>
                            <td class="py-3.5 px-4 text-slate-600">
                                {{ $row['paid_count'] }}
                            </td>
                            <td class="py-3.5 pl-4 font-medium text-slate-800">
                                {{ $row['revenue_formatted'] }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Footnote Di Bawah Card Sesuai Mockup --}}
    <p class="mt-4 text-xs text-slate-400">
        {{ __('manager.report_footnote') }}
    </p>
@endsection
