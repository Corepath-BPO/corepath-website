<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationActivity;
use App\Enums\ApplicationStatus;
use App\Enums\Module;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobApplicationNoteRequest;
use App\Http\Requests\StoreJobApplicationRequest;
use App\Http\Requests\UpdateJobApplicationStatusRequest;
use App\Jobs\ScreenJobApplication;
use App\Mail\ApplicationReceivedMail;
use App\Mail\ApplicationStatusChangedMail;
use App\Mail\NewJobApplicationMail;
use App\Models\JobApplication;
use App\Models\JobApplicationActivity;
use App\Models\JobApplicationDocument;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JobApplicationController extends Controller
{
    public function store(StoreJobApplicationRequest $request, JobPosting $jobPosting): RedirectResponse
    {
        abort_unless($jobPosting->isOpen(), 404);

        $resumePath = $request->file('resume')->store('resumes', 'local');

        // The application, its documents, and its references are one legal
        // record -- a half-written one would show a reviewer an application
        // whose declarations reference documents that were never stored.
        $application = DB::transaction(function () use ($request, $jobPosting, $resumePath): JobApplication {
            $application = $jobPosting->applications()->create([
                ...$request->safe()->except(['resume', 'documents', 'references']),
                'resume_path' => $resumePath,
                'status' => ApplicationStatus::New,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'signed_at' => now(),
            ]);

            $this->storeSupportingDocuments($request, $application);

            foreach (array_values($request->validated('references', [])) as $position => $reference) {
                $application->references()->create([...$reference, 'position' => $position]);
            }

            return $application;
        });

        $application->recordActivity(ApplicationActivity::Submitted, [
            'posting' => $jobPosting->title,
        ]);

        ScreenJobApplication::dispatch($application);

        $this->notifyRecruiters($application);
        $this->acknowledgeToApplicant($application);

        // Back to the wizard, which answers with a confirmation dialog over the
        // form. Redirecting to the posting instead would drop the applicant
        // somewhere they have already been, with no acknowledgement of the
        // thing they just spent ten minutes on.
        return back()->with('application_submitted', true);
    }

    /**
     * Notifies everyone who can act on the application -- admins granted the
     * Recruitment module, which is the module that owns /admin/applications.
     * Addressing anyone else would send a link they can only get a 403 from.
     *
     * Each recipient is mailed separately so the recruiters' addresses are not
     * disclosed to one another in a shared To: header.
     */
    private function notifyRecruiters(JobApplication $application): void
    {
        $recruiters = User::query()
            ->withModuleAccess(Module::Recruitment)
            ->get(['id', 'name', 'email']);

        if ($recruiters->isEmpty()) {
            // Silence here would look identical to "nobody has applied yet",
            // so the gap is recorded rather than swallowed.
            Log::warning('Job application received but no user has Recruitment module access to notify.', [
                'application_id' => $application->id,
            ]);

            return;
        }

        foreach ($recruiters as $recruiter) {
            Mail::to($recruiter)->send(new NewJobApplicationMail($application));
        }
    }

    /**
     * Confirms the submission to the applicant. Queued, so the applicant's
     * request is not held open while the mail API is called -- and so a mail
     * outage cannot fail a submission that has already been stored.
     */
    private function acknowledgeToApplicant(JobApplication $application): void
    {
        Mail::to($application->email, $application->full_name)
            ->send(new ApplicationReceivedMail($application));

        // Recorded as its own entry rather than folded into "Application
        // submitted", so a reviewer asking "did anyone write to this person"
        // can see that we did, and read exactly what was sent.
        $application->recordActivity(ApplicationActivity::AcknowledgementSent, [
            'notified' => true,
            'to' => $application->email,
        ]);
    }

    /**
     * Persists the optional attachments. Types are read from the validated
     * input while the files come from the request's file bag, which is the only
     * place the UploadedFile instances are reliably indexed the same way.
     */
    private function storeSupportingDocuments(StoreJobApplicationRequest $request, JobApplication $application): void
    {
        $documents = $request->validated('documents', []);

        // Merging the file bag into the validated input does not preserve the
        // submitted key order, so without this the attachments are stored -- and
        // listed back to the reviewer -- in an arbitrary order.
        ksort($documents);

        foreach ($documents as $index => $document) {
            $file = $request->file("documents.{$index}.file");

            if ($file === null) {
                continue;
            }

            $application->documents()->create([
                'type' => $document['type'],
                'path' => $file->store('application-documents', 'local'),
                'original_name' => $file->getClientOriginalName(),
                'size' => $file->getSize(),
                'mime_type' => $file->getMimeType(),
            ]);
        }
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
                    'fit_score' => $a->fit_score,
                    'screening_status' => $a->screening_status,
                ]),
            'postings' => JobPosting::query()->orderBy('title')->get(['id', 'title']),
            'statuses' => collect(ApplicationStatus::cases())
                ->map(fn (ApplicationStatus $s): array => [
                    'value' => $s->value,
                    'label' => $s->label(),
                    // The list sets statuses in place, so it needs the same
                    // warning the detail page gives before an email goes out.
                    'notifies_applicant' => $s->notifiesApplicant(),
                ]),
            'filters' => ['status' => $status, 'posting' => $postingId],
        ]);
    }

    public function show(JobApplication $jobApplication): Response
    {
        $jobApplication->load([
            'jobPosting:id,title',
            'notes.author:id,name',
            'documents',
            'references',
            'activities.actor:id,name',
        ]);

        return Inertia::render('admin/applications/Show', [
            'application' => [
                'id' => $jobApplication->id,
                'full_name' => $jobApplication->full_name,
                'email' => $jobApplication->email,
                'phone' => $jobApplication->phone,
                'current_address' => $jobApplication->current_address,
                'preferred_contact' => $jobApplication->preferred_contact?->label(),
                'source' => $jobApplication->source?->label(),
                'source_detail' => $jobApplication->source_detail,
                'linkedin_url' => $jobApplication->linkedin_url,
                'portfolio_url' => $jobApplication->portfolio_url,
                'expected_salary' => $jobApplication->expected_salary,
                'available_from' => $jobApplication->available_from?->toFormattedDateString(),
                'status' => $jobApplication->status->value,
                'posting_title' => $jobApplication->jobPosting?->title,
                'applied_at' => $jobApplication->created_at?->toFormattedDateString(),
                'fit_score' => $jobApplication->fit_score,
                'fit_summary' => $jobApplication->fit_summary,
                'screening_status' => $jobApplication->screening_status,
                'signature_name' => $jobApplication->signature_name,
                'signed_at' => $jobApplication->signed_at?->toDayDateTimeString(),
                'declarations' => [
                    ['label' => 'Applicant declaration', 'accepted' => $jobApplication->certified_information_true],
                    ['label' => 'Background verification', 'accepted' => $jobApplication->authorized_background_check],
                    ['label' => 'Documents authentic', 'accepted' => $jobApplication->certified_documents_authentic],
                    ['label' => 'Recruitment communications', 'accepted' => $jobApplication->consented_to_communications],
                    ['label' => 'Data privacy', 'accepted' => $jobApplication->consented_to_data_privacy],
                    ['label' => 'Drug testing', 'accepted' => $jobApplication->consented_to_drug_testing],
                ],
                'documents' => $jobApplication->documents->map(fn ($d): array => [
                    'id' => $d->id,
                    'type' => $d->type->label(),
                    'original_name' => $d->original_name,
                    'size_kb' => (int) ceil($d->size / 1024),
                    // Browsers render PDFs and images inline but only download
                    // Word files, so the client needs to know which of the
                    // three it is before offering a preview.
                    'preview' => match (true) {
                        $d->mime_type === 'application/pdf' => 'pdf',
                        str_starts_with($d->mime_type, 'image/') => 'image',
                        default => 'none',
                    },
                ]),
                'references' => $jobApplication->references->map(fn ($r): array => [
                    'id' => $r->id,
                    'name' => $r->name,
                    'relationship' => $r->relationship,
                    'company' => $r->company,
                    'email' => $r->email,
                    'phone' => $r->phone,
                ]),
                'notes' => $jobApplication->notes->map(fn ($n): array => [
                    'id' => $n->id,
                    'body' => $n->body,
                    'author' => $n->author?->name,
                    'created_at' => $n->created_at?->diffForHumans(),
                ]),
                'activities' => $jobApplication->activities->map(fn (JobApplicationActivity $a): array => [
                    'id' => $a->id,
                    'description' => $a->description(),
                    'actor' => $a->actorName(),
                    'notified_applicant' => $a->notifiedApplicant(),
                    // Null unless this entry actually sent mail, which is what
                    // decides whether the reviewer is offered a preview.
                    'email_url' => $a->hasPreviewableEmail()
                        ? route('admin.applications.activities.email', [$jobApplication, $a])
                        : null,
                    // Both forms: the relative one is what a reviewer scans,
                    // the exact one is what an audit needs.
                    'happened_at' => $a->created_at?->diffForHumans(),
                    'happened_at_exact' => $a->created_at?->toDayDateTimeString(),
                ]),
            ],
            'statuses' => collect(ApplicationStatus::cases())
                ->map(fn (ApplicationStatus $s): array => [
                    'value' => $s->value,
                    'label' => $s->label(),
                    // Drives the reviewer's confirmation prompt: an emailed
                    // status is not something they can take back.
                    'notifies_applicant' => $s->notifiesApplicant(),
                ]),
        ]);
    }

    public function update(UpdateJobApplicationStatusRequest $request, JobApplication $jobApplication): RedirectResponse
    {
        $previous = $jobApplication->status;
        $status = $request->enum('status', ApplicationStatus::class);

        $jobApplication->update(['status' => $status]);

        // Re-selecting the status an application already has is a no-op the
        // reviewer did not intend to be seen by anyone, so it must not mail
        // the applicant a second copy of the same update.
        $applicantNotified = $status !== $previous && $status->notifiesApplicant();

        if ($applicantNotified) {
            Mail::to($jobApplication->email, $jobApplication->full_name)
                ->send(new ApplicationStatusChangedMail($jobApplication));
        }

        if ($status !== $previous) {
            $jobApplication->recordActivity(ApplicationActivity::StatusChanged, [
                'from' => $previous->value,
                'to' => $status->value,
                'notified' => $applicantNotified,
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $applicantNotified
                ? __('Status updated. :name has been emailed.', ['name' => $jobApplication->full_name])
                : __('Status updated.'),
        ]);

        return back();
    }

    /**
     * The email this history entry sent, rendered as the applicant received it.
     *
     * Returned as a bare HTML document rather than an Inertia page: the point
     * is to see the mail's own layout untouched, and the client shows it in an
     * iframe so the admin theme cannot bleed into it.
     */
    public function activityEmail(JobApplication $jobApplication, JobApplicationActivity $activity): HttpResponse
    {
        abort_unless($activity->job_application_id === $jobApplication->id, 404);
        abort_unless($activity->hasPreviewableEmail(), 404);

        return response($activity->renderSentEmail())
            ->header('Content-Type', 'text/html; charset=UTF-8');
    }

    public function storeNote(StoreJobApplicationNoteRequest $request, JobApplication $jobApplication): RedirectResponse
    {
        $jobApplication->notes()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        $jobApplication->recordActivity(ApplicationActivity::NoteAdded);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Note added.')]);

        return back();
    }

    public function destroy(JobApplication $jobApplication): RedirectResponse
    {
        $jobApplication->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Application deleted.')]);

        return to_route('admin.applications.index');
    }

    public function resume(JobApplication $jobApplication): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($jobApplication->resume_path), 404);

        return Storage::disk('local')->response(
            $jobApplication->resume_path,
            Str::slug($jobApplication->full_name).'-resume.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    /**
     * Nested under the application so a document can never be fetched against
     * an application it does not belong to, even with a guessed id.
     */
    public function document(JobApplication $jobApplication, JobApplicationDocument $document): StreamedResponse
    {
        abort_unless($document->job_application_id === $jobApplication->id, 404);
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->response(
            $document->path,
            $document->original_name,
            ['Content-Type' => $document->mime_type],
        );
    }
}
