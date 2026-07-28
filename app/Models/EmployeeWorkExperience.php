<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Models\Concerns\LogsFileHistory;
use Database\Factories\EmployeeWorkExperienceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['employee_id', 'date_from', 'date_to', 'is_current', 'position_title', 'organization', 'monthly_salary', 'salary_grade_step', 'appointment_status', 'is_government_service'])]
class EmployeeWorkExperience extends Model
{
    /** @use HasFactory<EmployeeWorkExperienceFactory> */
    use HasFactory;

    use LogsFileHistory;

    protected $table = 'employee_work_experiences';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_from' => 'date:Y-m-d',
            'date_to' => 'date:Y-m-d',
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
