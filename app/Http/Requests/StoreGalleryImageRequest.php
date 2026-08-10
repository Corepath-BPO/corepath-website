<?php

namespace App\Http\Requests;

use App\Enums\Module;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreGalleryImageRequest extends FormRequest
{
    /**
     * How many photos one upload may carry.
     *
     * Bounded because the whole batch is re-encoded twice over in the request,
     * and PHP's own upload limits would otherwise decide the ceiling by
     * truncating the batch silently.
     */
    public const MAX_PER_UPLOAD = 20;

    public function authorize(): bool
    {
        return $this->user()?->canAccessModule(Module::Company) === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'images' => ['required', 'array', 'max:'.self::MAX_PER_UPLOAD],
            // No SVG here, unlike partner logos: these are photographs, and an
            // SVG would skip the raster pipeline that makes the thumbnails.
            'images.*' => ['file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:8192'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'images.max' => 'Up to :max photos at a time.',
            'images.*.max' => 'Each photo must be 8MB or smaller.',
            'images.*.mimes' => 'Photos must be PNG, JPG, or WebP.',
        ];
    }
}
