<?php

namespace App\Http\Requests;

use App\Enums\ApplicationDocumentType;
use App\Enums\ApplicationSource;
use App\Enums\PreferredContactMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreJobApplicationRequest extends FormRequest
{
    /**
     * The ceiling on every file the form accepts, and on how many supporting
     * documents may come with one application.
     *
     * Public because the apply form states both up front and enforces the size
     * as the file is chosen: the server rejects an oversize attachment either
     * way, but only one of those two answers arrives before the applicant has
     * spent their upload on it.
     */
    public const MAX_FILE_KILOBYTES = 5120;

    public const MAX_DOCUMENTS = 10;

    /**
     * A posting that is not open accepts nothing, so it is checked here rather
     * than in the controller: validation runs first, and a closed posting would
     * otherwise answer a malformed application with a field-by-field list of
     * what to fix instead of a 404.
     */
    public function authorize(): bool
    {
        abort_unless($this->route('jobPosting')->isOpen(), 404);

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->positionRules(),
            ...$this->applicantRules(),
            ...$this->documentRules(),
            ...$this->referenceRules(),
            ...$this->declarationRules(),
            'website' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    private function positionRules(): array
    {
        return [
            'source' => ['required', Rule::enum(ApplicationSource::class)],
            // Only "Other" carries the free-text detail; requiring it anywhere
            // else would block a perfectly valid answer.
            'source_detail' => [
                Rule::requiredIf($this->input('source') === ApplicationSource::Other->value),
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    private function applicantRules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'current_address' => ['required', 'string', 'max:1000'],
            'preferred_contact' => ['required', Rule::enum(PreferredContactMethod::class)],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'portfolio_url' => ['nullable', 'url', 'max:255'],
            'expected_salary' => ['nullable', 'string', 'max:100'],
            'available_from' => ['required', 'date', 'after_or_equal:today'],
        ];
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    private function documentRules(): array
    {
        return [
            'resume' => ['required', 'file', 'mimes:pdf', 'max:'.self::MAX_FILE_KILOBYTES],
            'documents' => ['nullable', 'array', 'max:'.self::MAX_DOCUMENTS],
            'documents.*.type' => ['required', Rule::enum(ApplicationDocumentType::class)],
            // Supporting documents allow images because certificates and IDs
            // are routinely photographed rather than scanned to PDF.
            'documents.*.file' => ['required', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:'.self::MAX_FILE_KILOBYTES],
        ];
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    private function referenceRules(): array
    {
        return [
            'references' => ['required', 'array', 'min:2', 'max:5'],
            'references.*.name' => ['required', 'string', 'max:255'],
            'references.*.relationship' => ['required', 'string', 'max:255'],
            'references.*.company' => ['nullable', 'string', 'max:255'],
            // A reference nobody can reach is not a reference. Either channel
            // will do -- requiring both would reject a perfectly good referee
            // who only gave a mobile number -- but one of them is mandatory.
            'references.*.email' => ['required_without:references.*.phone', 'nullable', 'email', 'max:255'],
            'references.*.phone' => ['required_without:references.*.email', 'nullable', 'string', 'max:50'],
        ];
    }

    /**
     * Every declaration on the form must be affirmatively accepted -- an
     * application carrying an unchecked consent is not one we may act on, so
     * these are `accepted` rather than plain booleans.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    private function declarationRules(): array
    {
        return [
            'certified_information_true' => ['accepted'],
            'authorized_background_check' => ['accepted'],
            'certified_documents_authentic' => ['accepted'],
            'consented_to_communications' => ['accepted'],
            'consented_to_data_privacy' => ['accepted'],
            'consented_to_drug_testing' => ['accepted'],
            'signature_name' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * The file ceiling as the form states it to the applicant.
     */
    public static function maxFileMegabytes(): int
    {
        return intdiv(self::MAX_FILE_KILOBYTES, 1024);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'website' => 'submission',
            'source_detail' => 'source detail',
            'current_address' => 'current address',
            'preferred_contact' => 'preferred method of contact',
            'available_from' => 'date available to start',
            'signature_name' => 'electronic signature',
            'certified_information_true' => 'applicant declaration',
            'authorized_background_check' => 'background verification authorization',
            'certified_documents_authentic' => 'certification of original documents',
            'consented_to_communications' => 'consent to recruitment communications',
            'consented_to_data_privacy' => 'data privacy consent',
            'consented_to_drug_testing' => 'drug testing consent',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'references.min' => 'Please provide at least two professional references.',
            'references.*.email.required_without' => 'Give an email address or a phone number for this reference.',
            'references.*.phone.required_without' => 'Give an email address or a phone number for this reference.',
            'signature_name.required' => 'Type your complete legal name to sign this application.',
            // Laravel counts in kilobytes; an applicant looking at their own
            // file manager counts in megabytes.
            'resume.max' => 'Your resume must be '.self::maxFileMegabytes().' MB or smaller.',
            'documents.*.file.max' => 'Each supporting document must be '.self::maxFileMegabytes().' MB or smaller.',
            'documents.max' => 'You may attach up to '.self::MAX_DOCUMENTS.' supporting documents.',
        ];
    }
}
