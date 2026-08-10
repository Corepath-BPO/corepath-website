<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Models\Concerns\LogsFileHistory;
use Database\Factories\EmployeeWorkExperienceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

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

    protected $table = 'employee_work_experiences';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Month and year. The day is always the first and carries no
            // information -- nobody remembers the date they started a job six
            // years ago -- so nothing renders it.
            //
            // Serialised as Y-m rather than as a plain date. A plain date cast
            // goes out as UTC, and 1 March in a +08:00 app is 28 February in
            // UTC, so the 201 File would have shown the month before the one
            // that was entered. Writes go through the mutators below, because
            // a custom-format cast is not treated as date-castable on the way
            // in and "2018-03" would reach MySQL verbatim.
            'date_from' => 'date:Y-m',
            'date_to' => 'date:Y-m',
            'is_current' => 'boolean',
            'monthly_salary' => 'float',
            'appointment_status' => AppointmentStatus::class,
            'is_government_service' => 'boolean',
        ];
    }

    protected function setDateFromAttribute(mixed $value): void
    {
        $this->attributes['date_from'] = self::monthStart($value);
    }

    protected function setDateToAttribute(mixed $value): void
    {
        $this->attributes['date_to'] = self::monthStart($value);
    }

    /**
     * The first of whatever month the value falls in.
     *
     * Accepts "2018-03" from the month input and a full date from a seeder or
     * an import, and stores the same thing either way. The day is not part of
     * the record, so it is never allowed to vary.
     */
    private static function monthStart(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value)->startOfMonth()->toDateString();
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
