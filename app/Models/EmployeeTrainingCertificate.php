<?php

namespace App\Models;

use App\Models\Concerns\LogsFileHistory;
use App\Models\Concerns\PreviewsInline;
use Database\Factories\EmployeeTrainingCertificateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A certificate filed with a Learning & Development row.
 */
#[Fillable(['employee_id', 'employee_training_id', 'file_path', 'original_name', 'mime_type', 'size'])]
class EmployeeTrainingCertificate extends Model
{
    /** @use HasFactory<EmployeeTrainingCertificateFactory> */
    use HasFactory;

    use LogsFileHistory;
    use PreviewsInline;

    protected static function booted(): void
    {
        static::deleting(function (EmployeeTrainingCertificate $certificate): void {
            Storage::disk('local')->delete($certificate->file_path);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * @return BelongsTo<EmployeeTraining, $this>
     */
    public function training(): BelongsTo
    {
        return $this->belongsTo(EmployeeTraining::class, 'employee_training_id');
    }

    /**
     * The Content-Type to preview with, from the file's own bytes rather
     * than the stored hint.
     */
    public function detectedPreviewContentType(): ?string
    {
        return self::previewContentTypeFor(Storage::disk('local')->mimeType($this->file_path) ?: null);
    }
}
