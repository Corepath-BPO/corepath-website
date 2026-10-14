<?php

namespace App\Http\Requests;

use App\Models\DocumentType;
use App\Models\Employee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreEmployeeDocumentRequest extends FormRequest
{
    /**
     * The 201 file lock (EmployeePolicy::update) is about changing what was
     * declared. Handing in a document HR requires adds to the file without
     * changing it, and it is the only way off the "still to submit" list --
     * so the owner may always upload a required type, locked or not.
     */
    public function authorize(): bool
    {
        $employee = $this->route('employee');

        // Self routes have no {employee}; fall back to the current user's employee.
        $employee ??= $this->user()?->employee;

        if (! $employee instanceof Employee) {
            return false;
        }

        if ($this->user()?->can('update', $employee) === true) {
            return true;
        }

        return $employee->user_id === $this->user()?->id
            && DocumentType::query()
                ->required()
                ->whereKey($this->integer('document_type_id'))
                ->exists();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'document_type_id' => ['required', 'integer', 'exists:document_types,id'],
            'title' => ['nullable', 'string', 'max:255'],
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx'],
        ];
    }
}
