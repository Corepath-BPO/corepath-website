<?php

namespace App\Models;

use App\Models\Concerns\PreviewsInline;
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
    'acknowledged_at',
])]
class DisciplinaryRecordAttachment extends Model
{
    /** @use HasFactory<DisciplinaryRecordAttachmentFactory> */
    use HasFactory;

    use PreviewsInline;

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
            'acknowledged_at' => 'datetime',
        ];
    }

    /**
     * Whether the employee has confirmed receiving it. Only HR's files are
     * asked about; a reply file is the employee's own.
     */
    public function isAcknowledged(): bool
    {
        return $this->acknowledged_at !== null;
    }

    /**
     * Records the employee's receipt. The first one is the one that counts.
     */
    public function acknowledge(): void
    {
        if ($this->is_reply || $this->isAcknowledged()) {
            return;
        }

        $this->forceFill(['acknowledged_at' => now()])->save();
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
     * @return BelongsTo<DisciplinaryRecord, $this>
     */
    public function record(): BelongsTo
    {
        return $this->belongsTo(DisciplinaryRecord::class, 'disciplinary_record_id');
    }
}
