<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Outlet;
use App\Models\OutletContent;
use App\Models\Table;
use App\Services\AdminAuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TableController extends Controller
{
    public function index(Request $request): View
    {
        $outlets = Outlet::ordered()->get();
        $outlet = $outlets->firstWhere('outlets_id', $request->integer('outlet')) ?? $outlets->first();
        $areas = $outlet ? $outlet->areas()->orderBy('name')->get() : collect();
        $events = $outlet
            ? OutletContent::where('outlets_id', $outlet->outlets_id)->where('content_type', 'event')->orderByDesc('updated_at')->get()
            : collect();
        $selectedEvent = $request->filled('event')
            ? $events->firstWhere('outlet_contents_id', $request->integer('event'))
            : null;

        if ($selectedEvent && $outlet) {
            $area = null;
            $tables = Table::query()
                ->where('outlets_id', $outlet->outlets_id)
                ->where('outlet_contents_id', $selectedEvent->outlet_contents_id)
                ->with(['area', 'eventContent'])
                ->orderBy('table_code')
                ->get();
        } else {
            $area = $areas->firstWhere('areas_id', $request->integer('area')) ?? $areas->first();
            $tables = $area
                ? $area->allAreaTables()->with(['area', 'eventContent'])->orderBy('table_code')->get()
                : collect();
        }

        return view('admin.tables', compact('outlets', 'outlet', 'areas', 'area', 'events', 'selectedEvent', 'tables'));
    }

    public function store(Request $request, AdminAuditLogger $audit): RedirectResponse
    {
        $outletId = (int) $request->input('outlets_id');
        $data = $request->validate([
            'outlets_id'         => ['required', 'integer', 'exists:outlets,outlets_id'],
            'visibility'         => ['nullable', Rule::in([Table::VISIBILITY_PUBLIC, Table::VISIBILITY_EVENT_ONLY, Table::VISIBILITY_BOTH])],
            'booking_unit'       => ['nullable', Rule::in([Table::UNIT_TABLE, Table::UNIT_SEAT])],
            'outlet_contents_id' => ['nullable', 'integer', Rule::exists('outlet_contents', 'outlet_contents_id')->where('outlets_id', $outletId)->where('content_type', 'event')->whereNull('deleted_at')],
            'areas_id'           => ['nullable', 'integer', Rule::exists('areas', 'areas_id')->where('outlets_id', $outletId)],
            'table_code'         => ['required', 'string', 'max:255'],
            'capacity'           => ['required', 'integer', 'min:1', 'max:100'],
            'min_capacity'       => ['required', 'integer', 'min:1', 'lte:capacity'],
            'position_x'         => ['nullable', 'numeric', 'between:0,100'],
            'position_y'         => ['nullable', 'numeric', 'between:0,100'],
        ], [
            'min_capacity.lte' => 'Kapasitas minimum tidak boleh lebih besar dari kapasitas.',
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
            return back()->withErrors(['areas_id' => 'Area wajib dipilih untuk meja publik.'])->withInput();
        }

        $rawCode = trim($data['table_code']);
        $codes = Table::expandCodes($rawCode);

        if (count($codes) > Table::MAX_BATCH) {
            return back()->withErrors(['table_code' => __('admin.max_tables_batch', ['max' => Table::MAX_BATCH])])->withInput();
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
                return back()->withErrors(['table_code' => __('admin.table_code_exists', ['code' => $codes[0]])])->withInput();
            }
        }

        $existing = $dupQuery()->whereIn('table_code', $codes)->pluck('table_code')->all();
        $toCreate = array_values(array_diff($codes, $existing));

        if (! $toCreate) {
            return back()->withErrors(['table_code' => __('admin.all_table_codes_exist')])->withInput();
        }

        $isActive = $request->boolean('is_active');
        $posX = (float) ($data['position_x'] ?? 50);
        $posY = (float) ($data['position_y'] ?? 50);

        $lastTable = DB::transaction(function () use ($toCreate, $outletId, $data, $eventId, $visibility, $bookingUnit, $posX, $posY, $isActive, $request, $audit): Table {
            $last = null;
            foreach ($toCreate as $code) {
                $last = Table::create([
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
                $audit->record($request, 'admin_table_created', 'table', $last->tables_id, null, $this->snapshot($last));
            }
            if ($eventId) {
                $ev = OutletContent::find($eventId);
                if ($ev) {
                    $ev->update(['uses_custom_layout' => true]);
                    $ev->syncSeatBookingMode();
                }
            }

            return $last;
        });

        $message = count($toCreate) === 1
            ? 'Meja berhasil ditambahkan.'
            : count($toCreate) . ' meja berhasil ditambahkan' . (count($existing) ? ' (' . count($existing) . ' sudah ada dilewati).' : '.');

        $params = ['outlet' => $lastTable->outlets_id];
        if ($request->filled('return_event')) {
            $params['event'] = (int) $request->input('return_event');
        } elseif ($lastTable->areas_id) {
            $params['area'] = $lastTable->areas_id;
        } elseif ($lastTable->outlet_contents_id) {
            $params['event'] = $lastTable->outlet_contents_id;
        }

        return redirect()->route('admin.tables.index', $params)->with('success', $message);
    }

    public function update(Request $request, Table $table, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $this->validated($request, $table);
        $old = $this->snapshot($table);
        $structural = ['outlets_id', 'areas_id', 'table_code', 'capacity', 'min_capacity', 'visibility', 'booking_unit', 'outlet_contents_id'];
        if ($table->hasActiveBookings() && collect($structural)->contains(fn ($key) => (string) $table->{$key} !== (string) $data[$key])) {
            return back()->withInput()->with('error', 'Meja/kursi sedang terpakai pada reservasi atau hold aktif; kode, area, outlet, visibilitas, tipe unit, event, dan kapasitasnya tidak dapat diubah sebelum reservasi selesai.');
        }
        if ($table->hasActiveHolds() && ! $data['is_active'] && $table->is_active) {
            return back()->withInput()->with('error', 'Meja/kursi sedang dalam proses hold pemesanan aktif sehingga tidak dapat dinonaktifkan saat ini.');
        }

        $oldEventId = $table->outlet_contents_id;
        DB::transaction(function () use ($table, $data, $request, $audit, $old, $oldEventId): void {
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
            $audit->record($request, 'admin_table_updated', 'table', $table->tables_id, $old, $this->snapshot($table->fresh()));
        });

        $params = ['outlet' => $table->outlets_id];
        if ($request->filled('return_event')) {
            $params['event'] = (int) $request->input('return_event');
        } elseif ($table->areas_id) {
            $params['area'] = $table->areas_id;
        } elseif ($table->outlet_contents_id) {
            $params['event'] = $table->outlet_contents_id;
        }

        return redirect()->route('admin.tables.index', $params)->with('success', 'Data meja berhasil diperbarui.');
    }

    public function destroy(Request $request, Table $table, AdminAuditLogger $audit): RedirectResponse
    {
        if ($table->hasActiveBookings()) {
            return back()->with('error', 'Meja/kursi ' . $table->table_code . ' sedang digunakan pada reservasi atau hold aktif sehingga tidak dapat dihapus. Nonaktifkan saja atau tunggu hingga reservasi selesai.');
        }

        $outletId = $table->outlets_id;
        $areaId = $table->areas_id;
        $eventId = $table->outlet_contents_id;
        $old = $this->snapshot($table);
        $hasHistory = $table->reservations()->exists() || $table->reservationHolds()->exists();

        DB::transaction(function () use ($table, $request, $audit, $old, $hasHistory, $eventId): void {
            $id = (int) $table->tables_id;
            if ($hasHistory) {
                $table->update(['is_active' => false]);
                $table->delete();
            } else {
                $table->forceDelete();
            }
            if ($eventId) {
                OutletContent::find($eventId)?->syncSeatBookingMode();
            }
            $audit->record($request, 'admin_table_deleted', 'table', $id, $old, null);
        });

        $params = ['outlet' => $outletId];
        if ($request->filled('return_event')) {
            $params['event'] = (int) $request->input('return_event');
        } elseif ($areaId) {
            $params['area'] = $areaId;
        } elseif ($eventId) {
            $params['event'] = $eventId;
        }

        return redirect()
            ->route('admin.tables.index', $params)
            ->with('success', 'Meja/kursi berhasil dihapus.');
    }

    public function bulkDestroy(Request $request, AdminAuditLogger $audit): RedirectResponse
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

        $deleted = 0;
        $skippedCodes = [];

        $affectedEventIds = [];
        DB::transaction(function () use ($tables, $request, $audit, &$deleted, &$skippedCodes, &$affectedEventIds): void {
            foreach ($tables as $table) {
                if ($table->hasActiveBookings()) {
                    $skippedCodes[] = $table->table_code;
                    continue;
                }

                $id = (int) $table->tables_id;
                if ($table->outlet_contents_id) {
                    $affectedEventIds[] = (int) $table->outlet_contents_id;
                }
                $old = $this->snapshot($table);
                if ($table->reservations()->exists() || $table->reservationHolds()->exists()) {
                    $table->update(['is_active' => false]);
                    $table->delete();
                } else {
                    $table->forceDelete();
                }
                $audit->record($request, 'admin_table_deleted', 'table', $id, $old, null);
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

    public function storeFloorPlan(Request $request, Area $area, AdminAuditLogger $audit): RedirectResponse
    {
        $request->validate([
            'floor_plan' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $oldPath = $area->floor_plan_path;
        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        $path = $request->file('floor_plan')->store('floor-plans', 'public');
        DB::transaction(function () use ($area, $path, $oldPath, $request, $audit): void {
            $area->update(['floor_plan_path' => $path]);
            $audit->record($request, 'admin_floorplan_updated', 'area', $area->areas_id, ['floor_plan_path' => $oldPath], ['floor_plan_path' => $path]);
        });

        return redirect()
            ->route('admin.tables.index', ['outlet' => $area->outlets_id, 'area' => $area->areas_id])
            ->with('success', 'Gambar denah area berhasil diperbarui.');
    }

    public function destroyFloorPlan(Request $request, Area $area, AdminAuditLogger $audit): RedirectResponse
    {
        $oldPath = $area->floor_plan_path;
        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
            DB::transaction(function () use ($area, $oldPath, $request, $audit): void {
                $area->update(['floor_plan_path' => null]);
                $audit->record($request, 'admin_floorplan_deleted', 'area', $area->areas_id, ['floor_plan_path' => $oldPath], ['floor_plan_path' => null]);
            });
        }

        return redirect()
            ->route('admin.tables.index', ['outlet' => $area->outlets_id, 'area' => $area->areas_id])
            ->with('success', 'Gambar denah area telah dihapus.');
    }

    public function updateAreaSmoking(Request $request, Area $area, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'smoking_type' => ['nullable', 'string', Rule::in([Area::SMOKING_FREE, Area::SMOKING_AREA])],
        ]);

        $newType = ($data['smoking_type'] ?? '') !== '' ? $data['smoking_type'] : null;
        $oldType = $area->smoking_type;

        if ($newType !== $oldType) {
            DB::transaction(function () use ($area, $newType, $oldType, $request, $audit): void {
                $area->update(['smoking_type' => $newType]);
                $audit->record($request, 'admin_area_smoking_updated', 'area', (int) $area->areas_id, ['smoking_type' => $oldType], ['smoking_type' => $newType]);
            });
        }

        $label = $area->fresh()->smokingLabel() ?? 'Belum ditandai';

        return redirect()
            ->route('admin.tables.index', ['outlet' => $area->outlets_id, 'area' => $area->areas_id])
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
            'is_active'          => ['nullable', 'boolean'],
        ], [
            'min_capacity.lte' => 'Kapasitas minimum tidak boleh lebih besar dari kapasitas.',
        ]);

        $bookingUnit = $data['booking_unit'] ?? Table::UNIT_TABLE;
        $visibility = $data['visibility'] ?? Table::VISIBILITY_PUBLIC;
        if ($bookingUnit === Table::UNIT_SEAT) {
            $visibility = Table::VISIBILITY_EVENT_ONLY;
        }
        $eventId = $visibility === Table::VISIBILITY_PUBLIC ? null : ($data['outlet_contents_id'] ?? null);
        if ($visibility !== Table::VISIBILITY_PUBLIC && ! $eventId) {
            throw ValidationException::withMessages(['outlet_contents_id' => 'Pilih event untuk meja/kursi khusus event.']);
        }
        if ($visibility === Table::VISIBILITY_PUBLIC && empty($data['areas_id'])) {
            throw ValidationException::withMessages(['areas_id' => 'Area wajib dipilih untuk meja publik.']);
        }

        $dupExists = Table::where('outlets_id', $outletId)
            ->when($eventId === null, fn ($q) => $q->whereNull('outlet_contents_id'), fn ($q) => $q->where('outlet_contents_id', $eventId))
            ->where('table_code', trim($data['table_code']))
            ->when($table, fn ($q) => $q->where('tables_id', '<>', $table->tables_id))
            ->exists();
        if ($dupExists) {
            throw ValidationException::withMessages(['table_code' => __('admin.table_code_exists', ['code' => trim($data['table_code'])])]);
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

    public function storeEventFloorPlan(Request $request, OutletContent $outletContent, AdminAuditLogger $audit): RedirectResponse
    {
        abort_unless($outletContent->content_type === 'event', 404);
        $request->validate(['floor_plan' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);

        $oldPath = $outletContent->custom_floor_plan_path;
        $path = $request->file('floor_plan')->store('event-floorplans', 'public');
        DB::transaction(function () use ($outletContent, $path, $oldPath, $request, $audit): void {
            $outletContent->update(['uses_custom_layout' => true, 'custom_floor_plan_path' => $path]);
            $audit->record($request, 'admin_event_floorplan_updated', 'outlet_content', (int) $outletContent->outlet_contents_id, ['custom_floor_plan_path' => $oldPath], ['custom_floor_plan_path' => $path]);
        });
        if ($oldPath && $oldPath !== $path && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()
            ->route('admin.tables.index', ['outlet' => $outletContent->outlets_id, 'event' => $outletContent->outlet_contents_id])
            ->with('success', 'Denah event berhasil diunggah.');
    }

    public function destroyEventFloorPlan(Request $request, OutletContent $outletContent, AdminAuditLogger $audit): RedirectResponse
    {
        $oldPath = $outletContent->custom_floor_plan_path;
        DB::transaction(function () use ($outletContent, $oldPath, $request, $audit): void {
            $outletContent->update(['custom_floor_plan_path' => null]);
            $audit->record($request, 'admin_event_floorplan_deleted', 'outlet_content', (int) $outletContent->outlet_contents_id, ['custom_floor_plan_path' => $oldPath], null);
        });
        if ($oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()
            ->route('admin.tables.index', ['outlet' => $outletContent->outlets_id, 'event' => $outletContent->outlet_contents_id])
            ->with('success', 'Denah event dihapus.');
    }

    private function snapshot(Table $table): array
    {
        return $table->only(['outlets_id', 'areas_id', 'outlet_contents_id', 'visibility', 'booking_unit', 'table_code', 'capacity', 'min_capacity', 'position_x', 'position_y', 'is_active']);
    }
}
