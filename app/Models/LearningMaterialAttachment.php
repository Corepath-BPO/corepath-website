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
        return match (true) {
            $this->mime_type === 'application/pdf' => 'pdf',
            str_starts_with((string) $this->mime_type, 'image/') && $this->mime_type !== 'image/svg+xml' => 'image',
            default => 'none',
        };
    }

    /**
     * @return BelongsTo<LearningMaterial, $this>
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(LearningMaterial::class, 'learning_material_id');
    }
}
