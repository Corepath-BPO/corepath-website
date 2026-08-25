<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * "Email me my results" -- the optional capture beside a tool's result.
 *
 * The result is already on screen, so this is not a gate. Someone filling it
 * in wants a copy to forward to a partner or a CFO, which makes them a good
 * deal warmer than the average visitor.
 */
class StoreToolResultsRequest extends FormRequest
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
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'first_name' => 'first name',
            'last_name' => 'last name',
            'email' => 'work email',
        ];
    }

    public function displayName(): string
    {
        return trim($this->string('first_name').' '.$this->string('last_name'));
    }
}
