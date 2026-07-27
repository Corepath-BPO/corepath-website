<?php

namespace App\Models;

use App\Enums\EducationLevel;
use App\Models\Concerns\LogsFileHistory;
use Database\Factories\EmployeeEducationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['employee_id', 'level', 'school_name', 'degree_course', 'period_from', 'period_to', 'highest_level_units', 'year_graduated', 'honors'])]
class EmployeeEducation extends Model
{
    /** @use HasFactory<EmployeeEducationFactory> */
    use HasFactory;

    use LogsFileHistory;

    protected $table = 'employee_educations';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => EducationLevel::class,
            // Years, not dates: nobody knows the day they started college.
            'period_from' => 'integer',
            'period_to' => 'integer',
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
