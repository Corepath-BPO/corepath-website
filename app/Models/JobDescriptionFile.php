<?php

namespace App\Models;

use App\Enums\JobDescriptionFileKind;
use App\Models\Concerns\PreviewsInline;
use Database\Factories\JobDescriptionFileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

/**
 * A document filed with a job description: the signed copy, an SOP, or an
 * addendum to it.
 *
 * Owned by an employee or by the position template behind them, so one SOP
 * uploaded on the position reaches everyone who holds it.
 */
#[Fillable(['owner_type', 'owner_id', 'kind', 'file_path', 'original_name', 'mime_type', 'size', 'uploaded_by'])]
class JobDescriptionFile extends Model
{
    /** @use HasFactory<JobDescriptionFileFactory> */
    use HasFactory;

    use PreviewsInline;

    /**
     * A row made without naming a kind is a document, as the column defaults.
     *
     * @var array<string, string>
     */
    protected $attributes = [
        'kind' => JobDescriptionFileKind::Document->value,
    ];

    protected static function booted(): void
    {
        static::deleting(function (JobDescriptionFile $file): void {
            Storage::disk('local')->delete($file->file_path);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => JobDescriptionFileKind::class,
            'size' => 'integer',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function belongsToOwner(Model $owner): bool
    {
        return $this->owner_type === $owner->getMorphClass()
            && (int) $this->owner_id === (int) $owner->getKey();
    }

    /**
     * The Content-Type to preview with, from the file's own bytes rather
     * than the stored hint.
     */
    public function detectedPreviewContentType(): ?string
    {
        return self::previewContentTypeFor(Storage::disk('local')->mimeType($this->file_path) ?: null);
    }
}
