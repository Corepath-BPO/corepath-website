<?php

namespace App\Http\Requests;

use App\Enums\Module;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The job description as an uploaded document.
 *
 * PDF or Word only, and the same ceiling as an applicant's resume: a job
 * description that will not open on a phone is not doing its job.
 */
class StoreJobDescriptionFileRequest extends FormRequest
{
    public const MAX_FILE_KILOBYTES = 5120;

    public function authorize(): bool
    {
        return $this->user()?->canAccessModule(Module::Hr) === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:'.self::MAX_FILE_KILOBYTES],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['file' => 'job description'];
    }
}
