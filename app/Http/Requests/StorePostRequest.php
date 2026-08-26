<?php

namespace App\Http\Requests;

use App\Enums\PostStatus;
use App\Support\ArticleChecklist;
use App\Support\CaseStudyLinks;
use App\Support\ServiceLinks;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePostRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            // Both sides of the byline are optional: a post may credit a user
            // of this system, a name typed by hand, or nobody at all.
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'author_name' => ['nullable', 'string', 'max:100'],
            // Optional: left blank, the controller derives it from the title.
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string', 'max:200000'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'cover_alt' => ['nullable', 'string', 'max:255'],
            'remove_cover' => ['boolean'],
            'status' => ['required', Rule::enum(PostStatus::class)],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['boolean'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'categories' => ['array'],
            'categories.*' => ['integer', 'exists:post_categories,id'],
            'tags' => ['array', 'max:20'],
            'tags.*' => ['string', 'max:50'],
            // Capped low on purpose: a reader offered nine next steps takes
            // none of them, and the ranking of the list is the editor's point.
            'service_links' => ['array', 'max:4'],
            'service_links.*' => ['string', Rule::in(ServiceLinks::allowedRoutes())],
            // Both resolve against config, so an entry that has been retired
            // cannot be saved against a new article. Empty configs make every
            // value invalid, which is correct -- there is nothing to link to.
            'case_study_slug' => ['nullable', 'string', Rule::in(CaseStudyLinks::allowedSlugs())],
            'checklist_key' => ['nullable', 'string', Rule::in(ArticleChecklist::allowedKeys())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => 'The slug may only contain lowercase letters, numbers, and single hyphens.',
            'service_links.*.in' => 'One of the chosen service pages no longer exists.',
            'case_study_slug.in' => 'That case study is not published.',
            'checklist_key.in' => 'That checklist is not configured.',
        ];
    }
}
