<?php

namespace App\Http\Requests;

use App\Enums\LeaveCreditType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdjustLeaveCreditsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in($this->manualTypes())],
            // A grant or a deduction is a movement, so zero means nothing
            // happened; a correction is a target, and zero is a legitimate
            // one -- wiping a balance out is a real thing HR does. So is a
            // negative one: an employee who took leave they had not yet
            // earned owes it back, and the target says so.
            'days' => [
                'required',
                'numeric',
                'max:999',
                $this->isCorrection() ? 'min:-999' : 'min:0.01',
            ],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Whether the figure being sent is a target balance rather than a movement.
     */
    private function isCorrection(): bool
    {
        return $this->input('type') === LeaveCreditType::Correction->value;
    }

    /**
     * @return list<string>
     */
    private function manualTypes(): array
    {
        return array_map(
            fn (LeaveCreditType $type): string => $type->value,
            array_filter(LeaveCreditType::cases(), fn (LeaveCreditType $type): bool => $type->isManual()),
        );
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'days.min' => 'Enter how many days to apply.',
        ];
    }
}
