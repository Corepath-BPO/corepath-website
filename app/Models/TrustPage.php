<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The heading and opening paragraph of the public Security, Reliability &
 * Compliance page. One row, edited from Company Settings.
 */
#[Fillable([
    'heading',
    'heading_highlight',
    'intro',
    'updated_by',
])]
class TrustPage extends Model
{
    /**
     * The one and only row, created from the shipped defaults if it is somehow
     * missing, so neither the editor nor the public page handles its absence.
     */
    public static function current(): self
    {
        return self::query()->firstOrCreate([], [
            'heading' => config('trust.page.heading'),
            'heading_highlight' => config('trust.page.heading_highlight'),
            'intro' => config('trust.page.intro'),
        ]);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
