<?php

namespace App\Models;

use Database\Factories\BookingHostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Somebody who takes consultation calls. Their Outlook calendar is the one at
 * their CorePath email address.
 */
#[Fillable([
    'user_id',
    'timezone',
    'is_active',
])]
class BookingHost extends Model
{
    /** @use HasFactory<BookingHostFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<BookingHost>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<BookingAvailabilityWindow, $this>
     */
    public function windows(): HasMany
    {
        return $this->hasMany(BookingAvailabilityWindow::class)->orderBy('weekday')->orderBy('starts_at');
    }

    /**
     * @return HasMany<BookingDateOverride, $this>
     */
    public function dateOverrides(): HasMany
    {
        return $this->hasMany(BookingDateOverride::class)->orderBy('date')->orderBy('starts_at');
    }
}
