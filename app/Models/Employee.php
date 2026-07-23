<?php

namespace App\Models;

use App\Enums\EmploymentStatus;
use Carbon\CarbonInterface;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'employee_number',
    'department_id',
    'position_id',
    'hire_date',
    'phone',
    'employment_status',
    'leave_balance',
    'leave_accrued_ytd',
    'leave_accrual_year',
    'birthdate',
    'gender',
    'civil_status',
    'address',
    'emergency_contact_name',
    'emergency_contact_phone',
    'emergency_contact_relationship',
    'sss_number',
    'philhealth_number',
    'pagibig_number',
    'tin',
])]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hire_date' => 'date',
            'birthdate' => 'date',
            'employment_status' => EmploymentStatus::class,
            'leave_balance' => 'float',
            'leave_accrued_ytd' => 'float',
            'leave_accrual_year' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return BelongsTo<Position, $this>
     */
    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    /**
     * @return HasMany<Issuance, $this>
     */
    public function issuances(): HasMany
    {
        return $this->hasMany(Issuance::class);
    }

    /**
     * @return HasMany<Account, $this>
     */
    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    /**
     * @return HasMany<AssetRequest, $this>
     */
    public function assetRequests(): HasMany
    {
        return $this->hasMany(AssetRequest::class);
    }

    /**
     * Whole years of completed service since the hire date, or null when unknown.
     */
    public function yearsOfService(): ?int
    {
        if ($this->hire_date === null) {
            return null;
        }

        return (int) $this->hire_date->diffInYears(now());
    }

    /**
     * A human-readable length of service, e.g. "2 years 3 months", or null when unknown.
     */
    public function tenureForHumans(): ?string
    {
        if ($this->hire_date === null) {
            return null;
        }

        return $this->hire_date->diffForHumans(now(), [
            'parts' => 2,
            'syntax' => CarbonInterface::DIFF_ABSOLUTE,
        ]);
    }
}
