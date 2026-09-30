<?php

namespace App\Models;

use Database\Factories\LearningMaterialAttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'learning_material_id',
    'file_path',
    'original_name',
    'mime_type',
    'size',
    'sort_order',
])]
class LearningMaterialAttachment extends Model
{
    /** @var list<string> */
    private const INLINE_TYPES = ['application/pdf', 'image/png', 'image/jpeg', 'image/webp'];

    /** @use HasFactory<LearningMaterialAttachmentFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::deleting(function (LearningMaterialAttachment $attachment): void {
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
            'sort_order' => 'integer',
        ];
    }

    /**
     * What may be shown in the browser rather than downloaded. Only formats
     * that cannot carry script: serving anything else inline from the app's
     * own origin would let an upload run as the signed-in reader.
     */
    public function previewKind(): string
    {
        return match ($this->inlineType()) {
            'application/pdf' => 'pdf',
            null => 'none',
            default => 'image',
        };
    }

    /**
     * The Content-Type an inline response is sent with: an exact match from a
     * fixed list, never the stored string itself, so nothing that merely
     * starts with "image/" can reach the browser as something that runs.
     */
    public function inlineType(): ?string
    {
        return in_array($this->mime_type, self::INLINE_TYPES, true) ? $this->mime_type : null;
    }

    /**
     * @return BelongsTo<LearningMaterial, $this>
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(LearningMaterial::class, 'learning_material_id');
    }
}
