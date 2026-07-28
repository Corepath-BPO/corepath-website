<?php

namespace App\Models;

use App\Models\Concerns\LogsFileHistory;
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

    protected $table = 'employee_voluntary_works';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_from' => 'date:Y-m-d',
            'date_to' => 'date:Y-m-d',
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
