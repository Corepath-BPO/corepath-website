<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSpotlightRequest extends FormRequest
{
    public const MAX_IMAGE_KILOBYTES = 10240;

    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * Raster images only: the graphic is shown inline on the public page, and
     * an SVG is a document that can carry script.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'image' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:'.self::MAX_IMAGE_KILOBYTES],
            'featured_on' => ['required', 'date_format:Y-m-d'],
            'is_published' => ['boolean'],
        ];
    }
}
