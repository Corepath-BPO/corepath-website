<?php

namespace App\Http\Requests;

use App\Support\Declaration;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitEmployeeFileRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $consents = collect(Declaration::requiredConsents())
            ->mapWithKeys(fn (string $key): array => [
                // Each consent is ticked separately, so each is required
                // separately. `accepted` rejects a false or missing value.
                "consents.{$key}" => ['required', 'accepted'],
            ])
            ->all();

        return [
            // Pinning the version rejects a submission made against wording
            // that has since been revised -- a stale tab would otherwise
            // record agreement to text the employee never saw.
            'version' => ['required', 'string', Rule::in([Declaration::VERSION])],
            'consents' => ['required', 'array'],
            ...$consents,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'version.in' => 'The declaration has been updated. Please reload the page and read it again before submitting.',
            'consents.*.accepted' => 'All three declarations must be accepted before you can submit.',
        ];
    }
}
