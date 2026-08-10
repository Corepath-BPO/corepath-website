<?php

namespace App\Models;

use App\Models\Concerns\LogsFileHistory;
use App\Models\Concerns\RecordsAMonthLongPeriod;
use Database\Factories\EmployeeVoluntaryWorkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['employee_id', 'organization_name_address', 'date_from', 'date_to', 'hours', 'position_nature'])]
class EmployeeVoluntaryWork extends Model
{
    /** @use HasFactory<EmployeeVoluntaryWorkFactory> */
    use HasFactory;

    use LogsFileHistory;
    use RecordsAMonthLongPeriod;

    protected $table = 'employee_voluntary_works';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Month and year -- see RecordsAMonthLongPeriod. Serialised as Y-m
            // rather than as a plain date, because a plain date cast goes out
            // as UTC and 1 March in a +08:00 app is 28 February there, which
            // would show the form the month before the one that was entered.
            'date_from' => 'date:Y-m',
            'date_to' => 'date:Y-m',
        ];
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
