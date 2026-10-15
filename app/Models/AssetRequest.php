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
    'endorsed_by_user_id',
    'endorsed_at',
    'endorsement_note',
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
            'endorsed_at' => 'datetime',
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
     * Pending requests an inventory admin can act on now: endorsed by the
     * requester's supervisor, or filed by someone with no supervisor to ask.
     *
     * @param  Builder<AssetRequest>  $query
     */
    public function scopeReadyForInventory(Builder $query): void
    {
        $query->where('status', RequestStatus::Pending)
            ->where(fn (Builder $query) => $query
                ->whereNotNull('endorsed_at')
                ->orWhereHas('employee', fn (Builder $employee) => $employee->whereNull('supervisor_id')));
    }

    /**
     * Still pending and still waiting on the requester's supervisor.
     */
    public function isAwaitingSupervisor(): bool
    {
        return $this->status === RequestStatus::Pending
            && $this->endorsed_at === null
            && $this->employee?->supervisor_id !== null;
    }

    /**
     * Whether the requester may still withdraw it: only before anyone has
     * acted on it. Once a supervisor has endorsed it, Inventory is working
     * from that endorsement, and withdrawing it would pull it out from
     * under them.
     */
    public function canBeCancelled(): bool
    {
        return $this->status === RequestStatus::Pending && $this->endorsed_at === null;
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
    public function endorsedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'endorsed_by_user_id');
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
     * Oldest first, as a conversation reads.
     *
     * @return HasMany<AssetRequestComment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(AssetRequestComment::class)->oldest('id');
    }

    /**
     * Whether the thread is still open to new comments: only while there is
     * still a decision or a hand-over to talk about.
     */
    public function acceptsComments(): bool
    {
        return in_array($this->status, [RequestStatus::Pending, RequestStatus::Approved], true);
    }

    /**
     * @return HasMany<AssetRequestItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(AssetRequestItem::class);
    }
}
