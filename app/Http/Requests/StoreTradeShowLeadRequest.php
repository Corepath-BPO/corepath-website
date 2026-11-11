<?php

namespace App\Http\Requests;

use App\Enums\EngagementType;
use App\Support\TradeShow;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A lead from the trade show page.
 *
 * Kept short on purpose: it is filled in on a phone at a booth, or by somebody
 * who walked past one. Who they are, how to reach them, the role and
 * arrangement they have in mind, and how they want to meet -- the rest is the
 * conversation.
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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'company' => ['required', 'string', 'max:255'],
            'position_wanted' => ['nullable', 'string', 'max:255'],
            'engagement_type' => ['nullable', Rule::enum(EngagementType::class)],
            // Only the ways still on offer today: no booth once it is packed.
            'meeting' => ['required', Rule::in(collect(TradeShow::meetingOptions())->pluck('value')->all())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'full name',
            'email' => 'business email',
            'company' => 'company name',
            'position_wanted' => 'role',
            'engagement_type' => 'preferred staffing arrangement',
            'meeting' => 'how you would like to meet',
        ];
    }

    /**
     * How they asked to meet, as the lead's message. The pipeline has no
     * column for it, and the person working the lead needs it before
     * anything else.
     */
    public function leadMessage(): string
    {
        return collect(TradeShow::meetingOptions())
            ->firstWhere('value', $this->validated('meeting'))['label'].'.';
    }

    public function wantsCall(): bool
    {
        return $this->validated('meeting') === 'call';
    }
}
