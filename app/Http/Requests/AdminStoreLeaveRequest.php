<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

/**
 * HR filing a leave on someone else's behalf.
 *
 * The same application as the staff form, with a subject bolted on -- so it
 * extends it rather than restating it. The half-day rules in particular have
 * to hold identically on both screens: a portion that means half a day when
 * staff file it and a whole day when HR does would charge two different
 * balances for the same leave.
 */
class AdminStoreLeaveRequest extends StoreLeaveRequest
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
            'user_id' => ['required', 'integer', 'exists:users,id'],
            ...parent::rules(),
        ];
    }
}
