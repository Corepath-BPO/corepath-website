<?php

namespace App\Models;

use App\Enums\LeaveStatus;
use Database\Factories\LeaveMonetizationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'days',
    'reason',
    'status',
    'reviewed_by',
    'reviewed_at',
    'review_note',
    'leave_balance_before',
    'leave_balance_after',
])]
class LeaveMonetization extends Model
{
    /** @use HasFactory<LeaveMonetizationFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'days' => 'decimal:1',
            'status' => LeaveStatus::class,
            'reviewed_at' => 'datetime',
            'leave_balance_before' => 'decimal:1',
            'leave_balance_after' => 'decimal:1',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
