<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeTrainingCertificateRequest;
use App\Models\Employee;
use App\Models\EmployeeTraining;
use App\Models\EmployeeTrainingCertificate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Certificates filed with a Learning & Development row of the 201 File.
 *
 * Models are declared in URI order (employee, training, certificate): the
 * dispatcher passes bound models positionally, and the self routes carry no
 * {employee}, so each has an *Own twin that fills it in.
 */
class EmployeeTrainingCertificateController extends Controller
{
    /**
     * Authorised by StoreEmployeeTrainingCertificateRequest.
     */
    public function store(StoreEmployeeTrainingCertificateRequest $request, Employee $employee, EmployeeTraining $training): RedirectResponse
    {
        abort_unless($training->employee_id === $employee->id, 404);

        /** @var list<UploadedFile> $files */
        $files = $request->file('files');

        foreach ($files as $file) {
            $training->certificates()->create([
                'employee_id' => $employee->id,
                'file_path' => $file->store('training-certificates', 'local'),
                'original_name' => $file->getClientOriginalName(),
                // Detected from the bytes, not what the uploader's browser claimed.
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
            ]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('{1} Certificate uploaded.|[2,*] :count certificates uploaded.', count($files))]);

        return back();
    }

    public function storeOwn(StoreEmployeeTrainingCertificateRequest $request, EmployeeTraining $training): RedirectResponse
    {
        return $this->store($request, $request->user()->employee, $training);
    }

    public function download(Employee $employee, EmployeeTraining $training, EmployeeTrainingCertificate $certificate): StreamedResponse
    {
        $this->authorize('view', $employee);
        $this->abortUnlessFiledWith($employee, $training, $certificate);
        abort_unless(Storage::disk('local')->exists($certificate->file_path), 404);

        return Storage::disk('local')->download($certificate->file_path, $certificate->original_name);
    }

    /**
     * Authorised against the training's employee, so anyone else is refused.
     */
    public function downloadOwn(EmployeeTraining $training, EmployeeTrainingCertificate $certificate): StreamedResponse
    {
        return $this->download($training->employee, $training, $certificate);
    }

    /**
     * The same file shown in place, for the view window -- PDFs and images
     * only, judged by the file's own bytes.
     */
    public function preview(Employee $employee, EmployeeTraining $training, EmployeeTrainingCertificate $certificate): StreamedResponse
    {
        $this->authorize('view', $employee);
        $this->abortUnlessFiledWith($employee, $training, $certificate);
        abort_unless(Storage::disk('local')->exists($certificate->file_path), 404);

        $contentType = $certificate->detectedPreviewContentType();

        abort_if($contentType === null, 404);

        return Storage::disk('local')->response(
            $certificate->file_path,
            $certificate->original_name,
            [
                'Content-Type' => $contentType,
                'X-Content-Type-Options' => 'nosniff',
                // No script, no same-origin access for images even if opened
                // directly. Not for PDFs -- Chrome refuses to render a PDF
                // served into a sandbox.
                ...EmployeeTrainingCertificate::previewKindFor($contentType) === 'image'
                    ? ['Content-Security-Policy' => 'sandbox']
                    : [],
            ],
        );
    }

    public function previewOwn(EmployeeTraining $training, EmployeeTrainingCertificate $certificate): StreamedResponse
    {
        return $this->preview($training->employee, $training, $certificate);
    }

    public function destroy(Employee $employee, EmployeeTraining $training, EmployeeTrainingCertificate $certificate): RedirectResponse
    {
        $this->authorize('update', $employee);
        $this->abortUnlessFiledWith($employee, $training, $certificate);

        $certificate->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Certificate removed.')]);

        return back();
    }

    public function destroyOwn(Request $request, EmployeeTraining $training, EmployeeTrainingCertificate $certificate): RedirectResponse
    {
        return $this->destroy($request->user()->employee, $training, $certificate);
    }

    private function abortUnlessFiledWith(Employee $employee, EmployeeTraining $training, EmployeeTrainingCertificate $certificate): void
    {
        abort_unless(
            $training->employee_id === $employee->id && $certificate->employee_training_id === $training->id,
            404,
        );
    }
}
