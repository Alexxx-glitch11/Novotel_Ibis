<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\OutletContent;
use App\Models\Reservation;
use App\Services\AdminAuditLogger;
use App\Services\ReservationSettings;
use App\Services\WebpImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContentController extends Controller
{
    public function index(Request $request, ReservationSettings $settings): View
    {
        $outlets = Outlet::ordered()->get();
        $filters = $request->validate([
            'outlet' => ['nullable', 'regex:/^(all|[0-9]+)$/'],
            'type' => ['nullable', Rule::in(['all', 'promotion', 'event'])],
            'status' => ['nullable', Rule::in(['all', 'active', 'scheduled', 'draft', 'ended', 'inactive'])],
        ]);
        $query = OutletContent::with('outlet')->orderByDesc('updated_at')->orderByDesc('outlet_contents_id');
        if (($filters['outlet'] ?? 'all') !== 'all') $query->where('outlets_id', (int) $filters['outlet']);
        if (($filters['type'] ?? 'all') !== 'all') $query->where('content_type', $filters['type']);
        match ($filters['status'] ?? 'all') {
            'draft' => $query->where('status', 'draft'),
            'inactive' => $query->where('status', 'inactive'),
            'scheduled' => $query->where('status', 'published')->whereDate('starts_on', '>', now()->toDateString()),
            'ended' => $query->where('status', 'published')->whereDate('ends_on', '<', now()->toDateString()),
            'active' => $query->where('status', 'published')->where(fn ($q) => $q->whereNull('starts_on')->orWhereDate('starts_on', '<=', now()->toDateString()))->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', now()->toDateString())),
            default => null,
        };
        $contents = $query->paginate(8)->withQueryString();
        $selected = $request->integer('selected') ? OutletContent::with(['outlet', 'customTables'])->find($request->integer('selected')) : $contents->first()?->loadMissing('customTables');
        $editing = $request->integer('edit') ? OutletContent::with('customTables')->find($request->integer('edit')) : null;

        return view('admin.content', [
            'outlets' => $outlets,
            'filters' => $filters,
            'contents' => $contents,
            'selected' => $selected,
            'editing' => $editing,
            'heroConfig' => $settings->heroConfig(),
            'heroSlides' => $settings->heroSlides(),
        ]);
    }

    public function store(Request $request, AdminAuditLogger $audit, WebpImageStorage $images): RedirectResponse
    {
        $data = $this->validated($request);
        $data['users_id_created_by'] = $request->user()->users_id;
        if ($request->hasFile('image')) $data['image_path'] = $images->store($request->file('image'), 'outlet-content');
        if ($request->hasFile('custom_floor_plan')) $data['custom_floor_plan_path'] = $request->file('custom_floor_plan')->store('event-floorplans', 'public');
        unset($data['image'], $data['custom_floor_plan']);
        $content = DB::transaction(function () use ($data, $request, $audit): OutletContent {
            $content = OutletContent::create($data);
            $content->syncPromotionMenuItem();
            $audit->record($request, 'admin_outlet_content_created', 'outlet_content', $content->outlet_contents_id, null, $this->snapshot($content->load('outlet')));
            return $content;
        });

        return redirect()->route('admin.content.index', ['selected' => $content->outlet_contents_id])->with('success', 'Konten berhasil ditambahkan.');
    }

    public function update(Request $request, OutletContent $outletContent, AdminAuditLogger $audit, WebpImageStorage $images): RedirectResponse
    {
        $old = $this->snapshot($outletContent->load('outlet'));
        $previousTitle = $outletContent->title;
        $data = $this->validated($request);

        $breakingChange = (int) $data['outlets_id'] !== (int) $outletContent->outlets_id
            || $data['content_type'] !== $outletContent->content_type
            || ($outletContent->uses_custom_layout && empty($data['uses_custom_layout']));
        if ($breakingChange && $outletContent->hasActiveBookings()) {
            return back()->withInput()->with('error', "Konten '{$outletContent->title}' masih memiliki reservasi atau hold aktif sehingga outlet, tipe konten, dan mode denah custom tidak dapat diubah.");
        }

        $oldImagePath = $outletContent->image_path;
        $oldFloorPlanPath = $outletContent->custom_floor_plan_path;
        if ($request->hasFile('image')) $data['image_path'] = $images->store($request->file('image'), 'outlet-content');
        if ($request->hasFile('custom_floor_plan')) $data['custom_floor_plan_path'] = $request->file('custom_floor_plan')->store('event-floorplans', 'public');
        unset($data['image'], $data['custom_floor_plan']);
        DB::transaction(function () use ($outletContent, $data, $request, $audit, $old, $previousTitle): void {
            $outletChanged = (int) $data['outlets_id'] !== (int) $outletContent->outlets_id;
            $outletContent->update($data);
            if ($outletChanged) {
                \App\Models\Table::where('outlet_contents_id', $outletContent->outlet_contents_id)
                    ->update(['outlets_id' => $outletContent->outlets_id, 'areas_id' => null]);
            }
            $outletContent->syncSeatBookingMode();
            $outletContent->syncPromotionMenuItem($previousTitle);
            $audit->record($request, 'admin_outlet_content_updated', 'outlet_content', $outletContent->outlet_contents_id, $old, $this->snapshot($outletContent->fresh()->load('outlet')));
        });
        if ($request->hasFile('image') && $oldImagePath) Storage::disk('public')->delete($oldImagePath);
        if ($request->hasFile('custom_floor_plan') && $oldFloorPlanPath) Storage::disk('public')->delete($oldFloorPlanPath);

        return redirect()->route('admin.content.index', ['selected' => $outletContent->outlet_contents_id])->with('success', 'Konten berhasil diperbarui.');
    }

    public function destroy(Request $request, OutletContent $outletContent, AdminAuditLogger $audit): RedirectResponse
    {
        if ($outletContent->hasActiveBookings()) {
            return redirect()
                ->route('admin.content.index')
                ->with('error', "Konten '{$outletContent->title}' masih memiliki reservasi atau hold aktif sehingga tidak dapat dihapus.");
        }

        $old = $this->snapshot($outletContent->load('outlet'));
        DB::transaction(function () use ($outletContent, $old, $request, $audit): void {
            $id = (int) $outletContent->outlet_contents_id;
            $outletContent->safeDelete();
            $audit->record($request, 'admin_outlet_content_deleted', 'outlet_content', $id, $old, null);
        });

        return redirect()->route('admin.content.index')->with('success', 'Konten promosi/acara berhasil dihapus.');
    }

    public function bulkDestroy(Request $request, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'content_ids' => ['required', 'array', 'min:1'],
            'content_ids.*' => ['required', 'integer'],
        ], [
            'content_ids.required' => 'Pilih minimal satu event/promosi untuk dihapus.',
        ]);

        $contents = OutletContent::with('outlet')->whereIn('outlet_contents_id', $data['content_ids'])->get();
        if ($contents->isEmpty()) {
            return back()->with('error', 'Konten yang dipilih tidak ditemukan.');
        }

        $deleted = 0;
        $skipped = 0;

        DB::transaction(function () use ($contents, $request, $audit, &$deleted, &$skipped): void {
            foreach ($contents as $outletContent) {
                if ($outletContent->hasActiveBookings()) {
                    $skipped++;
                    continue;
                }

                $old = $this->snapshot($outletContent);
                $id = (int) $outletContent->outlet_contents_id;
                $outletContent->safeDelete();
                $audit->record($request, 'admin_outlet_content_deleted', 'outlet_content', $id, $old, null);
                $deleted++;
            }
        });

        if ($deleted === 0) {
            return back()->with('error', 'Semua konten yang dipilih masih memiliki reservasi aktif sehingga tidak dapat dihapus.');
        }

        $parts = ["{$deleted} event/promosi berhasil dihapus"];
        if ($skipped > 0) {
            $parts[] = "{$skipped} dilewati karena masih memiliki reservasi aktif";
        }

        return back()->with('success', implode(', ', $parts) . '.');
    }

    public function storeCustomTable(Request $request, OutletContent $outletContent, AdminAuditLogger $audit): RedirectResponse
    {
        abort_unless($outletContent->content_type === 'event', 404);

        $data = $request->validate([
            'table_code' => ['required', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100'],
            'min_capacity' => ['nullable', 'integer', 'min:1', 'lte:capacity'],
            'booking_unit' => ['nullable', Rule::in([\App\Models\Table::UNIT_TABLE, \App\Models\Table::UNIT_SEAT])],
        ]);

        $result = DB::transaction(function () use ($outletContent, $data, $request, $audit): array {
            $res = $outletContent->createCustomTables(
                $data['table_code'],
                (int) $data['capacity'],
                (int) ($data['min_capacity'] ?? 1),
                50,
                50,
                $data['booking_unit'] ?? null,
            );
            if ($res['ok']) {
                $audit->record($request, 'admin_event_custom_tables_created', 'outlet_content', (int) $outletContent->outlet_contents_id, null, [
                    'table_code' => $data['table_code'],
                    'created' => $res['created'],
                    'booking_unit' => $data['booking_unit'] ?? null,
                ]);
            }

            return $res;
        });

        if (! $result['ok']) {
            return back()->withErrors(['table_code' => $result['error']])->withInput();
        }

        $msg = $result['created'] === 1
            ? 'Meja custom event berhasil ditambahkan.'
            : "{$result['created']} meja custom event berhasil ditambahkan.";

        return redirect()->route('admin.content.index', ['selected' => $outletContent->outlet_contents_id])->with('success', $msg);
    }

    public function destroyCustomTable(Request $request, OutletContent $outletContent, \App\Models\Table $table, AdminAuditLogger $audit): RedirectResponse
    {
        abort_unless((int) $table->outlet_contents_id === (int) $outletContent->outlet_contents_id, 404);

        if ($table->hasActiveBookings()) {
            return back()->with('error', "Meja/kursi {$table->table_code} sedang digunakan pada reservasi atau hold aktif sehingga tidak dapat dihapus.");
        }

        $old = ['table_code' => $table->table_code, 'booking_unit' => $table->booking_unit, 'capacity' => $table->capacity];
        $tableId = (int) $table->tables_id;
        DB::transaction(function () use ($table, $outletContent, $request, $audit, $old, $tableId): void {
            if ($table->reservations()->exists() || $table->reservationHolds()->exists()) {
                $table->update(['is_active' => false]);
                $table->delete();
            } else {
                $table->forceDelete();
            }
            $outletContent->syncSeatBookingMode();
            $audit->record($request, 'admin_event_custom_table_deleted', 'table', $tableId, $old, null);
        });

        return back()->with('success', "Meja/kursi custom {$table->table_code} dihapus.");
    }

    public function destroyCustomFloorPlan(Request $request, OutletContent $outletContent, AdminAuditLogger $audit): RedirectResponse
    {
        $oldPath = $outletContent->custom_floor_plan_path;
        DB::transaction(function () use ($outletContent, $oldPath, $request, $audit): void {
            $outletContent->update(['custom_floor_plan_path' => null]);
            $audit->record($request, 'admin_event_floorplan_deleted', 'outlet_content', (int) $outletContent->outlet_contents_id, ['custom_floor_plan_path' => $oldPath], null);
        });
        if ($oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        return back()->with('success', 'Denah custom event dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'outlets_id' => ['required', 'integer', 'exists:outlets,outlets_id'],
            'content_type' => ['required', Rule::in(['promotion', 'event'])],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:5000'],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', Rule::when($request->filled('starts_on'), ['after_or_equal:starts_on'])],
            'status' => ['required', Rule::in(['draft', 'published', 'inactive'])],
            'requires_table' => ['nullable', 'boolean'],
            'requires_menu' => ['nullable', 'boolean'],
            'allows_seat_booking' => ['nullable', 'boolean'],
            'uses_custom_layout' => ['nullable', 'boolean'],
            'custom_floor_plan' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'price_per_pax' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        unset($data['image'], $data['custom_floor_plan']);

        $data['price_per_pax'] = (float) ($data['price_per_pax'] ?? 0);
        if ($data['content_type'] === 'event') {
            $data['requires_table'] = $request->boolean('requires_table');
            $data['requires_menu'] = $request->boolean('requires_menu');
            $data['uses_custom_layout'] = $request->boolean('uses_custom_layout');
            if (! $data['uses_custom_layout']) {
                $data['allows_seat_booking'] = false;
            }
        } else {
            $data['requires_table'] = true;
            $data['requires_menu'] = true;
            $data['allows_seat_booking'] = false;
            $data['uses_custom_layout'] = false;
        }

        return $data;
    }

    private function snapshot(OutletContent $content): array
    {
        return ['outlet' => $content->outlet?->name, 'content_type' => $content->content_type, 'title' => $content->title, 'description' => $content->description, 'starts_on' => $content->starts_on?->toDateString(), 'ends_on' => $content->ends_on?->toDateString(), 'status' => $content->status, 'requires_table' => (bool) $content->requires_table, 'requires_menu' => (bool) $content->requires_menu, 'allows_seat_booking' => (bool) $content->allows_seat_booking, 'price_per_pax' => (float) $content->price_per_pax, 'image_path' => $content->image_path];
    }

    public function updateHero(Request $request, ReservationSettings $settings, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'title_line_1' => ['required', 'string', 'max:80'],
            'title_line_2' => ['nullable', 'string', 'max:80'],
            'subtitle_id' => ['required', 'string', 'max:350'],
            'subtitle_en' => ['nullable', 'string', 'max:350'],
            'cta_id' => ['required', 'string', 'max:50'],
            'cta_en' => ['nullable', 'string', 'max:50'],
            'interval_seconds' => ['required', 'integer', 'min:2', 'max:30'],
        ]);

        $old = $settings->heroConfig();
        $settings->saveHeroConfig($data, $request->user()?->users_id);
        $audit->record($request, 'admin_hero_updated', 'app_setting', 0, $old, $settings->heroConfig());

        return back()->with('success', 'Teks dan pengaturan Hero pelanggan berhasil diperbarui.');
    }

    public function storeHeroSlide(Request $request, ReservationSettings $settings, AdminAuditLogger $audit): RedirectResponse
    {
        $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:10'],
            'images.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,mp4,webm,mov', 'max:51200'],
        ], [
            'images.*.mimes' => 'Format file slide harus JPG, PNG, WebP, MP4, WebM, atau MOV.',
            'images.*.max' => 'Ukuran setiap file slide hero maksimal 50 MB.',
        ]);

        $added = $settings->addHeroUploadedSlides($request->file('images', []), $request->user()?->users_id);
        $audit->record($request, 'admin_hero_slides_added', 'app_setting', 0, null, ['added_count' => $added]);

        return back()->with('success', "{$added} media slide hero (foto/video) berhasil ditambahkan.");
    }

    public function toggleHeroSlide(Request $request, string $slideId, ReservationSettings $settings, AdminAuditLogger $audit): RedirectResponse
    {
        $result = $settings->toggleHeroSlideById($slideId, $request->user()?->users_id);
        if (! $result['ok']) {
            return back()->with('error', $result['message']);
        }

        $audit->record($request, 'admin_hero_slide_toggled', 'app_setting', 0, null, [
            'slide_id' => $slideId,
            'is_active' => $result['is_active'] ?? null,
        ]);

        return back()->with('success', $result['message']);
    }

    public function destroyHeroSlide(Request $request, string $slideId, ReservationSettings $settings, AdminAuditLogger $audit): RedirectResponse
    {
        $result = $settings->deleteUploadedHeroSlide($slideId, $request->user()?->users_id);
        if (! $result['ok']) {
            return back()->with('error', $result['message']);
        }

        $audit->record($request, 'admin_hero_slide_deleted', 'app_setting', 0, ['slide_id' => $slideId, 'label' => $result['slide_label'] ?? null], null);

        return back()->with('success', $result['message']);
    }

    public function resetHero(Request $request, ReservationSettings $settings, AdminAuditLogger $audit): RedirectResponse
    {
        $old = $settings->heroConfig();
        $settings->resetHero($request->user()?->users_id);
        $audit->record($request, 'admin_hero_reset', 'app_setting', 0, $old, $settings->heroConfig());

        return back()->with('success', 'Pengaturan dan media hero pelanggan berhasil dibersihkan.');
    }
}
