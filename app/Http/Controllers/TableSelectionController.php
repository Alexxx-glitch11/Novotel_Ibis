<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\AuditLog;
use App\Models\MenuItem;
use App\Models\OutletContent;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\ReservationQrToken;
use App\Models\ReservationHold;
use App\Models\Table;
use App\Services\ReservationAvailability;
use App\Services\ReservationQrCode;
use App\Services\ReservationSettings;
use Carbon\Carbon;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Illuminate\Support\Str;

class TableSelectionController extends Controller
{
    public function __construct(
        private readonly ReservationAvailability $availability,
        private readonly ReservationSettings $settings,
        private readonly \App\Services\ReservationNotifier $notifier,
    ) {
    }

    public function show(Request $request, string $outlet): View|RedirectResponse
    {
        $outlet = $this->findOutlet($outlet);
        $areas = $outlet->areas()->where('is_active', true)->orderBy('name')->get();
        $flow = $request->session()->get($this->flowKey($outlet->code), []);
        if ($request->filled('event_id') && is_numeric($request->query('event_id'))) {
            $preselectedEvent = OutletContent::query()
                ->where('outlets_id', $outlet->outlets_id)
                ->where('content_type', 'event')
                ->publishedOn()
                ->find((int) $request->query('event_id'));

            if ($preselectedEvent) {
                if (in_array($flow['step'] ?? null, ['menu', 'review'], true)) {
                    $this->releaseCurrentHold($request, $outlet, $flow);
                    unset($flow['hold_id']);
                }
                if (! empty($flow['reservation_date'])) {
                    $date = $flow['reservation_date'];
                    if (($preselectedEvent->starts_on && $preselectedEvent->starts_on->toDateString() > $date)
                        || ($preselectedEvent->ends_on && $preselectedEvent->ends_on->toDateString() < $date)) {
                        unset($flow['reservation_date'], $flow['start_time'], $flow['end_time']);
                    }
                }
                $flow['event_id'] = $preselectedEvent->outlet_contents_id;
                unset($flow['promo_id'], $flow['promo_title'], $flow['promo_menu_item_id']);
                $flow['step'] = 'details';
                $request->session()->put($this->flowKey($outlet->code), $flow);
            }
        } elseif ($request->filled('promo_id') && is_numeric($request->query('promo_id'))) {
            $preselectedPromo = OutletContent::query()
                ->where('outlets_id', $outlet->outlets_id)
                ->where('content_type', 'promotion')
                ->publishedOn()
                ->find((int) $request->query('promo_id'));

            if ($preselectedPromo) {
                if (in_array($flow['step'] ?? null, ['menu', 'review'], true)) {
                    $this->releaseCurrentHold($request, $outlet, $flow);
                    unset($flow['hold_id']);
                }
                $preselectedPromo->syncPromotionMenuItem();
                $preselectedPromo->refresh();
                unset($flow['event_id'], $flow['event_title'], $flow['requires_table'], $flow['requires_menu'], $flow['price_per_pax']);
                $flow['promo_id'] = $preselectedPromo->outlet_contents_id;
                $flow['promo_title'] = $preselectedPromo->title;
                $flow['promo_menu_item_id'] = $preselectedPromo->menu_items_id;
                if ($preselectedPromo->menu_items_id) {
                    $flow['menu_items'] = [(int) $preselectedPromo->menu_items_id => 1];
                }
                $flow['step'] = 'details';
                $request->session()->put($this->flowKey($outlet->code), $flow);
            }
        } elseif (! $request->has('step') && ! $request->session()->has('errors')) {
            if (in_array($flow['step'] ?? null, ['menu', 'review'], true)) {
                $this->releaseCurrentHold($request, $outlet, $flow);
                unset($flow['hold_id']);
            }
            unset($flow['event_id'], $flow['event_title'], $flow['requires_table'], $flow['requires_menu'], $flow['price_per_pax'], $flow['promo_id'], $flow['promo_title'], $flow['promo_menu_item_id']);
            $flow['step'] = 'details';
            $request->session()->put($this->flowKey($outlet->code), $flow);
        }
        if ($request->query('step') === 'tables' && in_array($flow['step'] ?? null, ['menu', 'review'], true)) {
            $this->releaseCurrentHold($request, $outlet, $flow);
            unset($flow['hold_id']);
            $flow['step'] = 'tables';
            $request->session()->put($this->flowKey($outlet->code), $flow);
        }
        $step = $request->query('step', $flow['step'] ?? 'details');
        if (! in_array($step, ['details', 'tables', 'menu', 'review'], true)) {
            $step = 'details';
        }

        if (in_array($step, ['tables', 'menu', 'review'], true)
            && (! isset($flow['reservation_date'], $flow['start_time'], $flow['end_time'], $flow['guest_count']))) {
            $request->session()->forget($this->flowKey($outlet->code));

            return redirect()->route('reservasi.outlet', $outlet->code)
                ->withErrors(['reservation' => __('ui.complete_details_first')]);
        }

        $tablesByArea = collect();
        $hold = null;
        $selectedTable = null;

        if ($step !== 'review') {
            foreach ($areas as $area) {
                $tables = $area->tables()->orderBy('table_code')->get();
                if (isset($flow['reservation_date'], $flow['start_time'], $flow['end_time'], $flow['guest_count'])) {
                    $availableIds = $this->availability->availableTables(
                        $outlet->outlets_id,
                        $area->areas_id,
                        $flow['reservation_date'],
                        $flow['start_time'],
                        $flow['end_time'],
                        (int) $flow['guest_count'],
                    )->modelKeys();
                    $availableIds = array_map('intval', $availableIds);
                } else {
                    $availableIds = [];
                }
                $tables->each(fn (Table $table) => $table->setAttribute(
                    'available_for_slot',
                    $table->is_active && in_array((int) $table->tables_id, $availableIds, true),
                ));
                $tablesByArea->put($area->areas_id, $tables);
            }
        }

        if (in_array($step, ['menu', 'review'], true)) {
            $hold = $this->activeFlowHold($request, $outlet, $flow);
            if (! $hold) {
                if (! empty($flow['hold_id'])) {
                    ReservationHold::where('reservation_holds_id', $flow['hold_id'])
                        ->where('session_token_hash', $this->sessionHash($request))
                        ->where('status', 'active')
                        ->update(['status' => 'expired']);
                }
                $flow['step'] = 'tables';
                unset($flow['hold_id']);
                $request->session()->put($this->flowKey($outlet->code), $flow);

                return redirect()->route('reservasi.outlet', ['outlet' => $outlet->code, 'step' => 'tables'])
                    ->withErrors(['hold' => __('ui.hold_expired')]);
            }
            $selectedTable = $hold->tables->first();
        }

        $menuItems = collect();
        $selectedMenuItems = $flow['menu_items'] ?? [];
        if (in_array($step, ['menu', 'review'], true)) {
            $menuItems = $outlet->menuItems()
                ->where('is_available', true)
                ->whereHas('category', fn ($query) => $query->where('is_active', true))
                ->with('category')
                ->orderBy('name')
                ->get();
        }

        $activeEvents = OutletContent::query()
            ->where('outlets_id', $outlet->outlets_id)
            ->where('content_type', 'event')
            ->with(['customTables' => fn ($q) => $q->where('is_active', true)->orderBy('table_code')])
            ->publishedOn($flow['reservation_date'] ?? null)
            ->orderBy('title')
            ->get();
        $selectedEvent = ! empty($flow['event_id']) ? OutletContent::with('customTables')->find($flow['event_id']) : null;

        if ($step === 'menu') {
            return view('reservasi.menu', compact('outlet', 'flow', 'hold', 'selectedTable', 'menuItems', 'selectedMenuItems', 'activeEvents', 'selectedEvent'));
        }
        if ($step === 'review') {
            $mustPickMenu = (bool) ($flow['requires_menu'] ?? true) && ((float) ($flow['price_per_pax'] ?? 0) <= 0);
            $hasSelectedMenu = collect($selectedMenuItems)->filter(fn ($q) => (int) $q > 0)->isNotEmpty();
            if ($mustPickMenu && ! $hasSelectedMenu) {
                $flow['step'] = 'menu';
                $request->session()->put($this->flowKey($outlet->code), $flow);

                return redirect()->route('reservasi.outlet', ['outlet' => $outlet->code, 'step' => 'menu'])
                    ->withErrors(['items' => 'Silakan pilih minimal 1 menu untuk melanjutkan reservasi.']);
            }

            if (empty($flow['preview_reservation_code'])) {
                $flow['preview_reservation_code'] = Reservation::generateCode($outlet, $flow['reservation_date']);
                $request->session()->put($this->flowKey($outlet->code), $flow);
            }

            return view('reservasi.review', compact('outlet', 'flow', 'hold', 'selectedTable', 'menuItems', 'selectedMenuItems', 'activeEvents', 'selectedEvent'));
        }

        $maxSingleTableCapacity = $this->availability->maxSingleTableCapacity((int) $outlet->outlets_id);

        // Seat-booking mode: build per-table remaining-seat info when selected event allows it
        $seatBookingMode = false;
        $tablesByAreaWithSeats = collect(); // tables with remaining_seats for seat-booking view
        $customEventTablesWithSeats = collect();
        if ($selectedEvent && (bool) $selectedEvent->allows_seat_booking && isset($flow['reservation_date'], $flow['start_time'], $flow['end_time'])) {
            $seatBookingMode = true;
            if ((bool) $selectedEvent->uses_custom_layout) {
                $customEventTablesWithSeats = $this->availability->tablesWithSeatAvailability(
                    (int) $outlet->outlets_id,
                    null,
                    $flow['reservation_date'],
                    $flow['start_time'],
                    $flow['end_time'],
                    null,
                    (int) $selectedEvent->outlet_contents_id,
                );
            } else {
                foreach ($areas as $area) {
                    $tablesWithSeats = $this->availability->tablesWithSeatAvailability(
                        (int) $outlet->outlets_id,
                        $area->areas_id,
                        $flow['reservation_date'],
                        $flow['start_time'],
                        $flow['end_time'],
                    );
                    $tablesByAreaWithSeats->put($area->areas_id, $tablesWithSeats);
                }
            }
        }

        return view('reservasi.pilih-meja', compact('outlet', 'areas', 'flow', 'step', 'tablesByArea', 'hold', 'selectedTable', 'activeEvents', 'selectedEvent', 'maxSingleTableCapacity', 'seatBookingMode', 'tablesByAreaWithSeats', 'customEventTablesWithSeats'));
    }

    public function availableTables(Request $request, string $outlet): JsonResponse
    {
        $outlet = $this->findOutlet($outlet);
        $today = Carbon::now(config('reservation.timezone'))->toDateString();
        $maxGuests = $this->settings->maxGuests();
        $data = $request->validate([
            'guest_count' => ['required', 'integer', 'min:1', 'max:' . $maxGuests],
            'reservation_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . $today],
            'start_time' => ['required', 'date_format:H:i'],
        ]);
        $timezone = config('reservation.timezone');
        $start = Carbon::createFromFormat('Y-m-d H:i', $data['reservation_date'] . ' ' . $data['start_time'], $timezone);
        if ($start->lessThanOrEqualTo(Carbon::now($timezone))) {
            throw ValidationException::withMessages(['start_time' => __('ui.time_must_be_future')]);
        }

        $end = $start->copy()->addMinutes($this->settings->durationMinutes());
        if (! $end->isSameDay($start)) {
            throw ValidationException::withMessages(['start_time' => __('ui.reservation_must_end_same_day')]);
        }

        $guestCount = (int) $data['guest_count'];
        $eventId = (int) $request->input('event_id', 0);
        $selectedEvent = $eventId > 0
            ? OutletContent::where('outlets_id', $outlet->outlets_id)->where('outlet_contents_id', $eventId)->first()
            : null;
        $usesCustomLayout = $selectedEvent && (bool) $selectedEvent->uses_custom_layout;
        $allowsSeatBooking = $selectedEvent && (bool) $selectedEvent->allows_seat_booking;

        if ($usesCustomLayout) {
            $seatTableData = [];
            $tableIds = [];

            if ($allowsSeatBooking) {
                $tablesWithSeats = $this->availability->tablesWithSeatAvailability(
                    (int) $outlet->outlets_id,
                    null,
                    $start->toDateString(),
                    $start->format('H:i:s'),
                    $end->format('H:i:s'),
                    null,
                    (int) $selectedEvent->outlet_contents_id,
                    true,
                );
                $seatTableData = $tablesWithSeats->mapWithKeys(fn ($t) => [
                    (int) $t->tables_id => (int) $t->remaining_seats,
                ])->all();
            } else {
                $tableIds = $this->availability->availableCustomEventTables(
                    (int) $outlet->outlets_id,
                    (int) $selectedEvent->outlet_contents_id,
                    $start->toDateString(),
                    $start->format('H:i:s'),
                    $end->format('H:i:s'),
                    $guestCount,
                )->modelKeys();
                $tableIds = array_map('intval', $tableIds);
            }

            return response()->json([
                'table_ids' => $tableIds,
                'max_single_capacity' => $this->availability->maxSingleTableCapacity((int) $outlet->outlets_id, (int) $selectedEvent->outlet_contents_id),
                'is_group_mode' => false,
                'available_group_seats' => 0,
                'can_accommodate_group' => false,
                'area_capacities' => [],
                'seat_table_data' => $seatTableData,
                'allows_seat_booking' => $allowsSeatBooking,
                'uses_custom_layout' => true,
            ]);
        }

        $maxSingleCapacity = $this->availability->maxSingleTableCapacity((int) $outlet->outlets_id);
        $isGroupMode = ! $allowsSeatBooking && $guestCount > $maxSingleCapacity;

        if ($isGroupMode) {
            $groupCap = $this->availability->groupSeatCapacity(
                (int) $outlet->outlets_id,
                $start->toDateString(),
                $start->format('H:i:s'),
                $end->format('H:i:s'),
            );

            return response()->json([
                'table_ids' => [],
                'max_single_capacity' => $maxSingleCapacity,
                'is_group_mode' => true,
                'available_group_seats' => $groupCap['outlet_free_seats'],
                'can_accommodate_group' => $groupCap['outlet_free_seats'] >= $guestCount,
                'area_capacities' => $groupCap['area_free_seats'],
            ]);
        }

        $tableIds = $outlet->areas()->where('is_active', true)->get()->flatMap(fn ($area) =>
            $this->availability->availableTables(
                $outlet->outlets_id,
                $area->areas_id,
                $start->toDateString(),
                $start->format('H:i:s'),
                $end->format('H:i:s'),
                $guestCount,
            )->modelKeys()
        )->map(fn ($id) => (int) $id)->values();

        // For seat-booking events also return per-table remaining seat counts
        $seatTableData = [];
        if ($allowsSeatBooking) {
            $tablesWithSeats = $this->availability->tablesWithSeatAvailability(
                (int) $outlet->outlets_id,
                null,
                $start->toDateString(),
                $start->format('H:i:s'),
                $end->format('H:i:s'),
                null,
                null,
                true,
            );
            $seatTableData = $tablesWithSeats->mapWithKeys(fn ($t) => [
                (int) $t->tables_id => (int) $t->remaining_seats,
            ])->all();
        }

        return response()->json([
            'table_ids' => $tableIds,
            'max_single_capacity' => $maxSingleCapacity,
            'is_group_mode' => false,
            'available_group_seats' => 0,
            'can_accommodate_group' => false,
            'area_capacities' => [],
            'seat_table_data' => $seatTableData,
            'allows_seat_booking' => $allowsSeatBooking,
            'uses_custom_layout' => false,
        ]);
    }

    public function holdTable(Request $request, string $outlet): RedirectResponse
    {
        $outlet = $this->findOutlet($outlet);
        $flowKey = $this->flowKey($outlet->code);
        $today = Carbon::now(config('reservation.timezone'))->toDateString();
        $prelim = $request->validate([
            'event_id' => ['nullable', 'integer'],
        ]);
        $event = ! empty($prelim['event_id'])
            ? OutletContent::query()
                ->where('outlets_id', $outlet->outlets_id)
                ->where('content_type', 'event')
                ->where('status', 'published')
                ->find((int) $prelim['event_id'])
            : null;
        if (! empty($prelim['event_id']) && ! $event) {
            throw ValidationException::withMessages(['event_id' => 'Event yang dipilih tidak tersedia di outlet ini.']);
        }

        $requiresTable = $event ? (bool) $event->requires_table : true;
        $requiresMenu = $event ? (bool) $event->requires_menu : true;
        $allowsSeatBooking = $event ? (bool) $event->allows_seat_booking : false;
        $usesCustomLayout = $event ? (bool) $event->uses_custom_layout : false;
        $maxGuests = $this->settings->maxGuests();
        $maxSingleCapacity = $this->availability->maxSingleTableCapacity(
            (int) $outlet->outlets_id,
            $usesCustomLayout ? (int) $event->outlet_contents_id : null,
        );
        $prelimGuestCount = (int) $request->input('adult_count', 0) + (int) $request->input('children_count', 0);
        $isGroupMode = $requiresTable && ! $allowsSeatBooking && ! $usesCustomLayout && $prelimGuestCount > $maxSingleCapacity;

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+().\\-\\s]{8,20}$/'],
            'customer_email' => ['required', 'email', 'max:100'],
            'adult_count' => ['required', 'integer', 'min:1', 'max:' . $maxGuests],
            'children_count' => ['required', 'integer', 'min:0', 'max:' . $maxGuests],
            'reservation_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . $today],
            'start_time' => ['required', 'date_format:H:i'],
            'tables_id' => [($requiresTable && ! $isGroupMode && ! $request->filled('seat_allocations')) ? 'required' : 'nullable', 'integer'],
            'seats_requested' => ['nullable', 'integer', 'min:1'],
            'seat_allocations' => ['nullable', 'string'],
            'preferred_area_id' => ['nullable', 'integer'],
            'table_request_note' => ['nullable', 'string', 'max:300'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        if ($event) {
            $eventDate = $data['reservation_date'];
            if (($event->starts_on && $event->starts_on->toDateString() > $eventDate)
                || ($event->ends_on && $event->ends_on->toDateString() < $eventDate)) {
                throw ValidationException::withMessages(['event_id' => 'Tanggal reservasi berada di luar periode berlangsungnya event ini.']);
            }
        }
        $data['guest_count'] = (int) $data['adult_count'] + (int) $data['children_count'];
        if ($data['guest_count'] > $maxGuests) {
            throw ValidationException::withMessages(['children_count' => 'Maksimal ' . $maxGuests . ' orang per satu reservasi rombongan.']);
        }
        $isGroupMode = $requiresTable && ! $allowsSeatBooking && ! $usesCustomLayout && $data['guest_count'] > $maxSingleCapacity;
        $preferredArea = ($isGroupMode && ! empty($data['preferred_area_id']))
            ? $outlet->areas()->where('is_active', true)->find((int) $data['preferred_area_id'])
            : null;
        $tableRequestNote = $isGroupMode ? trim((string) ($data['table_request_note'] ?? '')) : '';

        $combinedNotes = trim((string) ($data['notes'] ?? ''));
        if ($isGroupMode) {
            $parts = ['Rombongan — meja diatur Kasir'];
            if ($preferredArea) {
                $parts[] = 'Preferensi area: ' . $preferredArea->name;
            }
            if ($tableRequestNote !== '') {
                $parts[] = 'Request meja: ' . $tableRequestNote;
            }
            $prefix = '[' . implode(' • ', $parts) . ']';
            $combinedNotes = $combinedNotes !== '' ? ($prefix . "\n" . $combinedNotes) : $prefix;
        }

        $timezone = config('reservation.timezone');
        $start = Carbon::createFromFormat('Y-m-d H:i', $data['reservation_date'] . ' ' . $data['start_time'], $timezone);
        if ($start->lessThanOrEqualTo(Carbon::now($timezone))) {
            throw ValidationException::withMessages(['start_time' => __('ui.time_must_be_future')]);
        }
        $end = $start->copy()->addMinutes($this->settings->durationMinutes());
        if (! $end->isSameDay($start)) {
            throw ValidationException::withMessages(['start_time' => __('ui.reservation_must_end_same_day')]);
        }
        $existingFlow = $request->session()->get($flowKey, []);
        $carryPromo = ! $event && ! empty($existingFlow['promo_id']);
        $flow = [
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'],
            'customer_email' => mb_strtolower(trim($data['customer_email'])),
            'adult_count' => (int) $data['adult_count'],
            'children_count' => (int) $data['children_count'],
            'guest_count' => $data['guest_count'],
            'reservation_date' => $start->toDateString(),
            'start_time' => $start->format('H:i:s'),
            'end_time' => $end->format('H:i:s'),
            'notes' => $combinedNotes !== '' ? $combinedNotes : null,
            'table_assignment_mode' => $isGroupMode ? 'cashier' : ($requiresTable ? 'customer' : 'event_no_table'),
            'preferred_area_id' => $preferredArea?->areas_id,
            'preferred_area_name' => $preferredArea?->name,
            'table_request_note' => $tableRequestNote !== '' ? $tableRequestNote : null,
            'event_id' => $event?->outlet_contents_id,
            'event_title' => $event?->title,
            'promo_id' => $carryPromo ? $existingFlow['promo_id'] : null,
            'promo_title' => $carryPromo ? ($existingFlow['promo_title'] ?? null) : null,
            'promo_menu_item_id' => $carryPromo ? ($existingFlow['promo_menu_item_id'] ?? null) : null,
            'requires_table' => $requiresTable,
            'requires_menu' => $requiresMenu,
            'allows_seat_booking' => $allowsSeatBooking,
            'seats_requested' => 0,
            'price_per_pax' => (float) ($event?->price_per_pax ?? 0),
            'preview_reservation_code' => Reservation::generateCode($outlet, $start->toDateString()),
            'menu_items' => $carryPromo
                ? (! empty($existingFlow['menu_items'])
                    ? $existingFlow['menu_items']
                    : (! empty($existingFlow['promo_menu_item_id']) ? [(int) $existingFlow['promo_menu_item_id'] => 1] : []))
                : [],
            'step' => 'details',
        ];
        $seatAllocations = [];
        if ($allowsSeatBooking && $requiresTable) {
            if (! empty($data['seat_allocations'])) {
                $decoded = json_decode((string) $data['seat_allocations'], true);
                if (is_array($decoded)) {
                    foreach ($decoded as $item) {
                        $tid = (int) ($item['tables_id'] ?? 0);
                        $cnt = (int) ($item['seats'] ?? 0);
                        if ($tid > 0 && $cnt > 0) {
                            $seatAllocations[$tid] = ($seatAllocations[$tid] ?? 0) + $cnt;
                        }
                    }
                }
            }
            if (empty($seatAllocations) && ! empty($data['tables_id'])) {
                $seatAllocations[(int) $data['tables_id']] = (int) ($data['seats_requested'] ?? $data['guest_count']);
            }
            if (empty($seatAllocations)) {
                throw ValidationException::withMessages(['tables_id' => __('ui.table_unavailable')]);
            }
            $totalSeatsAllocated = array_sum($seatAllocations);
            if ($totalSeatsAllocated !== (int) $data['guest_count']) {
                throw ValidationException::withMessages([
                    'seats_requested' => "Jumlah kursi yang dipilih ({$totalSeatsAllocated}) harus sama dengan jumlah tamu ({$data['guest_count']} orang).",
                ]);
            }
            $flow['seats_requested'] = $totalSeatsAllocated;
            ksort($seatAllocations);
        }

        $sessionHash = $this->sessionHash($request);
        $lock = Cache::lock('reservation-hold-session:' . $sessionHash, 10);

        try {
            $hold = $lock->block(5, function () use ($data, $flow, $outlet, $sessionHash, $requiresTable, $isGroupMode, $allowsSeatBooking, $usesCustomLayout, $event, $seatAllocations): ReservationHold {
                return DB::transaction(function () use ($data, $flow, $outlet, $sessionHash, $requiresTable, $isGroupMode, $allowsSeatBooking, $usesCustomLayout, $event, $seatAllocations): ReservationHold {
                    $active = ReservationHold::where('session_token_hash', $sessionHash)
                        ->where('status', 'active')
                        ->where('expires_at', '>', now())
                        ->lockForUpdate()
                        ->first();
                    if ($active) {
                        throw ValidationException::withMessages(['tables_id' => __('ui.active_hold_exists')]);
                    }
                    ReservationHold::where('session_token_hash', $sessionHash)
                        ->where('status', 'active')
                        ->where('expires_at', '<=', now())
                        ->update(['status' => 'expired']);

                    $table = null;
                    $attachedAllocations = [];
                    if ($isGroupMode) {
                        $groupCap = $this->availability->groupSeatCapacity(
                            (int) $outlet->outlets_id,
                            $flow['reservation_date'],
                            $flow['start_time'],
                            $flow['end_time'],
                        );
                        if ($groupCap['outlet_free_seats'] < (int) $flow['guest_count']) {
                            throw ValidationException::withMessages([
                                'tables_id' => "Sisa kursi kosong pada jadwal ini ({$groupCap['outlet_free_seats']} kursi) belum mencukupi untuk {$flow['guest_count']} tamu.",
                            ]);
                        }
                    } elseif ($requiresTable && $allowsSeatBooking) {
                        $tableQuery = Table::whereIn('tables_id', array_keys($seatAllocations))
                            ->where('outlets_id', $outlet->outlets_id)
                            ->where('is_active', true);

                        if ($usesCustomLayout && $event) {
                            $tableQuery->where('outlet_contents_id', $event->outlet_contents_id)
                                ->whereIn('visibility', [Table::VISIBILITY_EVENT_ONLY, Table::VISIBILITY_BOTH]);
                        } else {
                            $tableQuery->whereIn('visibility', [Table::VISIBILITY_PUBLIC, Table::VISIBILITY_BOTH])
                                ->where('booking_unit', Table::UNIT_TABLE)
                                ->whereHas('area', fn ($query) => $query->where('outlets_id', $outlet->outlets_id)->where('is_active', true));
                        }

                        $lockedTables = $tableQuery->orderBy('tables_id')->lockForUpdate()->get()->keyBy('tables_id');
                        if ($lockedTables->count() !== count($seatAllocations)) {
                            throw ValidationException::withMessages(['tables_id' => __('ui.table_unavailable')]);
                        }

                        foreach ($seatAllocations as $tid => $seatsRequested) {
                            $t = $lockedTables[$tid];
                            $remaining = $this->availability->remainingSeatsForTable(
                                (int) $t->tables_id,
                                (int) $t->capacity,
                                $flow['reservation_date'],
                                $flow['start_time'],
                                $flow['end_time'],
                            );
                            if ($remaining < $seatsRequested) {
                                throw ValidationException::withMessages(['seats_requested' => "Hanya tersisa {$remaining} kursi di {$t->table_code} untuk jadwal tersebut."]);
                            }
                            $attachedAllocations[$t->tables_id] = $seatsRequested;
                        }
                        $table = $lockedTables->first();
                    } elseif ($requiresTable) {
                        $tableQuery = Table::where('tables_id', (int) $data['tables_id'])
                            ->where('outlets_id', $outlet->outlets_id)
                            ->where('is_active', true);

                        if ($usesCustomLayout && $event) {
                            $tableQuery->where('outlet_contents_id', $event->outlet_contents_id)
                                ->whereIn('visibility', [Table::VISIBILITY_EVENT_ONLY, Table::VISIBILITY_BOTH]);
                        } else {
                            $tableQuery->whereIn('visibility', [Table::VISIBILITY_PUBLIC, Table::VISIBILITY_BOTH])
                                ->where('booking_unit', Table::UNIT_TABLE)
                                ->whereHas('area', fn ($query) => $query->where('outlets_id', $outlet->outlets_id)->where('is_active', true));
                        }

                        $table = $tableQuery->lockForUpdate()->first();
                        if (! $table || (int) $table->capacity < (int) $flow['guest_count']) {
                            throw ValidationException::withMessages(['tables_id' => __('ui.table_unavailable')]);
                        }

                        $availableIds = ($usesCustomLayout && $event)
                            ? $this->availability->availableCustomEventTables(
                                (int) $outlet->outlets_id,
                                (int) $event->outlet_contents_id,
                                $flow['reservation_date'],
                                $flow['start_time'],
                                $flow['end_time'],
                                (int) $flow['guest_count'],
                            )->modelKeys()
                            : $this->availability->availableTables(
                                $outlet->outlets_id,
                                $table->areas_id,
                                $flow['reservation_date'],
                                $flow['start_time'],
                                $flow['end_time'],
                                (int) $flow['guest_count'],
                            )->modelKeys();
                        if (! in_array((int) $table->tables_id, array_map('intval', $availableIds), true)) {
                            throw ValidationException::withMessages(['tables_id' => __('ui.table_unavailable')]);
                        }
                    }

                    $now = now();
                    $hold = ReservationHold::create([
                        'session_token_hash' => $sessionHash,
                        'outlets_id' => $outlet->outlets_id,
                        'reservation_date' => $flow['reservation_date'],
                        'start_time' => $flow['start_time'],
                        'end_time' => $flow['end_time'],
                        'started_at' => $now,
                        'expires_at' => $now->copy()->addMinutes($this->settings->holdMinutes()),
                        'status' => 'active',
                    ]);
                    if (! empty($attachedAllocations)) {
                        foreach ($attachedAllocations as $tid => $seatsToBook) {
                            $hold->tables()->attach($tid, ['booked_seats' => $seatsToBook]);
                        }
                    } elseif ($table) {
                        $hold->tables()->attach($table->tables_id, ['booked_seats' => 0]);
                    }

                    return $hold;
                });
            });
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages(['tables_id' => __('ui.active_hold_exists')]);
        }

        $flow['step'] = $requiresMenu ? 'menu' : 'review';
        $flow['hold_id'] = $hold->reservation_holds_id;
        $flow['tables_id'] = ($requiresTable && ! $isGroupMode)
            ? ($allowsSeatBooking ? array_key_first($seatAllocations) : (int) $data['tables_id'])
            : null;
        $request->session()->put($flowKey, $flow);

        return redirect()->route('reservasi.outlet', ['outlet' => $outlet->code, 'step' => $flow['step']]);
    }

    public function saveMenu(Request $request, string $outlet): RedirectResponse
    {
        $outlet = $this->findOutlet($outlet);
        $flowKey = $this->flowKey($outlet->code);
        $flow = $request->session()->get($flowKey);
        if (! is_array($flow) || empty($flow['hold_id'])) {
            return redirect()->route('reservasi.outlet', $outlet->code)
                ->withErrors(['hold' => __('ui.hold_expired')]);
        }

        $validated = $request->validate([
            'items' => ['nullable', 'array'],
            'items.*' => ['required', 'integer', 'min:0', 'max:50'],
        ]);
        $quantities = collect($validated['items'] ?? [])
            ->mapWithKeys(fn ($quantity, $id) => [(int) $id => (int) $quantity])
            ->filter(fn ($quantity) => $quantity > 0);
        $mustPickMenu = (bool) ($flow['requires_menu'] ?? true) && ((float) ($flow['price_per_pax'] ?? 0) <= 0);
        if ($mustPickMenu && $quantities->isEmpty()) {
            throw ValidationException::withMessages(['items' => 'Silakan pilih minimal 1 menu untuk melanjutkan reservasi.']);
        }
        $availableIds = $outlet->menuItems()
            ->where('is_available', true)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->whereIn('menu_items_id', $quantities->keys())
            ->pluck('menu_items_id')
            ->map(fn ($id) => (int) $id);

        if ($availableIds->count() !== $quantities->count()) {
            throw ValidationException::withMessages(['items' => __('ui.menu_item_unavailable')]);
        }

        $flow['menu_items'] = $quantities->all();
        $flow['step'] = 'review';
        $request->session()->put($flowKey, $flow);

        return redirect()->route('reservasi.outlet', ['outlet' => $outlet->code, 'step' => 'review']);
    }

    public function confirm(Request $request, string $outlet): RedirectResponse
    {
        $outlet = $this->findOutlet($outlet);
        $flowKey = $this->flowKey($outlet->code);
        $flow = $request->session()->get($flowKey);
        if (! is_array($flow) || empty($flow['hold_id'])) {
            return redirect()->route('reservasi.outlet', $outlet->code)
                ->withErrors(['reservation' => __('ui.hold_expired')]);
        }

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
            'bank_destination' => ['nullable', 'string', 'max:50'],
            'payment_proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);
        $activeBanks = collect($this->settings->bankAccounts(true));
        $chosenBankNumber = trim((string) ($validated['bank_destination'] ?? ''));
        $bankDestination = $activeBanks->firstWhere('account_number', $chosenBankNumber)['account_number']
            ?? $this->settings->bankAccountNumber();
        $bankDestination = substr((string) ($bankDestination ?: 'unconfigured'), 0, 50);

        // Catatan dari halaman review dipakai; bila kolomnya tidak terkirim, pakai catatan dari langkah pertama.
        $notes = array_key_exists('notes', $validated)
            ? trim((string) $validated['notes'])
            : trim((string) ($flow['notes'] ?? ''));
        $notes = $notes === '' ? null : $notes;
        $sessionHash = $this->sessionHash($request);
        $requestedItems = collect($flow['menu_items'] ?? [])->mapWithKeys(
            fn ($quantity, $id) => [(int) $id => (int) $quantity],
        )->filter(fn ($quantity) => $quantity > 0);
        $liveEventCheck = ! empty($flow['event_id'])
            ? OutletContent::query()
                ->where('outlets_id', $outlet->outlets_id)
                ->where('content_type', 'event')
                ->where('status', 'published')
                ->find((int) $flow['event_id'])
            : null;
        if (! empty($flow['event_id']) && ! $liveEventCheck) {
            $request->session()->forget($flowKey);

            return redirect()->route('reservasi.outlet', $outlet->code)
                ->withErrors(['event_id' => 'Event yang dipilih sudah tidak tersedia. Silakan buat reservasi ulang.']);
        }
        $effectiveRequiresMenu = $liveEventCheck ? (bool) $liveEventCheck->requires_menu : (bool) ($flow['requires_menu'] ?? true);
        $effectivePricePerPax = $liveEventCheck ? (float) $liveEventCheck->price_per_pax : (float) ($flow['price_per_pax'] ?? 0);
        if ($effectiveRequiresMenu && $effectivePricePerPax <= 0 && $requestedItems->isEmpty()) {
            $flow['step'] = 'menu';
            $request->session()->put($flowKey, $flow);

            return redirect()->route('reservasi.outlet', ['outlet' => $outlet->code, 'step' => 'menu'])
                ->withErrors(['items' => 'Silakan pilih minimal 1 menu untuk melanjutkan reservasi.']);
        }
        $availableMenuIds = $outlet->menuItems()
            ->where('is_available', true)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->whereIn('menu_items_id', $requestedItems->keys())
            ->pluck('menu_items_id')
            ->map(fn ($id) => (int) $id);
        if ($availableMenuIds->count() !== $requestedItems->count()) {
            $flow['step'] = 'menu';
            $request->session()->put($flowKey, $flow);

            return redirect()->route('reservasi.outlet', ['outlet' => $outlet->code, 'step' => 'menu'])
                ->withErrors(['items' => __('ui.menu_item_unavailable')]);
        }

        $requiresTable = (bool) ($flow['requires_table'] ?? true);
        $isCashierAssigned = ($flow['table_assignment_mode'] ?? null) === 'cashier';
        $reservation = DB::transaction(function () use ($flow, $outlet, $sessionHash, $requestedItems, $notes, $requiresTable, $isCashierAssigned, $bankDestination): ?Reservation {
            $hold = ReservationHold::where('reservation_holds_id', $flow['hold_id'])
                ->where('outlets_id', $outlet->outlets_id)
                ->where('session_token_hash', $sessionHash)
                ->lockForUpdate()
                ->first();

            if (! $hold || $hold->status !== 'active' || $hold->expires_at->isPast()) {
                if ($hold && $hold->status === 'active') {
                    $hold->update(['status' => 'expired']);
                }
                return null;
            }

            $table = null;
            $holdTables = collect();
            $isSeatBooking = (bool) ($flow['allows_seat_booking'] ?? false);
            if ($isCashierAssigned) {
                $groupCap = $this->availability->groupSeatCapacity(
                    (int) $outlet->outlets_id,
                    $flow['reservation_date'],
                    $flow['start_time'],
                    $flow['end_time'],
                );
                if ($groupCap['outlet_free_seats'] < (int) $flow['guest_count']) {
                    $hold->update(['status' => 'released']);
                    return null;
                }
            } elseif ($requiresTable) {
                $holdTables = $hold->tables()->withPivot('booked_seats')->lockForUpdate()->get();
                $table = $holdTables->first();
                if ($holdTables->contains(fn ($t) => ! $t->is_active)) {
                    $hold->update(['status' => 'released']);
                    return null;
                }
                if ($isSeatBooking) {
                    $totalBookedSeats = $holdTables->sum(fn ($t) => (int) ($t->pivot->booked_seats ?? 0));
                    if ($holdTables->isEmpty() || $totalBookedSeats !== (int) $flow['guest_count']) {
                        $hold->update(['status' => 'released']);
                        return null;
                    }
                } elseif (! $table || (int) $table->capacity < (int) $flow['guest_count']) {
                    $hold->update(['status' => 'released']);
                    return null;
                }
            }

            $menuItems = MenuItem::query()
                ->where('outlets_id', $outlet->outlets_id)
                ->where('is_available', true)
                ->whereHas('category', fn ($query) => $query->where('is_active', true))
                ->whereIn('menu_items_id', $requestedItems->keys())
                ->lockForUpdate()
                ->get()
                ->keyBy('menu_items_id');
            if ($menuItems->count() !== $requestedItems->count()) {
                $hold->update(['status' => 'released']);
                return null;
            }

            $liveEvent = ! empty($flow['event_id'])
                ? OutletContent::query()
                    ->where('outlets_id', $outlet->outlets_id)
                    ->where('content_type', 'event')
                    ->where('status', 'published')
                    ->lockForUpdate()
                    ->find((int) $flow['event_id'])
                : null;
            if (! empty($flow['event_id']) && ! $liveEvent) {
                $hold->update(['status' => 'released']);
                return null;
            }
            if ($liveEvent) {
                $eventDate = $flow['reservation_date'];
                if (($liveEvent->starts_on && $liveEvent->starts_on->toDateString() > $eventDate)
                    || ($liveEvent->ends_on && $liveEvent->ends_on->toDateString() < $eventDate)) {
                    $hold->update(['status' => 'released']);
                    return null;
                }
            }

            $menuSubtotal = round($requestedItems
                ->map(fn ($quantity, $id) => (float) $menuItems[$id]->price * $quantity)
                ->sum(), 2);
            $livePricePerPax = $liveEvent ? (float) $liveEvent->price_per_pax : (float) ($flow['price_per_pax'] ?? 0);
            $eventSubtotal = round($livePricePerPax * (int) $flow['guest_count'], 2);
            $subtotal = round($menuSubtotal + $eventSubtotal, 2);
            $taxServiceRate = \App\Models\TaxServiceRate::activeFor((int) $outlet->outlets_id, $flow['reservation_date']);
            $serviceRate = (float) ($taxServiceRate?->service_rate ?? 5);
            $taxRate = (float) ($taxServiceRate?->tax_rate ?? 10);
            $serviceAmount = round($subtotal * $serviceRate / 100, 2);
            $taxAmount = round(($subtotal + $serviceAmount) * $taxRate / 100, 2);

            $preferredCode = trim((string) ($flow['preview_reservation_code'] ?? ''));
            $finalCode = ($preferredCode !== '' && ! Reservation::where('reservation_code', $preferredCode)->exists())
                ? $preferredCode
                : Reservation::generateCode($outlet, $flow['reservation_date']);

            $grandTotal = $subtotal + $serviceAmount + $taxAmount;
            $isFreeReservation = $grandTotal <= 0;

            $reservation = Reservation::create([
                'reservation_code' => $finalCode,
                'outlets_id' => $outlet->outlets_id,
                'outlet_contents_id' => $flow['event_id'] ?? null,
                'customer_name' => $flow['customer_name'],
                'customer_phone' => $flow['customer_phone'],
                'customer_email' => $flow['customer_email'],
                'guest_count' => $flow['guest_count'],
                'reservation_date' => $flow['reservation_date'],
                'start_time' => $flow['start_time'],
                'end_time' => $flow['end_time'],
                'reservation_status' => $isFreeReservation ? 'confirmed' : 'pending_payment',
                // Tampilan ke pelanggan menampilkan batas pemicu 3 jam, tetapi sistem menahan meja asli 2 hari (48 jam)
                // untuk mengantisipasi reservasi di luar jam kerja & hari libur.
                'payment_due_at' => $isFreeReservation ? null : now()->addHours($this->settings->verificationHoldHours()),
                'subtotal' => $subtotal,
                'service_rate_percent' => $serviceRate,
                'service_amount' => $serviceAmount,
                'tax_rate_percent' => $taxRate,
                'tax_amount' => $taxAmount,
                'grand_total' => $grandTotal,
                'notes' => $notes,
            ]);
            $reservationStart = Carbon::parse($reservation->reservation_date->toDateString() . ' ' . $reservation->start_time, config('reservation.timezone'));
            ReservationQrToken::create([
                'reservations_id' => $reservation->reservations_id,
                'token' => Str::random(64),
                'valid_from' => $reservationStart,
                'valid_until' => Carbon::parse($reservation->reservation_date->toDateString() . ' ' . $reservation->end_time, config('reservation.timezone')),
                'is_active' => $isFreeReservation,
            ]);
            Payment::create([
                'reservations_id' => $reservation->reservations_id,
                'payment_method' => 'bank_transfer',
                'bank_destination' => $bankDestination,
                'amount' => $reservation->grand_total,
                'payment_status' => $isFreeReservation ? 'paid' : 'unpaid',
                'verified_at' => $isFreeReservation ? now() : null,
            ]);
            if ($holdTables->isNotEmpty()) {
                foreach ($holdTables as $ht) {
                    $seatsBooked = $isSeatBooking ? (int) ($ht->pivot->booked_seats ?? 0) : 0;
                    $reservation->tables()->attach($ht->tables_id, ['booked_seats' => $seatsBooked]);
                }
            } elseif ($table) {
                $seatsBooked = $isSeatBooking ? (int) ($flow['seats_requested'] ?? 0) : 0;
                $reservation->tables()->attach($table->tables_id, ['booked_seats' => $seatsBooked]);
            }
            foreach ($requestedItems as $menuItemId => $quantity) {
                $menuItem = $menuItems[$menuItemId];
                $unitPrice = (float) $menuItem->price;
                ReservationItem::create([
                    'reservations_id' => $reservation->reservations_id,
                    'menu_items_id' => $menuItem->menu_items_id,
                    'item_name_snapshot' => $menuItem->name,
                    'unit_price_snapshot' => $unitPrice,
                    'quantity' => $quantity,
                    'line_total' => round($unitPrice * $quantity, 2),
                ]);
            }
            $hold->update(['status' => 'converted']);
            AuditLog::create([
                'action' => 'reservation_created',
                'entity_type' => 'reservation',
                'entity_id' => $reservation->reservations_id,
                'new_values' => [
                    'reservation_status' => $reservation->reservation_status,
                    'outlets_id' => $reservation->outlets_id,
                    'outlet_contents_id' => $reservation->outlet_contents_id,
                    'tables_id' => $table?->tables_id,
                    'reservation_date' => $reservation->reservation_date->toDateString(),
                    'start_time' => $reservation->start_time,
                    'end_time' => $reservation->end_time,
                    'guest_count' => $reservation->guest_count,
                    'subtotal' => $subtotal,
                    'service_amount' => $serviceAmount,
                    'tax_amount' => $taxAmount,
                    'grand_total' => $reservation->grand_total,
                ],
            ]);

            return $reservation;
        });

        if (! $reservation) {
            $flow['step'] = 'tables';
            unset($flow['hold_id']);
            $request->session()->put($flowKey, $flow);

            return redirect()->route('reservasi.outlet', ['outlet' => $outlet->code, 'step' => 'tables'])
                ->withErrors(['hold' => __('ui.hold_expired')]);
        }

        if ($reservation->reservation_status !== 'confirmed' && $request->hasFile('payment_proof')) {
            $file = $request->file('payment_proof');
            $path = $file->store("payment-proofs/{$reservation->reservations_id}", 'local');
            if ($path) {
                $reservation->latestPayment()->update([
                    'payment_status' => 'pending_verification',
                    'proof_file_path' => $path,
                    'proof_uploaded_at' => now(),
                ]);
                $reservation->update(['payment_due_at' => now()->addHours($this->settings->verificationHoldHours())]);
            }
        }

        // Bila total Rp 0 (otomatis terkonfirmasi), langsung kirim Email 3.
        // Bila berbayar, kirim Email 1 (instruksi bayar + kode) dan Email 2 bila bukti langsung dilampirkan.
        $reservation->refresh();
        if ($reservation->reservation_status === 'confirmed') {
            $this->notifier->confirmed($reservation);
        } else {
            $this->notifier->created($reservation);
            if ($reservation->latestPayment?->payment_status === 'pending_verification') {
                $this->notifier->proofReceived($reservation);
            }
        }

        $request->session()->put($this->confirmationKey($outlet->code), $reservation->reservation_code);
        $request->session()->put(GuestReservationController::SESSION_KEY, mb_strtolower($reservation->customer_email));
        $request->session()->forget($flowKey);

        return redirect()->route('reservasi.confirmation', [
            'outlet' => $outlet->code,
            'code' => $reservation->reservation_code,
        ])->with($reservation->latestPayment?->payment_status === 'pending_verification' ? 'payment_submitted' : 'reservation_created', true);
    }

    public function confirmation(Request $request, string $outlet, string $code): View
    {
        $outlet = $this->findOutlet($outlet);
        $validSignedLink = $request->hasValidSignature();
        abort_unless($validSignedLink || $this->canViewReservation($request, $outlet, $code), 404);

        $reservation = Reservation::with(['tables.area', 'items', 'latestPayment', 'qrToken', 'eventContent'])
            ->where('outlets_id', $outlet->outlets_id)
            ->where('reservation_code', $code)
            ->firstOrFail();

        // Tautan bertanda tangan dari email otomatis mengikat sesi agar pelanggan bisa unggah bukti/unduh QR dari perangkat mana pun.
        if ($validSignedLink) {
            $request->session()->put($this->confirmationKey($outlet->code), $reservation->reservation_code);
            $request->session()->put(GuestReservationController::SESSION_KEY, mb_strtolower($reservation->customer_email));
        }

        if (! $reservation->latestPayment) {
            $reservation->payments()->create([
                'payment_method' => 'bank_transfer',
                'bank_destination' => substr($this->settings->bankAccountNumber() ?: 'unconfigured', 0, 50),
                'amount' => $reservation->grand_total,
                'payment_status' => 'unpaid',
            ]);
            $reservation->load('latestPayment');
        }
        if (! $reservation->qrToken) {
            $reservationStart = Carbon::parse($reservation->reservation_date->toDateString() . ' ' . $reservation->start_time, config('reservation.timezone'));
            $reservation->qrToken()->create([
                'token' => Str::random(64),
                'valid_from' => $reservationStart,
                'valid_until' => Carbon::parse($reservation->reservation_date->toDateString() . ' ' . $reservation->end_time, config('reservation.timezone')),
                'is_active' => $reservation->reservation_status === 'confirmed',
            ]);
            $reservation->load('qrToken');
        }

        $qrDataUri = $reservation->qrToken?->token
            ? app(ReservationQrCode::class)->dataUri($reservation->qrToken->token)
            : null;

        return view('reservasi.konfirmasi', compact('outlet', 'reservation', 'qrDataUri'));
    }

    public function downloadQr(Request $request, string $outlet, string $code)
    {
        $outlet = $this->findOutlet($outlet);
        abort_unless($this->canViewReservation($request, $outlet, $code), 404);

        $reservation = Reservation::with(['qrToken', 'latestPayment'])
            ->where('outlets_id', $outlet->outlets_id)
            ->where('reservation_code', $code)
            ->firstOrFail();
        abort_unless($reservation->qrToken?->token, 404);
        abort_unless(
            in_array($reservation->reservation_status, ['confirmed', 'partially_arrived', 'checked_in'], true)
                && $reservation->latestPayment?->payment_status === 'paid'
                && $reservation->qrToken->is_active,
            403,
            'QR reservasi tersedia setelah pembayaran dikonfirmasi finance.',
        );

        $png = app(ReservationQrCode::class)->png($reservation->qrToken->token);

        return response()->streamDownload(
            static function () use ($png): void {
                echo $png;
            },
            $reservation->reservation_code . '-qr.png',
            ['Content-Type' => 'image/png', 'Cache-Control' => 'private, no-store'],
        );
    }

    public function uploadPaymentProof(Request $request, string $outlet, string $code): RedirectResponse
    {
        $outlet = $this->findOutlet($outlet);
        abort_unless($this->canViewReservation($request, $outlet, $code), 404);
        $validated = $request->validate([
            'bank_destination' => ['nullable', 'string', 'max:50'],
            'payment_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);
        $reservation = Reservation::where('outlets_id', $outlet->outlets_id)
            ->where('reservation_code', $code)
            ->firstOrFail();

        $tz = config('reservation.timezone', 'Asia/Jakarta');
        $activeBanks = collect($this->settings->bankAccounts(true));
        $chosenBankNumber = trim((string) ($validated['bank_destination'] ?? ''));

        $file = $validated['payment_proof'];
        $path = $file->store("payment-proofs/{$reservation->reservations_id}", 'local');
        if (! $path) {
            throw ValidationException::withMessages(['payment_proof' => __('confirm.err_proof_not_saved')]);
        }

        $oldPath = null;
        try {
            DB::transaction(function () use ($reservation, $tz, $activeBanks, $chosenBankNumber, $path, &$oldPath): void {
                $lockedRes = Reservation::whereKey($reservation->getKey())->lockForUpdate()->firstOrFail();
                abort_unless($lockedRes->reservation_status === 'pending_payment', 409, 'Reservasi ini tidak lagi menunggu pembayaran.');
                abort_if($lockedRes->payment_due_at?->isPast(), 409, 'Batas waktu pembayaran sudah berakhir dan meja telah dilepas. Silakan buat reservasi baru.');
                $endAt = Carbon::parse($lockedRes->reservation_date->toDateString() . ' ' . $lockedRes->end_time, $tz);
                abort_if($endAt->isPast(), 409, 'Jadwal reservasi ini sudah berlalu. Silakan buat reservasi baru.');
                abort_if(
                    $lockedRes->cancellationRequests()->where('status', 'pending')->exists(),
                    409,
                    'Reservasi ini sedang dalam proses pengajuan pembatalan.',
                );

                $payment = $lockedRes->payments()->latest('payments_id')->lockForUpdate()->firstOrFail();
                abort_unless(in_array($payment->payment_status, ['unpaid', 'rejected'], true), 409, 'Bukti pembayaran ini sedang atau sudah diverifikasi.');

                $bankDestination = $activeBanks->firstWhere('account_number', $chosenBankNumber)['account_number']
                    ?? $payment->bank_destination
                    ?? $this->settings->bankAccountNumber();

                $oldPath = $payment->proof_file_path;
                $payment->update([
                    'bank_destination' => substr((string) ($bankDestination ?: 'unconfigured'), 0, 50),
                    'proof_file_path' => $path,
                    'proof_uploaded_at' => now(),
                    'payment_status' => 'pending_verification',
                    'verified_at' => null,
                    'users_id_verified_by' => null,
                    'rejection_reason' => null,
                ]);
                // Bukti masuk: meja ditahan sampai finance konfirmasi (maks. 2 hari).
                $lockedRes->update(['payment_due_at' => now()->addHours($this->settings->verificationHoldHours())]);
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        if ($oldPath && $oldPath !== $path) {
            Storage::disk('local')->delete($oldPath);
        }

        $this->notifier->proofReceived($reservation->refresh());

        return redirect()->route('reservasi.confirmation', ['outlet' => $outlet->code, 'code' => $code])
            ->with('payment_submitted', true);
    }

        // Boleh membuka reservasi ini jika: (1) baru dibuat di sesi ini, atau
    // (2) pelanggan sudah terverifikasi lewat halaman Reservasi Saya dan reservasi itu miliknya.
    private function canViewReservation(Request $request, Outlet $outlet, string $code): bool
    {
        if ($request->session()->get($this->confirmationKey($outlet->code)) === $code) {
            return true;
        }

        $email = $request->session()->get(GuestReservationController::SESSION_KEY);
        if (! $email) {
            return false;
        }

        return Reservation::where('outlets_id', $outlet->outlets_id)
            ->where('reservation_code', $code)
            ->where('customer_email', $email)
            ->exists();
    }

    private function findOutlet(string $code): Outlet
    {
        $query = Outlet::where('code', $code);

        // Outlet nonaktif menutup reservasi baru, tetapi reservasi yang sudah ada tetap dapat dibuka.
        if (! request()->routeIs('reservasi.confirmation', 'reservasi.qr-download', 'reservasi.payment-proof')) {
            $query->where('is_active', true);
        }

        return $query->firstOrFail();
    }

    private function flowKey(string $outletCode): string
    {
        return 'reservation_flow.' . $outletCode;
    }

    private function confirmationKey(string $outletCode): string
    {
        return 'reservation_confirmation.' . $outletCode;
    }

    private function sessionHash(Request $request): string
    {
        return hash('sha256', (string) $request->session()->getId());
    }

    private function activeFlowHold(Request $request, Outlet $outlet, array $flow): ?ReservationHold
    {
        if (empty($flow['hold_id'])) {
            return null;
        }

        return ReservationHold::with('tables.area')
            ->where('reservation_holds_id', $flow['hold_id'])
            ->where('outlets_id', $outlet->outlets_id)
            ->where('session_token_hash', $this->sessionHash($request))
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->first();
    }

    private function releaseCurrentHold(Request $request, Outlet $outlet, array $flow): void
    {
        if (empty($flow['hold_id'])) {
            return;
        }

        ReservationHold::where('reservation_holds_id', $flow['hold_id'])
            ->where('outlets_id', $outlet->outlets_id)
            ->where('session_token_hash', $this->sessionHash($request))
            ->where('status', 'active')
            ->update(['status' => 'released']);
    }
}
