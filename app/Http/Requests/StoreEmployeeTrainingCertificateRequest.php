<?php

namespace App\Http\Requests;

use App\Models\Employee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Certificates for a Learning & Development row: PDFs, or a scan or photo of
 * the paper copy. Only types the view window can show, so every certificate
 * opens in place as well as downloading.
 */
class StoreEmployeeTrainingCertificateRequest extends FormRequest
{
    public const MAX_FILE_KILOBYTES = 10240;

    /** Per upload, well inside PHP's max_file_uploads and post_max_size. */
    public const MAX_FILES = 5;

    public function authorize(): bool
    {
        $employee = $this->route('employee');

        // Self routes have no {employee}; fall back to the current user's employee.
        $employee ??= $this->user()?->employee;

        return $employee instanceof Employee
            && $this->user()?->can('update', $employee) === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'files' => ['required', 'array', 'min:1', 'max:'.self::MAX_FILES],
            'files.*' => [
                'required',
                'file',
                'max:'.self::MAX_FILE_KILOBYTES,
                'mimes:pdf,jpg,jpeg,png',
                // Judged on the bytes too, so a renamed file is refused.
                'mimetypes:application/pdf,image/jpeg,image/png',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['files' => 'certificates', 'files.*' => 'certificate'];
    }
}
