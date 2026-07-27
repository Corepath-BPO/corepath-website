<?php

namespace App\Models;

use App\Models\Concerns\LogsFileHistory;
use Database\Factories\EmployeeReferenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['employee_id', 'name', 'address', 'telephone'])]
class EmployeeReference extends Model
{
    /** @use HasFactory<EmployeeReferenceFactory> */
    use HasFactory;

    use LogsFileHistory;

    protected $table = 'employee_references';

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
