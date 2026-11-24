<?php

namespace App\Http\Requests;

use App\Enums\JobDescriptionFileKind;
use App\Enums\Module;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Documents filed with a job description: the signed copy, SOPs.
 *
 * PDF or Word only, and the same ceiling per file as an applicant's resume: a
 * job description that will not open on a phone is not doing its job.
 */
class StoreJobDescriptionFileRequest extends FormRequest
{
    public const MAX_FILE_KILOBYTES = 5120;

    /** Per upload, well inside PHP's max_file_uploads and post_max_size. */
    public const MAX_FILES = 10;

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
            // Left out by the documents card; the addenda card names it.
            'kind' => ['sometimes', Rule::enum(JobDescriptionFileKind::class)],
            'files' => ['required', 'array', 'min:1', 'max:'.self::MAX_FILES],
            'files.*' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:'.self::MAX_FILE_KILOBYTES],
        ];
    }

    public function kind(): JobDescriptionFileKind
    {
        return $this->enum('kind', JobDescriptionFileKind::class) ?? JobDescriptionFileKind::Document;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['files' => 'documents', 'files.*' => 'document'];
    }
}
