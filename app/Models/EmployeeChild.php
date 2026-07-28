<?php

namespace App\Models;

use App\Models\Concerns\LogsFileHistory;
use Database\Factories\EmployeeChildFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['employee_id', 'name', 'date_of_birth'])]
class EmployeeChild extends Model
{
    /** @use HasFactory<EmployeeChildFactory> */
    use HasFactory;

    use LogsFileHistory;

    protected $table = 'employee_children';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date:Y-m-d',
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
