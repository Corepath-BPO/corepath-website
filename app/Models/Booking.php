<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\MeetingMethod;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A consultation call a client booked for themselves, hanging off the lead it
 * created so the sales pipeline stays the one place a prospect lives.
 */
#[Fillable([
    'consultation_id',
    'host_user_id',
    'starts_at',
    'ends_at',
    'client_timezone',
    'meeting_method',
    'status',
    'manage_token_hash',
    'outlook_event_id',
    'join_url',
    'cancelled_at',
    'cancellation_reason',
])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'meeting_method' => MeetingMethod::class,
            'status' => BookingStatus::class,
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * A new private key for the client's manage link. Only its hash is stored;
     * the raw token goes out in their email and nowhere else.
     *
     * @return array{0: string, 1: string} the raw token and its hash
     */
    public static function newManageToken(): array
    {
        $token = Str::random(48);

        return [$token, self::hashToken($token)];
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function findByToken(string $token): ?self
    {
        return self::query()->where('manage_token_hash', self::hashToken($token))->first();
    }

    /**
     * @param  Builder<Booking>  $query
     */
    public function scopeConfirmed(Builder $query): void
    {
        $query->where('status', BookingStatus::Confirmed);
    }

    /**
     * Whether the client may still move or cancel it: confirmed and not begun.
     */
    public function isChangeable(): bool
    {
        return $this->status === BookingStatus::Confirmed && $this->starts_at->isFuture();
    }

    public function isPhoneCall(): bool
    {
        return $this->meeting_method === MeetingMethod::Phone;
    }

    /**
     * @return BelongsTo<Consultation, $this>
     */
    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_user_id');
    }
}
