<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Models\Concerns\LogsFileHistory;
use App\Models\Concerns\RecordsAMonthLongPeriod;
use Database\Factories\EmployeeWorkExperienceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Salary grade and government service are dropped: they are Philippine
// government PDS fields with nothing to say about private-sector work. The
// columns are left in place so existing answers are not destroyed, but
// nothing writes or shows them any more.
#[Fillable(['employee_id', 'date_from', 'date_to', 'is_current', 'position_title', 'organization', 'appointment_status'])]
class EmployeeWorkExperience extends Model
{
    /** @use HasFactory<EmployeeWorkExperienceFactory> */
    use HasFactory;

    use LogsFileHistory;
    use RecordsAMonthLongPeriod;

    protected $table = 'employee_work_experiences';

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
            'is_current' => 'boolean',
            'monthly_salary' => 'float',
            'appointment_status' => AppointmentStatus::class,
            'is_government_service' => 'boolean',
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
