<?php

namespace App\Http\Requests;

use App\Enums\MeetingMethod;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * A client booking a consultation call: the time they picked, and the same
 * preparation answers the consultation form asks for.
 *
 * Extends the consultation request so the answers are validated by the one set
 * of rules -- minus the "preferred time" fields, which a real booking replaces.
 */
class StoreBookingRequest extends StoreConsultationRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        unset($rules['preferred_contact_method'], $rules['preferred_meeting_at'], $rules['heard_about_us']);

        return [
            ...$rules,
            'starts_at' => ['required', 'date'],
            'timezone' => ['required', 'timezone:all'],
            'meeting_method' => ['required', Rule::enum(MeetingMethod::class)],
            // A phone call needs somebody to ring.
            'phone' => ['nullable', 'required_if:meeting_method,'.MeetingMethod::Phone->value, 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [...parent::attributes(), 'starts_at' => 'meeting time', 'timezone' => 'time zone', 'meeting_method' => 'how to meet'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [...parent::messages(), 'phone.required_if' => __('Add the number we should call.')];
    }

    /**
     * The answers that go on the lead, without the slot fields.
     *
     * @return array<string, mixed>
     */
    public function answers(): array
    {
        return [...$this->safe()->except(['starts_at', 'timezone', 'meeting_method']), 'name' => $this->displayName()];
    }

    public function meetingMethod(): MeetingMethod
    {
        return MeetingMethod::from($this->validated('meeting_method'));
    }

    public function startsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->validated('starts_at'))->utc();
    }
}
