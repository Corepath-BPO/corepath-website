<?php

namespace App\Http\Requests;

use App\Enums\DisciplinaryAction;
use App\Enums\DisciplinaryOffense;
use App\Enums\OffenseLevel;
use App\Models\DisciplinaryRecord;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDisciplinaryRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', DisciplinaryRecord::class) === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Not in the future: a record describes something that happened.
            'incident_date' => ['required', 'date', 'before_or_equal:today'],
            'offense' => ['required', Rule::enum(DisciplinaryOffense::class)],
            'offense_level' => ['required', Rule::enum(OffenseLevel::class)],
            'action' => ['required', Rule::enum(DisciplinaryAction::class)],
            // Required for a suspension and refused for anything else, so the
            // column cannot end up holding days against a verbal warning.
            'suspension_days' => [
                Rule::requiredIf(fn (): bool => $this->input('action') === DisciplinaryAction::Suspension->value),
                Rule::prohibitedIf(fn (): bool => $this->input('action') !== DisciplinaryAction::Suspension->value),
                'nullable', 'integer', 'min:1', 'max:365',
            ],
            'description' => ['required', 'string', 'max:5000'],
            'corrective_action' => ['nullable', 'string', 'max:2000'],
            'effective_on' => ['nullable', 'date'],
            // Optional scans sent with a new record; same limits as attaching later.
            'files' => ['nullable', 'array', 'max:5'],
            'files.*' => ['file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'suspension_days.required' => 'Say how many days the suspension runs for.',
            'suspension_days.prohibited' => 'Only a suspension is served in days.',
            'incident_date.before_or_equal' => 'The incident date cannot be in the future.',
            'files.max' => 'Attach up to 5 files at a time.',
            'files.*.max' => 'Each file must be 10 MB or smaller.',
            'files.*.mimes' => 'Files must be PDF, JPG, PNG or Word documents.',
        ];
    }
}
