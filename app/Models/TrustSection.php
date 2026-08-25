<?php

namespace App\Models;

use App\Enums\TrustIcon;
use Database\Factories\TrustSectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * One pillar of the public Security, Reliability & Compliance page: a heading,
 * a sentence of context, and the controls listed beneath it.
 */
#[Fillable([
    'slug',
    'icon',
    'title',
    'summary',
    'items',
    'sort_order',
    'is_published',
    'updated_by',
])]
class TrustSection extends Model
{
    /** @use HasFactory<TrustSectionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'icon' => TrustIcon::class,
            'items' => 'array',
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    /**
     * Sections the public page shows, in the order they are read.
     *
     * @param  Builder<TrustSection>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * A slug that is not already taken, derived from the title.
     *
     * Sections are addressed by slug in the page's anchor links, so two
     * sections named alike still have to be told apart.
     */
    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'section';
        $slug = $base;
        $suffix = 2;

        while (self::query()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists()
        ) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    /**
     * The position a new section takes: the end of the list.
     */
    public static function nextSortOrder(): int
    {
        return (int) self::query()->max('sort_order') + 1;
    }
}
