<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Database\Factories\JobApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'job_posting_id',
    'full_name',
    'email',
    'phone',
    'linkedin_url',
    'portfolio_url',
    'expected_salary',
    'available_from',
    'resume_path',
    'status',
    'ip_address',
    'user_agent',
    'fit_score',
    'fit_summary',
    'screening_status',
])]
class JobApplication extends Model
{
    /** @use HasFactory<JobApplicationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'available_from' => 'date:Y-m-d',
            'fit_score' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<JobPosting, $this>
     */
    public function jobPosting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class);
    }

    /**
     * @return HasMany<JobApplicationNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(JobApplicationNote::class)->latest();
    }

    protected static function booted(): void
    {
        static::deleting(function (JobApplication $application): void {
            if ($application->resume_path !== null) {
                Storage::disk('local')->delete($application->resume_path);
            }
        });
    }
}
