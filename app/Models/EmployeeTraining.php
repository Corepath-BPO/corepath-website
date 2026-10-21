<?php

namespace App\Models;

use App\Enums\LdType;
use App\Models\Concerns\LogsFileHistory;
use App\Models\Concerns\RecordsAMonthLongPeriod;
use Database\Factories\EmployeeTrainingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['employee_id', 'title', 'date_from', 'date_to', 'hours', 'ld_type', 'conducted_by'])]
class EmployeeTraining extends Model
{
    /** @use HasFactory<EmployeeTrainingFactory> */
    use HasFactory;

    use LogsFileHistory;
    use RecordsAMonthLongPeriod;

    protected $table = 'employee_trainings';

    /**
     * Certificates go one by one, so each file leaves storage and the 201
     * File history; the database cascade would do neither.
     */
    protected static function booted(): void
    {
        static::deleting(function (EmployeeTraining $training): void {
            $training->certificates->each->delete();
        });
    }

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
            'ld_type' => LdType::class,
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
     * @return HasMany<EmployeeTrainingCertificate, $this>
     */
    public function certificates(): HasMany
    {
        return $this->hasMany(EmployeeTrainingCertificate::class);
    }
}
