<?php

namespace App\Models;

use App\Enums\RequestStatus;
use Database\Factories\AssetRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'employee_id',
    'status',
    'note',
    'reviewed_by_user_id',
    'reviewed_at',
    'decision_reason',
    'issuance_id',
])]
class AssetRequest extends Model
{
    /** @use HasFactory<AssetRequestFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RequestStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<AssetRequest>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->where('status', RequestStatus::Pending);
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    /**
     * @return BelongsTo<Issuance, $this>
     */
    public function issuance(): BelongsTo
    {
        return $this->belongsTo(Issuance::class);
    }

    /**
     * @return HasMany<AssetRequestItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(AssetRequestItem::class);
    }
}
