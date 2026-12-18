@php
    $bars = $periodStats['bars'] ?? [];
    $activePeriod = $periodStats['period'] ?? 'weekly';
    $maxVal = max(array_column($bars, 'value') ?: [1]) ?: 1;
    $periodLabels = [
        'weekly' => app()->getLocale() === 'en' ? 'Weekly' : 'Mingguan',
        'monthly' => app()->getLocale() === 'en' ? 'Monthly' : 'Bulanan',
        'yearly' => app()->getLocale() === 'en' ? 'Yearly' : 'Tahunan',
    ];
    $baseQuery = collect(request()->query())->except(['period', 'page'])->all();
@endphp

<section class="bento-card p-5 md:p-6 {{ $sectionClass ?? '' }}">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <h2 class="text-[17px] font-bold text-[#14123f]">{{ $title }}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{{ $subtitle }} · <strong class="text-slate-700">{{ $periodStats['range_label'] ?? '' }}</strong></p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="inline-flex rounded-xl border border-slate-200 bg-slate-100/80 p-0.5 text-xs" role="group" aria-label="Filter periode statistik">
                @foreach ($periodLabels as $key => $lbl)
                    <a href="{{ route($routeName, array_merge($baseQuery, ['period' => $key])) }}"
                       class="rounded-lg px-3 py-1.5 font-semibold transition {{ $activePeriod === $key ? 'bg-[#1f1d5c] text-white shadow-2xs' : 'text-slate-600 hover:text-[#14123f]' }}">
                        {{ $lbl }}
                    </a>
                @endforeach
            </div>

            <div class="text-right">
                <p class="text-[20px] font-bold leading-tight tracking-tight tabular-nums text-[#14123f]">{{ $periodStats['total_short'] ?? '0' }}</p>
                <p class="text-[11px] font-medium text-slate-400">{{ $summaryNote ?? '' }}</p>
            </div>
        </div>
    </div>

    @if (!empty($summaryPills))
        <div class="mt-3.5 flex flex-wrap gap-2">
            @foreach ($summaryPills as $pill)
                <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-100 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700 tabular-nums">
                    <span class="text-slate-400 font-medium">{{ $pill['label'] }}:</span> {{ $pill['value'] }}
                </span>
            @endforeach
        </div>
    @endif

    <div class="mt-5 flex flex-col" role="img" aria-label="{{ $title }}">
        <div class="relative flex h-44 items-end gap-1.5 border-b border-slate-200/80 pb-2 sm:gap-3">
            <div class="pointer-events-none absolute inset-x-0 top-1/4 border-t border-dashed border-slate-200/75" aria-hidden="true"></div>
            <div class="pointer-events-none absolute inset-x-0 top-1/2 border-t border-dashed border-slate-200/75" aria-hidden="true"></div>
            <div class="pointer-events-none absolute inset-x-0 top-3/4 border-t border-dashed border-slate-200/75" aria-hidden="true"></div>
            @foreach ($bars as $r)
                @php
                    $barPct = $r['value'] > 0 ? max(10, round($r['value'] / $maxVal * 78)) : 4;
                    $isPeak = $r['value'] >= $maxVal && $r['value'] > 0;
                    $barTone = $r['value'] <= 0
                        ? 'bg-slate-200/80'
                        : ($isPeak ? 'bg-[#1f1d5c]' : 'bg-[#6366f1]/80 hover:bg-[#1f1d5c]');
                @endphp
                <div class="relative z-[1] flex h-full flex-1 flex-col items-center justify-end gap-1">
                    <span class="text-[9px] sm:text-[10px] font-semibold tabular-nums truncate max-w-full {{ $isPeak ? 'text-[#1f1d5c]' : 'text-slate-500' }}">
                        {{ $r['value'] > 0 ? $r['label'] : '—' }}
                    </span>
                    <div class="w-full max-w-[36px] rounded-t-lg transition-all {{ $barTone }}"
                         style="height: {{ $barPct }}%"
                         title="{{ $r['day'] }} ({{ $r['date'] }}): {{ $r['label'] }}"></div>
                </div>
            @endforeach
        </div>
        <div class="mt-2 flex gap-1.5 sm:gap-3">
            @foreach ($bars as $r)
                @php $isPeak = $r['value'] >= $maxVal && $r['value'] > 0; @endphp
                <span class="flex-1 text-center text-[10px] sm:text-[11px] font-medium {{ $isPeak ? 'font-semibold text-[#14123f]' : 'text-slate-500' }}">
                    <span class="block truncate">{{ $r['day'] }}</span>
                    <span class="block text-[9px] sm:text-[10px] text-slate-400 truncate">{{ $r['date'] }}</span>
                </span>
            @endforeach
        </div>
    </div>
</section>
