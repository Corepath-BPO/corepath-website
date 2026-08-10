<?php

namespace App\Models;

use Database\Factories\GalleryImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'gallery_album_id',
    'path',
    'thumb_path',
    'caption',
    'width',
    'height',
    'sort_order',
])]
class GalleryImage extends Model
{
    /** @use HasFactory<GalleryImageFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<GalleryAlbum, $this>
     */
    public function album(): BelongsTo
    {
        return $this->belongsTo(GalleryAlbum::class, 'gallery_album_id');
    }

    /**
     * Width over height, for the box the grid reserves before the photo lands.
     *
     * Falls back to 4:3 rather than to nothing: a missing ratio collapses the
     * cell to zero height and the whole grid jumps when the images arrive.
     */
    public function aspectRatio(): float
    {
        if ($this->width === null || $this->height === null || $this->height === 0) {
            return 4 / 3;
        }

        return round($this->width / $this->height, 4);
    }
}
