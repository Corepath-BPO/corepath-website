<?php

namespace App\Models;

use Database\Factories\PositionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'department_id',
    'title',
    'description',
    'job_description',
    'job_description_path',
    'job_description_name',
    'job_description_uploaded_at',
    'is_active',
])]
class Position extends Model
{
    /** @use HasFactory<PositionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'job_description' => 'array',
            'job_description_uploaded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return HasMany<Employee, $this>
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    /**
     * Documents filed with this job description: the signed copy, SOPs.
     *
     * @return MorphMany<JobDescriptionFile, $this>
     */
    public function jobDescriptionFiles(): MorphMany
    {
        return $this->morphMany(JobDescriptionFile::class, 'owner')->orderBy('id');
    }

    /**
     * The KPIs everyone in this position is measured on, in the order they
     * were defined.
     *
     * Creation order rather than a sort column: they are added one at a time,
     * and reading them back in the order somebody typed them is what a
     * scorecard wants.
     *
     * @return HasMany<Kpi, $this>
     */
    public function kpis(): HasMany
    {
        return $this->hasMany(Kpi::class)->orderBy('id');
    }

    /**
     * The template sections that actually say something.
     *
     * The position editor saves every fixed section, so an untouched template
     * is still a list of titles with empty (or `<p></p>`) bodies. Copying
     * those onto an employee would blank out what HR wrote for them.
     *
     * @return list<array{title: string, body: string}>
     */
    public function writtenJobDescriptionSections(): array
    {
        return array_values(array_filter(
            $this->job_description ?? [],
            fn (array $section): bool => trim(html_entity_decode(strip_tags($section['body'] ?? ''))) !== '',
        ));
    }

    public function hasWrittenJobDescription(): bool
    {
        return $this->writtenJobDescriptionSections() !== [];
    }
}
