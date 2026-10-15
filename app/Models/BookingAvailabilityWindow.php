<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One stretch of a host's standing weekly hours, in the host's time zone.
 */
#[Fillable([
    'booking_host_id',
    'weekday',
    'starts_at',
    'ends_at',
])]
class BookingAvailabilityWindow extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<BookingHost, $this>
     */
    public function host(): BelongsTo
    {
        return $this->belongsTo(BookingHost::class, 'booking_host_id');
    }
}
