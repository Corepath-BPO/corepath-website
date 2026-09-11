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
            // Left out, or left as filed, means charge what was filed. Zero is
            // a real answer: a leave entirely covered by holidays is approved
            // with pay and costs the employee nothing.
            'charged_days' => ['nullable', 'numeric', 'min:0', 'max:365', 'decimal:0,2'],
            'review_note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * The days HR decided to draw from the balance, or null to draw the filed days.
     *
     * Only an admin's decision carries one. The supervisor queue offers pay
     * status and remarks and nothing else, so a `charged_days` arriving from
     * a supervisor is a hand-built request rather than a screen -- ignored
     * here so neither approval controller has to remember to.
     */
    public function chargedDays(): ?float
    {
        if ($this->user()?->is_admin !== true) {
            return null;
        }

        $days = $this->validated('charged_days');

        return $days === null ? null : (float) $days;
    }
}
