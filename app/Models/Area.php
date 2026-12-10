<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Area extends Model
{
    public const SMOKING_FREE = 'free_smoking';
    public const SMOKING_AREA = 'smoking';

    protected $table = 'areas';

    protected $primaryKey = 'areas_id';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'outlets_id',
        'name',
        'description',
        'smoking_type',
        'floor_plan_path',
        'is_active',
    ];

    public function isFreeSmoking(): bool
    {
        return $this->smoking_type === self::SMOKING_FREE;
    }

    public function isSmokingArea(): bool
    {
        return $this->smoking_type === self::SMOKING_AREA;
    }

    public function smokingLabel(): ?string
    {
        return match ($this->smoking_type) {
            self::SMOKING_FREE => 'Free Smoking',
            self::SMOKING_AREA => 'Smoking Area',
            default => null,
        };
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class, 'outlets_id', 'outlets_id');
    }

    public function tables(): HasMany
    {
        return $this->hasMany(Table::class, 'areas_id', 'areas_id')
            ->whereIn('visibility', [Table::VISIBILITY_PUBLIC, Table::VISIBILITY_BOTH]);
    }

    public function allAreaTables(): HasMany
    {
        return $this->hasMany(Table::class, 'areas_id', 'areas_id');
    }

    public function getFloorPlanUrlAttribute(): ?string
    {
        return $this->floor_plan_path
            ? asset('storage/' . ltrim($this->floor_plan_path, '/'))
            : null;
    }
}
