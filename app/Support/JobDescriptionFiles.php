<?php

namespace App\Support;

use App\Enums\JobDescriptionFileKind;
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
    public static function store(Employee|Position $owner, array $files, ?int $uploadedBy, JobDescriptionFileKind $kind = JobDescriptionFileKind::Document): void
    {
        foreach ($files as $file) {
            $owner->jobDescriptionFiles()->create([
                'kind' => $kind,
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
     * The owner's files as the card renders them, for HR to manage.
     *
     * Every kind unless one is named. An employee's screens name one, so
     * addenda are listed apart from the documents they amend.
     *
     * @return list<array{id: int, name: string, uploaded_at: string|null, uploaded_by: string|null, preview_kind: string, preview_url: string, download_url: string, destroy_url: string|null}>
     */
    public static function payload(Employee|Position $owner, ?JobDescriptionFileKind $kind = null): array
    {
        $prefix = $owner instanceof Employee
            ? 'admin.job-descriptions.files.'
            : 'admin.positions.job-description.files.';

        $owner->loadMissing('jobDescriptionFiles.uploader:id,name');

        return self::rows($owner, $kind, fn (JobDescriptionFile $file): array => [
            'uploaded_by' => $file->uploader?->name,
            'preview_url' => route($prefix.'preview', [$owner, $file], absolute: false),
            'download_url' => route($prefix.'download', [$owner, $file], absolute: false),
            'destroy_url' => route($prefix.'destroy', [$owner, $file], absolute: false),
        ]);
    }

    /**
     * The same files for the employee they describe: read and save, never
     * remove. Served from their own routes, which name no owner -- the
     * signed-in employee is the owner.
     *
     * @return list<array{id: int, name: string, uploaded_at: string|null, uploaded_by: string|null, preview_kind: string, preview_url: string, download_url: string, destroy_url: string|null}>
     */
    public static function ownPayload(Employee|Position $owner, ?JobDescriptionFileKind $kind = null): array
    {
        return self::rows($owner, $kind, fn (JobDescriptionFile $file): array => [
            // Which of HR's people filed it is HR's business.
            'uploaded_by' => null,
            'preview_url' => route('my.job-description.files.preview', $file, absolute: false),
            'download_url' => route('my.job-description.files.download', $file, absolute: false),
            'destroy_url' => null,
        ]);
    }

    /**
     * Whichever of the employee or their position the file is filed with.
     *
     * A 404 for anything else: somebody else's job description is not theirs
     * to know exists.
     */
    public static function ownerAmong(Employee $employee, JobDescriptionFile $file): Employee|Position
    {
        if ($file->belongsToOwner($employee)) {
            return $employee;
        }

        abort_unless($employee->position !== null && $file->belongsToOwner($employee->position), 404);

        return $employee->position;
    }

    /**
     * @param  callable(JobDescriptionFile): array{uploaded_by: string|null, preview_url: string, download_url: string, destroy_url: string|null}  $urls
     * @return list<array{id: int, name: string, uploaded_at: string|null, uploaded_by: string|null, preview_kind: string, preview_url: string, download_url: string, destroy_url: string|null}>
     */
    private static function rows(Employee|Position $owner, ?JobDescriptionFileKind $kind, callable $urls): array
    {
        return $owner->jobDescriptionFiles
            ->when($kind !== null, fn ($files) => $files->where('kind', $kind))
            // Addenda newest first: the latest one is the one in force.
            ->when($kind === JobDescriptionFileKind::Addendum, fn ($files) => $files->sortByDesc('id'))
            ->map(fn (JobDescriptionFile $file): array => [
                'id' => $file->id,
                'name' => $file->original_name,
                'uploaded_at' => $file->created_at?->diffForHumans(),
                'preview_kind' => $file->previewKind(),
                ...$urls($file),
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
