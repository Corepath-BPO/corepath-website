<?php

namespace App\Models;

use App\Enums\ApplicationDocumentType;
use Database\Factories\JobApplicationDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'job_application_id',
    'type',
    'path',
    'original_name',
    'size',
    'mime_type',
])]
class JobApplicationDocument extends Model
{
    /** @use HasFactory<JobApplicationDocumentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ApplicationDocumentType::class,
            'size' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<JobApplication, $this>
     */
    public function jobApplication(): BelongsTo
    {
        return $this->belongsTo(JobApplication::class);
    }

    protected static function booted(): void
    {
        static::deleting(function (JobApplicationDocument $document): void {
            Storage::disk('local')->delete($document->path);
        });
    }
}
