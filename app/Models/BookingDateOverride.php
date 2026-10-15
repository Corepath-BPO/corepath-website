<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A date whose hours replace the host's weekly ones. With no times it marks
 * the whole day unavailable.
 */
#[Fillable([
    'booking_host_id',
    'date',
    'starts_at',
    'ends_at',
])]
class BookingDateOverride extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
        ];
    }

    public function isDayOff(): bool
    {
        return $this->starts_at === null || $this->ends_at === null;
    }

    /**
     * @return BelongsTo<BookingHost, $this>
     */
    public function host(): BelongsTo
    {
        return $this->belongsTo(BookingHost::class, 'booking_host_id');
    }
}
