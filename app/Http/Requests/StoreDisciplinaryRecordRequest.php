<?php

namespace App\Http\Requests;

use App\Enums\DisciplinaryAction;
use App\Enums\DisciplinaryOffense;
use App\Enums\OffenseLevel;
use App\Enums\SuspensionLength;
use App\Models\DisciplinaryRecord;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDisciplinaryRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        // HR against anyone, a supervisor against their own reports. Editing
        // is checked again against the record itself in the controller.
        return $this->user()?->can('fileAgainst', [DisciplinaryRecord::class, $this->route('employee')]) === true;
    }

    /**
     * Blank CC rows from the form are dropped and duplicates folded, so the
     * list validated is the list that gets copied.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->has('cc_emails')) {
            return;
        }

        $this->merge([
            'cc_emails' => collect((array) $this->input('cc_emails', []))
                ->map(fn (mixed $address): string => strtolower(trim((string) $address)))
                ->filter()
                ->unique()
                ->values()
                ->all(),
        ]);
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
            // column cannot end up holding a length against a verbal warning.
            'suspension_length' => [
                Rule::requiredIf(fn (): bool => $this->input('action') === DisciplinaryAction::Suspension->value),
                Rule::prohibitedIf(fn (): bool => $this->input('action') !== DisciplinaryAction::Suspension->value),
                'nullable', Rule::enum(SuspensionLength::class),
            ],
            // A summary, needed only when nothing documents the incident:
            // no file sent with a new record, and none already on an old one.
            'description' => [
                Rule::requiredIf(fn (): bool => ! $this->isDocumented()),
                'nullable', 'string', 'max:5000',
            ],
            'corrective_action' => ['nullable', 'string', 'max:2000'],
            'effective_on' => ['nullable', 'date'],
            // Optional scans sent with a new record; same limits as attaching later.
            'files' => ['nullable', 'array', 'max:5'],
            'files.*' => ['file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx'],
            // Who is copied on the filing email. Only an admin's list is used;
            // see Admin\DisciplinaryRecordController::copiedOn().
            'cc_emails' => ['nullable', 'array', 'max:10'],
            'cc_emails.*' => ['email', 'max:255'],
        ];
    }

    /**
     * Whether a document backs the record: a file sent with it, or one
     * already attached to the record being edited.
     */
    private function isDocumented(): bool
    {
        if (array_filter((array) $this->file('files', [])) !== []) {
            return true;
        }

        $record = $this->route('record');

        return $record instanceof DisciplinaryRecord && $record->attachments()->exists();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'suspension_length.required' => 'Say how long the suspension runs for.',
            'suspension_length.prohibited' => 'Only a suspension is served for a length of time.',
            'incident_date.before_or_equal' => 'The incident date cannot be in the future.',
            'description.required' => 'Summarise what happened, or attach the document that does.',
            'files.max' => 'Attach up to 5 files at a time.',
            'files.*.max' => 'Each file must be 10 MB or smaller.',
            'files.*.mimes' => 'Files must be PDF, JPG, PNG or Word documents.',
            'cc_emails.max' => 'Copy at most 10 addresses.',
            'cc_emails.*.email' => 'Each CC must be a valid email address.',
        ];
    }
}
