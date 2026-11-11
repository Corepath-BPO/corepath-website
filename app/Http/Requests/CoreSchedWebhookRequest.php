<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * One booking event from CoreSched. The sender is proved by
 * VerifyCoreSchedSignature; this only holds the body to what a lead needs.
 */
class CoreSchedWebhookRequest extends FormRequest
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
            'event' => ['required', 'string', 'max:64'],
            'sequence' => ['required', 'integer', 'min:1'],
            'booking' => ['required', 'array'],
            'booking.uid' => ['required', 'string', 'max:255'],
            'booking.rescheduled_from_uid' => ['nullable', 'string', 'max:255'],
            'booking.starts_at' => ['required', 'date'],
            'booking.notes' => ['nullable', 'string', 'max:65535'],
            'booking.host.name' => ['nullable', 'string', 'max:255'],
            'booking.host.email' => ['nullable', 'email', 'max:255'],
            'booking.invitee.name' => ['required', 'string', 'max:255'],
            'booking.invitee.email' => ['required', 'email', 'max:255'],
            'booking.invitee.phone' => ['nullable', 'string', 'max:255'],
            'booking.cancellation.reason' => ['nullable', 'string', 'max:65535'],
        ];
    }
}
