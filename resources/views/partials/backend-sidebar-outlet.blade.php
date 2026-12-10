@php
    $activeOutletQuery = \App\Models\Outlet::where('is_active', true)->ordered();
    if (! auth()->user()?->hasRole('admin')) {
        app(\App\Services\OutletAccess::class)->scope($activeOutletQuery, auth()->user());
    }
    $activeOutlets = $activeOutletQuery->get(['outlets_id', 'name']);
    $currentOutlet = request('outlet');
    $hasValidSelection = is_scalar($currentOutlet)
        && ctype_digit((string) $currentOutlet)
        && $activeOutlets->contains('outlets_id', (int) $currentOutlet);
@endphp
<div class="mt-auto border-t border-slate-100 px-2.5 pt-4">
    <p class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">{{ __('portal.active_outlet') }}</p>
    @if ($activeOutlets->count() === 1)
        <div class="mt-1.5 rounded-lg border border-slate-200 bg-slate-50/80 px-2.5 py-2 text-xs font-semibold text-slate-800">
            {{ $activeOutlets->first()->name }}
        </div>
    @elseif ($activeOutlets->count() > 1)
        <form method="GET" action="{{ url()->current() }}" class="mt-1.5">
            @foreach (request()->except('outlet', 'page') as $key => $val)
                @if (is_scalar($val))
                    <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                @endif
            @endforeach
            <select name="outlet" onchange="this.form.submit()" aria-label="{{ __('portal.choose_active_outlet') }}"
                    class="w-full cursor-pointer rounded-lg border border-slate-200 bg-slate-50/80 px-2.5 py-2 text-xs font-semibold text-slate-800 transition hover:border-slate-300 hover:bg-white focus:border-[#21265d] focus:bg-white focus:outline-none">
                <option value="">{{ __('portal.all_outlets') }}</option>
                @foreach ($activeOutlets as $navOutlet)
                    <option value="{{ $navOutlet->outlets_id }}" @selected($hasValidSelection && (string) $currentOutlet === (string) $navOutlet->outlets_id)>
                        {{ $navOutlet->name }}
                    </option>
                @endforeach
            </select>
        </form>
    @else
        <p class="mt-1.5 text-xs font-semibold text-slate-400">{{ __('portal.no_active_outlet') }}</p>
    @endif
</div>
