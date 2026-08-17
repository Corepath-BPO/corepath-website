<?php

namespace App\Enums;

/**
 * Which public page an album belongs to.
 *
 * The two sets are photo albums with identical mechanics -- a title, a date, a
 * set of ordered photos -- but they answer to different audiences. Culture
 * shots are for people deciding whether to work here; outreach is for clients
 * and partners asking what the company gives back. Mixing them would put a
 * feeding programme in the middle of the Christmas party.
 */
enum GalleryCategory: string
{
    case Life = 'life';
    case Csr = 'csr';

    public function label(): string
    {
        return match ($this) {
            self::Life => 'Life at CorePath',
            self::Csr => 'Community Services',
        };
    }

    /**
     * The public index this category's albums are listed on.
     */
    public function indexRouteName(): string
    {
        return match ($this) {
            self::Life => 'life.index',
            self::Csr => 'community.index',
        };
    }

    /**
     * The public route a single album of this category opens at.
     */
    public function showRouteName(): string
    {
        return match ($this) {
            self::Life => 'life.show',
            self::Csr => 'community.show',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $category): string => $category->value, self::cases());
    }
}
