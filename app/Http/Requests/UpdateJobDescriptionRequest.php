<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateJobDescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * Normalise the incoming sections: sanitise each body's HTML and drop
     * blank sections (no title and no meaningful body).
     */
    protected function prepareForValidation(): void
    {
        $sections = $this->input('job_description', []);

        if (! is_array($sections)) {
            $this->merge(['job_description' => null]);

            return;
        }

        $clean = [];

        foreach ($sections as $section) {
            if (! is_array($section)) {
                continue;
            }

            $title = trim((string) ($section['title'] ?? ''));
            $body = $this->sanitizeHtml((string) ($section['body'] ?? ''));

            if ($title === '' && $body === null) {
                continue;
            }

            $clean[] = ['title' => $title, 'body' => $body ?? ''];
        }

        $this->merge(['job_description' => $clean === [] ? null : $clean]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'job_description' => ['nullable', 'array', 'max:50'],
            'job_description.*.title' => ['required', 'string', 'max:150'],
            'job_description.*.body' => ['nullable', 'string', 'max:20000'],
        ];
    }

    /**
     * Strip rich-text HTML down to a safe formatting allowlist.
     */
    private function sanitizeHtml(string $html): ?string
    {
        $allowed = '<p><br><strong><b><em><i><u><s><ul><ol><li><h1><h2><h3><blockquote><code><pre>';
        $clean = strip_tags($html, $allowed);

        $clean = preg_replace('/\s(on\w+|style)\s*=\s*"[^"]*"/i', '', $clean);
        $clean = preg_replace("/\s(on\w+|style)\s*=\s*'[^']*'/i", '', (string) $clean);

        return trim(strip_tags((string) $clean)) === '' ? null : $clean;
    }
}
