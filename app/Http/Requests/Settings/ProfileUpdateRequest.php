<?php

namespace App\Http\Requests\Settings;

use App\Concerns\ProfileValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProfileUpdateRequest extends FormRequest
{
    use ProfileValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * The two author fields are only editable here, not at registration: they
     * describe somebody who has written something, which nobody has done on
     * the day their account is made.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->profileRules($this->user()->id),
            'author_title' => ['nullable', 'string', 'max:120'],
            // Long enough for a real paragraph, short enough that it stays a
            // byline rather than becoming a second article.
            'author_bio' => ['nullable', 'string', 'max:600'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'author_title' => 'author title',
            'author_bio' => 'author bio',
        ];
    }
}
