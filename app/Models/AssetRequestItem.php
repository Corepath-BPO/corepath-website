<?php

namespace App\Models;

use App\Enums\AccountSystem;
use App\Enums\AssetType;
use App\Enums\RequestItemKind;
use Database\Factories\AssetRequestItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'asset_request_id',
    'kind',
    'asset_type',
    'account_system',
    'note',
])]
class AssetRequestItem extends Model
{
    /** @use HasFactory<AssetRequestItemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => RequestItemKind::class,
            'asset_type' => AssetType::class,
            'account_system' => AccountSystem::class,
        ];
    }

    /**
     * @return BelongsTo<AssetRequest, $this>
     */
    public function assetRequest(): BelongsTo
    {
        return $this->belongsTo(AssetRequest::class);
    }
}
