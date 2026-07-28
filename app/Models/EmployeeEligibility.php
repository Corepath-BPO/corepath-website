<?php

namespace App\Models;

use App\Models\Concerns\LogsFileHistory;
use Database\Factories\EmployeeEligibilityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['employee_id', 'title', 'rating', 'exam_date', 'exam_place', 'license_number', 'validity_date'])]
class EmployeeEligibility extends Model
{
    /** @use HasFactory<EmployeeEligibilityFactory> */
    use HasFactory;

    use LogsFileHistory;

    protected $table = 'employee_eligibilities';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'exam_date' => 'date:Y-m-d',
            'validity_date' => 'date:Y-m-d',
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
