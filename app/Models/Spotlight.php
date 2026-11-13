<?php

namespace App\Models;

use App\Support\ImageStorage;
use App\Support\YouTube;
use Database\Factories\SpotlightFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * An Employee Spotlight: a title and a finished graphic about a colleague,
 * a YouTube video, or both. With both, the graphic is the card and opening
 * it plays the video; a video alone is carded by its YouTube thumbnail.
 *
 * Not an award. The Wall of Fame builds its cards from structured fields and
 * waits on the recipient's consent; a spotlight is a designed image that
 * already says everything, published with one switch.
 */
#[Fillable([
    'title',
    'slug',
    'employee_id',
    'image_path',
    'thumb_path',
    'thumb_width',
    'thumb_height',
    'video_url',
    'featured_on',
    'is_published',
    'created_by',
])]
class Spotlight extends Model
{
    /** @use HasFactory<SpotlightFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        // Set once. A shared link must survive the title being edited.
        static::creating(function (Spotlight $spotlight): void {
            $spotlight->slug ??= self::uniqueSlug($spotlight->title);
        });

        static::deleting(function (Spotlight $spotlight): void {
            $spotlight->deleteImages();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'featured_on' => 'date:Y-m-d',
            'is_published' => 'boolean',
            'thumb_width' => 'integer',
            'thumb_height' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Spotlights the public site may show.
     *
     * @param  Builder<Spotlight>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * Newest feature first. Two featured the same day keep a stable order.
     *
     * @param  Builder<Spotlight>  $query
     */
    public function scopeInFeatureOrder(Builder $query): void
    {
        $query->orderByDesc('featured_on')->orderByDesc('id');
    }

    /**
     * Remove both stored sizes of the graphic.
     */
    public function deleteImages(): void
    {
        ImageStorage::deletePublicly($this->image_path);
        ImageStorage::deletePublicly($this->thumb_path);
    }

    /**
     * The card the public grid and the admin list show: the graphic's
     * thumbnail, or the video's YouTube thumbnail cropped to 16:9.
     *
     * @return array{src: string|null, width: int, height: int}
     */
    public function card(): array
    {
        if ($this->thumb_path !== null) {
            return ['src' => $this->thumb_path, 'width' => $this->thumb_width, 'height' => $this->thumb_height];
        }

        return ['src' => YouTube::thumbnailUrl($this->video_url), 'width' => 480, 'height' => 270];
    }

    /**
     * The full-size picture, for the viewer and a shared link's preview:
     * the graphic, or the video's thumbnail when there is no graphic.
     */
    public function fullImage(): ?string
    {
        return $this->image_path ?? YouTube::thumbnailUrl($this->video_url);
    }

    /**
     * The spotlight's own public address, the one that is shared. Keyed by
     * slug here only: admin routes bind by id, so the slug is not the
     * model's default route key.
     */
    public function publicPath(): string
    {
        return route('spotlight.show', ['spotlight' => $this->slug], false);
    }

    /**
     * A URL-safe slug for a title, kept unique against the spotlights already saved.
     */
    public static function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'spotlight';
        $slug = $base;
        $suffix = 2;

        while (self::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
