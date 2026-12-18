<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Outlet;
use App\Models\OutletContent;
use App\Models\Table;
use App\Services\OutletAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class TableController extends Controller
{
    public function index(Request $request)
    {
        // Semua outlet (termasuk yang nonaktif), Novotel paling atas.
        $outletQuery = Outlet::ordered();
        app(OutletAccess::class)->scope($outletQuery, $request->user());
        $outlets = $outletQuery->get();
        $outlet  = $outlets->firstWhere('outlets_id', (int) $request->query('outlet')) ?? $outlets->first();

        abort_if(! $outlet, 404, __('manager.no_outlet'));

        $areas = $outlet->areas()->orderBy('name')->get();
        $events = OutletContent::query()
            ->where('outlets_id', $outlet->outlets_id)
            ->where('content_type', 'event')
            ->orderByDesc('updated_at')
            ->get();

        $selectedEvent = $request->filled('event')
            ? $events->firstWhere('outlet_contents_id', (int) $request->query('event'))
            : null;

        if ($selectedEvent) {
            $area = null;
            $tables = Table::query()
                ->where('outlets_id', $outlet->outlets_id)
                ->where('outlet_contents_id', $selectedEvent->outlet_contents_id)
                ->with(['area', 'eventContent'])
                ->orderBy('table_code')
                ->get();
        } else {
            $area = $areas->firstWhere('areas_id', (int) $request->query('area')) ?? $areas->first();
            $tables = $area
                ? $area->allAreaTables()->with(['area', 'eventContent'])->orderBy('table_code')->get()
                : collect();
        }

        return view('manager.tables.index', compact('outlets', 'outlet', 'areas', 'area', 'events', 'selectedEvent', 'tables'));
    }

    public function store(Request $request): RedirectResponse
    {
        $outletId = (int) $request->input('outlets_id');
        app(OutletAccess::class)->assertCanAccess($request->user(), $outletId);

        $data = $request->validate([
            'outlets_id'         => ['required', 'integer', 'exists:outlets,outlets_id'],
            'visibility'         => ['nullable', Rule::in([Table::VISIBILITY_PUBLIC, Table::VISIBILITY_EVENT_ONLY, Table::VISIBILITY_BOTH])],
            'booking_unit'       => ['nullable', Rule::in([Table::UNIT_TABLE, Table::UNIT_SEAT])],
            'outlet_contents_id' => ['nullable', 'integer', Rule::exists('outlet_contents', 'outlet_contents_id')->where('outlets_id', $outletId)->where('content_type', 'event')],
            'areas_id'           => ['nullable', 'integer', Rule::exists('areas', 'areas_id')->where('outlets_id', $outletId)],
            'table_code'         => ['required', 'string', 'max:255'],
            'capacity'           => ['required', 'integer', 'min:1', 'max:100'],
            'min_capacity'       => ['required', 'integer', 'min:1', 'lte:capacity'],
            'position_x'         => ['nullable', 'numeric', 'between:0,100'],
            'position_y'         => ['nullable', 'numeric', 'between:0,100'],
        ], [
            'min_capacity.lte' => __('manager.v_min_lte'),
            'areas_id.exists'  => __('manager.v_area_exists'),
        ]);

        $bookingUnit = $data['booking_unit'] ?? Table::UNIT_TABLE;
        $visibility = $data['visibility'] ?? Table::VISIBILITY_PUBLIC;
        if ($bookingUnit === Table::UNIT_SEAT) {
            $visibility = Table::VISIBILITY_EVENT_ONLY;
        }
        $eventId = $visibility === Table::VISIBILITY_PUBLIC ? null : ($data['outlet_contents_id'] ?? null);
        if ($visibility !== Table::VISIBILITY_PUBLIC && ! $eventId) {
            return back()->withErrors(['outlet_contents_id' => 'Pilih event untuk meja/kursi khusus event.'])->withInput();
        }
        if ($visibility === Table::VISIBILITY_PUBLIC && empty($data['areas_id'])) {
            return back()->withErrors(['areas_id' => __('manager.v_area_exists')])->withInput();
        }

        $rawCode = trim($data['table_code']);
        $codes = Table::expandCodes($rawCode);

        if (count($codes) > Table::MAX_BATCH) {
            return back()->withErrors(['table_code' => __('manager.max_tables_batch', ['max' => Table::MAX_BATCH])])->withInput();
        }
        foreach ($codes as $codeItem) {
            if (strlen($codeItem) > 32) {
                return back()->withErrors(['table_code' => 'Setiap kode meja/kursi maksimal 32 karakter.'])->withInput();
            }
        }

        $dupQuery = fn () => Table::where('outlets_id', $outletId)
            ->when($eventId === null, fn ($q) => $q->whereNull('outlet_contents_id'), fn ($q) => $q->where('outlet_contents_id', $eventId));

        if (count($codes) === 1) {
            if ($dupQuery()->where('table_code', $codes[0])->exists()) {
                return back()->withErrors(['table_code' => __('manager.v_code_unique')])->withInput();
            }
        }

        $existing = $dupQuery()->whereIn('table_code', $codes)->pluck('table_code')->all();
        $toCreate = array_values(array_diff($codes, $existing));

        if (! $toCreate) {
            return back()->withErrors(['table_code' => __('manager.all_table_codes_exist')])->withInput();
        }

        $isActive = $request->boolean('is_active');
        $posX = (float) ($data['position_x'] ?? 50);
        $posY = (float) ($data['position_y'] ?? 50);
        $lastTable = null;

        foreach ($toCreate as $code) {
            $lastTable = Table::create([
                'outlets_id'         => $outletId,
                'areas_id'           => ! empty($data['areas_id']) ? (int) $data['areas_id'] : null,
                'outlet_contents_id' => $eventId ? (int) $eventId : null,
                'visibility'         => $visibility,
                'booking_unit'       => $bookingUnit,
                'table_code'         => $code,
                'capacity'           => (int) $data['capacity'],
                'min_capacity'       => (int) $data['min_capacity'],
                'position_x'         => $posX,
                'position_y'         => $posY,
                'is_active'          => $isActive,
            ]);
        }

        if ($eventId) {
            $ev = OutletContent::find($eventId);
            if ($ev) {
                $ev->update(['uses_custom_layout' => true]);
                $ev->syncSeatBookingMode();
            }
        }

        $message = count($toCreate) === 1
            ? __('manager.tbl_added')
            : count($toCreate) . ' meja berhasil ditambahkan' . (count($existing) ? ' (' . count($existing) . ' sudah ada dilewati).' : '.');

        return $this->backTo($lastTable, $message, null, $request->input('return_event'));
    }

    public function update(Request $request, Table $table): RedirectResponse
    {
        app(OutletAccess::class)->assertCanAccess($request->user(), (int) $table->outlets_id);
        $data = $this->validated($request, $table);
        app(OutletAccess::class)->assertCanAccess($request->user(), (int) $data['outlets_id']);

        $structural = ['outlets_id', 'areas_id', 'table_code', 'capacity', 'min_capacity', 'visibility', 'booking_unit', 'outlet_contents_id'];
        if ($table->hasActiveBookings() && collect($structural)->contains(fn ($key) => (string) $table->{$key} !== (string) $data[$key])) {
            return $this->backTo($table, null, 'Meja/kursi sedang digunakan pada reservasi atau hold aktif; kode, area, outlet, visibilitas, tipe unit, event, dan kapasitasnya tidak dapat diubah sebelum reservasi selesai.', $request->input('return_event'));
        }
        if ($table->hasActiveHolds() && ! $data['is_active'] && $table->is_active) {
            return $this->backTo($table, null, 'Meja/kursi sedang dalam proses hold pemesanan aktif sehingga tidak dapat dinonaktifkan saat ini.', $request->input('return_event'));
        }

        $oldEventId = $table->outlet_contents_id;
        $table->update($data);

        if (! empty($data['outlet_contents_id'])) {
            $ev = OutletContent::find($data['outlet_contents_id']);
            if ($ev) {
                $ev->update(['uses_custom_layout' => true]);
                $ev->syncSeatBookingMode();
            }
        }
        if ($oldEventId && (int) $oldEventId !== (int) ($data['outlet_contents_id'] ?? 0)) {
            OutletContent::find($oldEventId)?->syncSeatBookingMode();
        }

        return $this->backTo($table, __('manager.tbl_updated'), null, $request->input('return_event'));
    }

    public function destroy(Request $request, Table $table): RedirectResponse
    {
        app(OutletAccess::class)->assertCanAccess($request->user(), (int) $table->outlets_id);
        if ($table->hasActiveBookings()) {
            return $this->backTo($table, null, 'Meja/kursi ' . $table->table_code . ' sedang digunakan pada reservasi atau hold aktif sehingga tidak dapat dihapus. Nonaktifkan saja atau tunggu hingga reservasi selesai.', $request->input('return_event'));
        }

        $eventId = $table->outlet_contents_id;
        $redirect = $this->backTo($table, __('manager.tbl_deleted'), null, $request->input('return_event'));
        if ($table->reservations()->exists() || $table->reservationHolds()->exists()) {
            $table->update(['is_active' => false]);
            $table->delete();
        } else {
            $table->forceDelete();
        }
        if ($eventId) {
            OutletContent::find($eventId)?->syncSeatBookingMode();
        }

        return $redirect;
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'table_ids' => ['required', 'array', 'min:1'],
            'table_ids.*' => ['required', 'integer'],
        ], [
            'table_ids.required' => 'Pilih minimal satu meja/kursi untuk dihapus.',
        ]);

        $tables = Table::whereIn('tables_id', $data['table_ids'])->get();
        if ($tables->isEmpty()) {
            return back()->with('error', 'Meja/kursi yang dipilih tidak ditemukan.');
        }

        $access = app(OutletAccess::class);
        foreach ($tables as $table) {
            $access->assertCanAccess($request->user(), (int) $table->outlets_id);
        }

        $deleted = 0;
        $skippedCodes = [];

        $affectedEventIds = [];
        DB::transaction(function () use ($tables, &$deleted, &$skippedCodes, &$affectedEventIds): void {
            foreach ($tables as $table) {
                if ($table->hasActiveBookings()) {
                    $skippedCodes[] = $table->table_code;
                    continue;
                }

                if ($table->outlet_contents_id) {
                    $affectedEventIds[] = (int) $table->outlet_contents_id;
                }
                if ($table->reservations()->exists() || $table->reservationHolds()->exists()) {
                    $table->update(['is_active' => false]);
                    $table->delete();
                } else {
                    $table->forceDelete();
                }
                $deleted++;
            }
            foreach (array_unique($affectedEventIds) as $evId) {
                OutletContent::find($evId)?->syncSeatBookingMode();
            }
        });

        if ($deleted === 0) {
            return back()->with('error', 'Tidak ada meja/kursi yang dapat dihapus karena semuanya sedang terpakai reservasi/hold aktif (' . implode(', ', array_slice($skippedCodes, 0, 10)) . ').');
        }

        $msg = "{$deleted} meja/kursi berhasil dihapus.";
        if ($skippedCodes !== []) {
            $msg .= ' ' . count($skippedCodes) . ' dilewati karena ada reservasi/hold aktif (' . implode(', ', array_slice($skippedCodes, 0, 8)) . ').';
        }

        return back()->with('success', $msg);
    }

    public function storeEventFloorPlan(Request $request, OutletContent $outletContent): RedirectResponse
    {
        app(OutletAccess::class)->assertCanAccess($request->user(), (int) $outletContent->outlets_id);
        abort_unless($outletContent->content_type === 'event', 404);

        $request->validate([
            'floor_plan' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($outletContent->custom_floor_plan_path && Storage::disk('public')->exists($outletContent->custom_floor_plan_path)) {
            Storage::disk('public')->delete($outletContent->custom_floor_plan_path);
        }

        $path = $request->file('floor_plan')->store('event-floorplans', 'public');
        $outletContent->update([
            'uses_custom_layout' => true,
            'custom_floor_plan_path' => $path,
        ]);

        return redirect()
            ->route('manager.tables.index', ['outlet' => $outletContent->outlets_id, 'event' => $outletContent->outlet_contents_id])
            ->with('success', 'Denah event berhasil diunggah.');
    }

    public function destroyEventFloorPlan(Request $request, OutletContent $outletContent): RedirectResponse
    {
        app(OutletAccess::class)->assertCanAccess($request->user(), (int) $outletContent->outlets_id);
        if ($outletContent->custom_floor_plan_path && Storage::disk('public')->exists($outletContent->custom_floor_plan_path)) {
            Storage::disk('public')->delete($outletContent->custom_floor_plan_path);
        }
        $outletContent->update(['custom_floor_plan_path' => null]);

        return redirect()
            ->route('manager.tables.index', ['outlet' => $outletContent->outlets_id, 'event' => $outletContent->outlet_contents_id])
            ->with('success', 'Denah event dihapus.');
    }

    public function updateAreaSmoking(Request $request, Area $area): RedirectResponse
    {
        app(OutletAccess::class)->assertCanAccess($request->user(), (int) $area->outlets_id);

        $data = $request->validate([
            'smoking_type' => ['nullable', 'string', Rule::in([Area::SMOKING_FREE, Area::SMOKING_AREA])],
        ]);

        $newType = ($data['smoking_type'] ?? '') !== '' ? $data['smoking_type'] : null;
        $oldType = $area->smoking_type;

        if ($newType !== $oldType) {
            DB::transaction(function () use ($area, $newType, $oldType, $request): void {
                $area->update(['smoking_type' => $newType]);

                DB::table('audit_logs')->insert([
                    'users_id'    => auth()->id(),
                    'action'      => 'area_smoking_updated',
                    'entity_type' => 'area',
                    'entity_id'   => $area->areas_id,
                    'old_values'  => json_encode(['smoking_type' => $oldType]),
                    'new_values'  => json_encode(['smoking_type' => $newType]),
                    'ip_address'  => $request->ip(),
                    'user_agent'  => (string) $request->userAgent(),
                    'created_at'  => now(),
                ]);
            });
        }

        $label = $area->fresh()->smokingLabel() ?? 'Belum ditandai';

        return redirect()
            ->route('manager.tables.index', ['outlet' => $area->outlets_id, 'area' => $area->areas_id])
            ->with('success', 'Status ruangan "' . $area->name . '" diperbarui menjadi: ' . $label . '.');
    }

    private function validated(Request $request, ?Table $table = null): array
    {
        $outletId = (int) $request->input('outlets_id');

        $data = $request->validate([
            'outlets_id'         => ['required', 'integer', 'exists:outlets,outlets_id'],
            'visibility'         => ['nullable', Rule::in([Table::VISIBILITY_PUBLIC, Table::VISIBILITY_EVENT_ONLY, Table::VISIBILITY_BOTH])],
            'booking_unit'       => ['nullable', Rule::in([Table::UNIT_TABLE, Table::UNIT_SEAT])],
            'outlet_contents_id' => ['nullable', 'integer', Rule::exists('outlet_contents', 'outlet_contents_id')->where('outlets_id', $outletId)->where('content_type', 'event')->whereNull('deleted_at')],
            'areas_id'           => ['nullable', 'integer', Rule::exists('areas', 'areas_id')->where('outlets_id', $outletId)],
            'table_code'         => ['required', 'string', 'max:32'],
            'capacity'           => ['required', 'integer', 'min:1', 'max:100'],
            'min_capacity'       => ['required', 'integer', 'min:1', 'lte:capacity'],
            'position_x'         => ['nullable', 'numeric', 'between:0,100'],
            'position_y'         => ['nullable', 'numeric', 'between:0,100'],
        ], [
            'min_capacity.lte' => __('manager.v_min_lte'),
            'areas_id.exists'  => __('manager.v_area_exists'),
        ]);

        $bookingUnit = $data['booking_unit'] ?? Table::UNIT_TABLE;
        $visibility = $data['visibility'] ?? Table::VISIBILITY_PUBLIC;
        if ($bookingUnit === Table::UNIT_SEAT) {
            $visibility = Table::VISIBILITY_EVENT_ONLY;
        }
        $eventId = $visibility === Table::VISIBILITY_PUBLIC ? null : ($data['outlet_contents_id'] ?? null);
        if ($visibility !== Table::VISIBILITY_PUBLIC && ! $eventId) {
            throw \Illuminate\Validation\ValidationException::withMessages(['outlet_contents_id' => 'Pilih event untuk meja/kursi khusus event.']);
        }
        if ($visibility === Table::VISIBILITY_PUBLIC && empty($data['areas_id'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['areas_id' => __('manager.v_area_exists')]);
        }

        $dupExists = Table::where('outlets_id', $outletId)
            ->when($eventId === null, fn ($q) => $q->whereNull('outlet_contents_id'), fn ($q) => $q->where('outlet_contents_id', $eventId))
            ->where('table_code', trim($data['table_code']))
            ->when($table, fn ($q) => $q->where('tables_id', '<>', $table->tables_id))
            ->exists();
        if ($dupExists) {
            throw \Illuminate\Validation\ValidationException::withMessages(['table_code' => __('manager.v_code_unique')]);
        }

        $data['areas_id'] = ! empty($data['areas_id']) ? (int) $data['areas_id'] : null;
        $data['outlet_contents_id'] = $eventId ? (int) $eventId : null;
        $data['visibility'] = $visibility;
        $data['booking_unit'] = $bookingUnit;
        $data['position_x'] = $data['position_x'] ?? ($table?->position_x ?? 50);
        $data['position_y'] = $data['position_y'] ?? ($table?->position_y ?? 50);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function backTo(Table $table, ?string $success = null, ?string $error = null, mixed $returnEvent = null): RedirectResponse
    {
        $params = ['outlet' => $table->outlets_id];
        if ($returnEvent) {
            $params['event'] = (int) $returnEvent;
        } elseif ($table->areas_id) {
            $params['area'] = $table->areas_id;
        } elseif ($table->outlet_contents_id) {
            $params['event'] = $table->outlet_contents_id;
        }

        $redirect = redirect()->route('manager.tables.index', $params);

        return $success ? $redirect->with('success', $success) : $redirect->with('error', $error);
    }
}
