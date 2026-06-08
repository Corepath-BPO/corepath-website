<?php

namespace App\Http\Requests;

use App\Enums\LeavePayStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class ApproveLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'pay_status' => ['required', new Enum(LeavePayStatus::class)],
            'review_note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
