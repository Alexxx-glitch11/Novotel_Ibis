@php
    $smokingType = $area->smoking_type ?? null;
    $compact = $compact ?? false;
@endphp

@if ($smokingType === \App\Models\Area::SMOKING_FREE)
    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 font-semibold text-emerald-700 ring-1 ring-emerald-200 {{ $compact ? 'px-2 py-0.5 text-[10px]' : 'px-2.5 py-1 text-[11px]' }}">
        <svg class="{{ $compact ? 'size-3' : 'size-3.5' }} shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="9"/>
            <path d="M5.6 5.6l12.8 12.8"/>
            <path d="M7 13h7m3 0h1"/>
        </svg>
        <span>Free Smoking</span>
    </span>
@elseif ($smokingType === \App\Models\Area::SMOKING_AREA)
    <span class="inline-flex items-center gap-1 rounded-full bg-red-50 font-semibold text-red-700 ring-1 ring-red-200 {{ $compact ? 'px-2 py-0.5 text-[10px]' : 'px-2.5 py-1 text-[11px]' }}">
        <svg class="{{ $compact ? 'size-3' : 'size-3.5' }} shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M2 16h15v3H2z"/>
            <path d="M19 16v3"/>
            <path d="M22 16v3"/>
            <path d="M18 12c0-2-2-2-2-4s2-2 2-4"/>
            <path d="M21 12c0-1.5-1.5-1.5-1.5-3s1.5-1.5 1.5-3"/>
        </svg>
        <span>Smoking Area</span>
    </span>
@elseif (!empty($showUnset))
    <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 font-medium text-slate-500 ring-1 ring-slate-200 {{ $compact ? 'px-2 py-0.5 text-[10px]' : 'px-2.5 py-1 text-[11px]' }}">
        Belum ditandai
    </span>
@endif
