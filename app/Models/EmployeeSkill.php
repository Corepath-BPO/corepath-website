<?php

namespace App\Models;

use App\Models\Concerns\LogsFileHistory;
use Database\Factories\EmployeeSkillFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['employee_id', 'value'])]
class EmployeeSkill extends Model
{
    /** @use HasFactory<EmployeeSkillFactory> */
    use HasFactory;

    use LogsFileHistory;

    protected $table = 'employee_skills';

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
