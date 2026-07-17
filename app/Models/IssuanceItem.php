<?php

namespace App\Models;

use App\Enums\AssetCondition;
use Database\Factories\IssuanceItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'issuance_id',
    'asset_id',
    'condition_on_issuance',
    'returned_at',
    'condition_on_return',
    'return_notes',
])]
class IssuanceItem extends Model
{
    /** @use HasFactory<IssuanceItemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'condition_on_issuance' => AssetCondition::class,
            'condition_on_return' => AssetCondition::class,
            'returned_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Issuance, $this>
     */
    public function issuance(): BelongsTo
    {
        return $this->belongsTo(Issuance::class);
    }

    /**
     * @return BelongsTo<Asset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }
}
