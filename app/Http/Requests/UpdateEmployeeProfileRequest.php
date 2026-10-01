<?php

namespace App\Http\Requests;

use App\Models\Employee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        $employee = $this->employee();

        return $employee !== null && $this->user()?->can('updateProfile', $employee) === true;
    }

    /**
     * The admin route names the employee; the self route is always the caller's own.
     */
    public function employee(): ?Employee
    {
        $employee = $this->route('employee') ?? $this->user()?->employee;

        return $employee instanceof Employee ? $employee : null;
    }

    /**
     * Interests arrive as typed: trimmed, blanks dropped, and repeats
     * removed case-insensitively so "Travel" and "travel" are one interest.
     */
    protected function prepareForValidation(): void
    {
        $interests = $this->input('interests', []);

        // Anything but a list of scalars is left as sent for the rules to reject.
        if (! is_array($interests) || collect($interests)->contains(fn (mixed $interest): bool => ! is_scalar($interest) && $interest !== null)) {
            return;
        }

        $interests = collect($interests)
            ->map(fn (mixed $interest): string => trim((string) $interest))
            ->filter(fn (string $interest): bool => $interest !== '')
            ->unique(fn (string $interest): string => mb_strtolower($interest))
            ->values()
            ->all();

        $this->merge(['interests' => $interests]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'about_me' => ['nullable', 'string', 'max:2000'],
            'personal_quote' => ['nullable', 'string', 'max:255'],
            'interests' => ['array', 'max:10'],
            'interests.*' => ['string', 'max:40'],
            'skills' => ['array'],
            'skills.*.id' => [
                'required',
                'integer',
                Rule::exists('employee_skills', 'id')->where('employee_id', $this->employee()?->id),
            ],
            'skills.*.level' => ['nullable', 'integer', 'between:1,5'],
        ];
    }
}
