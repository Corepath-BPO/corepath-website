<?php

namespace App\Models;

use Database\Factories\CoreSchedBookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A booking taken in CoreSched, tied to the lead it created.
 *
 * The call itself lives in CoreSched. This row only remembers which lead a
 * webhook is about and how far through that booking's events we have read.
 */
#[Fillable(['consultation_id', 'uid', 'sequence'])]
class CoreSchedBooking extends Model
{
    /** @use HasFactory<CoreSchedBookingFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Consultation, $this>
     */
    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }
}
