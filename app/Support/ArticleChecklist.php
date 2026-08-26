<?php

namespace App\Support;

/**
 * The downloadable checklist an article offers in exchange for an email.
 *
 * Defined in config/blog.php and published by dropping the PDF into
 * public/downloads -- the same arrangement App\Support\RoleScorecard uses. The
 * offer itself does not wait for the file: the form collects a lead either
 * way, and the email says a person is sending the copy when there is nothing
 * to link to yet. Handing out a 404 is the one outcome ruled out.
 */
class ArticleChecklist
{
    /**
     * Every configured checklist, flagged with whether its file is in place.
     *
     * @return list<array{key: string, title: string, summary: string, available: bool}>
     */
    public static function options(): array
    {
        $options = [];

        foreach (config('blog.checklists', []) as $key => $checklist) {
            $options[] = [
                'key' => (string) $key,
                'title' => (string) ($checklist['title'] ?? $key),
                'summary' => (string) ($checklist['summary'] ?? ''),
                'available' => self::url((string) $key) !== null,
            ];
        }

        return $options;
    }

    /**
     * One checklist by key, or null when the key is not configured.
     *
     * @return array{key: string, title: string, summary: string, available: bool}|null
     */
    public static function find(?string $key): ?array
    {
        if ($key === null || $key === '') {
            return null;
        }

        foreach (self::options() as $option) {
            if ($option['key'] === $key) {
                return $option;
            }
        }

        return null;
    }

    /**
     * The public URL of a checklist's file, or null while it has not been added.
     */
    public static function url(string $key): ?string
    {
        $file = config("blog.checklists.{$key}.file");

        if (! is_string($file) || $file === '' || ! is_file(public_path($file))) {
            return null;
        }

        return asset($file);
    }

    /**
     * Keys that may be saved against a post.
     *
     * @return list<string>
     */
    public static function allowedKeys(): array
    {
        return array_keys(config('blog.checklists', []));
    }
}
