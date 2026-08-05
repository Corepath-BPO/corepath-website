<?php

namespace App\Models;

use App\Enums\ConsultationEvent;
use App\Enums\ConsultationStatus;
use Database\Factories\ConsultationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

#[Fillable([
    'name',
    'email',
    'phone',
    'company',
    'position_wanted',
    'message',
    'status',
    'assigned_to',
    'follow_up_at',
    'ip_address',
    'user_agent',
    'read_at',
])]
class Consultation extends Model
{
    /** @use HasFactory<ConsultationFactory> */
    use HasFactory;

    /**
     * These were called contact requests until the queue was renamed to match
     * what they actually are: clients asking for a consultation. Only the name
     * changed, so the table keeps holding the submissions it always has --
     * renaming it would buy nothing and rewrite live records to get it.
     *
     * @var string
     */
    protected $table = 'contact_requests';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ConsultationStatus::class,
            'follow_up_at' => 'date:Y-m-d',
            'read_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return HasMany<ConsultationNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(ConsultationNote::class)->latest();
    }

    /**
     * @return HasMany<ConsultationActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(ConsultationActivity::class)->latest();
    }

    /**
     * Leads owed a follow-up -- dated today or earlier, and still open.
     *
     * Today counts, because a follow-up scheduled for today is work owed
     * today, not work that becomes real at midnight. A won or lost lead is
     * excluded: its date is a leftover from when it was still being worked,
     * not a job anyone owes.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function dueForFollowUp(Builder $query): void
    {
        $query->whereNotNull('follow_up_at')
            ->whereDate('follow_up_at', '<=', today())
            ->whereIn('status', ConsultationStatus::openValues());
    }

    /**
     * Append one entry to the lead's history.
     *
     * The actor defaults to whoever is signed in, and stays null for the
     * client's own submission, which does not run inside an authenticated
     * request.
     *
     * @param  array<string, mixed>  $context
     */
    public function recordActivity(ConsultationEvent $action, array $context = []): ConsultationActivity
    {
        return $this->activities()->create([
            'user_id' => Auth::id(),
            'action' => $action,
            'context' => $context === [] ? null : $context,
        ]);
    }
}
