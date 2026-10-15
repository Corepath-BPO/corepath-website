<?php

namespace App\Support;

/**
 * Makes text a visitor typed safe to place in a Markdown email.
 *
 * Blade's {{ }} escapes HTML, not Markdown, and these templates are rendered as
 * Markdown. Without this, a name or phone number such as
 * "[Verify your account](https://evil.example)" arrives as a real link -- and
 * the booking and consultation forms take any recipient address, so anyone
 * could have CorePath send that link to anyone, from our own domain.
 *
 * HTML's own characters (< > & " ') are left to Blade, which escapes them on
 * output; escaping them here too would print the entities.
 */
final class MailMarkdown
{
    private const PUNCTUATION = ['\\', '`', '*', '_', '{', '}', '[', ']', '(', ')', '#', '+', '-', '.', '!', '|', '~', '='];

    /**
     * For a single line: a table cell, a heading, a sentence. Line breaks are
     * folded to spaces so the text cannot start a new block of its own.
     */
    public static function inline(?string $text): string
    {
        return self::escape(preg_replace('/\s+/', ' ', trim((string) $text)) ?? '');
    }

    /**
     * For free text whose line breaks matter, such as the staffing needs.
     */
    public static function block(?string $text): string
    {
        $lines = preg_split('/\r\n|\r|\n/', trim((string) $text)) ?: [];

        return implode("\n", array_map(fn (string $line): string => self::escape(trim($line)), $lines));
    }

    private static function escape(string $text): string
    {
        $escaped = '';

        foreach (mb_str_split($text) as $character) {
            $escaped .= in_array($character, self::PUNCTUATION, true) ? '\\'.$character : $character;
        }

        return $escaped;
    }
}
