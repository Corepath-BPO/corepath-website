<?php

namespace App\Models;

use Database\Factories\AssetRequestCommentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'asset_request_id',
    'user_id',
    'body',
])]
class AssetRequestComment extends Model
{
    /** @use HasFactory<AssetRequestCommentFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<AssetRequest, $this>
     */
    public function assetRequest(): BelongsTo
    {
        return $this->belongsTo(AssetRequest::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
