<?php

namespace App\Models;

use Database\Factories\PostTagFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

#[Fillable([
    'name',
    'slug',
])]
class PostTag extends Model
{
    /** @use HasFactory<PostTagFactory> */
    use HasFactory;

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Resolve tag names typed by an author into tag ids, creating any that are new.
     *
     * Matching is by slug so casing and spacing differences reuse one tag
     * rather than filling the table with near-duplicates.
     *
     * @param  iterable<int, string>  $names
     * @return list<int>
     */
    public static function idsForNames(iterable $names): array
    {
        $ids = [];

        foreach ($names as $name) {
            $name = trim($name);
            $slug = Str::slug($name);

            if ($slug === '') {
                continue;
            }

            $tag = self::query()->firstOrCreate(['slug' => $slug], ['name' => $name]);

            $ids[$tag->id] = $tag->id;
        }

        return array_values($ids);
    }

    /**
     * @return BelongsToMany<Post, $this>
     */
    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'post_post_tag');
    }
}
