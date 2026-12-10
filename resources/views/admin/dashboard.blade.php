@extends('layouts.admin')
@section('title', __('admin.dashboard_title'))
@section('content')
@php
    $tones = [
        'blue'  => 'bg-indigo-50 text-[#1f1d5c]',
        'amber' => 'bg-amber-50 text-amber-700',
        'green' => 'bg-emerald-50 text-emerald-700',
    ];
    $max = max(array_column($revenue, 'value') ?: [1]) ?: 1;
@endphp

<div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <header class="admin-page-header min-w-0 flex-1" style="margin-bottom:0;">
        <h1>{{ __('admin.dashboard_title') }}</h1>
        <p>{{ __('admin.dashboard_subtitle') }}</p>
    </header>
    @if ($outlets->count() > 1)
        <form method="GET" action="{{ route('admin.dashboard') }}" class="shrink-0">
            <select name="outlet" aria-label="{{ __('manager.filter_outlet') }}" onchange="this.form.submit()"
                    class="cursor-pointer rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-[#14123f] shadow-2xs transition hover:border-slate-300 focus:border-[#1f1d5c] focus:ring-2 focus:ring-[#1f1d5c]/15 focus:outline-none">
                <option value="">{{ __('manager.all_outlets') }}</option>
                @foreach ($outlets as $o)
                    <option value="{{ $o->outlets_id }}" @selected($selected && $selected->outlets_id === $o->outlets_id)>{{ $o->name }}</option>
                @endforeach
            </select>
        </form>
    @elseif ($selected)
        <span class="shrink-0 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-[#14123f] shadow-2xs">{{ $selected->name }}</span>
    @endif
</div>

{{-- 4 KPI Bento Operasional (sejajar horizontal lintas semua kartu) --}}
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    @foreach ($stats as $s)
        <div class="kpi-bento">
            <div class="kpi-bento-top">
                <p class="kpi-bento-label" title="{{ $s['label'] }}">{{ $s['label'] }}</p>
                <span class="kpi-bento-icon {{ $tones[$s['tone']] }}">
                    @include('partials.backend-icon', ['name' => $s['icon'] ?? 'calendar', 'class' => 'size-[17px]'])
                </span>
            </div>
            <div>
                <p class="kpi-bento-value">{{ $s['value'] }}</p>
                <p class="kpi-bento-note" title="{{ $s['note'] }}">{{ $s['note'] }}</p>
            </div>
        </div>
    @endforeach
</div>

{{-- Panel Operasional: Permintaan Pembatalan + Grafik Pendapatan & Tarif/Aktivitas --}}
<div class="mt-5 grid items-stretch gap-5 lg:grid-cols-[minmax(0,1fr)_312px]">
    <div class="flex flex-col gap-5">
        <section class="bento-card p-5 md:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-[17px] font-bold text-[#14123f]">{{ __('manager.cancel_title') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('manager.cancel_sub') }}</p>
                </div>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600 tabular-nums">
                    {{ __('admin.pending_queue', ['count' => count($cancellations)]) }}
                </span>
            </div>

            @if (count($cancellations))
            <div class="mt-4 overflow-x-auto rounded-xl border border-slate-100" tabindex="0" role="region" aria-label="{{ __('manager.cancel_title') }}">
                <table class="backend-table w-full text-left text-sm">
                    <thead>
                        <tr class="text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                            <th scope="col" class="py-2.5 pr-3">{{ __('manager.col_guest') }}</th>
                            <th scope="col" class="py-2.5 pr-3">{{ __('manager.col_slot') }}</th>
                            <th scope="col" class="py-2.5 pr-3">{{ __('manager.col_reason') }}</th>
                            <th scope="col" class="py-2.5 text-right">{{ __('manager.col_action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($cancellations as $c)
                            <tr>
                                <td class="py-3.5 pr-3 font-semibold text-slate-800" translate="no">{{ $c['guest'] }}</td>
                                <td class="py-3.5 pr-3 text-xs text-slate-500">{{ $c['slot'] }}</td>
                                <td class="py-3.5 pr-3 text-xs text-slate-500">{{ $c['reason'] }}</td>
                                <td class="py-3.5 text-right">
                                    <a href="{{ route('admin.reservations.show', array_filter(['reservation' => $c['reservation_id'], 'outlet' => $selected?->outlets_id])) }}"
                                       class="inline-block rounded-lg bg-indigo-50 px-3.5 py-1.5 text-xs font-semibold text-[#1f1d5c] transition hover:bg-indigo-100">{{ __('manager.review') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-4">
                    <div class="flex items-center gap-3">
                        <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-white text-slate-400 ring-1 ring-slate-200">
                            @include('partials.backend-icon', ['name' => 'inbox', 'class' => 'size-[18px]'])
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-slate-700">{{ __('manager.no_cancel') }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ __('admin.nothing_to_review') }}</p>
                        </div>
                    </div>
                    <a href="{{ route('admin.reservations.index', $outletParams) }}" class="shrink-0 text-xs font-semibold text-[#21265d] hover:underline">{{ __('admin.open_reservations') }}</a>
                </div>
            @endif
        </section>

        <section class="bento-card flex flex-1 flex-col p-5 md:p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-[17px] font-bold text-[#14123f]">{{ __('manager.rev_title') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('manager.rev_sub') }}</p>
                </div>
                <div class="text-right">
                    <p class="text-[22px] font-bold leading-tight tracking-tight tabular-nums text-[#14123f]">{{ $revenueTotal }}</p>
                    <p class="text-[11px] font-medium text-slate-400">{{ $revenue[0]['full_date'] ?? '' }} – {{ $revenue[6]['full_date'] ?? '' }}</p>
                </div>
            </div>

            <div class="mt-5 flex flex-1 flex-col" role="img" aria-label="{{ __('manager.rev_aria') }}">
                <div class="relative flex min-h-48 flex-1 items-end gap-3 border-b border-slate-200/80 pb-2 sm:gap-4">
                    <div class="pointer-events-none absolute inset-x-0 top-1/4 border-t border-dashed border-slate-200/75" aria-hidden="true"></div>
                    <div class="pointer-events-none absolute inset-x-0 top-1/2 border-t border-dashed border-slate-200/75" aria-hidden="true"></div>
                    <div class="pointer-events-none absolute inset-x-0 top-3/4 border-t border-dashed border-slate-200/75" aria-hidden="true"></div>
                    @foreach ($revenue as $r)
                        @php
                            $barPct = $r['value'] > 0 ? max(10, round($r['value'] / $max * 78)) : 4;
                            $barTone = $r['value'] <= 0
                                ? 'bg-slate-200/80'
                                : ($r['value'] >= $max ? 'bg-[#1f1d5c]' : 'bg-[#6366f1]/80 hover:bg-[#1f1d5c]');
                        @endphp
                        <div class="relative z-[1] flex h-full flex-1 flex-col items-center justify-end gap-1.5">
                            <span class="text-[10px] font-semibold tabular-nums {{ $r['value'] >= $max && $r['value'] > 0 ? 'text-[#1f1d5c]' : 'text-slate-500' }}">{{ $r['value'] > 0 ? $r['label'] : '—' }}</span>
                            <div class="w-full max-w-[40px] rounded-t-lg transition-all {{ $barTone }}"
                                 style="height: {{ $barPct }}%"
                                 title="{{ $r['day'] }} {{ $r['date'] }}: {{ $r['label'] }}"></div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-2.5 flex gap-3 sm:gap-4">
                    @foreach ($revenue as $r)
                        <span class="flex-1 text-center text-[11px] font-medium {{ $r['value'] >= $max && $r['value'] > 0 ? 'font-semibold text-[#14123f]' : 'text-slate-500' }}"><span class="block">{{ $r['day'] }}</span><span class="text-[10px] text-slate-400">{{ $r['date'] }}</span></span>
                    @endforeach
                </div>
            </div>
        </section>
    </div>

    <div class="flex flex-col gap-5">
        <section class="bento-card p-5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-[16px] font-bold text-[#14123f]">{{ __('manager.rates_title') }}</h2>
            </div>
            <p class="mt-1 text-xs text-slate-400">{{ __('manager.rates_note') }}</p>

            <div class="mt-3.5 space-y-2.5">
                @forelse ($rates as $r)
                    <div class="rounded-xl border border-slate-100 bg-[#f8fafc] px-3.5 py-2.5">
                        <p class="text-xs font-bold text-[#14123f]">{{ $r['outlet'] }}</p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-2 text-[11px] font-semibold tabular-nums">
                            <span class="rounded-md bg-white px-2 py-0.5 text-slate-700 ring-1 ring-slate-200/80">{{ __('manager.tax_word') }} {{ $r['tax'] }}</span>
                            <span class="rounded-md bg-indigo-50 px-2 py-0.5 text-[#1f1d5c]">{{ __('manager.service_word') }} {{ $r['service'] }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">{{ __('admin.no_active_outlets') }}</p>
                @endforelse
            </div>
        </section>

        <section class="bento-card p-5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-[16px] font-bold text-[#14123f]">{{ __('manager.act_title') }}</h2>
                <a class="shrink-0 whitespace-nowrap text-xs font-semibold text-[#21265d] hover:underline" href="{{ route('admin.audit.index', $outletParams) }}">{{ __('admin.view_all') }}</a>
            </div>
            <p class="mt-0.5 text-xs text-slate-400">{{ __('manager.act_sub') }}</p>

            <ol class="mt-4 space-y-3 border-l border-slate-200/80 pl-3.5">
                @forelse ($activities as $a)
                    <li class="relative text-xs">
                        <span class="absolute -left-[18px] top-1 size-2 rounded-full bg-[#4f46e5]/75 ring-2 ring-white" aria-hidden="true"></span>
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="font-medium leading-snug text-slate-700">{{ $a['text'] }}</span>
                            <time class="shrink-0 text-[11px] text-slate-400 tabular-nums">{{ $a['time'] }}</time>
                        </div>
                    </li>
                @empty
                    <li class="text-xs text-slate-400">{{ __('manager.no_activity') }}</li>
                @endforelse
            </ol>
        </section>

        <section class="bento-card mt-auto p-5">
            <h2 class="text-[16px] font-bold text-[#14123f]">{{ __('admin.quick_access') }}</h2>
            <div class="mt-3 grid grid-cols-2 gap-2">
                <a href="{{ route('admin.reservations.index', $outletParams) }}" class="rounded-lg border border-slate-200 px-3 py-2.5 text-xs font-semibold text-[#21265d] transition hover:bg-slate-50">{{ __('portal.nav_reservations') }}</a>
                <a href="{{ route('admin.configuration.index') }}" class="rounded-lg border border-slate-200 px-3 py-2.5 text-xs font-semibold text-[#21265d] transition hover:bg-slate-50">{{ __('portal.nav_settings') }}</a>
            </div>
        </section>
    </div>
</div>

{{-- Shortcut Administrasi Master Data & Konfigurasi --}}
<div class="admin-shortcuts mt-6">
    @foreach ([
        ['building',__('admin.outlet_shortcut'),__('admin.outlet_shortcut_sub'),$outletCount.' '.__('admin.outlet').' • '.$areaCount.' '.__('admin.area'),'admin.outlets.index'],
        ['grid',__('admin.tables_shortcut'),__('admin.tables_shortcut_sub'),$tableCount.' '.__('admin.table_count_short'),'admin.tables.index'],
        ['utensils',__('admin.menu_shortcut'),__('admin.menu_shortcut_sub'),$menuCount.' '.__('admin.menu_count_short'),'admin.menu.index'],
        ['users',__('admin.users_shortcut'),__('admin.users_shortcut_sub'),$userCount.' '.__('admin.account_count_short'),'admin.users.index'],
        ['sparkles',__('admin.content_shortcut'),__('admin.content_shortcut_sub'),$contentCount.' '.__('admin.content_count_short'),'admin.content.index'],
        ['file',__('admin.audit_shortcut'),__('admin.audit_shortcut_sub'),__('admin.system_notes'),'admin.audit.index'],
    ] as [$iconName,$title,$description,$count,$route])
        <a class="admin-card admin-shortcut" href="{{ route($route, $outletParams) }}"><span class="admin-number">@include('partials.backend-icon', ['name' => $iconName, 'class' => 'size-[18px]'])</span><strong>{{ $title }}</strong><p>{{ $description }}</p><b>{{ $count }}</b><span class="admin-manage">{{ __('admin.manage') }}</span></a>
    @endforeach
</div>

<p class="admin-footnote">{{ __('admin.dashboard_footnote') }}</p>
@endsection
