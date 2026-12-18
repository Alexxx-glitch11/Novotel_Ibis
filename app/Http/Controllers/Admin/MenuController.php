<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Outlet;
use App\Models\OutletContent;
use App\Services\AdminAuditLogger;
use App\Services\MenuCategoryClassifier;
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
        $outlets = Outlet::ordered()->get();
        $outlet = $outlets->firstWhere('outlets_id', $request->integer('outlet')) ?? $outlets->first();
        $categories = $outlet
            ? $outlet->menuCategories()->where('is_active', true)->withCount('menuItems')->orderBy('name')->get()
            : collect();
        $query = $outlet ? $outlet->menuItems()->with('category')->orderBy('name') : MenuItem::query()->whereRaw('1 = 0');
        if ($request->integer('category') > 0) {
            $query->where('menu_categories_id', $request->integer('category'));
        }
        if ($search = trim((string) $request->query('q'))) {
            $query->where('name', 'like', '%' . addcslashes($search, '%_\\') . '%');
        }

        return view('admin.menu', [
            'outlets' => $outlets,
            'outlet' => $outlet,
            'categories' => $categories,
            'items' => $query->get(),
            'editing' => $request->integer('edit') ? MenuItem::with('category')->find($request->integer('edit')) : null,
        ]);
    }

    public function store(Request $request, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $this->validated($request);
        $path = $request->file('image')?->store('', 'menu_uploads');
        $data['image_path'] = $path ? 'uploads/menu-items/' . $path : null;
        unset($data['image']);
        $item = DB::transaction(function () use ($data, $request, $audit): MenuItem {
            $item = MenuItem::create($data);
            $audit->record($request, 'admin_menu_item_created', 'menu_item', $item->menu_items_id, null, $this->snapshot($item));
            return $item;
        });

        return redirect()->route('admin.menu.index', ['outlet' => $item->outlets_id])->with('success', 'Menu berhasil ditambahkan.');
    }

    public function update(Request $request, MenuItem $menuItem, AdminAuditLogger $audit): RedirectResponse
    {
        $old = $this->snapshot($menuItem);
        $oldImagePath = $menuItem->image_path;
        $data = $this->validated($request, $menuItem);
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('', 'menu_uploads');
            $data['image_path'] = $path ? 'uploads/menu-items/' . $path : $menuItem->image_path;
        }
        unset($data['image'], $data['outlets_id']);
        DB::transaction(function () use ($menuItem, $data, $request, $audit, $old): void {
            $menuItem->update($data);
            $audit->record($request, 'admin_menu_item_updated', 'menu_item', $menuItem->menu_items_id, $old, $this->snapshot($menuItem->fresh()));
        });
        if ($request->hasFile('image') && $oldImagePath && $oldImagePath !== ($data['image_path'] ?? null) && str_starts_with($oldImagePath, 'uploads/menu-items/')) {
            Storage::disk('menu_uploads')->delete(basename($oldImagePath));
        }

        return redirect()->route('admin.menu.index', ['outlet' => $menuItem->outlets_id])->with('success', 'Menu berhasil diperbarui. Reservasi lama tetap menggunakan snapshot harga.');
    }

    public function destroy(Request $request, MenuItem $menuItem, AdminAuditLogger $audit): RedirectResponse
    {
        if ($menuItem->reservationItems()->exists()) {
            $old = $this->snapshot($menuItem);
            $menuItem->update(['is_available' => false]);
            $audit->record($request, 'admin_menu_item_disabled', 'menu_item', $menuItem->menu_items_id, $old, $this->snapshot($menuItem->fresh()));

            return redirect()
                ->route('admin.menu.index', ['outlet' => $menuItem->outlets_id])
                ->with('success', 'Menu sudah pernah dipesan dalam transaksi, sehingga statusnya diubah menjadi Tidak tersedia.');
        }

        $outletId = $menuItem->outlets_id;
        $old = $this->snapshot($menuItem);
        $imageToDelete = ($menuItem->image_path && str_starts_with($menuItem->image_path, 'uploads/menu-items/'))
            ? basename($menuItem->image_path)
            : null;
        DB::transaction(function () use ($menuItem, $old, $request, $audit): void {
            OutletContent::where('menu_items_id', $menuItem->menu_items_id)->update(['menu_items_id' => null]);
            $id = (int) $menuItem->menu_items_id;
            $menuItem->delete();
            $audit->record($request, 'admin_menu_item_deleted', 'menu_item', $id, $old, null);
        });
        if ($imageToDelete) {
            Storage::disk('menu_uploads')->delete($imageToDelete);
        }

        return redirect()->route('admin.menu.index', ['outlet' => $outletId])->with('success', 'Menu berhasil dihapus.');
    }

    public function bulkDestroy(Request $request, AdminAuditLogger $audit): RedirectResponse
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

        $deleted = 0;
        $disabled = 0;
        $imagesToDelete = [];

        DB::transaction(function () use ($items, $request, $audit, &$deleted, &$disabled, &$imagesToDelete): void {
            foreach ($items as $menuItem) {
                $old = $this->snapshot($menuItem);
                if ($menuItem->reservationItems()->exists()) {
                    $menuItem->update(['is_available' => false]);
                    $audit->record($request, 'admin_menu_item_disabled', 'menu_item', $menuItem->menu_items_id, $old, $this->snapshot($menuItem->fresh()));
                    $disabled++;
                    continue;
                }

                OutletContent::where('menu_items_id', $menuItem->menu_items_id)->update(['menu_items_id' => null]);
                if ($menuItem->image_path && str_starts_with($menuItem->image_path, 'uploads/menu-items/')) {
                    $imagesToDelete[] = basename($menuItem->image_path);
                }
                $id = (int) $menuItem->menu_items_id;
                $menuItem->delete();
                $audit->record($request, 'admin_menu_item_deleted', 'menu_item', $id, $old, null);
                $deleted++;
            }
        });
        foreach ($imagesToDelete as $imgFile) {
            Storage::disk('menu_uploads')->delete($imgFile);
        }

        $parts = [];
        if ($deleted > 0) $parts[] = "{$deleted} menu dihapus";
        if ($disabled > 0) $parts[] = "{$disabled} menu dinonaktifkan karena sudah ada riwayat pesanan";

        return back()->with('success', implode(', ', $parts) . '.');
    }

    public function storeCategory(Request $request, AdminAuditLogger $audit): RedirectResponse
    {
        $outletId = (int) $request->input('outlets_id');
        $data = $request->validate([
            'outlets_id' => ['required', 'integer', Rule::exists('outlets', 'outlets_id')],
            'name' => ['required', 'string', 'max:50', Rule::unique('menu_categories', 'name')->where('outlets_id', $outletId)->where('is_active', true)],
        ]);
        $reactivated = false;
        DB::transaction(function () use ($data, $outletId, $request, $audit, &$reactivated): MenuCategory {
            $inactive = MenuCategory::where('outlets_id', $outletId)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($data['name']))])
                ->where('is_active', false)
                ->first();
            if ($inactive) {
                $old = $inactive->only(['outlets_id', 'name', 'is_active']);
                $inactive->update(['name' => trim($data['name']), 'is_active' => true]);
                $audit->record($request, 'admin_menu_category_reactivated', 'menu_category', $inactive->menu_categories_id, $old, $inactive->only(['outlets_id', 'name', 'is_active']));
                $reactivated = true;

                return $inactive;
            }
            $category = MenuCategory::create($data + ['is_active' => true]);
            $audit->record($request, 'admin_menu_category_created', 'menu_category', $category->menu_categories_id, null, $category->only(['outlets_id', 'name', 'is_active']));

            return $category;
        });

        return redirect()->route('admin.menu.index', ['outlet' => $outletId])->with('success', $reactivated ? 'Kategori diaktifkan kembali.' : 'Kategori berhasil ditambahkan.');
    }

    public function destroyCategory(Request $request, MenuCategory $menuCategory, AdminAuditLogger $audit): RedirectResponse
    {
        if ($menuCategory->menuItems()->where('is_available', true)->exists()) {
            return back()->with('error', 'Kategori "' . $menuCategory->name . '" masih memiliki menu aktif. Hapus atau nonaktifkan menunya terlebih dahulu.');
        }

        $outletId = $menuCategory->outlets_id;
        $old = $menuCategory->only(['outlets_id', 'name', 'is_active']);

        if ($menuCategory->menuItems()->exists()) {
            DB::transaction(function () use ($menuCategory, $old, $request, $audit): void {
                $menuCategory->update(['is_active' => false]);
                $audit->record($request, 'admin_menu_category_disabled', 'menu_category', (int) $menuCategory->menu_categories_id, $old, ['is_active' => false]);
            });

            return redirect()->route('admin.menu.index', ['outlet' => $outletId])->with('success', 'Kategori memiliki menu dengan riwayat transaksi sehingga dinonaktifkan.');
        }

        DB::transaction(function () use ($menuCategory, $old, $request, $audit): void {
            $id = (int) $menuCategory->menu_categories_id;
            $menuCategory->delete();
            $audit->record($request, 'admin_menu_category_deleted', 'menu_category', $id, $old, null);
        });

        return redirect()->route('admin.menu.index', ['outlet' => $outletId])->with('success', 'Kategori berhasil dihapus.');
    }

    private function validated(Request $request, ?MenuItem $item = null): array
    {
        $outletId = (int) ($item?->outlets_id ?? $request->input('outlets_id'));
        $rawPrice = preg_replace('/[^\d]/', '', (string) $request->input('price', ''));
        $request->merge(['price' => $rawPrice]);

        $rawCat = trim((string) $request->input('menu_categories_id', ''));
        if ($item === null && ($rawCat === '' || $rawCat === 'auto') && $outletId > 0) {
            $activeCats = MenuCategory::where('outlets_id', $outletId)->where('is_active', true)->get();
            $autoCat = MenuCategoryClassifier::classify(
                (string) $request->input('name', ''),
                (string) $request->input('description', ''),
                $activeCats
            );
            $request->merge(['menu_categories_id' => $autoCat?->menu_categories_id ?? '']);
        }

        $categoryRule = Rule::exists('menu_categories', 'menu_categories_id')->where('outlets_id', $outletId)->where('is_active', true);

        $data = $request->validate([
            'outlets_id' => ['required', 'integer', Rule::exists('outlets', 'outlets_id'), ...($item ? [Rule::in([$item->outlets_id])] : [])],
            'menu_categories_id' => ['required', 'integer', $categoryRule],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'regex:/^\d+$/', 'numeric', 'gt:0', 'max:9999999999.99'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'is_available' => ['nullable', 'boolean'],
        ]);
        unset($data['image']);
        $data['is_available'] = $request->boolean('is_available');
        $data['image_path'] = $item?->image_path;

        return $data;
    }

    private function snapshot(MenuItem $item): array
    {
        return $item->only(['outlets_id', 'menu_categories_id', 'name', 'description', 'price', 'image_path', 'is_available']);
    }
}
