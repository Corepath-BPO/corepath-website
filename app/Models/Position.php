<?php

namespace App\Models;

use Database\Factories\PositionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}
