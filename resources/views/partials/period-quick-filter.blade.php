@php
    $isEn = app()->getLocale() === 'en';
    $activePeriod = (string) ($activePeriod ?? '');
    $allLabel = $allLabel ?? ($isEn ? 'All' : 'Semua');
    $includeAll = $includeAll ?? true;
    $paramName = $paramName ?? 'period';
    $clearParams = $clearParams ?? ['from', 'to', 'date', 'date_range', 'page'];
    $baseQuery = collect(request()->query())->except([...$clearParams, $paramName])->all();
    $options = $includeAll
        ? [
            '' => $allLabel,
            'weekly' => $isEn ? 'Weekly' : 'Mingguan',
            'monthly' => $isEn ? 'Monthly' : 'Bulanan',
            'yearly' => $isEn ? 'Yearly' : 'Tahunan',
        ]
        : [
            'weekly' => $isEn ? 'Weekly' : 'Mingguan',
            'monthly' => $isEn ? 'Monthly' : 'Bulanan',
            'yearly' => $isEn ? 'Yearly' : 'Tahunan',
        ];
@endphp

<div class="inline-flex flex-wrap items-center gap-1 rounded-xl border border-slate-200 bg-slate-50/90 p-1" role="group" aria-label="{{ $isEn ? 'Period filter' : 'Filter periode statistik' }}">
    @foreach ($options as $key => $label)
        @php
            $q = $baseQuery;
            if ($key !== '') {
                $q[$paramName] = $key;
            }
            $href = url()->current() . ($q ? '?' . http_build_query($q) : '');
            $isActive = $activePeriod === $key;
        @endphp
        <a href="{{ $href }}"
           class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $isActive ? 'bg-[#1f1d5c] text-white shadow-xs' : 'text-slate-600 hover:bg-white hover:text-[#1f1d5c]' }}">
            {{ $label }}
        </a>
    @endforeach
</div>
