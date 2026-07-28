<?php

namespace App\Models;

use Database\Factories\JobPostingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'title',
    'slug',
    'department_id',
    'position_id',
    'location',
    'employment_type',
    'description',
    'banner_path',
    'is_published',
    'published_at',
    'closes_at',
    'created_by',
])]
class JobPosting extends Model
{
    /** @use HasFactory<JobPostingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'closes_at' => 'date:Y-m-d',
        ];
    }

    /**
     * Published postings that have not closed.
     *
     * @param  Builder<JobPosting>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->where('is_published', true)
            ->where(function (Builder $q): void {
                $q->whereNull('closes_at')->orWhereDate('closes_at', '>=', now());
            });
    }

    /**
     * Whether this posting is published and has not closed.
     *
     * Mirrors scopeOpen()'s semantics for a single model.
     */
    public function isOpen(): bool
    {
        if (! $this->is_published) {
            return false;
        }

        return $this->closes_at === null || ! $this->closes_at->isBefore(now()->startOfDay());
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return BelongsTo<Position, $this>
     */
    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<JobApplication, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }
}
