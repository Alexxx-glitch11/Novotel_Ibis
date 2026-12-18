@extends('layouts.app')

@section('title', __('ui.reservation_title') . ' · ' . $outlet->name)

@section('content')
@php
    $resSettings = app(\App\Services\ReservationSettings::class);
    $maxGuests = $resSettings->maxGuests();
    $durationMinutes = $resSettings->durationMinutes();
    $maxSingleCapacity = (int) ($maxSingleTableCapacity ?? ($tablesByArea->flatten()->where('is_active', true)->max('capacity') ?? 0));
    $dateValue = old('reservation_date', $flow['reservation_date'] ?? '');
    $timeValue = old('start_time', isset($flow['start_time']) ? substr($flow['start_time'], 0, 5) : '');
    $pickerCopy = [
        'table' => __('ui.table_word'), 'area' => __('ui.area'), 'capacity' => __('ui.capacity'),
        'guests' => __('ui.guests'), 'none' => __('ui.none_selected'), 'draft' => __('ui.draft'),
        'notSelected' => __('ui.not_selected'), 'event' => __('ui.event'),
    ];
@endphp

<div class="mx-auto w-full max-w-6xl px-4 py-7 md:py-10">
    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-medium text-slate-600 transition hover:text-[#14123f]">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>{{ __('ui.back') }}
    </a>

    @if ($errors->any())
        <div class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200" role="alert">
            <ul class="list-disc space-y-1 pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

        <div class="mt-5 flex flex-wrap items-start justify-between gap-3">
            <div><h1 class="text-2xl font-bold tracking-tight text-[#252942] md:text-[28px]">{{ __('ui.table_title') }}</h1><p class="mt-1 text-sm text-slate-500">{{ __('ui.table_sub') }}</p></div>
            <div class="inline-flex items-center gap-2 rounded-full bg-[#24215f] px-4 py-2 text-xs font-medium text-white"><span class="size-2 rounded-full bg-amber-300"></span>{{ __('ui.choose_table_to_hold') }}</div>
        </div>

        <form id="reservation-form" method="POST" action="{{ route('reservasi.hold', $outlet->code) }}" data-availability-url="{{ route('reservasi.availability', $outlet->code) }}" class="mt-5 grid items-start gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(230px,1fr)]">
            @csrf
            <div class="grid min-w-0 gap-3">
                @if (! empty($flow['promo_title']) && empty($flow['event_id']))
                    <div class="rounded-xl border border-indigo-200 bg-indigo-50/75 px-4 py-3 text-xs text-[#24215f]" role="status">
                        <p class="font-semibold">{{ __('ui.promotion_selected') }} {{ $flow['promo_title'] }}</p>
                        <p class="mt-0.5 text-slate-600">{{ __('ui.promotion_next_step') }}</p>
                    </div>
                @endif
                <section class="rounded-xl bg-white p-4 ring-1 ring-slate-200 md:p-5">
                    <h2 class="text-base font-bold text-[#252942]">{{ __('ui.your_details') }}</h2><p class="mt-0.5 text-xs text-slate-500">{{ __('ui.details_help') }}</p>
                    <div class="mt-3 grid gap-x-3 gap-y-2.5 sm:grid-cols-2">
                        <label class="text-xs font-medium text-slate-600">{{ __('ui.customer_name') }}<input name="customer_name" required maxlength="100" autocomplete="name" value="{{ old('customer_name', $flow['customer_name'] ?? '') }}" placeholder="{{ __('ui.customer_name_placeholder') }}" class="mt-1 block h-10 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#24215f] focus:outline-none focus:ring-2 focus:ring-[#24215f]/10"></label>
                        <label class="text-xs font-medium text-slate-600">{{ __('ui.customer_email') }}<input name="customer_email" type="email" required maxlength="100" autocomplete="email" value="{{ old('customer_email', $flow['customer_email'] ?? '') }}" placeholder="nama@email.com" class="mt-1 block h-10 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#24215f] focus:outline-none focus:ring-2 focus:ring-[#24215f]/10"></label>
                        <label class="text-xs font-medium text-slate-600">{{ __('ui.guest_count_adult') }}<input name="adult_count" type="number" min="1" max="{{ $maxGuests }}" required value="{{ old('adult_count', $flow['adult_count'] ?? 2) }}" class="mt-1 block h-10 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 focus:border-[#24215f] focus:outline-none focus:ring-2 focus:ring-[#24215f]/10"></label>
                        <label class="text-xs font-medium text-slate-600">{{ __('ui.guest_count_children') }}<input name="children_count" type="number" min="0" max="{{ $maxGuests }}" required value="{{ old('children_count', $flow['children_count'] ?? 0) }}" placeholder="{{ __('ui.choose_quantity') }}" class="mt-1 block h-10 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#24215f] focus:outline-none focus:ring-2 focus:ring-[#24215f]/10"></label>
                        <label class="text-xs font-medium text-slate-600 sm:col-span-2">{{ __('ui.customer_phone') }}<input name="customer_phone" type="tel" required maxlength="20" autocomplete="tel" value="{{ old('customer_phone', $flow['customer_phone'] ?? '') }}" placeholder="{{ __('ui.customer_phone_placeholder') }}" class="mt-1 block h-10 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#24215f] focus:outline-none focus:ring-2 focus:ring-[#24215f]/10"></label>
                    </div>
                    <p class="mt-2 text-[11px] text-slate-400">{{ __('ui.max_guests_reservation', ['count' => $maxGuests]) }}</p>
                </section>

                <section class="rounded-xl bg-white p-4 ring-1 ring-slate-200 md:p-5">
                    <h2 class="text-base font-bold text-[#252942]">{{ __('ui.date_and_time') }}</h2><p class="mt-0.5 text-xs text-slate-500">{{ __('ui.choose_visit_schedule') }}</p>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <label class="text-xs font-medium text-slate-600">{{ __('ui.reservation_date') }}<input name="reservation_date" type="date" min="{{ \Carbon\Carbon::now(config('reservation.timezone'))->toDateString() }}" required value="{{ $dateValue }}" class="mt-1 block h-10 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 focus:border-[#24215f] focus:outline-none"></label>
                        <label class="text-xs font-medium text-slate-600">{{ __('ui.start_time') }}<input name="start_time" type="time" required value="{{ $timeValue }}" class="mt-1 block h-10 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 focus:border-[#24215f] focus:outline-none"><span class="mt-1 block text-[11px] font-normal text-slate-400">{{ __('ui.reservation_duration_help', ['minutes' => $durationMinutes]) }}</span></label>
                    </div>
                </section>

                <section id="table-picker" class="rounded-xl bg-white p-4 ring-1 ring-slate-200 md:p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3"><div><h2 class="text-base font-bold text-[#252942]">{{ __('ui.pick_table') }}</h2><p class="mt-0.5 text-xs text-slate-500">{{ __('ui.event_and_table_category_help') }}</p></div><button type="button" id="toggle-view" class="min-h-8 rounded-lg border border-slate-200 px-3 text-xs font-semibold text-[#24215f]">{{ __('ui.view_list') }}</button></div>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <label class="block text-xs font-medium text-slate-600">{{ __('ui.event') }}
                            <select name="event_id" id="event-select" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 focus:border-[#24215f] focus:outline-none">
                                <option value="" data-requires-table="1" data-requires-menu="1" data-price-per-pax="0" data-allows-seat-booking="0" data-uses-custom-layout="0" data-custom-floorplan-url="" data-custom-tables="[]" data-title="">{{ __('ui.event_not_selected') }}</option>
                                @foreach ($activeEvents as $ev)
                                    @php
                                        $customTablesPayload = $ev->customTables->map(fn ($t) => [
                                            'id' => (int) $t->tables_id,
                                            'code' => $t->table_code,
                                            'capacity' => (int) $t->capacity,
                                            'min_capacity' => (int) $t->min_capacity,
                                        ])->values();
                                    @endphp
                                    <option value="{{ $ev->outlet_contents_id }}"
                                            data-requires-table="{{ $ev->requires_table ? '1' : '0' }}"
                                            data-requires-menu="{{ $ev->requires_menu ? '1' : '0' }}"
                                            data-price-per-pax="{{ (float) $ev->price_per_pax }}"
                                            data-allows-seat-booking="{{ $ev->allows_seat_booking ? '1' : '0' }}"
                                            data-uses-custom-layout="{{ $ev->uses_custom_layout ? '1' : '0' }}"
                                            data-custom-floorplan-url="{{ $ev->custom_floor_plan_url ?? '' }}"
                                            data-custom-tables='@json($customTablesPayload)'
                                            data-title="{{ $ev->title }}"
                                            @selected((string) old('event_id', $flow['event_id'] ?? '') === (string) $ev->outlet_contents_id)>
                                        {{ $ev->title }}@if((float) $ev->price_per_pax > 0) (Rp{{ number_format((float) $ev->price_per_pax, 0, ',', '.') }}/pax)@endif
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label id="capacity-filter-wrap" class="block text-xs font-medium text-slate-600">{{ __('ui.table_category') }}<select id="capacity-filter" class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600 focus:border-[#24215f] focus:outline-none"><option value="">{{ __('ui.category_not_selected') }}</option>@foreach ($tablesByArea->flatten()->pluck('capacity')->unique()->sort() as $capacity)<option value="{{ $capacity }}">{{ __('ui.capacity_for_people', ['count' => $capacity]) }}</option>@endforeach</select></label>
                    </div>
                    <div id="no-table-event-notice" hidden class="mt-4 rounded-xl border border-indigo-200 bg-indigo-50/70 p-4 text-xs text-[#24215f]">
                        <p class="font-semibold">{{ __('ui.event_no_table_select') }}</p>
                        <p id="no-table-event-desc" class="mt-1 text-slate-600">{{ __('ui.event_no_table_help') }}</p>
                    </div>
                    {{-- Seat-booking mode: shown when event allows_seat_booking=1 --}}
                    <div id="seat-booking-notice" hidden class="mt-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[10px] text-slate-500">
                            <span>Pilih meja/kursi pada denah di bawah, lalu tentukan jumlah kursi yang dipesan.</span>
                            <div class="flex flex-wrap items-center gap-3">
                                <span>○ {{ __('ui.legend_available') }}</span>
                                <span>● {{ __('ui.legend_selected') }}</span>
                                <span>● {{ __('ui.legend_unavailable') }}</span>
                            </div>
                        </div>

                        {{-- Hidden select kept for form/availability sync --}}
                        <select id="seat-table-select" class="sr-only" aria-hidden="true" tabindex="-1">
                            <option value="">— pilih meja —</option>
                            @php
                                $seatSourceByArea = ($seatBookingMode && $tablesByAreaWithSeats->isNotEmpty())
                                    ? $tablesByAreaWithSeats
                                    : $tablesByArea->map(fn ($col) => $col->where('is_active', true)->values());
                            @endphp
                            @foreach ($areas as $area)
                                @php $areaSeatTables = $seatSourceByArea->get($area->areas_id, collect()); @endphp
                                @if ($areaSeatTables->isNotEmpty())
                                    <optgroup label="{{ $area->name }}{{ $area->smokingLabel() ? ' ('.$area->smokingLabel().')' : '' }}">
                                        @foreach ($areaSeatTables as $st)
                                            @php $remSeats = $st->remaining_seats ?? $st->capacity; @endphp
                                            <option value="{{ $st->tables_id }}"
                                                    data-code="{{ $st->table_code }}"
                                                    data-remaining="{{ $remSeats }}"
                                                    data-capacity="{{ $st->capacity }}"
                                                    @selected(old('tables_id', $flow['tables_id'] ?? '') == $st->tables_id)>
                                                {{ $st->table_code }} — sisa {{ $remSeats }} dari {{ $st->capacity }} kursi
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            @endforeach
                        </select>

                        <div class="mt-3 rounded-xl border border-slate-200 bg-[#f8f9fc] p-4 md:p-5">
                            <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-block h-2 w-8 rounded-full bg-[#24215f]"></span>
                                    <span class="text-xs font-semibold tracking-wide text-slate-600 uppercase">Tata Letak Kursi · <span id="seat-event-title">Event</span></span>
                                </div>
                                <button type="button" id="seat-custom-floorplan-btn" hidden
                                        data-open-floorplan data-floorplan-url="" data-floorplan-title="Denah Event"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#e8edff] px-3 py-1.5 text-xs font-semibold text-[#24215f] transition hover:bg-[#dce3ff]">
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
                                    Lihat Denah Event
                                </button>
                            </div>
                            <div id="seat-custom-floorplan-preview" hidden>
                                <img id="seat-custom-floorplan-img" src="" alt="Denah Event" class="hidden">
                            </div>
                            <div id="seat-tables-grid" class="max-h-[380px] space-y-3 overflow-y-auto pr-1"></div>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3">
                            <div>
                                <p class="text-xs font-semibold text-slate-700">Jumlah kursi yang dipesan</p>
                                <span id="seats-remaining-label" class="mt-0.5 block text-[11px] text-slate-400">Pilih meja/kursi di atas untuk melihat sisa kursi.</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" id="seats-dec"
                                        class="flex size-9 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-lg font-bold text-slate-600 hover:bg-[#e8edff] hover:text-[#24215f]">−</button>
                                <input type="number" name="seats_requested" id="seats-requested"
                                       min="1" max="99" value="{{ old('seats_requested', $flow['seats_requested'] ?? 1) }}"
                                       class="h-9 w-16 rounded-lg border border-slate-200 bg-white text-center text-sm font-semibold text-slate-800 focus:border-[#24215f] focus:outline-none">
                                <button type="button" id="seats-inc"
                                        class="flex size-9 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-lg font-bold text-slate-600 hover:bg-[#e8edff] hover:text-[#24215f]">+</button>
                            </div>
                        </div>
                    </div>
                    <div id="group-table-notice" hidden class="mt-4 rounded-xl border border-amber-200 bg-amber-50/75 p-4 text-xs text-slate-700">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-bold text-[#24215f]">{{ __('ui.group_reservation', ['count' => $maxSingleCapacity]) }}</p>
                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-semibold text-amber-900">{{ __('ui.no_manual_table') }}</span>
                        </div>
                        <p class="mt-1.5 leading-relaxed text-slate-600">
                            Kapasitas satu meja tunggal terbesar saat ini adalah <strong>{{ $maxSingleCapacity }} kursi</strong>. Untuk rombongan lebih dari {{ $maxSingleCapacity }} orang, pemilihan nomor meja dinonaktifkan — Kasir akan menetapkan atau menggabungkan meja yang sesuai untuk rombongan Anda.
                        </p>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <label class="block text-xs font-medium text-slate-600">
                                Preferensi area (opsional)
                                <select name="preferred_area_id" id="preferred-area-select"
                                        class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 focus:border-[#24215f] focus:outline-none">
                                    <option value="">Bebas / Dipilihkan Kasir</option>
                                    @foreach ($areas as $area)
                                        <option value="{{ $area->areas_id }}" @selected((string) old('preferred_area_id', $flow['preferred_area_id'] ?? '') === (string) $area->areas_id)>
                                            {{ $area->name }}@if ($area->smokingLabel()) ({{ $area->smokingLabel() }})@endif
                                        </option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="block text-xs font-medium text-slate-600">
                                Permintaan / request meja (opsional)
                                <input name="table_request_note" id="table-request-note" maxlength="300"
                                       value="{{ old('table_request_note', $flow['table_request_note'] ?? '') }}"
                                       placeholder="Mis. gabung meja dekat jendela / area tenang"
                                       class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 focus:border-[#24215f] focus:outline-none">
                            </label>
                        </div>
                        <p id="group-availability-status" class="mt-3 rounded-lg border border-amber-200/80 bg-white px-3 py-2 text-xs font-medium text-slate-600" role="status" aria-live="polite">
                            Pilih tanggal dan waktu kedatangan untuk memeriksa ketersediaan kapasitas kursi rombongan.
                        </p>
                    </div>
                    {{-- Custom-layout whole-table mode: shown when event uses_custom_layout=1 and allows_seat_booking=0 --}}
                    <div id="custom-event-map-wrapper" hidden class="mt-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[10px] text-slate-500">
                            <span id="custom-event-subtitle">Pilih meja yang tersedia khusus untuk event ini.</span>
                            <div class="flex flex-wrap items-center gap-3">
                                <span>○ {{ __('ui.legend_available') }}</span>
                                <span>● {{ __('ui.legend_selected') }}</span>
                                <span>● {{ __('ui.legend_unavailable') }}</span>
                            </div>
                        </div>
                        <div class="mt-3 rounded-xl border border-slate-200 bg-[#f8f9fc] p-4 md:p-5">
                            <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-block h-2 w-8 rounded-full bg-[#24215f]"></span>
                                    <span class="text-xs font-semibold tracking-wide text-slate-600 uppercase">Tata Letak Meja · <span id="custom-event-title">Event</span></span>
                                </div>
                                <button type="button" id="custom-event-floorplan-btn" hidden
                                        data-open-floorplan data-floorplan-url="" data-floorplan-title="Denah Event"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#e8edff] px-3 py-1.5 text-xs font-semibold text-[#24215f] transition hover:bg-[#dce3ff]">
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
                                    Lihat Denah Event
                                </button>
                            </div>
                            <div id="custom-event-floorplan-preview" hidden>
                                <img id="custom-event-floorplan-img" src="" alt="Denah Event" class="hidden">
                            </div>
                            <div id="custom-event-tables-grid" class="max-h-[380px] space-y-2.5 overflow-y-auto pr-1"></div>
                        </div>
                    </div>
                    <div id="seat-map-wrapper">
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap gap-2" role="tablist" aria-label="{{ __('ui.area') }}">
                            @foreach ($areas as $area)
                                @php
                                    $tabAccent = match ($area->smoking_type) {
                                        \App\Models\Area::SMOKING_FREE => 'border-emerald-300 data-[active=true]:border-emerald-600 data-[active=true]:bg-emerald-600 data-[active=true]:text-white',
                                        \App\Models\Area::SMOKING_AREA => 'border-red-300 data-[active=true]:border-red-600 data-[active=true]:bg-red-600 data-[active=true]:text-white',
                                        default => 'border-slate-200 data-[active=true]:border-[#24215f] data-[active=true]:bg-[#24215f] data-[active=true]:text-white',
                                    };
                                @endphp
                                <button type="button" role="tab" aria-selected="{{ $loop->first ? 'true' : 'false' }}" data-area-tab="{{ $area->areas_id }}" data-active="{{ $loop->first ? 'true' : 'false' }}"
                                        class="inline-flex min-h-8 min-w-16 items-center gap-1.5 rounded-lg border px-3 py-1 text-xs font-medium text-slate-700 transition {{ $tabAccent }}">
                                    @if ($area->isFreeSmoking())
                                        <span class="size-2 shrink-0 rounded-full bg-emerald-500 [[data-active=true]>&]:bg-white" aria-hidden="true"></span>
                                    @elseif ($area->isSmokingArea())
                                        <span class="size-2 shrink-0 rounded-full bg-red-500 [[data-active=true]>&]:bg-white" aria-hidden="true"></span>
                                    @endif
                                    <span>{{ $area->name }}</span>
                                    @if ($area->smokingLabel())
                                        <span class="rounded px-1.5 py-0.5 text-[10px] font-semibold {{ $area->isFreeSmoking() ? 'bg-emerald-50 text-emerald-700 [[data-active=true]>&]:bg-white/20 [[data-active=true]>&]:text-white' : 'bg-red-50 text-red-700 [[data-active=true]>&]:bg-white/20 [[data-active=true]>&]:text-white' }}">
                                            {{ $area->smokingLabel() }}
                                        </span>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-[10px] text-slate-500">
                            <span>○ {{ __('ui.legend_available') }}</span>
                            <span>● {{ __('ui.legend_selected') }}</span>
                            <span>● {{ __('ui.legend_unavailable') }}</span>
                            <span class="inline-flex items-center gap-1 font-medium text-emerald-700"><span class="size-2 rounded-full bg-emerald-500"></span> Free Smoking</span>
                            <span class="inline-flex items-center gap-1 font-medium text-red-700"><span class="size-2 rounded-full bg-red-500"></span> Smoking Area</span>
                        </div>
                    </div>
                    <p id="availability-status" class="mt-3 text-xs text-slate-500" role="status" aria-live="polite">Pilih tanggal, waktu, dan jumlah tamu untuk melihat meja yang tersedia.</p>
                    @foreach ($areas as $area)
                        @php
                            $areaTables = ($tablesByArea[$area->areas_id] ?? collect())->sortBy('table_code', SORT_NATURAL | SORT_FLAG_CASE);
                            $groupedRows = $areaTables->groupBy(fn ($t) => \App\Models\Table::rowGroupLabel((string) $t->table_code));
                            $mapBoxClass = match ($area->smoking_type) {
                                \App\Models\Area::SMOKING_FREE => 'border-emerald-200 bg-emerald-50/25',
                                \App\Models\Area::SMOKING_AREA => 'border-red-200 bg-red-50/25',
                                default => 'border-slate-200 bg-[#f8f9fc]',
                            };
                            $mapBarClass = match ($area->smoking_type) {
                                \App\Models\Area::SMOKING_FREE => 'bg-emerald-500',
                                \App\Models\Area::SMOKING_AREA => 'bg-red-500',
                                default => 'bg-[#24215f]',
                            };
                        @endphp
                        <div data-area-panel="{{ $area->areas_id }}" @if (! $loop->first) hidden @endif>
                            <div data-view-map class="mt-3 rounded-xl border p-4 md:p-5 {{ $mapBoxClass }}">
                                <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-block h-2 w-8 rounded-full {{ $mapBarClass }}"></span>
                                        <span class="text-xs font-semibold tracking-wide text-slate-600 uppercase">Tata Letak Kursi · {{ $area->name }}</span>
                                        @include('partials.area-smoking-badge', ['area' => $area])
                                    </div>
                                    @if ($area->floor_plan_url)
                                        <button type="button"
                                                data-open-floorplan
                                                data-floorplan-url="{{ $area->floor_plan_url }}"
                                                data-floorplan-title="Denah {{ $area->name }} · {{ $outlet->name }}"
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-[#e8edff] px-3 py-1.5 text-xs font-semibold text-[#24215f] transition hover:bg-[#dce3ff]">
                                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
                                            Lihat Denah {{ $area->name }}
                                        </button>
                                    @else
                                        <span class="text-[11px] text-slate-400">{{ __('ui.no_floor_plan') }}</span>
                                    @endif
                                </div>

                                @if ($areaTables->isEmpty())
                                    <p class="py-10 text-center text-xs text-slate-400">{{ __('ui.no_tables_in_area') }}</p>
                                @else
                                    <div class="max-h-[380px] space-y-2.5 overflow-y-auto pr-1">
                                        @foreach ($groupedRows as $rowLabel => $rowTables)
                                            <div class="flex items-start gap-2.5">
                                                <span class="mt-1 grid size-7 shrink-0 place-items-center rounded-md bg-slate-200/80 text-xs font-bold text-slate-700">{{ $rowLabel }}</span>
                                                <div class="grid flex-1 grid-cols-4 gap-2 sm:grid-cols-6 md:grid-cols-7">
                                                    @foreach ($rowTables as $table)
                                                        <button type="button"
                                                                data-table-btn
                                                                data-id="{{ $table->tables_id }}"
                                                                data-code="{{ $table->table_code }}"
                                                                data-area="{{ $area->name }}"
                                                                data-capacity="{{ $table->capacity }}"
                                                                data-available="{{ $table->available_for_slot ? 'true' : 'false' }}"
                                                                data-selected="false"
                                                                @disabled(! $table->available_for_slot)
                                                                aria-label="{{ __('ui.table_word') }} {{ $table->table_code }} ({{ $table->capacity }} {{ __('ui.guests') }})"
                                                                class="group relative flex h-11 flex-col items-center justify-center rounded-lg border border-[#24215f] bg-white px-2 text-[#24215f] shadow-2xs transition hover:bg-[#e8edff] data-[selected=true]:border-[#24215f] data-[selected=true]:bg-[#24215f] data-[selected=true]:text-white disabled:cursor-not-allowed disabled:border-slate-300 disabled:bg-slate-200 disabled:text-slate-400">
                                                            <span class="text-xs font-bold leading-none">{{ $table->table_code }}</span>
                                                            <span class="mt-0.5 text-[10px] opacity-80">{{ $table->capacity }} org</span>
                                                        </button>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            <ul data-view-list hidden class="mt-3 grid max-h-[380px] gap-2 overflow-y-auto pr-1 sm:grid-cols-3">@forelse ($areaTables as $table)<li><button type="button" data-table-btn data-id="{{ $table->tables_id }}" data-code="{{ $table->table_code }}" data-area="{{ $area->name }}" data-capacity="{{ $table->capacity }}" data-available="{{ $table->available_for_slot ? 'true' : 'false' }}" data-selected="false" @disabled(! $table->available_for_slot) class="flex min-h-10 w-full items-center justify-between rounded-lg border border-slate-200 px-3 text-xs data-[selected=true]:border-[#24215f] data-[selected=true]:bg-[#24215f] data-[selected=true]:text-white disabled:bg-slate-100 disabled:text-slate-400"><span>{{ __('ui.table_word') }} {{ $table->table_code }}</span><span>{{ $table->capacity }} {{ __('ui.guests') }}</span></button></li>@empty<li class="text-xs text-slate-400">{{ __('ui.no_tables_in_area') }}</li>@endforelse</ul>
                        </div>
                    @endforeach
                    </div>
                    <input type="hidden" name="tables_id" id="selected-table-id">
                    <input type="hidden" name="seat_allocations" id="seat-allocations-input">
                </section>
            </div>

            <aside class="rounded-xl bg-white p-4 ring-1 ring-slate-200 lg:sticky lg:top-24 md:p-5">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3"><h2 class="text-base font-bold text-[#252942]">{{ __('ui.reservation_summary') }}</h2><span class="rounded-full bg-indigo-50 px-3 py-1 text-[10px] font-semibold text-[#24215f]">{{ __('ui.draft') }}</span></div>
                <dl class="mt-3 space-y-2.5 text-xs">
                    <div><dt class="text-slate-400">{{ __('ui.reservation_date') }}</dt><dd id="summary-date" class="mt-0.5 font-medium text-slate-700">{{ __('ui.not_selected') }}</dd></div>
                    <div><dt class="text-slate-400">{{ __('ui.start_time') }}</dt><dd id="summary-time" class="mt-0.5 font-medium text-slate-700">{{ __('ui.not_selected') }}</dd></div>
                    <div><dt class="text-slate-400">{{ __('ui.guest_count') }}</dt><dd id="summary-guests" class="mt-0.5 font-medium text-slate-700">{{ __('ui.not_selected') }}</dd></div>
                    <div><dt class="text-slate-400">{{ __('ui.event') }}</dt><dd id="summary-event" class="mt-0.5 font-medium text-slate-700">{{ __('ui.not_selected') }}</dd></div>
                    <div><dt class="text-slate-400">{{ __('ui.area') }} & {{ __('ui.table_category') }}</dt><dd id="summary-area" class="mt-0.5 font-medium text-slate-700">{{ __('ui.not_selected') }}</dd></div>
                    <div class="border-t border-slate-100 pt-2"><dt class="text-slate-400">{{ __('ui.your_selection') }}</dt><dd id="table-summary" class="mt-0.5 font-semibold text-slate-800">{{ __('ui.none_selected') }}</dd></div>
                </dl>
                <button id="hold-submit" type="submit" disabled class="mt-4 min-h-10 w-full rounded-lg bg-[#24215f] px-4 text-xs font-semibold text-white transition hover:bg-[#181644] disabled:cursor-not-allowed disabled:bg-slate-300">{{ __('ui.continue_to_menu') }}</button>
                <p class="mt-2 text-center text-[10px] leading-4 text-slate-400">{{ __('ui.summary_updates_after_choice') }}</p>
            </aside>
        </form>
</div>

{{-- Modal Denah Restoran untuk Pelanggan --}}
<div id="customer-floorplan-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/75 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="customer-floorplan-title">
    <div class="flex max-h-[88vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
            <h3 id="customer-floorplan-title" class="text-sm font-bold text-[#24215f]">Denah Restoran</h3>
            <button type="button" id="customer-floorplan-close" class="grid size-8 place-items-center rounded-lg bg-slate-100 text-sm font-semibold text-slate-600 hover:bg-red-50 hover:text-red-600" aria-label="Tutup denah">✕</button>
        </div>
        <div class="overflow-auto bg-slate-100 p-4">
            <img id="customer-floorplan-img" src="" alt="Denah Restoran" class="mx-auto max-h-[72vh] w-auto rounded-lg shadow-sm">
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const root = document.getElementById('table-picker');
    const maxSingleCapacity = {{ $maxSingleCapacity }};
    const maxGuests = {{ $maxGuests }};
    let requiresTable = true;
    let requiresMenu = true;
    let isGroupMode = false;
    let groupAvailable = false;

    const form = document.getElementById('reservation-form');
    const adultsInput = form?.elements?.adult_count;
    const childrenInput = form?.elements?.children_count;
    const dateInput = form?.elements?.reservation_date;
    const timeInput = form?.elements?.start_time;
    const hiddenTableId = document.getElementById('selected-table-id');
    const submitBtn = document.getElementById('hold-submit');
    const summaryTable = document.getElementById('table-summary');
    const summaryEvent = document.getElementById('summary-event');
    const summaryArea = document.getElementById('summary-area');
    const eventSelect = document.getElementById('event-select');
    const seatWrapper = document.getElementById('seat-map-wrapper');
    const customEventWrapper = document.getElementById('custom-event-map-wrapper');
    const customEventGrid = document.getElementById('custom-event-tables-grid');
    const customEventTitle = document.getElementById('custom-event-title');
    const seatTablesGrid = document.getElementById('seat-tables-grid');
    const seatEventTitle = document.getElementById('seat-event-title');
    const seatAllocationsInput = document.getElementById('seat-allocations-input');
    const seatAllocations = new Map();
    let activeSeatTableId = '';
    const customEventFloorplanBtn = document.getElementById('custom-event-floorplan-btn');
    const customEventFloorplanPreview = document.getElementById('custom-event-floorplan-preview');
    const customEventFloorplanImg = document.getElementById('custom-event-floorplan-img');
    const seatCustomFloorplanBtn = document.getElementById('seat-custom-floorplan-btn');
    const seatCustomFloorplanPreview = document.getElementById('seat-custom-floorplan-preview');
    const seatCustomFloorplanImg = document.getElementById('seat-custom-floorplan-img');
    const noTableNotice = document.getElementById('no-table-event-notice');
    const noTableDesc = document.getElementById('no-table-event-desc');
    const seatBookingNotice = document.getElementById('seat-booking-notice');
    const seatTableSelect = document.getElementById('seat-table-select');
    const regularSeatOptionsHtml = seatTableSelect ? seatTableSelect.innerHTML : '';
    let lastSeatLayoutKey = '';
    let lastCustomEventId = '';
    const seatsRequestedInput = document.getElementById('seats-requested');
    const seatsRemainingLabel = document.getElementById('seats-remaining-label');
    const groupNotice = document.getElementById('group-table-notice');
    const groupStatus = document.getElementById('group-availability-status');
    const preferredAreaSelect = document.getElementById('preferred-area-select');
    const toggleViewBtn = document.getElementById('toggle-view');
    const capacityFilterWrap = document.getElementById('capacity-filter-wrap');
    const copy = @json($pickerCopy);
    const defaultSubmitText = @json(__('ui.continue_to_menu'));

    const getGuestCount = () => Number(adultsInput?.value || 0) + Number(childrenInput?.value || 0);

    function parseCustomTables(opt) {
        if (!opt || !opt.dataset.customTables) return [];
        try {
            return JSON.parse(opt.dataset.customTables) || [];
        } catch {
            return [];
        }
    }

    function applyFloorplanElements(btn, preview, img, url, title) {
        if (url) {
            if (btn) {
                btn.hidden = false;
                btn.dataset.floorplanUrl = url;
                btn.dataset.floorplanTitle = `Denah ${title || 'Event'}`;
            }
            if (preview && img) {
                img.src = url;
                preview.hidden = false;
            }
        } else {
            if (btn) btn.hidden = true;
            if (preview) preview.hidden = true;
        }
    }

    function renderGroupedTableGrid(container, items, { isSeatMode = false, areaTitle = '', selectedId = '', onSelect } = {}) {
        if (!container) return;
        const sorted = [...items].sort((a, b) => String(a.code).localeCompare(String(b.code), undefined, { numeric: true, sensitivity: 'base' }));
        const groups = new Map();
        sorted.forEach(item => {
            const raw = String(item.code || '');
            const mPre = raw.match(/^([A-Za-z]+)/);
            const mSuf = !mPre ? raw.match(/\d[-_ ]?([A-Za-z]+)$/) : null;
            const rowLabel = mPre ? mPre[1].toUpperCase() : (mSuf ? mSuf[1].toUpperCase() : 'Meja');
            if (!groups.has(rowLabel)) groups.set(rowLabel, []);
            groups.get(rowLabel).push(item);
        });

        groups.forEach((rowItems, rowLabel) => {
            const rowWrap = document.createElement('div');
            rowWrap.className = 'flex items-start gap-2.5';

            const badge = document.createElement('span');
            badge.className = 'mt-1 grid size-7 shrink-0 place-items-center rounded-md bg-slate-200/80 text-xs font-bold text-slate-700';
            badge.textContent = rowLabel;
            rowWrap.appendChild(badge);

            const grid = document.createElement('div');
            grid.className = isSeatMode
                ? 'grid flex-1 grid-cols-4 gap-2 sm:grid-cols-6 md:grid-cols-8'
                : 'grid flex-1 grid-cols-4 gap-2 sm:grid-cols-6 md:grid-cols-7';

            rowItems.forEach(t => {
                const btn = document.createElement('button');
                btn.type = 'button';
                if (isSeatMode) {
                    btn.dataset.seatGridBtn = '';
                } else {
                    btn.dataset.tableBtn = '';
                    btn.dataset.customTableBtn = '';
                }
                btn.dataset.id = String(t.id);
                btn.dataset.code = t.code;
                btn.dataset.area = areaTitle || 'Event';
                btn.dataset.capacity = String(t.capacity);
                const isSelected = selectedId && String(t.id) === String(selectedId);
                btn.dataset.selected = String(isSelected);
                const enabled = isSeatMode ? (Number(t.remaining ?? t.capacity) > 0) : (t.available !== false);
                btn.dataset.available = String(enabled);
                btn.disabled = !enabled;
                btn.className = 'group relative flex h-11 flex-col items-center justify-center rounded-lg border border-[#24215f] bg-white px-2 text-[#24215f] shadow-2xs transition hover:bg-[#e8edff] data-[selected=true]:border-[#24215f] data-[selected=true]:bg-[#24215f] data-[selected=true]:text-white disabled:cursor-not-allowed disabled:border-slate-300 disabled:bg-slate-200 disabled:text-slate-400';

                const subText = isSeatMode
                    ? `${t.remaining ?? t.capacity}/${t.capacity} krs`
                    : `${t.capacity} org`;
                btn.innerHTML = `<span class="text-xs font-bold leading-none">${t.code}</span><span class="mt-0.5 text-[10px] opacity-80">${subText}</span>`;
                btn.addEventListener('click', () => {
                    if (btn.disabled) return;
                    onSelect?.(t, btn);
                });
                grid.appendChild(btn);
            });

            rowWrap.appendChild(grid);
            container.appendChild(rowWrap);
        });
    }

    function getSeatTotalSelected() {
        let sum = 0;
        seatAllocations.forEach(v => { sum += v.seats; });
        return sum;
    }

    function trimSeatAllocationsToGuestCount() {
        const target = Math.max(1, getGuestCount());
        let total = getSeatTotalSelected();
        if (total <= target) return;
        const keys = Array.from(seatAllocations.keys()).reverse();
        for (const k of keys) {
            if (total <= target) break;
            const entry = seatAllocations.get(k);
            const excess = total - target;
            if (entry.seats <= excess) {
                total -= entry.seats;
                seatAllocations.delete(k);
            } else {
                entry.seats -= excess;
                total -= excess;
            }
        }
        if (activeSeatTableId && !seatAllocations.has(activeSeatTableId)) {
            activeSeatTableId = Array.from(seatAllocations.keys()).pop() || '';
        }
    }

    function handleSeatCardClick(t) {
        const id = String(t.id);
        const guestTarget = Math.max(1, getGuestCount());
        const remaining = Number(t.remaining ?? t.capacity ?? 0);
        if (remaining <= 0) return;

        if (seatAllocations.has(id)) {
            seatAllocations.delete(id);
            if (activeSeatTableId === id) {
                activeSeatTableId = Array.from(seatAllocations.keys()).pop() || '';
            }
            syncSeatBookingUI();
            return;
        }

        const currentTotal = getSeatTotalSelected();
        let needed = guestTarget - currentTotal;

        if (needed <= 0) {
            if (guestTarget === 1 || seatAllocations.size === 1) {
                seatAllocations.clear();
                needed = guestTarget;
            } else {
                if (seatsRemainingLabel) {
                    seatsRemainingLabel.textContent = `Sudah memilih ${guestTarget} dari ${guestTarget} kursi. Klik kursi terpilih jika ingin mengganti.`;
                }
                return;
            }
        }

        const allocate = Math.min(remaining, needed);
        seatAllocations.set(id, {
            id,
            code: t.code,
            capacity: Number(t.capacity),
            remaining,
            seats: allocate,
        });
        activeSeatTableId = id;
        seatTableSelect.value = id;
        syncSeatBookingUI();
    }

    function renderSeatBookingGrid() {
        if (!seatTablesGrid || !seatTableSelect) return;
        seatTablesGrid.innerHTML = '';
        const optgroups = Array.from(seatTableSelect.querySelectorAll('optgroup'));

        if (optgroups.length > 0) {
            let total = 0;
            optgroups.forEach(group => {
                const items = Array.from(group.querySelectorAll('option[value]'))
                    .filter(o => o.value)
                    .map(o => ({
                        id: o.value,
                        code: o.dataset.code || o.textContent.split('—')[0].trim(),
                        capacity: parseInt(o.dataset.capacity || '0', 10),
                        remaining: parseInt(o.dataset.remaining || '0', 10),
                    }));
                if (items.length === 0) return;
                total += items.length;

                const section = document.createElement('div');
                section.className = 'space-y-2';
                const heading = document.createElement('p');
                heading.className = 'text-[11px] font-semibold tracking-wide text-slate-500 uppercase';
                heading.textContent = group.label;
                section.appendChild(heading);

                renderGroupedTableGrid(section, items, {
                    isSeatMode: true,
                    areaTitle: group.label,
                    selectedId: '',
                    onSelect: handleSeatCardClick,
                });
                seatTablesGrid.appendChild(section);
            });
            if (total === 0) {
                seatTablesGrid.innerHTML = '<p class="py-8 text-center text-xs text-slate-400">Belum ada meja/kursi yang tersedia untuk event ini.</p>';
            }
            syncSeatBookingGridHighlights();
            return;
        }

        const flatItems = Array.from(seatTableSelect.querySelectorAll('option[value]'))
            .filter(o => o.value)
            .map(o => ({
                id: o.value,
                code: o.dataset.code || o.textContent.split('—')[0].trim(),
                capacity: parseInt(o.dataset.capacity || '0', 10),
                remaining: parseInt(o.dataset.remaining || '0', 10),
            }));

        if (flatItems.length === 0) {
            seatTablesGrid.innerHTML = '<p class="py-8 text-center text-xs text-slate-400">Belum ada kursi/meja yang ditambahkan untuk event ini.</p>';
            return;
        }

        renderGroupedTableGrid(seatTablesGrid, flatItems, {
            isSeatMode: true,
            areaTitle: seatEventTitle?.textContent || 'Event',
            selectedId: '',
            onSelect: handleSeatCardClick,
        });
        syncSeatBookingGridHighlights();
    }

    function syncSeatBookingGridHighlights() {
        seatTablesGrid?.querySelectorAll('[data-seat-grid-btn]').forEach(b => {
            b.dataset.selected = String(seatAllocations.has(String(b.dataset.id)));
        });
    }

    function populateSeatTablesForEvent(opt, usesCustomLayout) {
        if (!seatTableSelect) return;
        const key = usesCustomLayout ? `custom:${opt?.value || ''}` : 'regular';
        if (key === lastSeatLayoutKey) {
            renderSeatBookingGrid();
            return;
        }
        lastSeatLayoutKey = key;

        if (!usesCustomLayout) {
            seatTableSelect.innerHTML = regularSeatOptionsHtml;
            renderSeatBookingGrid();
            return;
        }

        const customTables = parseCustomTables(opt);
        const prevVal = seatTableSelect.value;
        seatTableSelect.innerHTML = '<option value="">— pilih meja event —</option>';
        if (customTables.length === 0) {
            const emptyOpt = document.createElement('option');
            emptyOpt.value = '';
            emptyOpt.disabled = true;
            emptyOpt.textContent = 'Belum ada meja custom untuk event ini';
            seatTableSelect.appendChild(emptyOpt);
            renderSeatBookingGrid();
            return;
        }
        customTables.forEach(t => {
            const o = document.createElement('option');
            o.value = String(t.id);
            o.dataset.code = t.code;
            o.dataset.remaining = String(t.capacity);
            o.dataset.capacity = String(t.capacity);
            o.textContent = `${t.code} — sisa ${t.capacity} dari ${t.capacity} kursi`;
            if (String(t.id) === prevVal) o.selected = true;
            seatTableSelect.appendChild(o);
        });
        renderSeatBookingGrid();
    }

    function renderCustomEventGrid(opt, title) {
        if (!customEventGrid) return;
        const evId = opt?.value || '';
        if (evId === lastCustomEventId) return;
        lastCustomEventId = evId;
        const customTables = parseCustomTables(opt);
        customEventGrid.innerHTML = '';

        if (customTables.length === 0) {
            customEventGrid.innerHTML = '<p class="py-10 text-center text-xs text-slate-400">Belum ada meja custom yang ditambahkan untuk event ini.</p>';
            return;
        }

        renderGroupedTableGrid(customEventGrid, customTables, {
            isSeatMode: false,
            areaTitle: title || 'Event Custom',
            selectedId: hiddenTableId?.value || '',
            onSelect: (t, btn) => {
                if (btn.disabled || isGroupMode) return;
                root.querySelectorAll('[data-table-btn]').forEach(item => item.dataset.selected = String(item.dataset.id === btn.dataset.id));
                if (hiddenTableId) hiddenTableId.value = btn.dataset.id;
                if (submitBtn) submitBtn.disabled = false;
                if (summaryTable) summaryTable.textContent = `${copy.table} ${btn.dataset.code}`;
                if (summaryArea) summaryArea.textContent = `${btn.dataset.area} · ${copy.capacity}: ${btn.dataset.capacity}`;
            },
        });
    }

    function syncTableModeUI() {
        if (!root) return;
        const opt = eventSelect?.selectedOptions?.[0];
        requiresTable = !opt || opt.dataset.requiresTable !== '0';
        requiresMenu = !opt || opt.dataset.requiresMenu !== '0';
        const allowsSeatBooking = opt?.dataset.allowsSeatBooking === '1';
        const usesCustomLayout = opt?.dataset.usesCustomLayout === '1';
        const customFloorplanUrl = opt?.dataset.customFloorplanUrl || '';
        const title = opt?.dataset.title || '';
        const price = Number(opt?.dataset.pricePerPax || 0);
        const count = getGuestCount();
        isGroupMode = requiresTable && !allowsSeatBooking && !usesCustomLayout && count > maxSingleCapacity;

        if (summaryEvent) {
            summaryEvent.textContent = title
                ? (price > 0 ? `${title} (Rp${price.toLocaleString('id-ID')}/pax)` : title)
                : copy.notSelected;
        }

        if (submitBtn) {
            submitBtn.textContent = requiresMenu ? defaultSubmitText : 'Lanjut ke Konfirmasi';
        }

        if (!requiresTable) {
            if (seatWrapper) seatWrapper.hidden = true;
            if (customEventWrapper) customEventWrapper.hidden = true;
            if (noTableNotice) noTableNotice.hidden = false;
            if (seatBookingNotice) seatBookingNotice.hidden = true;
            if (groupNotice) groupNotice.hidden = true;
            if (toggleViewBtn) toggleViewBtn.hidden = true;
            if (capacityFilterWrap) capacityFilterWrap.classList.add('hidden');
            if (hiddenTableId) hiddenTableId.value = '';
            root.querySelectorAll('[data-table-btn]').forEach(item => item.dataset.selected = 'false');
            if (summaryTable) summaryTable.textContent = 'Tanpa pilih kursi (Mengikuti Event)';
            if (summaryArea) summaryArea.textContent = title || copy.notSelected;
            if (noTableDesc) {
                noTableDesc.textContent = requiresMenu
                    ? 'Anda dapat langsung melanjutkan ke pemilihan menu tanpa memilih kursi.'
                    : 'Event ini juga tidak memerlukan pemilihan menu. Klik tombol di kanan untuk langsung ke konfirmasi.';
            }
            if (submitBtn) submitBtn.disabled = false;
            return;
        }

        if (allowsSeatBooking) {
            if (seatWrapper) seatWrapper.hidden = true;
            if (customEventWrapper) customEventWrapper.hidden = true;
            if (noTableNotice) noTableNotice.hidden = true;
            if (seatBookingNotice) seatBookingNotice.hidden = false;
            if (groupNotice) groupNotice.hidden = true;
            if (toggleViewBtn) toggleViewBtn.hidden = true;
            if (capacityFilterWrap) capacityFilterWrap.classList.add('hidden');
            if (hiddenTableId) hiddenTableId.value = '';
            root.querySelectorAll('[data-table-btn]').forEach(item => item.dataset.selected = 'false');
            if (summaryArea) summaryArea.textContent = title || copy.notSelected;
            if (seatEventTitle) seatEventTitle.textContent = title || 'Event';
            populateSeatTablesForEvent(opt, usesCustomLayout);
            applyFloorplanElements(seatCustomFloorplanBtn, seatCustomFloorplanPreview, seatCustomFloorplanImg, usesCustomLayout ? customFloorplanUrl : '', title);
            syncSeatBookingUI();
            return;
        }

        if (seatBookingNotice) seatBookingNotice.hidden = true;

        if (usesCustomLayout) {
            if (seatWrapper) seatWrapper.hidden = true;
            if (customEventWrapper) customEventWrapper.hidden = false;
            if (noTableNotice) noTableNotice.hidden = true;
            if (groupNotice) groupNotice.hidden = true;
            if (toggleViewBtn) toggleViewBtn.hidden = true;
            if (capacityFilterWrap) capacityFilterWrap.classList.add('hidden');
            if (customEventTitle) customEventTitle.textContent = title || 'Event';
            renderCustomEventGrid(opt, title);
            applyFloorplanElements(customEventFloorplanBtn, customEventFloorplanPreview, customEventFloorplanImg, customFloorplanUrl, title);
            if (!hiddenTableId?.value) {
                if (summaryTable) summaryTable.textContent = copy.none;
                if (summaryArea) summaryArea.textContent = title || copy.notSelected;
                if (submitBtn) submitBtn.disabled = true;
            }
            return;
        }

        if (customEventWrapper) customEventWrapper.hidden = true;

        if (isGroupMode) {
            if (seatWrapper) seatWrapper.hidden = true;
            if (noTableNotice) noTableNotice.hidden = true;
            if (groupNotice) groupNotice.hidden = false;
            if (toggleViewBtn) toggleViewBtn.hidden = true;
            if (capacityFilterWrap) capacityFilterWrap.classList.add('hidden');
            if (hiddenTableId) hiddenTableId.value = '';
            root.querySelectorAll('[data-table-btn]').forEach(item => item.dataset.selected = 'false');
            const prefLabel = preferredAreaSelect?.selectedOptions?.[0]?.textContent?.trim() || @json(__('ui.cashier_arranged_group'));
            if (summaryTable) summaryTable.textContent = @json(__('ui.cashier_arranged_group'));
            if (summaryArea) summaryArea.textContent = prefLabel;
            if (submitBtn) submitBtn.disabled = !groupAvailable;
            return;
        }

        if (seatWrapper) seatWrapper.hidden = false;
        if (noTableNotice) noTableNotice.hidden = true;
        if (groupNotice) groupNotice.hidden = true;
        if (toggleViewBtn) toggleViewBtn.hidden = false;
        if (capacityFilterWrap) capacityFilterWrap.classList.remove('hidden');
        if (!hiddenTableId?.value) {
            if (summaryTable) summaryTable.textContent = copy.none;
            if (submitBtn) submitBtn.disabled = true;
        }
    }

    function syncSeatBookingUI() {
        trimSeatAllocationsToGuestCount();
        const guestTarget = Math.max(1, getGuestCount());
        const totalSelected = getSeatTotalSelected();
        const entries = Array.from(seatAllocations.values());
        const firstId = entries[0]?.id || '';

        if (hiddenTableId) hiddenTableId.value = firstId;
        if (seatAllocationsInput) {
            seatAllocationsInput.value = entries.length > 0
                ? JSON.stringify(entries.map(e => ({ tables_id: Number(e.id), seats: e.seats })))
                : '';
        }
        if (seatsRequestedInput) {
            seatsRequestedInput.max = guestTarget;
            seatsRequestedInput.value = totalSelected > 0 ? totalSelected : 0;
        }
        if (seatsRemainingLabel) {
            if (entries.length === 0) {
                seatsRemainingLabel.textContent = `Pilih ${guestTarget} kursi pada denah di atas.`;
            } else if (totalSelected < guestTarget) {
                const kurang = guestTarget - totalSelected;
                const list = entries.map(e => e.seats > 1 ? `${e.code} (${e.seats})` : e.code).join(', ');
                seatsRemainingLabel.textContent = `Terpilih ${totalSelected} dari ${guestTarget} kursi (${list}) — pilih ${kurang} kursi lagi.`;
            } else {
                const list = entries.map(e => e.seats > 1 ? `${e.code} (${e.seats})` : e.code).join(', ');
                seatsRemainingLabel.textContent = `✓ ${totalSelected} dari ${guestTarget} kursi terpilih: ${list}`;
            }
        }
        if (summaryTable) {
            if (entries.length > 0) {
                const list = entries.map(e => e.seats > 1 ? `${e.code} (${e.seats})` : e.code).join(', ');
                summaryTable.textContent = `${list} · ${totalSelected} kursi`;
            } else {
                summaryTable.textContent = copy.none;
            }
        }
        if (submitBtn) submitBtn.disabled = totalSelected !== guestTarget;
        syncSeatBookingGridHighlights();
    }

    if (root) {
        const tabs = root.querySelectorAll('[data-area-tab]');
        const panels = root.querySelectorAll('[data-area-panel]');
        let currentArea = tabs[0]?.textContent.trim() || '';
        let listMode = false;
        const areaLabels = new Map(Array.from(tabs, tab => [tab.dataset.areaTab, tab.textContent.trim()]));

        let scheduleAvailability = () => syncTableModeUI();
        eventSelect?.addEventListener('change', () => {
            if (hiddenTableId) hiddenTableId.value = '';
            if (seatAllocationsInput) seatAllocationsInput.value = '';
            seatAllocations.clear();
            activeSeatTableId = '';
            scheduleAvailability();
        });
        preferredAreaSelect?.addEventListener('change', syncTableModeUI);

        // Seat-booking stepper (adjusts seats on active shared table)
        seatTableSelect?.addEventListener('change', syncSeatBookingUI);
        const adjustActiveSeatCount = (delta) => {
            const entry = seatAllocations.get(activeSeatTableId) || Array.from(seatAllocations.values()).pop();
            if (!entry) return;
            const guestTarget = Math.max(1, getGuestCount());
            const otherSeats = getSeatTotalSelected() - entry.seats;
            const maxAllowed = Math.min(entry.remaining, Math.max(1, guestTarget - otherSeats));
            const next = entry.seats + delta;
            if (next < 1) {
                seatAllocations.delete(entry.id);
                activeSeatTableId = Array.from(seatAllocations.keys()).pop() || '';
            } else {
                entry.seats = Math.min(maxAllowed, next);
            }
            syncSeatBookingUI();
        };
        seatsRequestedInput?.addEventListener('input', syncSeatBookingUI);
        document.getElementById('seats-dec')?.addEventListener('click', () => adjustActiveSeatCount(-1));
        document.getElementById('seats-inc')?.addEventListener('click', () => adjustActiveSeatCount(1));

        syncTableModeUI();

        function selectTable(button) {
            if (button.disabled || isGroupMode) return;
            root.querySelectorAll('[data-table-btn]').forEach(item => item.dataset.selected = String(item.dataset.id === button.dataset.id));
            hiddenTableId.value = button.dataset.id;
            submitBtn.disabled = false;
            summaryTable.textContent = `${copy.table} ${button.dataset.code}`;
            summaryArea.textContent = `${button.dataset.area} · ${copy.capacity}: ${button.dataset.capacity}`;
        }

        tabs.forEach(tab => tab.addEventListener('click', () => {
            currentArea = areaLabels.get(tab.dataset.areaTab);
            hiddenTableId.value = '';
            submitBtn.disabled = requiresTable && !isGroupMode;
            summaryTable.textContent = requiresTable ? (isGroupMode ? @json(__('ui.cashier_arranged_group')) : copy.none) : @json(__('ui.no_seat_for_event'));
            tabs.forEach(item => { const active = item === tab; item.dataset.active = String(active); item.setAttribute('aria-selected', String(active)); });
            panels.forEach(panel => panel.hidden = panel.dataset.areaPanel !== tab.dataset.areaTab);
            summaryArea.textContent = currentArea;
            root.querySelectorAll('[data-table-btn]').forEach(item => item.dataset.selected = 'false');
        }));
        root.querySelectorAll('[data-table-btn]').forEach(button => button.addEventListener('click', () => selectTable(button)));
        document.getElementById('toggle-view')?.addEventListener('click', event => {
            listMode = !listMode;
            root.querySelectorAll('[data-view-map]').forEach(map => map.hidden = listMode);
            root.querySelectorAll('[data-view-list]').forEach(list => list.hidden = !listMode);
            event.currentTarget.textContent = listMode ? @json(__('ui.view_map')) : @json(__('ui.view_list'));
        });
        const capacityFilter = document.getElementById('capacity-filter');
        capacityFilter?.addEventListener('change', () => root.querySelectorAll('[data-table-btn]').forEach(button => {
            const matches = !capacityFilter.value || button.dataset.capacity === capacityFilter.value;
            button.hidden = !matches;
        }));
    }

    if (form) {
        const placeholder = @json(__('ui.not_selected'));
        const availabilityStatus = document.getElementById('availability-status');
        let availabilityRequest = 0;
        let availabilityTimer;
        const updateSummary = () => {
            document.getElementById('summary-date').textContent = dateInput.value || placeholder;
            document.getElementById('summary-time').textContent = timeInput.value || placeholder;
            const count = getGuestCount();
            document.getElementById('summary-guests').textContent = count ? `${count} ${@json(__('ui.guests'))}` : placeholder;
        };
        form.querySelectorAll('input').forEach(input => input.addEventListener('input', updateSummary));
        updateSummary();

        const clearSelection = () => {
            groupAvailable = false;
            if (hiddenTableId) hiddenTableId.value = '';
            document.querySelectorAll('[data-table-btn]').forEach(button => button.dataset.selected = 'false');
            syncTableModeUI();
        };
        const updateAvailability = async () => {
            const count = getGuestCount();
            const buttons = Array.from(document.querySelectorAll('[data-table-btn]'));
            clearSelection();
            buttons.forEach(button => { button.disabled = true; button.dataset.available = 'false'; });

            if (!dateInput.value || !timeInput.value || count < 1 || count > maxGuests) {
                const msg = @json(__('ui.guest_count_capacity_prompt', ['count' => $maxGuests]));
                if (availabilityStatus) availabilityStatus.textContent = msg;
                if (groupStatus) {
                    groupStatus.className = 'mt-3 rounded-lg border border-amber-200/80 bg-white px-3 py-2 text-xs font-medium text-slate-600';
                    groupStatus.textContent = count > maxGuests
                        ? `Maksimal ${maxGuests} orang per satu reservasi rombongan.`
                        : @json(__('ui.choose_date_time_capacity'));
                }
                return;
            }

            const requestId = ++availabilityRequest;
            if (availabilityStatus) availabilityStatus.textContent = @json(__('ui.busy_checking_tables'));
            if (groupStatus && isGroupMode) {
                groupStatus.className = 'mt-3 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-500';
                groupStatus.textContent = @json(__('ui.busy_checking_group'));
            }

            const query = new URLSearchParams({ reservation_date: dateInput.value, start_time: timeInput.value, guest_count: String(count) });
            const eventId = eventSelect?.value || '';
            if (eventId) query.set('event_id', eventId);
            try {
                const response = await fetch(`${form.dataset.availabilityUrl}?${query}`, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('availability');
                const data = await response.json();
                if (requestId !== availabilityRequest) return;

                // Seat-booking mode: update remaining_seats on ALL seat options (including 0/full)
                if (data.allows_seat_booking || (data.seat_table_data && Object.keys(data.seat_table_data).length > 0)) {
                    const seatMap = data.seat_table_data || {};
                    seatTableSelect?.querySelectorAll('option[data-remaining]').forEach(opt => {
                        const tid = opt.value;
                        if (tid) {
                            const rem = seatMap[tid] !== undefined ? Number(seatMap[tid]) : 0;
                            const cap = parseInt(opt.dataset.capacity || '0', 10);
                            opt.dataset.remaining = String(rem);
                            opt.textContent = `${opt.textContent.split('—')[0].trim()} — sisa ${rem} dari ${cap} kursi`;
                            opt.disabled = rem <= 0;
                            if (seatAllocations.has(tid)) {
                                if (rem <= 0) {
                                    seatAllocations.delete(tid);
                                } else {
                                    const e = seatAllocations.get(tid);
                                    e.remaining = rem;
                                    if (e.seats > rem) e.seats = rem;
                                }
                            }
                        }
                    });
                    if (availabilityStatus) availabilityStatus.textContent = '';
                    renderSeatBookingGrid();
                    syncSeatBookingUI();
                    return;
                }

                if (data.is_group_mode) {
                    groupAvailable = Boolean(data.can_accommodate_group);
                    syncTableModeUI();
                    if (groupStatus) {
                        if (groupAvailable) {
                            groupStatus.className = 'mt-3 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800';
                            groupStatus.textContent = @json(__('ui.group_capacity_available')).replace(':available', data.available_group_seats).replace(':count', count);
                        } else {
                            groupStatus.className = 'mt-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700';
                            groupStatus.textContent = @json(__('ui.group_capacity_insufficient')).replace(':available', data.available_group_seats).replace(':count', count);
                        }
                    }
                    return;
                }

                const available = new Set(data.table_ids.map(String));
                document.querySelectorAll('[data-table-btn]').forEach(button => {
                    const enabled = available.has(button.dataset.id);
                    button.dataset.available = String(enabled);
                    button.disabled = !enabled;
                });
                if (availabilityStatus) {
                    availabilityStatus.textContent = available.size
                        ? `${available.size} meja tersedia untuk jadwal ini.`
                        : @json(__('ui.no_tables_available'));
                }
            } catch {
                if (requestId !== availabilityRequest) return;
                if (availabilityStatus) availabilityStatus.textContent = @json(__('ui.availability_error'));
                if (groupStatus && isGroupMode) {
                    groupStatus.className = 'mt-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700';
                    groupStatus.textContent = @json(__('ui.group_capacity_error'));
                }
            }
        };
        scheduleAvailability = () => {
            syncTableModeUI();
            availabilityRequest++;
            window.clearTimeout(availabilityTimer);
            availabilityTimer = window.setTimeout(updateAvailability, 200);
        };
        [dateInput, timeInput, adultsInput, childrenInput].forEach(input => {
            input?.addEventListener('change', scheduleAvailability);
            input?.addEventListener('input', scheduleAvailability);
        });
        if (dateInput?.value && timeInput?.value) updateAvailability();
    }

    const countdown = document.getElementById('hold-countdown');
    if (countdown) {
        const deadline = Number(countdown.dataset.expires) * 1000;
        const button = document.getElementById('confirm-reservation');
        const update = () => {
            const seconds = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
            countdown.textContent = `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;
            if (!seconds) button.disabled = true;
        };
        update(); window.setInterval(update, 1000);
    }
    const fpModal = document.getElementById('customer-floorplan-modal');
    const fpImg = document.getElementById('customer-floorplan-img');
    const fpTitle = document.getElementById('customer-floorplan-title');
    if (fpModal) {
        const closeFp = () => {
            fpModal.classList.add('hidden');
            fpModal.classList.remove('flex');
            fpImg.src = '';
        };
        document.querySelectorAll('[data-open-floorplan]').forEach(btn => {
            btn.addEventListener('click', () => {
                fpImg.src = btn.dataset.floorplanUrl;
                fpTitle.textContent = btn.dataset.floorplanTitle || 'Denah Restoran';
                fpModal.classList.remove('hidden');
                fpModal.classList.add('flex');
            });
        });
        document.getElementById('customer-floorplan-close')?.addEventListener('click', closeFp);
        fpModal.addEventListener('click', (e) => { if (e.target === fpModal) closeFp(); });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && fpModal.classList.contains('flex')) closeFp(); });
    }
})();
</script>
@endpush
