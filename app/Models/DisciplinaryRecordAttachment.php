<?php

namespace App\Models;

use Database\Factories\DisciplinaryRecordAttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A file hanging off a disciplinary record -- the notice as issued, the
 * employee's written explanation, the decision scanned back in with signatures
 * on it.
 *
 * Stored on the private disk and served only through a controller that checks
 * who is asking. These are the most sensitive documents in the application.
 */
#[Fillable([
    'disciplinary_record_id',
    'is_reply',
    'title',
    'file_path',
    'original_name',
    'mime_type',
    'size',
])]
class DisciplinaryRecordAttachment extends Model
{
    /** @use HasFactory<DisciplinaryRecordAttachmentFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::deleting(function (DisciplinaryRecordAttachment $attachment): void {
            Storage::disk('local')->delete($attachment->file_path);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'is_reply' => 'boolean',
        ];
    }

    /**
     * The name to show: the label it was given, else the uploaded filename.
     */
    public function displayName(): string
    {
        $title = trim((string) $this->title);

        return $title !== '' ? $title : $this->original_name;
    }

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
     * How the file may be shown in place: 'pdf', 'image', or 'none' --
     * everything else is only ever downloaded. Serving an arbitrary upload
     * inline from the app's own origin is how a file becomes a script running
     * as the signed-in reader.
     */
    public function previewKind(): string
    {
        return self::PREVIEWABLE[$this->mime_type]['kind'] ?? 'none';
    }

    /**
     * The Content-Type an inline preview is served with: a fixed value from
     * the allowlist, never the stored string. Null when it is not previewable.
     */
    public function previewContentType(): ?string
    {
        return self::PREVIEWABLE[$this->mime_type]['content_type'] ?? null;
    }

    /**
     * @return BelongsTo<DisciplinaryRecord, $this>
     */
    public function record(): BelongsTo
    {
        return $this->belongsTo(DisciplinaryRecord::class, 'disciplinary_record_id');
    }
}
