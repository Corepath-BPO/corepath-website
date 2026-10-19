<?php

namespace App\Models;

use App\Models\Concerns\LogsFileHistory;
use App\Models\Concerns\PreviewsInline;
use Database\Factories\EmployeeDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['employee_id', 'document_type_id', 'title', 'file_path', 'original_name', 'mime_type', 'size'])]
class EmployeeDocument extends Model
{
    /** @use HasFactory<EmployeeDocumentFactory> */
    use HasFactory;

    use LogsFileHistory;
    use PreviewsInline;

    protected static function booted(): void
    {
        static::deleting(function (EmployeeDocument $document): void {
            Storage::disk('local')->delete($document->file_path);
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
     * @return BelongsTo<DocumentType, $this>
     */
    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * The Content-Type to preview with, from the file's own bytes.
     *
     * Older uploads stored the type the uploader's browser claimed, so the
     * stored value is only a hint for the screen; what is served inline is
     * decided from the file itself.
     */
    public function detectedPreviewContentType(): ?string
    {
        return self::previewContentTypeFor(Storage::disk('local')->mimeType($this->file_path) ?: null);
    }
}
