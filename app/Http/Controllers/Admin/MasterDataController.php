<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Outlet;
use App\Services\AdminAuditLogger;
use App\Services\WebpImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    public function index(): View
    {
        return view('admin.outlets', [
            'outlets' => Outlet::query()
                ->with(['areas' => fn ($q) => $q->withCount('allAreaTables as tables_count')->orderBy('name')])
                ->withCount(['tables', 'reservations'])
                ->ordered()
                ->get(),
        ]);
    }

    public function storeOutlet(Request $request, AdminAuditLogger $audit, WebpImageStorage $images): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:20', 'alpha_dash', 'unique:outlets,code'],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:20'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        if ($request->hasFile('image')) $data['image_path'] = $images->store($request->file('image'), 'outlet-images');
        unset($data['image']);

        DB::transaction(function () use ($data, $request, $audit): Outlet {
            $outlet = Outlet::create($data + ['is_active' => true]);
            $audit->record($request, 'admin_outlet_created', 'outlet', $outlet->outlets_id, null, $outlet->only(['name', 'code', 'address', 'phone', 'image_path', 'is_active']));
            return $outlet;
        });

        return back()->with('success', 'Outlet berhasil ditambahkan.');
    }

    public function updateOutlet(Request $request, Outlet $outlet, AdminAuditLogger $audit, WebpImageStorage $images): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('outlets', 'code')->ignore($outlet->outlets_id, 'outlets_id')],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:20'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $oldImagePath = $outlet->image_path;
        if ($request->hasFile('image')) $data['image_path'] = $images->store($request->file('image'), 'outlet-images');
        unset($data['image']);

        $old = $outlet->only(['name', 'code', 'address', 'phone', 'image_path']);
        DB::transaction(function () use ($outlet, $data, $old, $request, $audit): void {
            $outlet->update($data);
            $audit->record($request, 'admin_outlet_updated', 'outlet', (int) $outlet->outlets_id, $old, $outlet->only(['name', 'code', 'address', 'phone', 'image_path']));
        });
        if ($request->hasFile('image') && $oldImagePath) \Illuminate\Support\Facades\Storage::disk('public')->delete($oldImagePath);

        return back()->with('success', 'Data outlet ' . $outlet->name . ' berhasil diperbarui.');
    }

    public function toggleOutlet(Request $request, Outlet $outlet, AdminAuditLogger $audit): RedirectResponse
    {
        $request->validate(['is_active' => ['required', 'boolean']]);
        $activate = $request->boolean('is_active');
        $old = ['is_active' => (bool) $outlet->is_active];

        if ((bool) $outlet->is_active !== $activate) {
            DB::transaction(function () use ($outlet, $activate, $old, $request, $audit): void {
                $outlet->update(['is_active' => $activate]);
                $audit->record(
                    $request,
                    $activate ? 'admin_outlet_activated' : 'admin_outlet_deactivated',
                    'outlet',
                    (int) $outlet->outlets_id,
                    $old,
                    ['is_active' => $activate, 'name' => $outlet->name],
                );
            });
        }

        return back()->with('success', 'Outlet ' . $outlet->name . ' berhasil ' . ($activate ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function storeArea(Request $request, AdminAuditLogger $audit): RedirectResponse
    {
        $outletId = (int) $request->input('outlets_id');
        $data = $request->validate([
            'outlets_id' => ['required', 'integer', 'exists:outlets,outlets_id'],
            'name' => ['required', 'string', 'max:50', Rule::unique('areas', 'name')->where('outlets_id', $outletId)],
            'description' => ['nullable', 'string', 'max:255'],
            'smoking_type' => ['nullable', 'string', Rule::in([Area::SMOKING_FREE, Area::SMOKING_AREA])],
        ]);
        $data['smoking_type'] = ($data['smoking_type'] ?? '') !== '' ? $data['smoking_type'] : null;

        DB::transaction(function () use ($data, $request, $audit): Area {
            $area = Area::create($data + ['is_active' => true]);
            $audit->record($request, 'admin_area_created', 'area', $area->areas_id, null, $area->only(['outlets_id', 'name', 'description', 'smoking_type', 'is_active']));
            return $area;
        });

        return back()->with('success', 'Area berhasil ditambahkan.');
    }

    public function updateArea(Request $request, Area $area, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('areas', 'name')->where('outlets_id', $area->outlets_id)->ignore($area->areas_id, 'areas_id')],
            'description' => ['nullable', 'string', 'max:255'],
            'smoking_type' => ['nullable', 'string', Rule::in([Area::SMOKING_FREE, Area::SMOKING_AREA])],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['smoking_type'] = ($data['smoking_type'] ?? '') !== '' ? $data['smoking_type'] : null;
        $data['is_active'] = $request->boolean('is_active');

        if (! $data['is_active'] && $area->is_active) {
            $hasActive = $area->allAreaTables()->get()->contains(fn ($t) => $t->hasActiveBookings());
            if ($hasActive) {
                return back()->with('error', 'Area "' . $area->name . '" masih memiliki meja dengan reservasi atau hold aktif sehingga tidak dapat dinonaktifkan.');
            }
        }

        $old = $area->only(['name', 'description', 'smoking_type', 'is_active']);
        DB::transaction(function () use ($area, $data, $old, $request, $audit): void {
            $area->update($data);
            $audit->record($request, 'admin_area_updated', 'area', (int) $area->areas_id, $old, $area->only(['name', 'description', 'smoking_type', 'is_active']));
        });

        return back()->with('success', 'Data area ' . $area->name . ' berhasil diperbarui.');
    }

    public function destroyArea(Request $request, Area $area, AdminAuditLogger $audit): RedirectResponse
    {
        if ($area->allAreaTables()->exists()) {
            return back()->with('error', 'Area "' . $area->name . '" masih memiliki meja atau kursi event. Hapus atau pindahkan terlebih dahulu.');
        }

        $old = $area->only(['outlets_id', 'name', 'description']);
        DB::transaction(function () use ($area, $old, $request, $audit): void {
            $id = (int) $area->areas_id;
            \App\Models\Table::onlyTrashed()->where('areas_id', $id)->update(['areas_id' => null]);
            $area->delete();
            $audit->record($request, 'admin_area_deleted', 'area', $id, $old, null);
        });

        return back()->with('success', 'Area berhasil dihapus.');
    }
}
