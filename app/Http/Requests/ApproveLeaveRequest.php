<?php

namespace App\Http\Requests;

use App\Enums\LeavePayStatus;
use App\Models\LeaveRequest;
use App\Support\LeaveApproval;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class ApproveLeaveRequest extends FormRequest
{
    /**
     * Reached from two screens now: HR's queue and a supervisor's own. The
     * supervisor is usually not an admin, so admin alone is no longer the
     * test -- who may decide this particular application is.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $leave = $this->route('leaveRequest');

        if ($user === null || ! $leave instanceof LeaveRequest) {
            return false;
        }

        return LeaveApproval::canDecide($user, $leave);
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
