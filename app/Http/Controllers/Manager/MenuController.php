<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Outlet;
use App\Models\OutletContent;
use App\Services\MenuCategoryClassifier;
use App\Services\OutletAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(Request $request): View
    {
        $outletQuery = Outlet::where('is_active', true)->ordered();
        app(OutletAccess::class)->scope($outletQuery, $request->user());
        $outlets = $outletQuery->get();
        $outlet = $outlets->firstWhere('outlets_id', (int) $request->query('outlet')) ?? $outlets->first();
        abort_if(! $outlet, 404, 'Belum ada outlet.');

        $categories = $outlet->menuCategories()->where('is_active', true)->withCount('menuItems')->orderBy('name')->get();
        $itemsQuery = $outlet->menuItems()->with('category')->orderBy('name');
        if ($categoryId = $request->integer('category')) {
            $itemsQuery->where('menu_categories_id', $categoryId);
        }
        if ($search = trim((string) $request->query('q'))) {
            $itemsQuery->where('name', 'like', '%' . addcslashes($search, '%_\\') . '%');
        }
        $menuItems = $itemsQuery->get();

        return view('manager.menu.index', compact('outlets', 'outlet', 'categories', 'menuItems'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        app(OutletAccess::class)->assertCanAccess($request->user(), (int) $data['outlets_id']);
        $imagePath = $request->file('image')?->store('', 'menu_uploads');
        $data['image_path'] = $imagePath ? 'uploads/menu-items/' . $imagePath : null;
        $item = MenuItem::create($data);

        $this->audit($request, 'menu_item_created', 'menu_item', $item->menu_items_id, null, $this->snapshot($item));

        return $this->backTo($item->outlets_id)->with('success', __('manager.menu_created'));
    }

    public function update(Request $request, MenuItem $menuItem): RedirectResponse
    {
        app(OutletAccess::class)->assertCanAccess($request->user(), (int) $menuItem->outlets_id);
        $oldValues = $this->snapshot($menuItem);
        $data = $this->validated($request, $menuItem);
        app(OutletAccess::class)->assertCanAccess($request->user(), (int) $menuItem->outlets_id);
        if ($request->hasFile('image')) {
            $data['image_path'] = 'uploads/menu-items/' . $request->file('image')->store('', 'menu_uploads');
        }
        $menuItem->update($data);

        $this->audit($request, 'menu_item_updated', 'menu_item', $menuItem->menu_items_id, $oldValues, $this->snapshot($menuItem));

        return $this->backTo($menuItem->outlets_id)->with('success', __('manager.menu_updated'));
    }

    public function destroy(Request $request, MenuItem $menuItem): RedirectResponse
    {
        app(OutletAccess::class)->assertCanAccess($request->user(), (int) $menuItem->outlets_id);
        $old = $this->snapshot($menuItem);

        if ($menuItem->reservationItems()->exists()) {
            $menuItem->update(['is_available' => false]);
            $this->audit($request, 'menu_item_disabled', 'menu_item', $menuItem->menu_items_id, $old, $this->snapshot($menuItem->fresh()));

            return $this->backTo($menuItem->outlets_id)->with('success', 'Menu sudah pernah dipesan, sehingga statusnya diubah menjadi Tidak tersedia.');
        }

        $outletId = (int) $menuItem->outlets_id;
        DB::transaction(function () use ($menuItem, $old, $request): void {
            OutletContent::where('menu_items_id', $menuItem->menu_items_id)->update(['menu_items_id' => null]);
            if ($menuItem->image_path && str_starts_with($menuItem->image_path, 'uploads/menu-items/')) {
                Storage::disk('menu_uploads')->delete(basename($menuItem->image_path));
            }
            $id = (int) $menuItem->menu_items_id;
            $menuItem->delete();
            $this->audit($request, 'menu_item_deleted', 'menu_item', $id, $old, null);
        });

        return $this->backTo($outletId)->with('success', 'Menu berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'menu_ids' => ['required', 'array', 'min:1'],
            'menu_ids.*' => ['required', 'integer'],
        ], [
            'menu_ids.required' => 'Pilih minimal satu menu untuk dihapus.',
        ]);

        $items = MenuItem::whereIn('menu_items_id', $data['menu_ids'])->get();
        if ($items->isEmpty()) {
            return back()->with('error', 'Menu yang dipilih tidak ditemukan.');
        }

        $access = app(OutletAccess::class);
        foreach ($items as $menuItem) {
            $access->assertCanAccess($request->user(), (int) $menuItem->outlets_id);
        }

        $deleted = 0;
        $disabled = 0;

        DB::transaction(function () use ($items, $request, &$deleted, &$disabled): void {
            foreach ($items as $menuItem) {
                $old = $this->snapshot($menuItem);
                if ($menuItem->reservationItems()->exists()) {
                    $menuItem->update(['is_available' => false]);
                    $this->audit($request, 'menu_item_disabled', 'menu_item', $menuItem->menu_items_id, $old, $this->snapshot($menuItem->fresh()));
                    $disabled++;
                    continue;
                }

                OutletContent::where('menu_items_id', $menuItem->menu_items_id)->update(['menu_items_id' => null]);
                if ($menuItem->image_path && str_starts_with($menuItem->image_path, 'uploads/menu-items/')) {
                    Storage::disk('menu_uploads')->delete(basename($menuItem->image_path));
                }
                $id = (int) $menuItem->menu_items_id;
                $menuItem->delete();
                $this->audit($request, 'menu_item_deleted', 'menu_item', $id, $old, null);
                $deleted++;
            }
        });

        $parts = [];
        if ($deleted > 0) $parts[] = "{$deleted} menu dihapus";
        if ($disabled > 0) $parts[] = "{$disabled} menu dinonaktifkan karena sudah ada riwayat pesanan";

        return back()->with('success', implode(', ', $parts) . '.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $outletId = (int) $request->input('outlets_id');
        $data = $request->validate([
            'outlets_id' => ['required', 'integer', Rule::exists('outlets', 'outlets_id')->where('is_active', true)],
            'name' => ['required', 'string', 'max:50', Rule::unique('menu_categories', 'name')->where('outlets_id', $outletId)->where('is_active', true)],
        ], [
            'name.unique' => 'Nama kategori tersebut sudah ada di outlet ini.',
        ]);
        app(OutletAccess::class)->assertCanAccess($request->user(), (int) $data['outlets_id']);

        $inactive = MenuCategory::where('outlets_id', $outletId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($data['name']))])
            ->where('is_active', false)
            ->first();
        if ($inactive) {
            $old = $inactive->only(['outlets_id', 'name', 'is_active']);
            $inactive->update(['name' => trim($data['name']), 'is_active' => true]);
            $this->audit($request, 'menu_category_reactivated', 'menu_category', $inactive->menu_categories_id, $old, $inactive->only(['outlets_id', 'name', 'is_active']));

            return $this->backTo($inactive->outlets_id)->with('success', 'Kategori diaktifkan kembali.');
        }

        $category = MenuCategory::create($data + ['is_active' => true]);
        $this->audit($request, 'menu_category_created', 'menu_category', $category->menu_categories_id, null, $category->only(['outlets_id', 'name', 'is_active']));

        return $this->backTo($category->outlets_id)->with('success', __('manager.category_created'));
    }

    public function destroyCategory(Request $request, MenuCategory $menuCategory): RedirectResponse
    {
        app(OutletAccess::class)->assertCanAccess($request->user(), (int) $menuCategory->outlets_id);

        if ($menuCategory->menuItems()->where('is_available', true)->exists()) {
            return $this->backTo($menuCategory->outlets_id)
                ->with('error', 'Kategori "' . $menuCategory->name . '" masih memiliki menu aktif. Hapus atau nonaktifkan menunya terlebih dahulu.');
        }

        $outletId = (int) $menuCategory->outlets_id;
        $old = $menuCategory->only(['outlets_id', 'name', 'is_active']);

        if ($menuCategory->menuItems()->exists()) {
            DB::transaction(function () use ($menuCategory, $old, $request): void {
                $menuCategory->update(['is_active' => false]);
                $this->audit($request, 'menu_category_disabled', 'menu_category', (int) $menuCategory->menu_categories_id, $old, ['is_active' => false]);
            });

            return $this->backTo($outletId)->with('success', 'Kategori memiliki menu dengan riwayat transaksi sehingga dinonaktifkan.');
        }

        DB::transaction(function () use ($menuCategory, $old, $request): void {
            $id = (int) $menuCategory->menu_categories_id;
            $menuCategory->delete();
            $this->audit($request, 'menu_category_deleted', 'menu_category', $id, $old, null);
        });

        return $this->backTo($outletId)->with('success', 'Kategori kosong berhasil dihapus.');
    }

    private function validated(Request $request, ?MenuItem $menuItem = null): array
    {
        $outletId = (int) $request->input('outlets_id');
        $price = preg_replace('/\D+/', '', (string) $request->input('price', ''));
        $request->merge(['price' => $price]);

        $rawCat = trim((string) $request->input('menu_categories_id', ''));
        if ($menuItem === null && ($rawCat === '' || $rawCat === 'auto') && $outletId > 0) {
            $activeCats = MenuCategory::where('outlets_id', $outletId)->where('is_active', true)->get();
            $autoCat = MenuCategoryClassifier::classify(
                (string) $request->input('name', ''),
                (string) $request->input('description', ''),
                $activeCats
            );
            $request->merge(['menu_categories_id' => $autoCat?->menu_categories_id ?? '']);
        }

        $categoryRule = Rule::exists('menu_categories', 'menu_categories_id')
            ->where('outlets_id', $outletId)
            ->where('is_active', true);

        $data = $request->validate([
            'outlets_id' => ['required', 'integer', Rule::exists('outlets', 'outlets_id')->where('is_active', true)],
            'menu_categories_id' => ['required', 'integer', $categoryRule],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'menu_categories_id.exists' => 'Kategori harus berasal dari outlet yang dipilih dan masih aktif.',
            'image.max' => 'Ukuran gambar maksimal 5 MB.',
            'image.mimes' => 'Format gambar harus JPG, PNG, atau WebP.',
        ]);

        $data['is_available'] = $request->boolean('is_available');
        unset($data['image']);

        if ($menuItem) {
            unset($data['outlets_id']);
        }

        return $data;
    }

    private function backTo(int $outletId): RedirectResponse
    {
        return redirect()->route('manager.menu.index', ['outlet' => $outletId]);
    }

    private function snapshot(MenuItem $item): array
    {
        return $item->only(['outlets_id', 'menu_categories_id', 'name', 'description', 'price', 'image_path', 'is_available']);
    }

    private function audit(Request $request, string $action, string $entityType, int $entityId, ?array $oldValues, ?array $newValues): void
    {
        AuditLog::create([
            'users_id' => $request->user()?->users_id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}
