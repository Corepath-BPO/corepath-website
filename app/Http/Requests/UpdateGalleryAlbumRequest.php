<?php

namespace App\Http\Requests;

use App\Enums\GalleryCategory;
use App\Enums\Module;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGalleryAlbumRequest extends FormRequest
{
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
            'title' => ['required', 'string', 'max:120'],
            // Optional: an album posted to the wrong page can be moved, but
            // the edit screen only sends this when it is actually changed.
            'category' => ['sometimes', 'required', Rule::enum(GalleryCategory::class)],
            'description' => ['nullable', 'string', 'max:2000'],
            'event_date' => ['nullable', 'date'],
            'is_published' => ['boolean'],
        ];
    }
}
