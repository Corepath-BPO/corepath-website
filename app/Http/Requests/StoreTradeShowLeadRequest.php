<?php

namespace App\Http\Requests;

use App\Support\TradeShow;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A lead from the trade show page.
 *
 * Kept short on purpose: it is filled in on a phone at a booth, or by somebody
 * who walked past one. Who they are, how to reach them, and how they want to
 * meet -- the rest is the conversation.
 */
class StoreTradeShowLeadRequest extends FormRequest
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
            'phone' => ['nullable', 'string', 'max:50'],
            'company' => ['required', 'string', 'max:255'],
            'position_wanted' => ['nullable', 'string', 'max:255'],
            // Only the ways still on offer today: no booth once it is packed.
            'meeting' => ['required', Rule::in(collect(TradeShow::meetingOptions())->pluck('value')->all())],
            'message' => ['nullable', 'string', 'max:5000'],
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
            'company' => 'company name',
            'position_wanted' => 'role needed',
            'meeting' => 'how you would like to meet',
        ];
    }

    public function displayName(): string
    {
        return trim($this->string('first_name').' '.$this->string('last_name'));
    }

    /**
     * How they asked to meet, as the lead's message opens, followed by
     * whatever they wrote. The pipeline has no column for it, and the person
     * working the lead needs it before anything else.
     */
    public function leadMessage(): string
    {
        $meeting = collect(TradeShow::meetingOptions())
            ->firstWhere('value', $this->validated('meeting'))['label'];

        return collect([$meeting.'.', $this->validated('message')])
            ->filter()
            ->implode("\n\n");
    }
}
