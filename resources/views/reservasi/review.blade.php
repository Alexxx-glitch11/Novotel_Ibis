@extends('layouts.app')

@section('title', __('ui.review_order') . ' · ' . $outlet->name)

@push('styles')
<style>
    #confirm-reservation:disabled { opacity: .5; cursor: not-allowed; }
</style>
@endpush

@section('content')
@php
    $itemsById = $menuItems->keyBy('menu_items_id');
    $lines = collect($selectedMenuItems)->map(function ($quantity, $id) use ($itemsById) {
        $item = $itemsById->get($id);
        return $item ? ['item' => $item, 'quantity' => (int) $quantity, 'total' => (float) $item->price * (int) $quantity] : null;
    })->filter();
    $menuSubtotal = $lines->sum('total');
    $eventPricePerPax = (float) ($flow['price_per_pax'] ?? 0);
    $eventSubtotal = round($eventPricePerPax * (int) ($flow['guest_count'] ?? 0), 2);
    $subtotal = round($menuSubtotal + $eventSubtotal, 2);
    $requiresMenu = (bool) ($flow['requires_menu'] ?? true);
    $requiresTable = (bool) ($flow['requires_table'] ?? true);
    $activeRate = \App\Models\TaxServiceRate::activeFor((int) $outlet->outlets_id, $flow['reservation_date']);
    $serviceRate = (float) ($activeRate?->service_rate ?? 5);
    $taxRate = (float) ($activeRate?->tax_rate ?? 10);
    $serviceAmount = round($subtotal * $serviceRate / 100, 2);
    $taxAmount = round(($subtotal + $serviceAmount) * $taxRate / 100, 2);
    $grandTotal = $subtotal + $serviceAmount + $taxAmount;
    $money = fn ($amount) => 'Rp ' . number_format((float) $amount, 0, ',', '.');
    $previewCode = $flow['preview_reservation_code'] ?? '';
    $paymentHours = intdiv(app(\App\Services\ReservationSettings::class)->paymentWindowMinutes(), 60);
@endphp
<div class="mx-auto w-full max-w-6xl px-4 py-8 md:py-12">
    @if ($errors->any())
        <div class="mb-5 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200" role="alert">
            <ul class="list-disc space-y-1 pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200">
        <header class="flex flex-wrap items-center justify-between gap-4 bg-[#24215f] px-6 py-7 text-white md:px-10 md:py-9">
            <div>
                <h1 class="text-2xl font-bold md:text-3xl">{{ __('ui.review_order') }}</h1>
                <p class="mt-2 text-sm text-white/75">{{ __('ui.review_order_help') }}</p>
            </div>
            <a href="{{ route('reservasi.outlet', ['outlet' => $outlet->code, 'step' => $requiresMenu ? 'menu' : 'tables']) }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-white/15 px-4 text-sm font-semibold text-white transition hover:bg-white/25">✎ {{ __('ui.edit_order') }}</a>
        </header>

        <div class="p-5 md:p-10">
            @if ($previewCode !== '')
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-indigo-200 bg-indigo-50/60 px-4 py-3.5">
                    <div>
                        <p class="text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Kode Reservasi Anda</p>
                        <p class="mt-0.5 font-mono text-lg font-bold text-[#24215f]">{{ $previewCode }}</p>
                    </div>
                    <button type="button" data-copy-code="{{ $previewCode }}"
                            class="rounded-lg bg-white px-3.5 py-2 text-xs font-semibold text-[#24215f] ring-1 ring-indigo-200 transition hover:bg-indigo-100">
                        Salin kode
                    </button>
                </div>
            @endif

            <div class="grid gap-4 md:grid-cols-2">
                <section class="rounded-2xl bg-slate-50 p-5 md:p-6">
                    <h2 class="text-base font-semibold text-slate-600">{{ __('ui.customer_details') }}</h2>
                    <p class="mt-3 text-xl font-medium text-slate-900">{{ $flow['customer_name'] }}</p>
                    <p class="mt-3 break-all text-sm text-slate-600">✉ {{ $flow['customer_email'] }}</p>
                    <p class="mt-2 text-sm text-slate-600">☎ {{ $flow['customer_phone'] }}</p>
                </section>
                <section class="rounded-2xl bg-slate-50 p-5 md:p-6">
                    <h2 class="text-base font-semibold text-slate-600">{{ __('ui.location_and_time') }}</h2>
                    @php
                        $isCashierTableMode = ($flow['table_assignment_mode'] ?? null) === 'cashier';
                        $heldTables = $hold?->tables ?? ($selectedTable ? collect([$selectedTable]) : collect());
                        $reviewAreaLabel = $selectedTable?->area?->name ?? ($isCashierTableMode ? ($flow['preferred_area_name'] ?? null) : null);
                        $formattedSelection = $heldTables->isNotEmpty()
                            ? \App\Models\Table::formatSelectionDetail($heldTables, (bool) ($flow['allows_seat_booking'] ?? false))
                            : '';
                        $reviewTableLabel = $formattedSelection !== ''
                            ? $formattedSelection
                            : ($isCashierTableMode ? 'Diatur oleh Kasir (Rombongan)' : 'Tanpa pilih kursi (Mengikuti Event)');
                    @endphp
                    <p class="mt-3 text-xl font-medium text-slate-900">{{ $outlet->name }}@if($reviewAreaLabel) · {{ $reviewAreaLabel }}@endif</p>
                    @if (! empty($flow['event_title']))
                        <p class="mt-1 text-sm font-semibold text-[#24215f]">Event: {{ $flow['event_title'] }}</p>
                    @endif
                    <p class="mt-2 text-sm text-slate-600">{{ \Carbon\Carbon::parse($flow['reservation_date'])->locale(app()->getLocale())->translatedFormat('l, d F Y') }}</p>
                    <p class="mt-2 text-sm text-slate-600">{{ substr($flow['start_time'], 0, 5) }} WIB · {{ $reviewTableLabel }} · {{ $flow['guest_count'] }} {{ __('ui.guests') }}</p>
                </section>
            </div>

            <section class="mt-8">
                <h2 class="text-xl font-semibold text-slate-900">{{ __('ui.menu_order_details') }}</h2>
                <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full min-w-[600px] text-left text-sm">
                        <thead class="bg-slate-50 text-slate-600"><tr><th class="px-4 py-3 font-semibold">{{ __('ui.menu') }}</th><th class="px-4 py-3 text-right font-semibold">{{ __('ui.unit_price') }}</th><th class="px-4 py-3 text-center font-semibold">{{ __('ui.quantity') }}</th><th class="px-4 py-3 text-right font-semibold">{{ __('ui.subtotal') }}</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @if ($eventSubtotal > 0)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-[#24215f]">Paket Event: {{ $flow['event_title'] ?? 'Event' }}</td>
                                    <td class="px-4 py-3 text-right text-slate-600">{{ $money($eventPricePerPax) }}</td>
                                    <td class="px-4 py-3 text-center text-slate-600">{{ $flow['guest_count'] }}</td>
                                    <td class="px-4 py-3 text-right font-medium text-slate-800">{{ $money($eventSubtotal) }}</td>
                                </tr>
                            @endif
                            @forelse ($lines as $line)
                                <tr><td class="px-4 py-3 font-medium text-slate-800">{{ $line['item']->name }}</td><td class="px-4 py-3 text-right text-slate-600">{{ $money($line['item']->price) }}</td><td class="px-4 py-3 text-center text-slate-600">{{ $line['quantity'] }}</td><td class="px-4 py-3 text-right font-medium text-slate-800">{{ $money($line['total']) }}</td></tr>
                            @empty
                                @if ($eventSubtotal <= 0)
                                    <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">{{ $requiresMenu ? __('ui.no_menu_ordered') : __('ui.event_no_menu') }}</td></tr>
                                @endif
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @php $fmtRate = fn ($r) => rtrim(rtrim(number_format((float) $r, 2, ',', '.'), '0'), ','); @endphp
                <dl class="ml-auto mt-4 max-w-md space-y-2 rounded-xl bg-slate-50 p-4 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-slate-600">{{ __('ui.menu_subtotal') }}</dt><dd class="font-medium text-slate-800">{{ $money($subtotal) }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-600">{{ __('ui.service_charge', ['rate' => $fmtRate($serviceRate)]) }}</dt><dd class="font-medium text-slate-800">{{ $money($serviceAmount) }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-600">{{ __('ui.tax', ['rate' => $fmtRate($taxRate)]) }}</dt><dd class="font-medium text-slate-800">{{ $money($taxAmount) }}</dd></div>
                    <div class="flex justify-between gap-4 border-t border-slate-200 pt-3 text-base font-bold"><dt>{{ __('ui.total_payment') }}</dt><dd class="text-[#24215f]">{{ $money($grandTotal) }}</dd></div>
                </dl>
            </section>

            <section class="mt-6">
                <label for="notes" class="text-sm font-bold text-slate-900">{{ __('confirm.notes_title') }} <span class="font-normal text-slate-500">({{ __('confirm.optional') }})</span></label>
                <textarea id="notes" name="notes" form="reservation-confirm-form" rows="3" maxlength="1000"
                          placeholder="{{ __('confirm.notes_ph') }}"
                          class="mt-2 block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#24215f] focus:ring-2 focus:ring-[#24215f]/20 focus:outline-none">{{ old('notes', $flow['notes'] ?? '') }}</textarea>
                @error('notes')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
            </section>

            <p class="mt-5 rounded-xl border border-indigo-200 bg-indigo-50/70 px-4 py-3 text-xs text-slate-700">
                Setelah menekan <strong>Lanjutkan konfirmasi</strong>, rincian pembelian beserta kode reservasi Anda akan ditampilkan dan meja otomatis ditahan selama <strong>{{ $paymentHours }} jam</strong> sambil menunggu pembayaran.
            </p>

            <form id="reservation-confirm-form" method="POST" action="{{ route('reservasi.confirm', $outlet->code) }}" class="mt-5">
                @csrf
                <div class="grid gap-4 border-t border-slate-300 py-4 md:grid-cols-[.8fr_1.2fr] md:items-center">
                    <div><p class="text-xs text-slate-500">{{ __('confirm.total_label') }}</p><p class="mt-1 text-2xl font-bold text-slate-800">{{ $money($grandTotal) }}</p></div>
                    <div>
                        <button id="confirm-reservation" type="submit" disabled class="flex min-h-14 w-full items-center justify-center gap-3 rounded-xl bg-[#24215f] px-6 py-4 text-sm font-semibold text-white transition hover:bg-[#181644] disabled:cursor-not-allowed disabled:opacity-50">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg>
                            <span>Lanjutkan konfirmasi</span>
                        </button>
                        <p class="mt-2 text-right text-xs text-slate-500">{{ __('confirm.hold_label') }} <strong id="hold-countdown" data-expires="{{ $hold->expires_at->timestamp }}" class="tabular-nums">--:--</strong></p>
                    </div>
                </div>
            </form>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('reservation-confirm-form');
    const countdown = document.getElementById('hold-countdown');
    const button = document.getElementById('confirm-reservation');
    if (countdown && button) {
        const deadline = Number(countdown.dataset.expires) * 1000;
        const tick = () => {
            const seconds = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
            countdown.textContent = `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;
            button.disabled = seconds <= 0;
        };
        tick();
        window.setInterval(tick, 1000);
    }
    form?.addEventListener('submit', () => { if (button) button.disabled = true; });
    document.querySelectorAll('[data-copy-code]').forEach(btn => {
        btn.addEventListener('click', () => {
            navigator.clipboard?.writeText(btn.dataset.copyCode || '').then(() => {
                const orig = btn.textContent;
                btn.textContent = 'Tersalin!';
                setTimeout(() => { btn.textContent = orig; }, 1600);
            });
        });
    });
})();
</script>
@endpush
