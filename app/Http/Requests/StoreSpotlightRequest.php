<?php

namespace App\Http\Requests;

use App\Support\YouTube;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSpotlightRequest extends FormRequest
{
    public const MAX_IMAGE_KILOBYTES = 10240;

    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * A graphic, a YouTube video, or both. Raster images only: the graphic is
     * shown inline on the public page, and an SVG is a document that can
     * carry script.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'image' => ['required_without:video_url', 'nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:'.self::MAX_IMAGE_KILOBYTES],
            'video_url' => ['nullable', 'string', 'max:255', function (string $attribute, mixed $value, Closure $fail): void {
                if (! YouTube::isVideoLink($value)) {
                    $fail(__('Paste a YouTube video link, e.g. https://youtu.be/… or https://www.youtube.com/watch?v=…'));
                }
            }],
            'featured_on' => ['required', 'date_format:Y-m-d'],
            'is_published' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'image.required_without' => __('Add a graphic, a YouTube video, or both.'),
        ];
    }
}
