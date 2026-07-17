<?php

namespace App\Models;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\AssetType;
use Database\Factories\AssetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'asset_tag',
    'type',
    'name',
    'brand_model',
    'serial_number',
    'condition',
    'status',
    'notes',
])]
class Asset extends Model
{
    /** @use HasFactory<AssetFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AssetType::class,
            'condition' => AssetCondition::class,
            'status' => AssetStatus::class,
        ];
    }

    /**
     * Assets that can be assigned to an employee.
     *
     * @param  Builder<Asset>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query->where('status', AssetStatus::Available);
    }

    /**
     * @return HasMany<IssuanceItem, $this>
     */
    public function issuanceItems(): HasMany
    {
        return $this->hasMany(IssuanceItem::class);
    }

    /**
     * The issuance line currently holding this asset (not yet returned), if any.
     */
    public function currentIssuanceItem(): ?IssuanceItem
    {
        return $this->issuanceItems()->whereNull('returned_at')->latest('id')->first();
    }
}
