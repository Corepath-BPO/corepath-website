<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ConsultationEvent;
use App\Enums\ConsultationStatus;
use App\Enums\Module;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreConsultationNoteRequest;
use App\Http\Requests\UpdateConsultationRequest;
use App\Models\Consultation;
use App\Models\ConsultationActivity;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class ConsultationController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->value() ?: null;
        $owner = $request->has('owner') ? $request->string('owner')->value() : null;
        $dueOnly = $request->boolean('due');

        $consultations = Consultation::query()
            ->with('owner:id,name')
            ->when($status, fn ($query) => $query->where('status', $status))
            // "unassigned" is the pile that matters most and is the one thing
            // a filter of user ids cannot express.
            ->when($owner === 'unassigned', fn ($query) => $query->whereNull('assigned_to'))
            ->when(
                $owner !== null && $owner !== 'unassigned',
                fn ($query) => $query->where('assigned_to', (int) $owner),
            )
            ->when($dueOnly, fn ($query) => $query->dueForFollowUp())
            ->latest()
            ->get();

        return Inertia::render('admin/consultations/Index', [
            'requests' => $consultations->map($this->summarise(...)),
            'statuses' => $this->statuses(),
            'owners' => $this->assignableOwners(),
            'filters' => [
                'status' => $status,
                'owner' => $owner,
                'due' => $dueOnly,
            ],
            // Counted across the whole queue, not the filtered page -- the
            // point of the number is to be seen while looking at something
            // else.
            'dueCount' => Consultation::query()->dueForFollowUp()->count(),
        ]);
    }

    public function show(Consultation $consultation): Response
    {
        $consultation->load([
            'owner:id,name',
            'notes.author:id,name',
            'activities.actor:id,name',
            'booking.host:id,name',
        ]);

        return Inertia::render('admin/consultations/Show', [
            'consultation' => [
                ...$this->summarise($consultation),
                'ip_address' => $consultation->ip_address,
                'requested_at_exact' => $consultation->created_at?->toDayDateTimeString(),
                // The call they booked themselves, when the lead came from the
                // booking page. Shown in the app's zone like every other time.
                'booking' => $consultation->booking === null ? null : [
                    'starts_at' => $consultation->booking->starts_at->format('D j M Y, g:ia'),
                    'minutes' => (int) $consultation->booking->starts_at->diffInMinutes($consultation->booking->ends_at),
                    'client_timezone' => $consultation->booking->client_timezone,
                    'client_local' => $consultation->booking->starts_at->toImmutable()
                        ->setTimezone($consultation->booking->client_timezone)->format('D j M, g:ia'),
                    'host' => $consultation->booking->host?->name,
                    'status' => $consultation->booking->status->value,
                    'status_label' => $consultation->booking->status->label(),
                    'join_url' => $consultation->booking->join_url,
                    'meeting_method' => $consultation->booking->meeting_method->value,
                    'meeting_method_label' => $consultation->booking->meeting_method->label(),
                    'in_outlook' => $consultation->booking->outlook_event_id !== null,
                    'cancellation_reason' => $consultation->booking->cancellation_reason,
                ],
                'notes' => $consultation->notes->map(fn ($note): array => [
                    'id' => $note->id,
                    'body' => $note->body,
                    'author' => $note->author?->name,
                    'created_at' => $note->created_at?->diffForHumans(),
                ]),
                'activities' => $consultation->activities->map(fn (ConsultationActivity $activity): array => [
                    'id' => $activity->id,
                    'description' => $activity->description(),
                    'actor' => $activity->actorName(),
                    'notified_client' => $activity->notifiedClient(),
                    // Null unless this entry actually sent mail, which is what
                    // decides whether a preview is offered.
                    'email_url' => $activity->hasPreviewableEmail()
                        ? route('admin.consultations.activities.email', [$consultation, $activity])
                        : null,
                    // Both forms: the relative one is what the team scans, the
                    // exact one is what settles an argument about timing.
                    'happened_at' => $activity->created_at?->diffForHumans(),
                    'happened_at_exact' => $activity->created_at?->toDayDateTimeString(),
                ]),
            ],
            'statuses' => $this->statuses(),
            'owners' => $this->assignableOwners(),
        ]);
    }

    /**
     * Applies whichever of status, owner, and follow-up date was submitted.
     *
     * Each is recorded separately and only when it actually moved, so the
     * history reads as the decisions someone made rather than as a log of
     * every time the page was saved.
     */
    public function update(UpdateConsultationRequest $request, Consultation $consultation): RedirectResponse
    {
        $changes = [];

        if ($request->has('status')) {
            $status = $request->enum('status', ConsultationStatus::class);

            if ($status !== $consultation->status) {
                $changes[ConsultationEvent::StatusChanged->value] = [
                    'from' => $consultation->status->value,
                    'to' => $status->value,
                ];

                $consultation->status = $status;
            }
        }

        if ($request->has('assigned_to')) {
            $ownerId = $request->integer('assigned_to') ?: null;

            if ($ownerId !== $consultation->assigned_to) {
                $changes[ConsultationEvent::Assigned->value] = [
                    'to' => $ownerId,
                    'to_name' => $ownerId === null ? null : User::find($ownerId)?->name,
                ];

                $consultation->assigned_to = $ownerId;
            }
        }

        if ($request->has('follow_up_at')) {
            $followUpAt = $request->date('follow_up_at')?->startOfDay();

            if (! $this->sameDay($followUpAt, $consultation->follow_up_at)) {
                $changes[ConsultationEvent::FollowUpScheduled->value] = [
                    'on' => $followUpAt?->toDateString(),
                ];

                $consultation->follow_up_at = $followUpAt;
            }
        }

        if ($changes === []) {
            // Nothing moved, so nothing is written and nothing is announced --
            // re-selecting what a lead already says is not an event.
            return back();
        }

        $consultation->save();

        foreach ($changes as $event => $context) {
            $consultation->recordActivity(ConsultationEvent::from($event), $context);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Consultation updated.')]);

        return back();
    }

    /**
     * The email this history entry sent, rendered as the client received it.
     *
     * Returned as a bare HTML document rather than an Inertia page: the point
     * is to see the mail's own layout untouched, and the client shows it in an
     * iframe so the admin theme cannot bleed into it.
     */
    public function activityEmail(Consultation $consultation, ConsultationActivity $activity): HttpResponse
    {
        abort_unless($activity->consultation_id === $consultation->id, 404);
        abort_unless($activity->hasPreviewableEmail(), 404);

        return response($activity->renderSentEmail())
            ->header('Content-Type', 'text/html; charset=UTF-8');
    }

    public function storeNote(StoreConsultationNoteRequest $request, Consultation $consultation): RedirectResponse
    {
        $consultation->notes()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        $consultation->recordActivity(ConsultationEvent::NoteAdded);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Note added.')]);

        return back();
    }

    public function destroy(Consultation $consultation): RedirectResponse
    {
        $consultation->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Consultation deleted.'),
        ]);

        return to_route('admin.consultations.index');
    }

    /**
     * The shape both the queue and the detail page read a lead in.
     *
     * @return array<string, mixed>
     */
    private function summarise(Consultation $consultation): array
    {
        return [
            'id' => $consultation->id,
            'request_type' => $consultation->request_type->value,
            'request_type_label' => $consultation->request_type->label(),
            'name' => $consultation->name,
            'email' => $consultation->email,
            'phone' => $consultation->phone,
            'company' => $consultation->company,
            'company_website' => $consultation->company_website,
            'industry' => $consultation->industry?->label(),
            'employee_count' => $consultation->employee_count,
            'position_wanted' => $consultation->position_wanted,
            'headcount_wanted' => $consultation->headcount_wanted,
            'hiring_timeline' => $consultation->hiring_timeline?->label(),
            'engagement_type' => $consultation->engagement_type?->label(),
            'preferred_contact_method' => $consultation->preferred_contact_method?->label(),
            'preferred_meeting_at' => $consultation->preferred_meeting_at?->format('D j M Y, g:ia'),
            'heard_about_us' => $consultation->heard_about_us,
            'years_experience' => $consultation->years_experience,
            'required_skills' => $consultation->required_skills,
            'required_systems' => $consultation->required_systems,
            'preferred_schedule' => $consultation->preferred_schedule,
            'target_start_date' => $consultation->target_start_date?->toFormattedDateString(),
            'budget_note' => $consultation->budget_note,
            'attachment_name' => $consultation->attachment_name,
            'message' => $consultation->message,
            'status' => $consultation->status->value,
            'owner' => $consultation->owner?->name,
            'assigned_to' => $consultation->assigned_to,
            'follow_up_at' => $consultation->follow_up_at?->toDateString(),
            'follow_up_label' => $consultation->follow_up_at?->toFormattedDateString(),
            // Computed here rather than in the client, so a date means the
            // same thing on the row, in the filter, and on the dashboard.
            // Today reads as due rather than late -- there is still time.
            'is_overdue' => $consultation->status->isOpen()
                && $consultation->follow_up_at?->isBefore(today()) === true,
            'is_due_today' => $consultation->status->isOpen()
                && $consultation->follow_up_at?->isSameDay(today()) === true,
            'created_at' => $consultation->created_at?->diffForHumans(),
        ];
    }

    /**
     * @return Collection<int, array{value: string, label: string}>
     */
    private function statuses(): Collection
    {
        return collect(ConsultationStatus::cases())
            ->map(fn (ConsultationStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ]);
    }

    /**
     * Who a lead can be handed to -- admins granted the Company module, which
     * is the module that owns /admin/consultations. Anyone else would be
     * assigned work they can only get a 403 from.
     *
     * @return Collection<int, array{id: int, name: string}>
     */
    private function assignableOwners(): Collection
    {
        return User::query()
            ->withModuleAccess(Module::Company)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name]);
    }

    /**
     * The app dates on CarbonImmutable, so this takes the interface rather
     * than a concrete class both sides would have to happen to be.
     */
    private function sameDay(?CarbonInterface $left, ?CarbonInterface $right): bool
    {
        if ($left === null || $right === null) {
            return $left === $right;
        }

        return $left->isSameDay($right);
    }
}
