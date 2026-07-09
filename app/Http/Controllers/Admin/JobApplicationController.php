<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobApplicationNoteRequest;
use App\Http\Requests\StoreJobApplicationRequest;
use App\Http\Requests\UpdateJobApplicationStatusRequest;
use App\Mail\NewJobApplicationMail;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Services\ResumeTextExtractor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    public function index(Request $request): Response
    {
        $status = $request->string('status')->value() ?: null;
        $postingId = $request->integer('posting') ?: null;

        return Inertia::render('admin/applications/Index', [
            'applications' => JobApplication::query()
                ->with('jobPosting:id,title')
                ->when($status, fn ($q) => $q->where('status', $status))
                ->when($postingId, fn ($q) => $q->where('job_posting_id', $postingId))
                ->latest()
                ->get()
                ->map(fn (JobApplication $a): array => [
                    'id' => $a->id,
                    'full_name' => $a->full_name,
                    'email' => $a->email,
                    'posting_title' => $a->jobPosting?->title,
                    'status' => $a->status->value,
                    'applied_at' => $a->created_at?->diffForHumans(),
                ]),
            'postings' => JobPosting::query()->orderBy('title')->get(['id', 'title']),
            'statuses' => collect(ApplicationStatus::cases())
                ->map(fn (ApplicationStatus $s): array => ['value' => $s->value, 'label' => $s->label()]),
            'filters' => ['status' => $status, 'posting' => $postingId],
        ]);
    }

    public function show(JobApplication $jobApplication): Response
    {
        $jobApplication->load(['jobPosting:id,title', 'notes.author:id,name']);

        return Inertia::render('admin/applications/Show', [
            'application' => [
                'id' => $jobApplication->id,
                'full_name' => $jobApplication->full_name,
                'email' => $jobApplication->email,
                'phone' => $jobApplication->phone,
                'linkedin_url' => $jobApplication->linkedin_url,
                'portfolio_url' => $jobApplication->portfolio_url,
                'expected_salary' => $jobApplication->expected_salary,
                'available_from' => $jobApplication->available_from?->toFormattedDateString(),
                'extracted_text' => $jobApplication->extracted_text,
                'status' => $jobApplication->status->value,
                'posting_title' => $jobApplication->jobPosting?->title,
                'applied_at' => $jobApplication->created_at?->toFormattedDateString(),
                'notes' => $jobApplication->notes->map(fn ($n): array => [
                    'id' => $n->id,
                    'body' => $n->body,
                    'author' => $n->author?->name,
                    'created_at' => $n->created_at?->diffForHumans(),
                ]),
            ],
            'statuses' => collect(ApplicationStatus::cases())
                ->map(fn (ApplicationStatus $s): array => ['value' => $s->value, 'label' => $s->label()]),
        ]);
    }

    public function update(UpdateJobApplicationStatusRequest $request, JobApplication $jobApplication): RedirectResponse
    {
        $jobApplication->update(['status' => $request->validated('status')]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Status updated.')]);

        return back();
    }

    public function storeNote(StoreJobApplicationNoteRequest $request, JobApplication $jobApplication): RedirectResponse
    {
        $jobApplication->notes()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Note added.')]);

        return back();
    }

    public function destroy(JobApplication $jobApplication): RedirectResponse
    {
        Storage::disk('local')->delete($jobApplication->resume_path);
        $jobApplication->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Application deleted.')]);

        return to_route('admin.applications.index');
    }

    public function resume(JobApplication $jobApplication): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($jobApplication->resume_path), 404);

        $filename = Str::slug($jobApplication->full_name).'-resume.pdf';

        return Storage::disk('local')->download($jobApplication->resume_path, $filename);
    }
}
