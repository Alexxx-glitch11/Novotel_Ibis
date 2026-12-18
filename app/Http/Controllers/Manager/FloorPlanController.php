<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\AuditLog;
use App\Services\OutletAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FloorPlanController extends Controller
{
    public function store(Request $request, Area $area): RedirectResponse
    {
        app(OutletAccess::class)->assertCanAccess($request->user(), (int) $area->outlets_id);
        $request->validate([
            'floor_plan' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'floor_plan.required' => __('manager.v_fp_required'),
            'floor_plan.image'    => __('manager.v_fp_image'),
            'floor_plan.mimes'    => __('manager.v_fp_mimes'),
            'floor_plan.max'      => __('manager.v_fp_max'),
            'floor_plan.uploaded' => __('manager.v_fp_uploaded'),
        ]);

        $oldPath = $area->floor_plan_path;
        $path = $request->file('floor_plan')->store('floor-plans', 'public');
        DB::transaction(function () use ($area, $path, $oldPath, $request): void {
            $area->update(['floor_plan_path' => $path]);
            AuditLog::create([
                'users_id' => $request->user()?->users_id,
                'action' => 'area_floorplan_updated',
                'entity_type' => 'area',
                'entity_id' => (int) $area->areas_id,
                'old_values' => ['floor_plan_path' => $oldPath],
                'new_values' => ['floor_plan_path' => $path],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });
        if ($oldPath && $oldPath !== $path) {
            Storage::disk('public')->delete($oldPath);
        }

        return $this->backTo($area)->with('success', __('manager.fp_uploaded'));
    }

    public function destroy(Request $request, Area $area): RedirectResponse
    {
        app(OutletAccess::class)->assertCanAccess($request->user(), (int) $area->outlets_id);
        $oldPath = $area->floor_plan_path;
        if ($oldPath) {
            DB::transaction(function () use ($area, $oldPath, $request): void {
                $area->update(['floor_plan_path' => null]);
                AuditLog::create([
                    'users_id' => $request->user()?->users_id,
                    'action' => 'area_floorplan_deleted',
                    'entity_type' => 'area',
                    'entity_id' => (int) $area->areas_id,
                    'old_values' => ['floor_plan_path' => $oldPath],
                    'new_values' => null,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            });
            Storage::disk('public')->delete($oldPath);
        }

        return $this->backTo($area)->with('success', __('manager.fp_deleted'));
    }

    private function backTo(Area $area): RedirectResponse
    {
        return redirect()->route('manager.tables.index', [
            'outlet' => $area->outlets_id,
            'area'   => $area->areas_id,
        ]);
    }
}
