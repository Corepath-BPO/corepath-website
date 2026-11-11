<?php

namespace App\Support;

use App\Enums\ConsultationEvent;
use App\Enums\ConsultationRequestType;
use App\Enums\Module;
use App\Mail\NewConsultationMail;
use App\Models\Consultation;
use App\Models\ToolUsage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Everything that happens to an inbound lead between the form and the queue.
 *
 * The contact page collects leads through four different offers, and each one
 * has to be stored, assigned, given a history, and emailed to the team in
 * exactly the same way -- so it is written once here rather than three times
 * across three controllers that would drift apart.
 */
class LeadIntake
{
    /**
     * @param  Request|null  $request  The visitor's request. Null when the lead
     *                                 arrives from another system, whose address
     *                                 says nothing about the client.
     * @param  array<string, mixed>  $attributes
     * @param  User|null  $owner  Who the lead goes to. Defaults to the general
     *                            contact; a booked call goes to its host.
     * @param  bool  $notifyTeam  Whether to email the general contact. A booked
     *                            call emails its host instead.
     */
    public static function record(
        ?Request $request,
        array $attributes,
        ConsultationRequestType $type,
        ?User $owner = null,
        bool $notifyTeam = true,
    ): Consultation {
        $owner ??= self::defaultOwner();

        $consultation = Consultation::create([
            ...$attributes,
            'request_type' => $type,
            'assigned_to' => $owner?->id,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);

        // Opens the lead's history, so its timeline starts where the client
        // started it rather than at whatever an admin did to it first.
        $consultation->recordActivity(ConsultationEvent::Submitted);

        if ($owner !== null) {
            // Recorded like any other assignment, so the queue does not show a
            // lead with an owner and no explanation of how it got one. No
            // signed-in user here, so the timeline attributes it to System.
            $consultation->recordActivity(ConsultationEvent::Assigned, [
                'to' => $owner->id,
                'to_name' => $owner->name,
            ]);
        }

        if ($request !== null) {
            self::claimToolRuns($request, $consultation);
        }

        if ($notifyTeam) {
            Mail::to(config('mail.contacts.general'))->send(new NewConsultationMail($consultation));
        }

        return $consultation;
    }

    /**
     * Attach whatever the visitor ran before filling the form in.
     *
     * The readiness assessment and the savings calculator are anonymous, and
     * they stay that way -- but once somebody puts their name to a form, the
     * score they got and the numbers they modelled are the most useful thing
     * on the whole lead, so the run is claimed here rather than left orphaned.
     *
     * Read from the raw input on purpose: the tokens are the browser's, not
     * the form's, and every one of the page's forms can carry them.
     */
    private static function claimToolRuns(Request $request, Consultation $consultation): void
    {
        $tokens = collect($request->input('tool_tokens'))
            ->filter(fn (mixed $token): bool => is_string($token) && Str::isUuid($token))
            ->take(5)
            ->values();

        if ($tokens->isEmpty()) {
            return;
        }

        ToolUsage::query()
            ->whereIn('token', $tokens->all())
            ->whereNull('consultation_id')
            ->update(['consultation_id' => $consultation->id]);
    }

    /**
     * Who a new lead belongs to before anyone has looked at it.
     *
     * Resolved from the general contact address rather than a hardcoded name,
     * so the person who is emailed about every new lead is the same person it
     * is assigned to -- and moving that responsibility is one env change, not
     * a deploy. An unassigned lead is a lead everybody assumes somebody else
     * is handling.
     */
    private static function defaultOwner(): ?User
    {
        $owner = User::query()
            ->withModuleAccess(Module::Company)
            ->where('email', config('mail.contacts.general'))
            ->first();

        if ($owner === null) {
            // Falling back to unassigned is safe -- the queue shows it and the
            // filter finds it -- but silently never assigning would look like
            // the feature was never built, so the gap is recorded.
            Log::warning('No Company-module admin matches the general contact address, so new leads stay unassigned.', [
                'expected_email' => config('mail.contacts.general'),
            ]);
        }

        return $owner;
    }
}
