<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The rules every consultation slot is cut by: how long a call runs, the gap
 * kept after it, and how soon and how far ahead a client may book.
 */
#[Fillable([
    'is_enabled',
    'meeting_minutes',
    'buffer_minutes',
    'min_notice_hours',
    'max_days_ahead',
    'updated_by',
])]
class BookingSetting extends Model
{
    /**
     * The same defaults as the migration. Without them, the row current()
     * creates comes back holding none of its values until it is re-read, and
     * the very first visitor sees a closed page with no call length.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_enabled' => true,
        'meeting_minutes' => 30,
        'buffer_minutes' => 15,
        'min_notice_hours' => 12,
        'max_days_ahead' => 30,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'meeting_minutes' => 'integer',
            'buffer_minutes' => 'integer',
            'min_notice_hours' => 'integer',
            'max_days_ahead' => 'integer',
        ];
    }

    /**
     * The one settings row, created with the defaults the first time it is
     * asked for, so neither the booking page nor the editor handles its absence.
     */
    public static function current(): self
    {
        return self::query()->firstOrCreate([]);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
