<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobApplicationRequest;
use App\Mail\NewJobApplicationMail;
use App\Models\JobPosting;
use App\Services\ResumeTextExtractor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class JobApplicationController extends Controller
{
    public function store(
        StoreJobApplicationRequest $request,
        JobPosting $jobPosting,
        ResumeTextExtractor $extractor
    ): RedirectResponse {
        abort_unless($jobPosting->is_published, 404);

        if ($jobPosting->closes_at !== null && $jobPosting->closes_at->isPast()) {
            abort(404);
        }

        $resumePath = $request->file('resume')->store('resumes', 'local');
        $extractedText = $extractor->extract(Storage::disk('local')->path($resumePath));

        $application = $jobPosting->applications()->create([
            ...$request->safe()->except('resume'),
            'resume_path' => $resumePath,
            'extracted_text' => $extractedText,
            'status' => ApplicationStatus::New,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $recipient = config('app.env') === 'local'
            ? 'it@texasrenters.com'
            : 'john@corepathbpo.com';

        Mail::to($recipient)->send(new NewJobApplicationMail($application));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Thanks for applying. Our team will review your application and reach out.'),
        ]);

        return back();
    }
}
