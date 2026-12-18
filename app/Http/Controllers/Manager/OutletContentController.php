<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Outlet;
use App\Models\OutletContent;
use App\Services\OutletAccess;
use App\Services\ReservationSettings;
use App\Services\WebpImageStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OutletContentController extends Controller
{
    public function index(Request $request, ReservationSettings $settings): View
    {
        $filters = $request->validate([
            'outlet' => ['nullable', 'regex:/^(all|[0-9]+)$/'],
            'type' => ['nullable', Rule::in(['all', 'promotion', 'event'])],
            'status' => ['nullable', Rule::in(['all', 'active', 'scheduled', 'draft', 'ended', 'inactive'])],
            'selected' => ['nullable', 'integer'],
            'edit' => ['nullable', 'integer'],
        ]);
        $filters = [
            'outlet' => $filters['outlet'] ?? 'all',
            'type' => $filters['type'] ?? 'all',
            'status' => $filters['status'] ?? 'all',
        ];

        $outletQuery = Outlet::ordered();
        app(OutletAccess::class)->scope($outletQuery, $request->user());
        $outlets = $outletQuery->get();
        $allowedOutletIds = null;
        if (! app(OutletAccess::class)->isGlobal($request->user())) {
            $allowedOutletIds = app(OutletAccess::class)->outletIds($request->user());
            abort_if($filters['outlet'] !== 'all' && ! in_array((int) $filters['outlet'], $allowedOutletIds, true), 404);
        }
        $query = OutletContent::query()->with('outlet')->orderByDesc('updated_at')->orderByDesc('outlet_contents_id');
        if ($filters['outlet'] !== 'all') {
            $query->where('outlets_id', (int) $filters['outlet']);
        } elseif ($allowedOutletIds !== null) {
            $query->whereIn('outlets_id', $allowedOutletIds);
        }
        if ($filters['type'] !== 'all') {
            $query->where('content_type', $filters['type']);
        }
        $this->applyStatusFilter($query, $filters['status']);

        $contents = $query->paginate(8)->withQueryString();
        $selectedContent = isset($request->query()['selected'])
            ? OutletContent::with(['outlet', 'customTables'])->findOrFail((int) $request->query('selected'))
            : $contents->getCollection()->first()?->loadMissing('customTables');
        $editingContent = isset($request->query()['edit'])
            ? OutletContent::with('customTables')->findOrFail((int) $request->query('edit'))
            : null;
        $formOpen = $request->boolean('create') || $editingContent !== null;
        if ($selectedContent) app(OutletAccess::class)->assertCanAccess($request->user(), (int) $selectedContent->outlets_id);
        if ($editingContent) app(OutletAccess::class)->assertCanAccess($request->user(), (int) $editingContent->outlets_id);

        $heroConfig = $settings->heroConfig();
        $heroSlides = $settings->heroSlides();

        return view('manager.events.index', compact(
            'outlets', 'filters', 'contents', 'selectedContent', 'editingContent', 'formOpen', 'heroConfig', 'heroSlides'
        ));
    }

    public function store(Request $request, WebpImageStorage $images): RedirectResponse
    {
        $data = $this->validated($request);
        app(OutletAccess::class)->assertCanAccess($request->user(), (int) $data['outlets_id']);
        $data['users_id_created_by'] = $request->user()?->users_id;
        if ($request->hasFile('image')) {
            $data['image_path'] = $images->store($request->file('image'), 'outlet-content');
        }
        if ($request->hasFile('custom_floor_plan')) {
            $data['custom_floor_plan_path'] = $request->file('custom_floor_plan')->store('event-floorplans', 'public');
        }
        unset($data['image'], $data['custom_floor_plan']);

        $content = OutletContent::create($data);
        $content->syncPromotionMenuItem();
        $this->audit($request, 'outlet_content_created', $content, null, $this->snapshot($content));

        return redirect()->route('manager.events.index', [
            'outlet' => $content->outlets_id,
            'selected' => $content->outlet_contents_id,
        ])->with('success', __('manager.event_created'));
    }

    public function update(Request $request, OutletContent $outletContent, WebpImageStorage $images): RedirectResponse
    {
        app(OutletAccess::class)->assertCanAccess($request->user(), (int) $outletContent->outlets_id);
        $oldValues = $this->snapshot($outletContent);
        $previousTitle = $outletContent->title;
        $data = $this->validated($request);
        app(OutletAccess::class)->assertCanAccess($request->user(), (int) $data['outlets_id']);

        $breakingChange = (int) $data['outlets_id'] !== (int) $outletContent->outlets_id
            || $data['content_type'] !== $outletContent->content_type
            || ($outletContent->uses_custom_layout && empty($data['uses_custom_layout']));
        if ($breakingChange && $outletContent->hasActiveBookings()) {
            return back()->withInput()->with('error', "Event/promosi '{$outletContent->title}' masih memiliki reservasi atau hold aktif sehingga outlet, tipe konten, dan mode denah custom tidak dapat diubah.");
        }

        $oldImagePath = $outletContent->image_path;
        $oldFloorPlanPath = $outletContent->custom_floor_plan_path;
        if ($request->hasFile('image')) $data['image_path'] = $images->store($request->file('image'), 'outlet-content');
        if ($request->hasFile('custom_floor_plan')) {
            $data['custom_floor_plan_path'] = $request->file('custom_floor_plan')->store('event-floorplans', 'public');
        }
        unset($data['image'], $data['custom_floor_plan']);

        \Illuminate\Support\Facades\DB::transaction(function () use ($outletContent, $data, $previousTitle, $request, $oldValues): void {
            $outletChanged = (int) $data['outlets_id'] !== (int) $outletContent->outlets_id;
            $outletContent->update($data);
            if ($outletChanged) {
                \App\Models\Table::where('outlet_contents_id', $outletContent->outlet_contents_id)
                    ->update(['outlets_id' => $outletContent->outlets_id, 'areas_id' => null]);
            }
            $outletContent->syncSeatBookingMode();
            $outletContent->syncPromotionMenuItem($previousTitle);
            $this->audit($request, 'outlet_content_updated', $outletContent, $oldValues, $this->snapshot($outletContent->fresh()));
        });
        if ($request->hasFile('image') && $oldImagePath) \Illuminate\Support\Facades\Storage::disk('public')->delete($oldImagePath);
        if ($request->hasFile('custom_floor_plan') && $oldFloorPlanPath) \Illuminate\Support\Facades\Storage::disk('public')->delete($oldFloorPlanPath);

        return redirect()->route('manager.events.index', [
            'outlet' => $outletContent->outlets_id,
            'selected' => $outletContent->outlet_contents_id,
        ])->with('success', __('manager.event_updated'));
    }

    public function destroy(Request $request, OutletContent $outletContent): RedirectResponse
    {
        app(OutletAccess::class)->assertCanAccess($request->user(), (int) $outletContent->outlets_id);
        $oldValues = $this->snapshot($outletContent);

        if ($outletContent->hasActiveBookings()) {
            return redirect()
                ->route('manager.events.index', ['outlet' => $outletContent->outlets_id])
                ->with('error', "Event/promosi '{$outletContent->title}' masih memiliki reservasi atau hold aktif sehingga tidak dapat dihapus.");
        }

        $outletId = $outletContent->outlets_id;
        \Illuminate\Support\Facades\DB::transaction(function () use ($outletContent): void {
            $outletContent->safeDelete();
        });

        AuditLog::create([
            'users_id' => $request->user()?->users_id,
            'action' => 'outlet_content_deleted',
            'entity_type' => 'outlet_content',
            'entity_id' => (int) ($oldValues['outlet_contents_id'] ?? $outletContent->outlet_contents_id ?? 0),
            'old_values' => $oldValues,
            'new_values' => null,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()
            ->route('manager.events.index', ['outlet' => $outletId])
            ->with('success', 'Event / promosi berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'content_ids' => ['required', 'array', 'min:1'],
            'content_ids.*' => ['required', 'integer'],
        ], [
            'content_ids.required' => 'Pilih minimal satu event/promosi untuk dihapus.',
        ]);

        $contents = OutletContent::whereIn('outlet_contents_id', $data['content_ids'])->get();
        if ($contents->isEmpty()) {
            return back()->with('error', 'Konten yang dipilih tidak ditemukan.');
        }

        $access = app(OutletAccess::class);
        foreach ($contents as $outletContent) {
            $access->assertCanAccess($request->user(), (int) $outletContent->outlets_id);
        }

        $deleted = 0;
        $skipped = 0;

        \Illuminate\Support\Facades\DB::transaction(function () use ($contents, $request, &$deleted, &$skipped): void {
            foreach ($contents as $outletContent) {
                if ($outletContent->hasActiveBookings()) {
                    $skipped++;
                    continue;
                }

                $oldValues = $this->snapshot($outletContent);
                $id = (int) $outletContent->outlet_contents_id;
                $outletContent->safeDelete();
                AuditLog::create([
                    'users_id' => $request->user()?->users_id,
                    'action' => 'outlet_content_deleted',
                    'entity_type' => 'outlet_content',
                    'entity_id' => $id,
                    'old_values' => $oldValues,
                    'new_values' => null,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
                $deleted++;
            }
        });

        if ($deleted === 0) {
            return back()->with('error', 'Semua event/promosi yang dipilih masih memiliki reservasi aktif sehingga tidak dapat dihapus.');
        }

        $parts = ["{$deleted} event/promosi berhasil dihapus"];
        if ($skipped > 0) {
            $parts[] = "{$skipped} dilewati karena masih memiliki reservasi aktif";
        }

        return back()->with('success', implode(', ', $parts) . '.');
    }

    public function storeCustomTable(Request $request, OutletContent $outletContent): RedirectResponse
    {
        app(OutletAccess::class)->assertCanAccess($request->user(), (int) $outletContent->outlets_id);
        abort_unless($outletContent->content_type === 'event', 404);

        $data = $request->validate([
            'table_code' => ['required', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100'],
            'min_capacity' => ['nullable', 'integer', 'min:1', 'lte:capacity'],
            'booking_unit' => ['nullable', Rule::in([\App\Models\Table::UNIT_TABLE, \App\Models\Table::UNIT_SEAT])],
        ]);

        $result = $outletContent->createCustomTables(
            $data['table_code'],
            (int) $data['capacity'],
            (int) ($data['min_capacity'] ?? 1),
            50,
            50,
            $data['booking_unit'] ?? null,
        );

        if (! $result['ok']) {
            return back()->withErrors(['table_code' => $result['error']])->withInput();
        }

        if (! $outletContent->uses_custom_layout) {
            $outletContent->update(['uses_custom_layout' => true]);
        }

        $msg = $result['created'] === 1
            ? 'Meja custom event berhasil ditambahkan.'
            : "{$result['created']} meja custom event berhasil ditambahkan.";

        return redirect()->route('manager.events.index', [
            'outlet' => $outletContent->outlets_id,
            'selected' => $outletContent->outlet_contents_id,
        ])->with('success', $msg);
    }

    public function destroyCustomTable(Request $request, OutletContent $outletContent, \App\Models\Table $table): RedirectResponse
    {
        app(OutletAccess::class)->assertCanAccess($request->user(), (int) $outletContent->outlets_id);
        abort_unless((int) $table->outlet_contents_id === (int) $outletContent->outlet_contents_id, 404);

        if ($table->hasActiveBookings()) {
            return back()->with('error', "Meja/kursi {$table->table_code} sedang digunakan pada reservasi atau hold aktif sehingga tidak dapat dihapus.");
        }

        if ($table->reservations()->exists() || $table->reservationHolds()->exists()) {
            $table->update(['is_active' => false]);
            $table->delete();
        } else {
            $table->forceDelete();
        }
        $outletContent->syncSeatBookingMode();

        return back()->with('success', "Meja/kursi custom {$table->table_code} dihapus.");
    }

    public function destroyCustomFloorPlan(Request $request, OutletContent $outletContent): RedirectResponse
    {
        app(OutletAccess::class)->assertCanAccess($request->user(), (int) $outletContent->outlets_id);
        if ($outletContent->custom_floor_plan_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($outletContent->custom_floor_plan_path)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($outletContent->custom_floor_plan_path);
        }
        $outletContent->update(['custom_floor_plan_path' => null]);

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
            'price_per_pax' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'allows_seat_booking' => ['nullable', 'boolean'],
            'uses_custom_layout' => ['nullable', 'boolean'],
            'custom_floor_plan' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'ends_on.after_or_equal' => __('manager.event_date_order'),
            'image.mimes' => __('manager.event_image_format'),
            'image.max' => __('manager.event_image_size'),
        ]);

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

    private function applyStatusFilter(Builder $query, string $status): void
    {
        $today = now()->toDateString();

        match ($status) {
            'draft' => $query->where('status', 'draft'),
            'inactive' => $query->where('status', 'inactive'),
            'scheduled' => $query->where('status', 'published')->whereDate('starts_on', '>', $today),
            'ended' => $query->where('status', 'published')->whereDate('ends_on', '<', $today),
            'active' => $query->where('status', 'published')
                ->where(fn (Builder $q) => $q->whereNull('starts_on')->orWhereDate('starts_on', '<=', $today))
                ->where(fn (Builder $q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $today)),
            default => null,
        };
    }

    private function snapshot(OutletContent $content): array
    {
        return [
            'outlet_name' => $content->outlet?->name,
            'content_type' => $content->content_type,
            'title' => $content->title,
            'description' => $content->description,
            'starts_on' => $content->starts_on?->toDateString(),
            'ends_on' => $content->ends_on?->toDateString(),
            'status' => $content->status,
            'requires_table' => (bool) $content->requires_table,
            'requires_menu' => (bool) $content->requires_menu,
            'price_per_pax' => (float) $content->price_per_pax,
            'allows_seat_booking' => (bool) $content->allows_seat_booking,
            'image_path' => $content->image_path,
        ];
    }

    private function audit(Request $request, string $action, OutletContent $content, ?array $oldValues, ?array $newValues): void
    {
        AuditLog::create([
            'users_id' => $request->user()?->users_id,
            'action' => $action,
            'entity_type' => 'outlet_content',
            'entity_id' => $content->outlet_contents_id,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }

    public function updateHero(Request $request, ReservationSettings $settings): RedirectResponse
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
        $this->auditHero($request, 'manager_hero_updated', $old, $settings->heroConfig());

        return back()->with('success', 'Teks dan pengaturan Hero pelanggan berhasil diperbarui.');
    }

    public function storeHeroSlide(Request $request, ReservationSettings $settings): RedirectResponse
    {
        $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:10'],
            'images.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,mp4,webm,mov', 'max:51200'],
        ], [
            'images.*.mimes' => 'Format file slide harus JPG, PNG, WebP, MP4, WebM, atau MOV.',
            'images.*.max' => 'Ukuran setiap file slide hero maksimal 50 MB.',
        ]);

        $added = $settings->addHeroUploadedSlides($request->file('images', []), $request->user()?->users_id);
        $this->auditHero($request, 'manager_hero_slides_added', null, ['added_count' => $added]);

        return back()->with('success', "{$added} media slide hero (foto/video) berhasil ditambahkan.");
    }

    public function toggleHeroSlide(Request $request, string $slideId, ReservationSettings $settings): RedirectResponse
    {
        $result = $settings->toggleHeroSlideById($slideId, $request->user()?->users_id);
        if (! $result['ok']) {
            return back()->with('error', $result['message']);
        }

        $this->auditHero($request, 'manager_hero_slide_toggled', null, [
            'slide_id' => $slideId,
            'is_active' => $result['is_active'] ?? null,
        ]);

        return back()->with('success', $result['message']);
    }

    public function destroyHeroSlide(Request $request, string $slideId, ReservationSettings $settings): RedirectResponse
    {
        $result = $settings->deleteUploadedHeroSlide($slideId, $request->user()?->users_id);
        if (! $result['ok']) {
            return back()->with('error', $result['message']);
        }

        $this->auditHero($request, 'manager_hero_slide_deleted', ['slide_id' => $slideId, 'label' => $result['slide_label'] ?? null], null);

        return back()->with('success', $result['message']);
    }

    public function resetHero(Request $request, ReservationSettings $settings): RedirectResponse
    {
        $old = $settings->heroConfig();
        $settings->resetHero($request->user()?->users_id);
        $this->auditHero($request, 'manager_hero_reset', $old, $settings->heroConfig());

        return back()->with('success', 'Pengaturan dan media hero pelanggan berhasil dibersihkan. Unggah gambar baru untuk menampilkannya kembali.');
    }

    private function auditHero(Request $request, string $action, ?array $oldValues, ?array $newValues): void
    {
        AuditLog::create([
            'users_id' => $request->user()?->users_id,
            'action' => $action,
            'entity_type' => 'app_setting',
            'entity_id' => 0,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}
