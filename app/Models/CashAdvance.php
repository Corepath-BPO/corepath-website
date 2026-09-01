<?php

namespace App\Models;

use App\Enums\CashAdvanceStatus;
use Database\Factories\CashAdvanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'amount',
    'reason',
    'needed_on',
    'status',
    'reviewed_by',
    'reviewed_at',
    'review_note',
])]
class CashAdvance extends Model
{
    /** @use HasFactory<CashAdvanceFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            // Y-m-d, not a bare 'date': the app runs in Asia/Manila, so a UTC
            // ISO string lands on the day before and a date input rejects it.
            'needed_on' => 'date:Y-m-d',
            'status' => CashAdvanceStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * The staff member who asked. Null once their account is removed -- the
     * record survives them, see the note on the migration.
     *
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Waiting on a decision, oldest ask first.
     *
     * @param  Builder<CashAdvance>  $query
     */
    #[Scope]
    protected function awaitingDecision(Builder $query): void
    {
        $query->where('status', CashAdvanceStatus::Pending)->oldest();
    }
}
