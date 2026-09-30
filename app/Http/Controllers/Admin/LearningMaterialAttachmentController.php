<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLearningMaterialFileRequest;
use App\Models\LearningMaterial;
use App\Models\LearningMaterialAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Files on a saved material. Uploaded straight from the edit page, one
 * picker at a time, rather than resubmitted with the whole form.
 */
class LearningMaterialAttachmentController extends Controller
{
    public function store(StoreLearningMaterialFileRequest $request, LearningMaterial $learningMaterial): RedirectResponse
    {
        foreach ($request->file('files') as $file) {
            $learningMaterial->attachUpload($file);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Files added.')]);

        return back();
    }

    public function show(LearningMaterial $learningMaterial, LearningMaterialAttachment $attachment): StreamedResponse
    {
        abort_unless($attachment->learning_material_id === $learningMaterial->id, 404);
        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }

    public function destroy(LearningMaterial $learningMaterial, LearningMaterialAttachment $attachment): RedirectResponse
    {
        abort_unless($attachment->learning_material_id === $learningMaterial->id, 404);

        // The last thing in a material with no text or links would leave staff
        // a title and an empty page.
        $isLastContent = ! $learningMaterial->hasWrittenBody()
            && $learningMaterial->links()->doesntExist()
            && $learningMaterial->attachments()->count() === 1;

        if ($isLastContent) {
            throw ValidationException::withMessages(['file' => __('Add some text, a file, or a link.')]);
        }

        $attachment->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('File removed.')]);

        return back();
    }
}
