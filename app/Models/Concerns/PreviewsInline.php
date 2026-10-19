<?php

namespace App\Models\Concerns;

/**
 * Which stored files a browser may render in place, for models with a
 * `mime_type` column.
 *
 * Serving an arbitrary upload inline from the app's own origin is how a file
 * becomes a script running as the signed-in reader, so only an exact
 * allowlist renders; everything else is only ever downloaded.
 */
trait PreviewsInline
{
    /**
     * The types a browser may render in place, each mapped to the exact
     * Content-Type it is served with. Matched exactly, never by prefix: a
     * stored "image/svg+xml; charset=utf-8" must not pass as an image.
     *
     * @var array<string, array{kind: string, content_type: string}>
     */
    private const PREVIEWABLE = [
        'application/pdf' => ['kind' => 'pdf', 'content_type' => 'application/pdf'],
        'image/png' => ['kind' => 'image', 'content_type' => 'image/png'],
        'image/jpeg' => ['kind' => 'image', 'content_type' => 'image/jpeg'],
    ];

    /**
     * How the file may be shown in place: 'pdf', 'image', or 'none'.
     */
    public function previewKind(): string
    {
        return self::previewKindFor($this->mime_type);
    }

    /**
     * The Content-Type an inline preview is served with: a fixed value from
     * the allowlist, never the stored string. Null when it is not previewable.
     */
    public function previewContentType(): ?string
    {
        return self::previewContentTypeFor($this->mime_type);
    }

    public static function previewKindFor(?string $mimeType): string
    {
        return self::PREVIEWABLE[$mimeType]['kind'] ?? 'none';
    }

    public static function previewContentTypeFor(?string $mimeType): ?string
    {
        return self::PREVIEWABLE[$mimeType]['content_type'] ?? null;
    }
}
