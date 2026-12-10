<form method="POST" action="{{ $actionUrl }}" class="flex flex-wrap items-center gap-1.5">
    @csrf
    @method('PUT')
    <span class="mr-0.5 text-[11px] font-semibold text-slate-500">Zona:</span>
    <button type="submit" name="smoking_type" value="free_smoking"
            class="inline-flex cursor-pointer items-center gap-1 rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition {{ $area->isFreeSmoking() ? 'border-emerald-600 bg-emerald-600 text-white shadow-2xs' : 'border-emerald-200 bg-white text-emerald-700 hover:bg-emerald-50' }}">
        <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="9"/>
            <path d="M5.6 5.6l12.8 12.8"/>
            <path d="M7 13h7m3 0h1"/>
        </svg>
        Free Smoking
    </button>
    <button type="submit" name="smoking_type" value="smoking"
            class="inline-flex cursor-pointer items-center gap-1 rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition {{ $area->isSmokingArea() ? 'border-red-600 bg-red-600 text-white shadow-2xs' : 'border-red-200 bg-white text-red-700 hover:bg-red-50' }}">
        <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M2 16h15v3H2z"/>
            <path d="M19 16v3"/>
            <path d="M22 16v3"/>
            <path d="M18 12c0-2-2-2-2-4s2-2 2-4"/>
            <path d="M21 12c0-1.5-1.5-1.5-1.5-3s1.5-1.5 1.5-3"/>
        </svg>
        Smoking Area
    </button>
    @if ($area->smoking_type)
        <button type="submit" name="smoking_type" value="" title="Hapus tanda zona"
                class="inline-flex cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] font-medium text-slate-500 transition hover:bg-slate-100 hover:text-slate-700">
            Reset
        </button>
    @endif
</form>
