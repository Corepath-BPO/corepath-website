<?php

namespace App\Models;

use Database\Factories\WorkShiftAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The shift an employee is on from a given date.
 *
 * There is no end date: an assignment runs until the next one starts. An
 * explicit end could disagree with the row after it and leave a day with
 * either two schedules or none.
 */
#[Fillable([
    'employee_id',
    'work_shift_id',
    'effective_from',
])]
class WorkShiftAssignment extends Model
{
    /** @use HasFactory<WorkShiftAssignmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'effective_from' => 'date:Y-m-d',
        ];
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * @return BelongsTo<WorkShift, $this>
     */
    public function workShift(): BelongsTo
    {
        return $this->belongsTo(WorkShift::class);
    }
}
