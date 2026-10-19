<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\JobDescriptionFile;
use App\Models\Position;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The documents filed with a job description, for an employee or for the
 * position template behind them.
 *
 * Both screens store, list and serve them identically; keeping that in one
 * place is how they stay identical.
 */
class JobDescriptionFiles
{
    /**
     * @param  list<UploadedFile>  $files
     */
    public static function store(Employee|Position $owner, array $files, ?int $uploadedBy): void
    {
        foreach ($files as $file) {
            $owner->jobDescriptionFiles()->create([
                // The local disk: a job description names duties and
                // reporting lines, and has no business being publicly
                // reachable.
                'file_path' => $file->store('job-descriptions', 'local'),
                'original_name' => $file->getClientOriginalName(),
                // Detected from the bytes, not what the uploader's browser
                // claimed.
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'uploaded_by' => $uploadedBy,
            ]);
        }
    }

    /**
     * The owner's files as the card renders them.
     *
     * @return list<array{id: int, name: string, uploaded_at: string|null, preview_kind: string, preview_url: string, download_url: string, destroy_url: string}>
     */
    public static function payload(Employee|Position $owner): array
    {
        $prefix = $owner instanceof Employee
            ? 'admin.job-descriptions.files.'
            : 'admin.positions.job-description.files.';

        return $owner->jobDescriptionFiles
            ->map(fn (JobDescriptionFile $file): array => [
                'id' => $file->id,
                'name' => $file->original_name,
                'uploaded_at' => $file->created_at?->diffForHumans(),
                'preview_kind' => $file->previewKind(),
                'preview_url' => route($prefix.'preview', [$owner, $file], absolute: false),
                'download_url' => route($prefix.'download', [$owner, $file], absolute: false),
                'destroy_url' => route($prefix.'destroy', [$owner, $file], absolute: false),
            ])
            ->values()
            ->all();
    }

    public static function download(Employee|Position $owner, JobDescriptionFile $file): StreamedResponse
    {
        self::ensureServable($owner, $file);

        return Storage::disk('local')->download($file->file_path, $file->original_name);
    }

    /**
     * The file shown in place, for the view window -- PDFs and images only,
     * judged by the file's own bytes.
     */
    public static function preview(Employee|Position $owner, JobDescriptionFile $file): StreamedResponse
    {
        self::ensureServable($owner, $file);

        $contentType = $file->detectedPreviewContentType();

        abort_if($contentType === null, 404);

        return Storage::disk('local')->response(
            $file->file_path,
            $file->original_name,
            [
                'Content-Type' => $contentType,
                'X-Content-Type-Options' => 'nosniff',
                // No script, no same-origin access for images even if opened
                // directly. Not for PDFs -- Chrome refuses to render a PDF
                // served into a sandbox.
                ...JobDescriptionFile::previewKindFor($contentType) === 'image'
                    ? ['Content-Security-Policy' => 'sandbox']
                    : [],
            ],
        );
    }

    public static function destroy(Employee|Position $owner, JobDescriptionFile $file): void
    {
        abort_unless($file->belongsToOwner($owner), 404);

        $file->delete();
    }

    private static function ensureServable(Employee|Position $owner, JobDescriptionFile $file): void
    {
        abort_unless($file->belongsToOwner($owner), 404);
        abort_unless(Storage::disk('local')->exists($file->file_path), 404);
    }
}
