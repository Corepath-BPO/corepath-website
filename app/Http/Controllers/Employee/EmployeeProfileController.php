<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateEmployeeProfileRequest;
use App\Models\Employee;
use App\Support\EmployeeProfile;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * The profile's self-description. Not written to the 201 File history: it is
 * how someone describes themselves, not part of the declared record.
 */
class EmployeeProfileController extends Controller
{
    public function update(UpdateEmployeeProfileRequest $request, Employee $employee): RedirectResponse
    {
        DB::transaction(function () use ($request, $employee): void {
            $employee->update($request->safe()->only(['about_me', 'personal_quote', 'interests']));

            // A query-builder update, so the skill's file-history logging
            // does not fire: a level is self-description, not a record change.
            foreach ($request->validated('skills', []) as $row) {
                $employee->skills()->whereKey($row['id'])->update(['level' => $row['level'] ?? null]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return back();
    }

    /**
     * The self route carries no {employee}; it is always the caller's own.
     */
    public function updateOwn(UpdateEmployeeProfileRequest $request): RedirectResponse
    {
        return $this->update($request, $request->employee());
    }

    /**
     * HR's copy: every award, unpublished ones included.
     */
    public function pdf(Request $request, Employee $employee): Response
    {
        $this->authorize('view', $employee);

        return $this->streamPdf($employee, $request->user()->is_admin);
    }

    /**
     * The employee's own copy: published awards only.
     */
    public function pdfOwn(Request $request): Response
    {
        $employee = $request->user()->employee;

        abort_if($employee === null, SymfonyResponse::HTTP_NOT_FOUND);

        $this->authorize('view', $employee);

        return $this->streamPdf($employee, false);
    }

    private function streamPdf(Employee $employee, bool $includeUnpublishedAwards): Response
    {
        $photoPath = $employee->user?->photo_path;

        return Pdf::loadView('reports.profile', [
            'profile' => EmployeeProfile::for($employee, $includeUnpublishedAwards),
            'logo' => self::dataUri(public_path('logo.png')),
            'photo' => $photoPath === null ? null : self::dataUri(public_path(ltrim($photoPath, '/'))),
        ])->setPaper('a4')->stream('Employee-Profile-'.Str::slug($employee->displayName()).'.pdf');
    }

    private static function dataUri(string $path): ?string
    {
        if (! is_file($path)) {
            return null;
        }

        $mime = mime_content_type($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($path));
    }
}
