<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Module;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\TwoFactorAuthenticatable;

#[Fillable(['name', 'email', 'password', 'photo_path', 'author_title', 'author_bio', 'is_admin', 'module_access', 'role', 'must_change_password', 'onboarded_at'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * The accessors to append to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = ['avatar'];

    /**
     * The user's avatar URL, derived from the uploaded photo.
     *
     * @return Attribute<string|null, never>
     */
    protected function avatar(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->photo_path);
    }

    /**
     * The credential to show under an article this user wrote.
     *
     * Falls back to their position of record, which is right for nearly
     * everyone and saves the writer filling in a field to repeat their own job
     * title. Returns null when there is neither -- a byline with no line under
     * it reads better than an empty one.
     */
    public function authorTitle(): ?string
    {
        $typed = trim((string) $this->author_title);

        return $typed !== '' ? $typed : $this->employee?->position?->title;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'is_admin' => 'boolean',
            'module_access' => 'array',
            'role' => UserRole::class,
            'must_change_password' => 'boolean',
            'onboarded_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->is_admin === true;
    }

    /**
     * Whether this account may read cash advance requests and rule on them.
     *
     * Read from config, never from module_access. Whoever administers
     * accounts can grant themselves any module, so a module grant would let
     * the person maintaining the accounts read what a colleague asked to
     * borrow -- the exact disclosure this feature exists to prevent. An email
     * in config cannot be granted from inside the application.
     *
     * Compared case-insensitively: an address is the same address whatever
     * case it was typed in, and a mismatch here fails closed and silently.
     */
    public function isCashAdvanceApprover(): bool
    {
        $approvers = array_map('strtolower', (array) config('cash_advance.approvers', []));

        return in_array(strtolower((string) $this->email), $approvers, true);
    }

    /**
     * Everyone who may rule on cash advances, for addressing notifications.
     *
     * @return Collection<int, User>
     */
    public static function cashAdvanceApprovers(): Collection
    {
        $approvers = (array) config('cash_advance.approvers', []);

        if ($approvers === []) {
            return new Collection;
        }

        return static::query()
            ->whereIn(DB::raw('LOWER(email)'), array_map('strtolower', $approvers))
            ->get();
    }

    public function canAccessModule(Module|string $module): bool
    {
        if (! $this->isAdmin()) {
            return false;
        }

        $value = $module instanceof Module ? $module->value : $module;

        return in_array($value, $this->module_access ?? [], true);
    }

    /**
     * The database-side counterpart of canAccessModule(), for addressing
     * notifications to everyone who can act on them. Mirrors that method's two
     * conditions -- admin, and the module granted -- so a recipient is never
     * emailed a link they would only get a 403 from.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function withModuleAccess(Builder $query, Module $module): void
    {
        $query->where('is_admin', true)
            ->whereJsonContains('module_access', $module->value);
    }

    public function isStaff(): bool
    {
        return ! $this->isAdmin();
    }

    /**
     * Whether the staff member still needs to set a password or complete onboarding.
     */
    public function needsOnboarding(): bool
    {
        return $this->isStaff() && ($this->must_change_password || $this->onboarded_at === null);
    }

    /**
     * Whether this user still has to certify their 201 File before using the
     * rest of the app.
     *
     * Separate from needsOnboarding: the basic profile step is done, but a new
     * hire is not finished until the file is complete and declared. Staff who
     * predate the declaration are exempt, so this never blocks them.
     */
    public function needsToCertifyFile(): bool
    {
        if (! $this->isStaff()) {
            return false;
        }

        $employee = $this->employee;

        return $employee !== null
            && $employee->declaration_required
            && ! $employee->hasSubmittedFile();
    }

    /**
     * Whether the app should be withheld until the 201 File is certified.
     *
     * Only for someone still being onboarded. Existing staff who are asked to
     * certify after the fact are prompted, not locked out -- they have work to
     * do, and blocking the time clock and leave over a consent form would stop
     * people doing their jobs.
     */
    public function mustCertifyBeforeUsingApp(): bool
    {
        return $this->needsToCertifyFile() && ($this->employee?->declaration_blocks_app ?? false);
    }

    /**
     * @return HasOne<Employee, $this>
     */
    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    /**
     * The staff members whose leave this account approves.
     *
     * @return HasMany<Employee, $this>
     */
    public function subordinates(): HasMany
    {
        return $this->hasMany(Employee::class, 'supervisor_id');
    }

    /**
     * Whether anyone reports to this account, which is what earns the leave
     * approvals screen. Checked rather than a stored flag so promoting someone
     * is nothing more than pointing an employee at them.
     */
    public function supervisesAnyone(): bool
    {
        return $this->subordinates()->exists();
    }

    /**
     * The user ids of this account's direct reports, for scoping their
     * requests. Employees are stored, but leave hangs off the user.
     *
     * @return list<int>
     */
    public function subordinateUserIds(): array
    {
        return $this->subordinates()->pluck('user_id')->all();
    }

    /**
     * @return HasMany<TimeEntry, $this>
     */
    public function timeEntries(): HasMany
    {
        return $this->hasMany(TimeEntry::class);
    }

    /**
     * Corrections this user has asked an admin to make to their own shifts.
     *
     * @return HasMany<AttendanceChangeRequest, $this>
     */
    public function attendanceChangeRequests(): HasMany
    {
        return $this->hasMany(AttendanceChangeRequest::class);
    }

    /**
     * @return HasMany<LeaveRequest, $this>
     */
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /**
     * @return HasMany<LeaveMonetization, $this>
     */
    public function leaveMonetizations(): HasMany
    {
        return $this->hasMany(LeaveMonetization::class);
    }

    /**
     * @return HasMany<CashAdvance, $this>
     */
    public function cashAdvances(): HasMany
    {
        return $this->hasMany(CashAdvance::class);
    }

    /**
     * @return HasMany<Announcement, $this>
     */
    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class);
    }
}
