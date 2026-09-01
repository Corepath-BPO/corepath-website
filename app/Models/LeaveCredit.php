<?php

namespace App\Models;

use App\Enums\LeaveCreditType;
use Database\Factories\LeaveCreditFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'employee_id',
    'type',
    'days',
    'balance_before',
    'balance_after',
    'effective_date',
    'note',
    'recorded_by',
])]
class LeaveCredit extends Model
{
    /** @use HasFactory<LeaveCreditFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => LeaveCreditType::class,
            'days' => 'decimal:2',
            'balance_before' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'effective_date' => 'date:Y-m-d',
        ];
    }

    /**
     * Rows that have not been undone by a reversing correction.
     *
     * A reversal posts a Correction pointing at the row it undoes rather than
     * deleting it, so the original stays in the table and in range of any
     * query that found it once. Anything asking "did this already happen?"
     * has to discount the ones that were taken back, or it counts a movement
     * that no longer stands.
     *
     * @param  Builder<LeaveCredit>  $query
     */
    #[Scope]
    protected function notReversed(Builder $query): void
    {
        $query->whereNotExists(function ($reversal): void {
            $reversal->selectRaw('1')
                ->from('leave_credits as reversals')
                ->whereColumn('reversals.source_id', 'leave_credits.id')
                ->where('reversals.source_type', self::class)
                ->where('reversals.type', LeaveCreditType::Correction->value);
        });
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
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * The leave request or cash-out this movement paid for, when there is one.
     *
     * @return MorphTo<Model, $this>
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}
