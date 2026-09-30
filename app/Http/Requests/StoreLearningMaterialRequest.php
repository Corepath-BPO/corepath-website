<?php

namespace App\Http\Requests;

use App\Enums\Module;
use App\Models\LearningMaterial;
use App\Support\LearningFileRules;
use App\Support\PolicyBodyRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreLearningMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessModule(Module::Hr) === true;
    }

    /**
     * An untouched editor posts empty markup, and an "Add link" row left
     * blank posts two empty strings. Both mean nothing.
     */
    protected function prepareForValidation(): void
    {
        $links = collect((array) $this->input('links', []))
            ->filter(fn (mixed $link): bool => is_array($link)
                && (trim((string) ($link['label'] ?? '')) !== '' || trim((string) ($link['url'] ?? '')) !== ''))
            ->values()
            ->all();

        $this->merge([
            'body' => PolicyBodyRules::normalize($this->input('body')),
            'links' => $links,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', 'string', 'max:80'],
            'summary' => ['nullable', 'string', 'max:300'],
            'body' => ['nullable', 'string', 'max:200000'],
            'is_published' => ['boolean'],
            'files' => ['array', 'max:9'],
            'files.*' => ['file', 'max:20480', LearningFileRules::MIMES],
            'links' => ['array', 'max:20'],
            'links.*.label' => ['required', 'string', 'max:160'],
            'links.*.url' => ['required', 'string', 'max:2048', 'url:http,https'],
            // Everyone unless narrowed; a narrowed audience names departments,
            // people, or both, and anyone in either may open the material.
            'audience' => ['nullable', Rule::in(['everyone', 'specific'])],
            'department_ids' => ['array'],
            'department_ids.*' => ['integer', 'exists:departments,id'],
            'employee_ids' => ['array'],
            'employee_ids.*' => ['integer', 'exists:employees,id'],
        ];
    }

    /**
     * A material staff can open must hold something: text, a file (new or
     * already attached), or a link.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $material = $this->route('learningMaterial');
                $hasFiles = $this->file('files', []) !== []
                    || ($material instanceof LearningMaterial && $material->attachments()->exists());

                if ($this->input('body') === null && ! $hasFiles && $this->input('links') === []) {
                    $validator->errors()->add('body', __('Add some text, a file, or a link.'));
                }

                if ($this->targetsSpecificPeople() && $this->input('department_ids', []) === [] && $this->input('employee_ids', []) === []) {
                    $validator->errors()->add('audience', __('Pick at least one department or person, or choose Everyone.'));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...LearningFileRules::messages('files.*'),
            'links.*.url.url' => __('Links must start with http:// or https://.'),
            'links.*.url.required' => __('Add the address this link goes to.'),
            'links.*.label.required' => __('Give this link a name staff will recognise.'),
        ];
    }

    public function targetsSpecificPeople(): bool
    {
        return $this->input('audience') === 'specific';
    }
}
