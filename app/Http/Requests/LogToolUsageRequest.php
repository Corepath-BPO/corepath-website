<?php

namespace App\Http\Requests;

use App\Enums\MarketingTool;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A run of one of the contact page's self-serve tools.
 *
 * The figures are computed in the browser and taken at face value here. They
 * are aggregate marketing data, not an invoice -- the endpoint is throttled,
 * and the ranges below keep a malformed or mischievous payload from poisoning
 * an average.
 */
class LogToolUsageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tool' => ['required', Rule::enum(MarketingTool::class)],
            // Present when the browser is updating a run it already started.
            'token' => ['nullable', 'uuid'],
            'results' => ['required', 'array'],
            'score' => ['nullable', 'integer', 'min:0', 'max:20'],
            'band' => ['nullable', 'string', 'max:60'],
            'estimated_annual_savings' => ['nullable', 'numeric', 'min:-9999999999', 'max:9999999999'],
        ];
    }
}
