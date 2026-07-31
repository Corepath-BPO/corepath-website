<?php

namespace App\Models;

use App\Enums\ApplicationSource;
use App\Enums\ApplicationStatus;
use App\Enums\PreferredContactMethod;
use Database\Factories\JobApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'job_posting_id',
    'source',
    'source_detail',
    'full_name',
    'email',
    'phone',
    'current_address',
    'preferred_contact',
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
    'certified_information_true',
    'authorized_background_check',
    'certified_documents_authentic',
    'consented_to_communications',
    'consented_to_data_privacy',
    'signature_name',
    'signed_at',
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
            'source' => ApplicationSource::class,
            'preferred_contact' => PreferredContactMethod::class,
            'available_from' => 'date:Y-m-d',
            'fit_score' => 'integer',
            'certified_information_true' => 'boolean',
            'authorized_background_check' => 'boolean',
            'certified_documents_authentic' => 'boolean',
            'consented_to_communications' => 'boolean',
            'consented_to_data_privacy' => 'boolean',
            'signed_at' => 'datetime',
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

    /**
     * @return HasMany<JobApplicationDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(JobApplicationDocument::class)->orderBy('id');
    }

    /**
     * @return HasMany<JobApplicationReference, $this>
     */
    public function references(): HasMany
    {
        return $this->hasMany(JobApplicationReference::class)->orderBy('position');
    }

    protected static function booted(): void
    {
        static::deleting(function (JobApplication $application): void {
            if ($application->resume_path !== null) {
                Storage::disk('local')->delete($application->resume_path);
            }

            // The foreign key cascades the rows, but a database cascade fires
            // no model events, so the uploaded files would be orphaned on disk.
            // Deleting through the relation runs each document's own hook.
            $application->documents->each->delete();
        });
    }
}
