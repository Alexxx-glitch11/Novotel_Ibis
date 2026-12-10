@extends('layouts.manager')

@section('title', __('manager.dash_title'))
@section('active-outlet', $selected?->name ?? __('manager.all_outlets'))

@section('content')
    @php
        $tones = [
            'blue'  => 'bg-indigo-50 text-[#1f1d5c]',
            'amber' => 'bg-amber-50 text-amber-700',
            'green' => 'bg-emerald-50 text-emerald-700',
        ];
        $max = max(array_column($revenue, 'value') ?: [1]) ?: 1;
    @endphp

    {{-- Judul + filter outlet --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0 flex-1">
            <h1 class="text-[26px] font-bold leading-tight tracking-tight text-[#14123f]">{{ __('manager.dash_title') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('manager.dash_sub') }}</p>
        </div>
        @if ($outlets->count() > 1)
            <form method="GET" action="{{ route('manager.dashboard') }}" class="shrink-0">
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

    @if (!auth()->user()->hasRole('admin') && !app(\App\Services\OutletAccess::class)->outletIds(auth()->user()))
        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">Akun berhasil masuk, tetapi belum ditetapkan ke outlet. Minta Admin menetapkan outlet pada menu Pengguna agar data operasional dapat diakses.</div>
    @endif

    {{-- 4 Kartu KPI Bento (sejajar horizontal lintas semua kartu) --}}
    <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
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

    <div class="mt-5 grid items-stretch gap-5 lg:grid-cols-[minmax(0,1fr)_312px]">

            <section class="bento-card p-5 md:p-6 lg:col-start-1 lg:row-start-1">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-[17px] font-bold text-[#14123f]">{{ __('manager.cancel_title') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('manager.cancel_sub') }}</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600 tabular-nums">
                        {{ count($cancellations) }} antrean
                    </span>
                </div>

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
                            @forelse ($cancellations as $c)
                                <tr>
                                    <td class="py-3.5 pr-3 font-semibold text-slate-800">{{ $c['guest'] }}</td>
                                    <td class="py-3.5 pr-3 text-xs text-slate-500">{{ $c['slot'] }}</td>
                                    <td class="py-3.5 pr-3 text-xs text-slate-500">{{ $c['reason'] }}</td>
                                    <td class="py-3.5 text-right">
                                        <a href="{{ route('manager.cancellations.index', array_filter(['selected' => $c['id'], 'outlet' => $selected?->outlets_id])) }}" class="inline-block rounded-lg bg-indigo-50 px-3.5 py-1.5 text-xs font-semibold text-[#1f1d5c] transition hover:bg-indigo-100">{{ __('manager.review') }}</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-8 text-center">
                                        <div class="mx-auto flex flex-col items-center justify-center gap-1.5 text-slate-400">
                                            @include('partials.backend-icon', ['name' => 'inbox', 'class' => 'size-5 text-slate-300'])
                                            <span class="text-xs font-medium">{{ __('manager.no_cancel') }}</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="bento-card p-5 md:p-6 lg:col-start-1 lg:row-start-2">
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

                <div class="mt-5" role="img" aria-label="{{ __('manager.rev_aria') }}">
                    <div class="relative flex h-48 items-end gap-3 border-b border-slate-200/80 pb-2 sm:gap-4">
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
            <section class="bento-card p-5 lg:col-start-2 lg:row-start-1">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-[16px] font-bold text-[#14123f]">{{ __('manager.rates_title') }}</h2>
                    <a href="{{ route('manager.tax-service.index', array_filter(['outlet' => $selected?->outlets_id])) }}" class="shrink-0 whitespace-nowrap rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-[#14123f] transition hover:bg-indigo-50 hover:text-[#1f1d5c]">{{ __('manager.edit_rates') }}</a>
                </div>
                <p class="mt-1 text-xs text-slate-400">{{ __('manager.rates_note') }}</p>

                <div class="mt-3.5 space-y-2.5">
                    @foreach ($rates as $r)
                        <div class="rounded-xl border border-slate-100 bg-[#f8fafc] px-3.5 py-2.5">
                            <p class="text-xs font-bold text-[#14123f]">{{ $r['outlet'] }}</p>
                            <div class="mt-1.5 flex flex-wrap items-center gap-2 text-[11px] font-semibold tabular-nums">
                                <span class="rounded-md bg-white px-2 py-0.5 text-slate-700 ring-1 ring-slate-200/80">{{ __('manager.tax_word') }} {{ $r['tax'] }}</span>
                                <span class="rounded-md bg-indigo-50 px-2 py-0.5 text-[#1f1d5c]">{{ __('manager.service_word') }} {{ $r['service'] }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="bento-card p-5 lg:col-start-2 lg:row-start-2">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-[16px] font-bold text-[#14123f]">{{ __('manager.act_title') }}</h2>
                    <a href="{{ route('manager.activities.index', array_filter(['outlet' => $selected?->outlets_id])) }}" class="shrink-0 whitespace-nowrap text-xs font-semibold text-[#21265d] hover:underline">Lihat semua →</a>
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
    </div>

    <p class="mt-6 text-xs text-slate-500">{{ __('manager.dash_footer') }}</p>
@endsection

@push('scripts')
<script>
window.addEventListener('load', () => {
    const main = () => document.querySelector('main');
    let timer = null;

    async function refresh() {
        try {
            const res = await fetch(location.href, { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } });
            if (!res.ok) return;
            const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
            const fresh = doc.querySelector('main');
            if (fresh && main()) main().replaceChildren(...fresh.childNodes);
        } catch (e) { /* abaikan, akan dicoba lagi pada sinyal berikutnya */ }
    }

    // Satu reservasi bisa memicu beberapa sinyal beruntun: gabungkan jadi satu pembaruan.
    function scheduleRefresh() {
        clearTimeout(timer);
        timer = setTimeout(refresh, 400);
    }

    if (window.Echo) {
        window.Echo.channel('manager-dashboard').listen('.updated', scheduleRefresh);
    }

    // Cadangan: kalau koneksi WebSocket sempat putus, tetap segarkan tiap 60 detik.
    setInterval(() => { if (!document.hidden) refresh(); }, 60000);
});
</script>
@endpush
