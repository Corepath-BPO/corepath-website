<?php

namespace App\Models;

use App\Enums\ConsultationEvent;
use App\Enums\ConsultationIndustry;
use App\Enums\ConsultationRequestType;
use App\Enums\ConsultationStatus;
use App\Enums\EngagementType;
use App\Enums\HiringTimeline;
use App\Enums\PreferredContactMethod;
use Database\Factories\ConsultationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Auth;

#[Fillable([
    'request_type',
    'name',
    'first_name',
    'last_name',
    'email',
    'phone',
    'company',
    'company_website',
    'industry',
    'employee_count',
    'position_wanted',
    'headcount_wanted',
    'engagement_type',
    'hiring_timeline',
    'preferred_contact_method',
    'preferred_meeting_at',
    'heard_about_us',
    'years_experience',
    'required_skills',
    'required_systems',
    'preferred_schedule',
    'target_start_date',
    'budget_note',
    'attachment_path',
    'attachment_name',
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
     * The column has the same default, but an unsaved model has to know it too
     * -- a freshly created lead is read back before it is ever refreshed.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'request_type' => 'consultation',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ConsultationStatus::class,
            'request_type' => ConsultationRequestType::class,
            'industry' => ConsultationIndustry::class,
            'hiring_timeline' => HiringTimeline::class,
            'engagement_type' => EngagementType::class,
            'preferred_contact_method' => PreferredContactMethod::class,
            'preferred_meeting_at' => 'datetime',
            'employee_count' => 'integer',
            'headcount_wanted' => 'integer',
            'years_experience' => 'integer',
            'target_start_date' => 'date:Y-m-d',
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
     * The call the client booked, when this lead came from the booking page.
     *
     * @return HasOne<Booking, $this>
     */
    public function booking(): HasOne
    {
        return $this->hasOne(Booking::class)->latestOfMany();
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
