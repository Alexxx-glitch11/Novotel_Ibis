<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class OutletContent extends Model
{
    use SoftDeletes;

    protected $table = 'outlet_contents';

    protected $primaryKey = 'outlet_contents_id';

    protected $fillable = [
        'outlets_id',
        'menu_items_id',
        'users_id_created_by',
        'content_type',
        'title',
        'description',
        'image_path',
        'starts_on',
        'ends_on',
        'status',
        'requires_table',
        'requires_menu',
        'price_per_pax',
        'allows_seat_booking',
        'uses_custom_layout',
        'custom_floor_plan_path',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'requires_table' => 'boolean',
            'requires_menu' => 'boolean',
            'price_per_pax' => 'decimal:2',
            'allows_seat_booking' => 'boolean',
            'uses_custom_layout' => 'boolean',
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class, 'outlets_id', 'outlets_id');
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'menu_items_id', 'menu_items_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'users_id_created_by', 'users_id');
    }

    public function customTables(): HasMany
    {
        return $this->hasMany(Table::class, 'outlet_contents_id', 'outlet_contents_id')
            ->whereIn('visibility', [Table::VISIBILITY_EVENT_ONLY, Table::VISIBILITY_BOTH])
            ->orderBy('table_code');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'outlet_contents_id', 'outlet_contents_id');
    }

    public function hasActiveBookings(): bool
    {
        $today = now(config('reservation.timezone', 'Asia/Jakarta'))->toDateString();

        $hasActiveEventRes = $this->reservations()
            ->where(function ($q) use ($today): void {
                $q->whereIn('reservation_status', ['partially_arrived', 'checked_in'])
                    ->orWhere(function ($future) use ($today): void {
                        $future->whereDate('reservation_date', '>=', $today)
                            ->where(function ($s): void {
                                $s->where('reservation_status', 'confirmed')
                                    ->orWhere(function ($p): void {
                                        $p->where('reservation_status', 'pending_payment')
                                            ->where(function ($d): void {
                                                $d->whereNull('payment_due_at')
                                                    ->orWhere('payment_due_at', '>', now());
                                            });
                                    });
                            });
                    });
            })
            ->exists();

        if ($hasActiveEventRes) {
            return true;
        }

        $tables = Table::where('outlet_contents_id', $this->outlet_contents_id)->get();
        foreach ($tables as $t) {
            if ($t->hasActiveBookings()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Hapus event/promosi secara aman:
     * - Meja custom yang tidak punya riwayat dihapus permanen; yang punya riwayat di-soft-delete.
     * - Jika event/promosi punya riwayat reservasi atau meja soft-deleted, di-soft-delete agar hilang dari daftar namun riwayat transaksi tetap utuh.
     * - Jika benar-benar bersih tanpa riwayat, dihapus permanen beserta berkas medianya.
     */
    public function safeDelete(): string
    {
        $tables = Table::withTrashed()->where('outlet_contents_id', $this->outlet_contents_id)->get();
        foreach ($tables as $table) {
            if ($table->reservations()->exists() || $table->reservationHolds()->exists()) {
                $table->update(['is_active' => false]);
                if (! $table->trashed()) {
                    $table->delete();
                }
            } else {
                $table->forceDelete();
            }
        }

        if ($this->menu_items_id) {
            MenuItem::where('menu_items_id', $this->menu_items_id)->update(['is_available' => false]);
        }

        $hasHistory = $this->reservations()->exists()
            || Table::withTrashed()->where('outlet_contents_id', $this->outlet_contents_id)->exists();

        if ($hasHistory) {
            $this->update(['status' => 'inactive']);
            $this->delete();

            return 'soft_deleted';
        }

        if ($this->image_path && Storage::disk('public')->exists($this->image_path)) {
            Storage::disk('public')->delete($this->image_path);
        }
        if ($this->custom_floor_plan_path && Storage::disk('public')->exists($this->custom_floor_plan_path)) {
            Storage::disk('public')->delete($this->custom_floor_plan_path);
        }

        $this->forceDelete();

        return 'deleted';
    }

    public function getCustomFloorPlanUrlAttribute(): ?string
    {
        return $this->custom_floor_plan_path
            ? asset('storage/' . ltrim($this->custom_floor_plan_path, '/'))
            : null;
    }

    /**
     * Sinkronkan otomatis allows_seat_booking berdasarkan unit (Meja vs Kursi)
     * yang dibuat di denah custom event ini.
     */
    public function syncSeatBookingMode(): void
    {
        if ($this->content_type !== 'event' || ! $this->uses_custom_layout) {
            if ($this->allows_seat_booking) {
                $this->update(['allows_seat_booking' => false]);
            }

            return;
        }

        $hasSeatUnit = Table::query()
            ->where('outlet_contents_id', $this->outlet_contents_id)
            ->where('booking_unit', Table::UNIT_SEAT)
            ->exists();

        if ((bool) $this->allows_seat_booking !== $hasSeatUnit) {
            $this->update(['allows_seat_booking' => $hasSeatUnit]);
        }
    }

    /**
     * Create one or a batch (e.g. "RT-01 - RT-08") of custom tables/seats scoped to this event.
     *
     * @return array{ok: bool, created: int, skipped: int, error: ?string}
     */
    public function createCustomTables(
        string $rawCode,
        int $capacity,
        int $minCapacity = 1,
        float $posX = 50,
        float $posY = 50,
        ?string $bookingUnit = null,
    ): array {
        $codes = Table::expandCodes(trim($rawCode));
        if (count($codes) > Table::MAX_BATCH) {
            return ['ok' => false, 'created' => 0, 'skipped' => 0, 'error' => 'Maksimal ' . Table::MAX_BATCH . ' meja/kursi custom dalam sekali tambah.'];
        }
        foreach ($codes as $codeItem) {
            if (strlen($codeItem) > 32) {
                return ['ok' => false, 'created' => 0, 'skipped' => 0, 'error' => 'Setiap kode meja/kursi maksimal 32 karakter.'];
            }
        }

        $existing = Table::where('outlet_contents_id', $this->outlet_contents_id)
            ->whereIn('table_code', $codes)
            ->pluck('table_code')
            ->all();

        $toCreate = array_values(array_diff($codes, $existing));
        if ($toCreate === []) {
            return ['ok' => false, 'created' => 0, 'skipped' => count($existing), 'error' => 'Semua kode meja tersebut sudah ada di event ini.'];
        }

        $unit = in_array($bookingUnit, [Table::UNIT_TABLE, Table::UNIT_SEAT], true)
            ? $bookingUnit
            : ($this->allows_seat_booking ? Table::UNIT_SEAT : Table::UNIT_TABLE);

        foreach ($toCreate as $code) {
            Table::create([
                'outlets_id' => $this->outlets_id,
                'areas_id' => null,
                'outlet_contents_id' => $this->outlet_contents_id,
                'visibility' => Table::VISIBILITY_EVENT_ONLY,
                'booking_unit' => $unit,
                'table_code' => $code,
                'capacity' => $capacity,
                'min_capacity' => min($minCapacity, $capacity),
                'position_x' => $posX,
                'position_y' => $posY,
                'is_active' => true,
            ]);
        }

        if (! $this->uses_custom_layout) {
            $this->update(['uses_custom_layout' => true]);
        }
        $this->syncSeatBookingMode();

        return ['ok' => true, 'created' => count($toCreate), 'skipped' => count($existing), 'error' => null];
    }

    public function scopePublishedOn(Builder $query, ?string $date = null): Builder
    {
        $date ??= now(config('reservation.timezone', 'Asia/Jakarta'))->toDateString();

        return $query
            ->where('status', 'published')
            ->where(fn (Builder $q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $date))
            ->where(fn (Builder $q) => $q
                ->where('content_type', 'event')
                ->orWhereNull('starts_on')
                ->orWhereDate('starts_on', '<=', $date));
    }

    public function getDisplayStatusAttribute(): string
    {
        if ($this->status !== 'published') {
            return $this->status;
        }

        $today = now(config('reservation.timezone', 'Asia/Jakarta'))->toDateString();

        if ($this->starts_on && $this->starts_on->toDateString() > $today) {
            return 'scheduled';
        }

        if ($this->ends_on && $this->ends_on->toDateString() < $today) {
            return 'ended';
        }

        return 'active';
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path
            ? route('outlet-content.image', [
                'outletContent' => $this,
                'v' => $this->updated_at?->timestamp ?? 1,
            ])
            : null;
    }

    public function syncPromotionMenuItem(?string $previousTitle = null): void
    {
        if ($this->content_type !== 'promotion') {
            if ($this->menu_items_id) {
                MenuItem::where('menu_items_id', $this->menu_items_id)
                    ->update(['is_available' => false]);
            }

            return;
        }

        $category = MenuCategory::query()
            ->where('outlets_id', $this->outlets_id)
            ->whereRaw('LOWER(name) = ?', ['promosi'])
            ->first();

        if (! $category) {
            $category = MenuCategory::create([
                'outlets_id' => $this->outlets_id,
                'name' => 'Promosi',
                'is_active' => true,
            ]);
        } elseif (! $category->is_active) {
            $category->update(['is_active' => true]);
        }

        $menuImagePath = null;
        if ($this->image_path && Storage::disk('public')->exists($this->image_path)) {
            $bytes = Storage::disk('public')->get($this->image_path);
            if ($bytes !== null) {
                $filename = basename($this->image_path);
                if (Storage::disk('menu_uploads')->put($filename, $bytes)) {
                    $menuImagePath = 'uploads/menu-items/' . $filename;
                }
            }
        }

        $menuItem = null;
        if ($this->menu_items_id) {
            $existingLinked = MenuItem::find($this->menu_items_id);
            if ($existingLinked && (int) $existingLinked->outlets_id === (int) $this->outlets_id) {
                $menuItem = $existingLinked;
            } elseif ($existingLinked) {
                // Promotion moved to another outlet: disable the old outlet's orphaned menu item
                $existingLinked->update(['is_available' => false]);
            }
        }

        if (! $menuItem) {
            $titles = array_values(array_filter(array_unique([
                $this->title,
                mb_substr((string) $this->title, 0, 100),
                $previousTitle,
                $previousTitle !== null ? mb_substr($previousTitle, 0, 100) : null,
            ])));

            if ($titles !== []) {
                $menuItem = MenuItem::query()
                    ->where('outlets_id', $this->outlets_id)
                    ->where('menu_categories_id', $category->menu_categories_id)
                    ->whereIn('name', $titles)
                    ->first();
            }
        }

        $today = now(config('reservation.timezone', 'Asia/Jakarta'))->toDateString();
        $isAvailable = $this->status === 'published'
            && ($this->starts_on === null || $this->starts_on->toDateString() <= $today)
            && ($this->ends_on === null || $this->ends_on->toDateString() >= $today);

        $attributes = [
            'outlets_id' => $this->outlets_id,
            'menu_categories_id' => $category->menu_categories_id,
            'name' => mb_substr((string) $this->title, 0, 100),
            'description' => $this->description,
            'price' => (float) $this->price_per_pax,
            'image_path' => $menuImagePath ?? $menuItem?->image_path,
            'is_available' => $isAvailable,
        ];

        if ($menuItem) {
            $menuItem->update($attributes);
        } else {
            $menuItem = MenuItem::create($attributes);
        }

        if ((int) $this->menu_items_id !== (int) $menuItem->menu_items_id) {
            $this->forceFill(['menu_items_id' => $menuItem->menu_items_id])->saveQuietly();
        }
    }
}
