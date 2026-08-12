<?php

namespace App\Models;

use App\Enums\AwardType;
use Database\Factories\AwardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'employee_id',
    'recipient_name',
    'recipient_title',
    'type',
    'custom_title',
    'awarded_on',
    'citation',
    'photo_path',
    'consent_confirmed',
    'is_published',
    'published_at',
    'created_by',
])]
class Award extends Model
{
    /** @use HasFactory<AwardFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AwardType::class,
            'awarded_on' => 'date:Y-m-d',
            'consent_confirmed' => 'boolean',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /**
     * Awards the public site may show.
     *
     * @param  Builder<Award>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * Newest first. Two awards given the same month keep a stable order.
     *
     * @param  Builder<Award>  $query
     */
    public function scopeInWallOrder(Builder $query): void
    {
        $query->orderByDesc('awarded_on')->orderByDesc('id');
    }

    /**
     * The award's name: the type's label, or what was typed for a one-off.
     */
    public function title(): string
    {
        $custom = trim((string) $this->custom_title);

        if ($this->type === AwardType::Other) {
            return $custom !== '' ? $custom : 'Recognition';
        }

        return $this->type->label();
    }

    /**
     * The period an award covers: "July 2026" for a monthly award, the date
     * itself for anything else.
     */
    public function periodLabel(): string
    {
        return $this->type->isMonthly()
            ? $this->awarded_on->format('F Y')
            : $this->awarded_on->toFormattedDateString();
    }

    /**
     * The face to show: the photo uploaded for the award, else the
     * recipient's staff photo, else nothing and the page falls back to
     * their initials.
     */
    public function photo(): ?string
    {
        return $this->photo_path ?? $this->employee?->user?->photo_path;
    }

    /**
     * Whether this award is ready for the public site.
     *
     * Consent is the gate: a name and a face go onto the open internet, and
     * nobody but the recipient can agree to that.
     */
    public function isPublishable(): bool
    {
        return $this->consent_confirmed;
    }

    /**
     * Where an award sits: on the public site, or kept inside the company.
     */
    public function statusLabel(): string
    {
        return $this->is_published ? 'Public' : 'Internal only';
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
