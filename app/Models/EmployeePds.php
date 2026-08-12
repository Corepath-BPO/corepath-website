<?php

namespace App\Models;

use App\Models\Concerns\LogsFileHistory;
use Database\Factories\EmployeePdsFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'employee_id', 'surname', 'first_name', 'middle_name', 'name_extension',
    'place_of_birth', 'date_of_birth', 'sex', 'civil_status', 'religion',
    'height_m', 'weight_kg', 'blood_type',
    'sss_number', 'philhealth_number', 'pagibig_number', 'tin',
    'agency_employee_number', 'citizenship', 'dual_citizenship_type', 'dual_citizenship_country',
    'telephone', 'mobile', 'personal_email',
    'emergency_contact_name', 'emergency_contact_phone', 'emergency_contact_relationship',
    'res_house_lot', 'res_street', 'res_subdivision', 'res_barangay', 'res_city', 'res_province', 'res_zip',
    'perm_same_as_residential', 'perm_house_lot', 'perm_street', 'perm_subdivision', 'perm_barangay', 'perm_city', 'perm_province', 'perm_zip',
    'spouse_surname', 'spouse_first_name', 'spouse_middle_name', 'spouse_name_extension', 'spouse_occupation', 'spouse_employer', 'spouse_business_address', 'spouse_telephone',
    'father_surname', 'father_first_name', 'father_middle_name', 'father_name_extension',
    'mother_surname', 'mother_first_name', 'mother_middle_name',
    'related_to_appointing_authority', 'related_to_appointing_authority_details',
    'guilty_admin_offense', 'guilty_admin_offense_details',
    'criminally_charged', 'criminally_charged_details',
    'convicted', 'convicted_details',
    'separated_from_service', 'separated_from_service_details',
    'candidate_resigned', 'candidate_resigned_details',
    'immigrant_or_resident_abroad', 'immigrant_or_resident_abroad_details',
    'is_indigenous', 'is_indigenous_details',
    'is_pwd', 'is_pwd_details',
    'is_solo_parent', 'is_solo_parent_details',
])]
class EmployeePds extends Model
{
    /** @use HasFactory<EmployeePdsFactory> */
    use HasFactory;

    use LogsFileHistory;

    protected $table = 'employee_pds';

    protected static function booted(): void
    {
        // The other half of the birthdate sync -- see Employee::booted(). A date
        // corrected on the 201 File is the same fact as the one on the employee
        // record, so it lands on both and the birthday calendar and the age
        // report follow.
        static::saved(function (EmployeePds $pds): void {
            if (! $pds->wasChanged('date_of_birth')) {
                return;
            }

            $employee = $pds->employee;
            $incoming = $pds->date_of_birth?->toDateString();

            // Compared as strings so a null on either side is just a value,
            // and so the write stops after one hop rather than bouncing back.
            if ($employee !== null && $employee->birthdate?->toDateString() !== $incoming) {
                $employee->update(['birthdate' => $incoming]);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Y-m-d, not a bare date cast: these feed native date inputs, and a
            // Carbon serializes to a UTC ISO string that shifts a Manila (UTC+8)
            // midnight back to the previous day.
            'date_of_birth' => 'date:Y-m-d',
            'height_m' => 'float',
            'weight_kg' => 'float',
            'perm_same_as_residential' => 'boolean',
            'related_to_appointing_authority' => 'boolean',
            'guilty_admin_offense' => 'boolean',
            'criminally_charged' => 'boolean',
            'convicted' => 'boolean',
            'separated_from_service' => 'boolean',
            'candidate_resigned' => 'boolean',
            'immigrant_or_resident_abroad' => 'boolean',
            'is_indigenous' => 'boolean',
            'is_pwd' => 'boolean',
            'is_solo_parent' => 'boolean',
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
