<?php

namespace App\Http\Requests;

use App\Models\Employee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEmployeePdsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $employee = $this->route('employee');

        // Self route has no {employee}; fall back to the current user's employee.
        $employee ??= $this->user()?->employee;

        return $employee instanceof Employee
            && $this->user()?->can('update', $employee) === true;
    }

    /**
     * The "same as residential" checkbox is a non-null column, so an absent or
     * null value must be treated as unchecked rather than written as NULL.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'perm_same_as_residential' => $this->boolean('perm_same_as_residential'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $text = ['nullable', 'string', 'max:255'];
        $detail = ['nullable', 'string', 'max:1000'];

        return [
            // Personal information
            'surname' => $text,
            'first_name' => $text,
            'middle_name' => $text,
            'name_extension' => ['nullable', 'string', 'max:20'],
            'place_of_birth' => $text,
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'sex' => ['nullable', 'string', 'max:20'],
            'civil_status' => ['nullable', 'string', 'max:30'],
            'religion' => ['nullable', 'string', 'max:60'],
            'sss_number' => $text,
            'philhealth_number' => $text,
            'pagibig_number' => $text,
            'tin' => $text,
            'emergency_contact_name' => $text,
            'emergency_contact_phone' => ['nullable', 'string', 'max:50'],
            'emergency_contact_relationship' => $text,
            'height_m' => ['nullable', 'numeric', 'min:0', 'max:3'],
            'weight_kg' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'blood_type' => ['nullable', 'string', 'max:10'],
            'gsis_number' => $text,
            'agency_employee_number' => $text,
            'citizenship' => $text,
            'dual_citizenship_type' => ['nullable', 'string', 'max:50'],
            'dual_citizenship_country' => $text,
            'telephone' => ['nullable', 'string', 'max:50'],
            'mobile' => ['nullable', 'string', 'max:50'],
            'personal_email' => ['nullable', 'email', 'max:255'],

            // Residential address
            'res_house_lot' => $text,
            'res_street' => $text,
            'res_subdivision' => $text,
            'res_barangay' => $text,
            'res_city' => $text,
            'res_province' => $text,
            'res_zip' => ['nullable', 'string', 'max:20'],

            // Permanent address
            'perm_same_as_residential' => ['boolean'],
            'perm_house_lot' => $text,
            'perm_street' => $text,
            'perm_subdivision' => $text,
            'perm_barangay' => $text,
            'perm_city' => $text,
            'perm_province' => $text,
            'perm_zip' => ['nullable', 'string', 'max:20'],

            // Family background
            'spouse_surname' => $text,
            'spouse_first_name' => $text,
            'spouse_middle_name' => $text,
            'spouse_name_extension' => ['nullable', 'string', 'max:20'],
            'spouse_occupation' => $text,
            'spouse_employer' => $text,
            'spouse_business_address' => $text,
            'spouse_telephone' => ['nullable', 'string', 'max:50'],
            'father_surname' => $text,
            'father_first_name' => $text,
            'father_middle_name' => $text,
            'father_name_extension' => ['nullable', 'string', 'max:20'],
            'mother_surname' => $text,
            'mother_first_name' => $text,
            'mother_middle_name' => $text,

            // Declarations (Yes/No + details)
            'related_to_appointing_authority' => ['nullable', 'boolean'],
            'related_to_appointing_authority_details' => $detail,
            'guilty_admin_offense' => ['nullable', 'boolean'],
            'guilty_admin_offense_details' => $detail,
            'criminally_charged' => ['nullable', 'boolean'],
            'criminally_charged_details' => $detail,
            'convicted' => ['nullable', 'boolean'],
            'convicted_details' => $detail,
            'separated_from_service' => ['nullable', 'boolean'],
            'separated_from_service_details' => $detail,
            'candidate_resigned' => ['nullable', 'boolean'],
            'candidate_resigned_details' => $detail,
            'immigrant_or_resident_abroad' => ['nullable', 'boolean'],
            'immigrant_or_resident_abroad_details' => $detail,
            'is_indigenous' => ['nullable', 'boolean'],
            'is_indigenous_details' => $detail,
            'is_pwd' => ['nullable', 'boolean'],
            'is_pwd_details' => $detail,
            'is_solo_parent' => ['nullable', 'boolean'],
            'is_solo_parent_details' => $detail,
        ];
    }
}
