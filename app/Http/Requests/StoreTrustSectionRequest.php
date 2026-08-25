<?php

namespace App\Http\Requests;

use App\Enums\Module;
use App\Enums\TrustIcon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTrustSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessModule(Module::Company) === true;
    }

    /**
     * The editor writes the bullet points as one line of text each, because
     * that is how they read on the page. They arrive as a single string and
     * are split here, so validation and the model both see the list itself.
     */
    protected function prepareForValidation(): void
    {
        $items = $this->input('items');

        if (! is_string($items)) {
            return;
        }

        $this->merge([
            'items' => collect(preg_split('/\r\n|\r|\n/', $items) ?: [])
                ->map(fn (string $line): string => trim($line))
                ->reject(fn (string $line): bool => $line === '')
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
            'title' => ['required', 'string', 'max:120'],
            'icon' => ['required', Rule::enum(TrustIcon::class)],
            // Markup, not prose: the editor's tags count toward the length.
            'summary' => ['nullable', 'string', 'max:4000'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*' => ['required', 'string', 'max:400'],
            'is_published' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => __('List at least one control under this heading.'),
            'items.max' => __('Keep a section to 20 points; split it in two if it needs more.'),
        ];
    }
}
