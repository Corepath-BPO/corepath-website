<?php

namespace Database\Seeders;

use App\Enums\ConsultationEvent;
use App\Enums\ConsultationStatus;
use App\Enums\Module;
use App\Models\Consultation;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class ConsultationSeeder extends Seeder
{
    /**
     * Sample leads spread across the whole pipeline, so the queue, the
     * follow-up chasing, and the detail page all have something real to show.
     *
     * Every address is on @example.com -- a domain reserved by RFC 2606 that
     * can never receive mail -- so these rows are obvious next to real leads
     * and safe to delete in one query.
     */
    public function run(): void
    {
        $owners = $this->owners();

        foreach ($this->leads() as $lead) {
            $this->seedLead($lead, $owners);
        }

        $this->command?->info(count($this->leads()).' sample consultations seeded (all @example.com).');
    }

    /**
     * @param  array<string, mixed>  $lead
     * @param  Collection<int, User>  $owners
     */
    private function seedLead(array $lead, Collection $owners): void
    {
        // Round-robin rather than random, so re-running the seeder does not
        // quietly reshuffle who owns what.
        $owner = $lead['owner'] === null || $owners->isEmpty()
            ? null
            : $owners[$lead['owner'] % $owners->count()];

        $receivedAt = now()->subDays($lead['received_days_ago']);

        $consultation = Consultation::updateOrCreate(
            ['email' => $lead['email']],
            [
                'name' => $lead['name'],
                'phone' => $lead['phone'],
                'company' => $lead['company'],
                'position_wanted' => $lead['position_wanted'],
                'message' => $lead['message'],
                'status' => $lead['status'],
                'assigned_to' => $owner?->id,
                'follow_up_at' => $lead['follow_up_in_days'] === null
                    ? null
                    : today()->addDays($lead['follow_up_in_days']),
                'ip_address' => '203.0.113.'.(10 + $lead['received_days_ago']),
                'created_at' => $receivedAt,
                'updated_at' => $receivedAt,
            ],
        );

        // Rebuilt from scratch each run, so re-seeding does not stack five
        // copies of the same timeline onto one lead.
        $consultation->notes()->delete();
        $consultation->activities()->delete();

        $this->seedHistory($consultation, $lead, $owner);
    }

    /**
     * The trail a lead would have left getting to where it is: the client's
     * own submission, then whatever the owner did to it.
     *
     * @param  array<string, mixed>  $lead
     */
    private function seedHistory(Consultation $consultation, array $lead, ?User $owner): void
    {
        $at = $consultation->created_at;

        $consultation->activities()->create([
            'user_id' => null,
            'action' => ConsultationEvent::Submitted,
            'created_at' => $at,
            'updated_at' => $at,
        ]);

        if ($owner === null) {
            return;
        }

        $at = $at->addHours(4);

        $consultation->activities()->create([
            'user_id' => $owner->id,
            'action' => ConsultationEvent::Assigned,
            'context' => ['to' => $owner->id, 'to_name' => $owner->name],
            'created_at' => $at,
            'updated_at' => $at,
        ]);

        foreach ($lead['notes'] as $body) {
            $at = $at->addHours(6);

            $consultation->notes()->create([
                'user_id' => $owner->id,
                'body' => $body,
                'created_at' => $at,
                'updated_at' => $at,
            ]);

            $consultation->activities()->create([
                'user_id' => $owner->id,
                'action' => ConsultationEvent::NoteAdded,
                'created_at' => $at,
                'updated_at' => $at,
            ]);
        }

        if ($consultation->status === ConsultationStatus::New) {
            return;
        }

        $at = $at->addHours(2);

        $consultation->activities()->create([
            'user_id' => $owner->id,
            'action' => ConsultationEvent::StatusChanged,
            'context' => ['from' => ConsultationStatus::New->value, 'to' => $consultation->status->value],
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }

    /**
     * Whoever can actually reach the queue, since only they can own a lead.
     * Falls back to any admin so the sample still reads as worked on an
     * install where nobody has been granted the Company module yet.
     *
     * @return Collection<int, User>
     */
    private function owners(): Collection
    {
        $company = User::query()
            ->withModuleAccess(Module::Company)
            ->orderBy('id')
            ->get();

        return $company->isNotEmpty()
            ? $company
            : User::query()->where('is_admin', true)->orderBy('id')->get();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function leads(): array
    {
        return [
            [
                'name' => 'Michelle Alvarez',
                'email' => 'michelle.alvarez@example.com',
                'phone' => '+1 (512) 555-0142',
                'company' => 'Braeburn Property Group',
                'position_wanted' => 'Customer support specialists (3 seats)',
                'message' => 'We manage about 900 doors across Austin and San Antonio and our leasing line is going to voicemail most afternoons. Looking for three support agents who can cover 8am-6pm Central, handle maintenance intake, and work inside AppFolio. Can you send pricing for a 3-seat team?',
                'status' => ConsultationStatus::New,
                'owner' => null,
                'received_days_ago' => 0,
                'follow_up_in_days' => null,
                'notes' => [],
            ],
            [
                'name' => 'Trevor Nolan',
                'email' => 'trevor.nolan@example.com',
                'phone' => '+1 (713) 555-0119',
                'company' => 'Nolan & Sons Contracting',
                'position_wanted' => 'Construction support / estimating assistant',
                'message' => 'We are a mid-size GC doing mostly commercial tenant improvement work. I need someone to take off quantities from drawings and keep our bid calendar straight. Does your construction support team do estimating takeoffs, or is it strictly admin?',
                'status' => ConsultationStatus::New,
                'owner' => null,
                'received_days_ago' => 1,
                'follow_up_in_days' => null,
                'notes' => [],
            ],
            [
                'name' => 'Priya Raghavan',
                'email' => 'priya.raghavan@example.com',
                'phone' => '+1 (469) 555-0188',
                'company' => 'Fieldstone Realty Partners',
                'position_wanted' => 'Bookkeeper / AP clerk',
                'message' => 'Our controller is drowning in accounts payable and owner statements. We would want one full-time bookkeeper to start, possibly two by Q1. We run QuickBooks Online and Buildium. What does onboarding look like?',
                'status' => ConsultationStatus::Contacted,
                'owner' => 0,
                'received_days_ago' => 4,
                'follow_up_in_days' => -3,
                'notes' => [
                    'Intro call done. Controller is Marcy — she is the actual decision maker, not Priya. Wants to see a sample owner statement workflow before committing.',
                    'Sent the AP workflow deck. No reply in three days — chase.',
                ],
            ],
            [
                'name' => 'Daniel Okafor',
                'email' => 'daniel.okafor@example.com',
                'phone' => '+1 (305) 555-0164',
                'company' => 'Meridian Facilities Management',
                'position_wanted' => 'Customer support (nights)',
                'message' => 'We need after-hours emergency dispatch coverage, roughly 10pm-6am Eastern, seven nights. Volume is low most nights but has to be answered live. Is overnight coverage something your teams do?',
                'status' => ConsultationStatus::Contacted,
                'owner' => 1,
                'received_days_ago' => 6,
                'follow_up_in_days' => 0,
                'notes' => [
                    'Night shift is doable — confirmed with ops. Quoted the night differential. He is comparing us against an answering service, so the pitch is trained dispatchers vs. script readers.',
                ],
            ],
            [
                'name' => 'Karen Whitfield',
                'email' => 'karen.whitfield@example.com',
                'phone' => '+1 (602) 555-0173',
                'company' => 'Sunbelt Residential',
                'position_wanted' => 'Accounting & finance team (4 seats)',
                'message' => 'Following up on our conversation at the NARPM conference. We are ready to move on the four-seat finance team we discussed — AP, AR, reconciliations, and month-end close support. Please send the agreement.',
                'status' => ConsultationStatus::Qualified,
                'owner' => 0,
                'received_days_ago' => 9,
                'follow_up_in_days' => 2,
                'notes' => [
                    'Warm lead from the NARPM booth. Budget already approved on their side — this is the strongest one in the pipe.',
                    'Scoping call held. Four seats confirmed, start date targeted for the first week of next month.',
                ],
            ],
            [
                'name' => 'Anthony Serrano',
                'email' => 'anthony.serrano@example.com',
                'phone' => '+1 (949) 555-0155',
                'company' => 'Coastline Builders',
                'position_wanted' => 'Project coordinator',
                'message' => 'Need someone to chase subcontractor insurance certificates, keep submittal logs current, and sit in on our Monday production meeting. One seat to start. What is the ramp time?',
                'status' => ConsultationStatus::Qualified,
                'owner' => 2,
                'received_days_ago' => 12,
                'follow_up_in_days' => 5,
                'notes' => [
                    'Good fit. He has used offshore support before and was burned by turnover — lead the proposal with our retention numbers.',
                ],
            ],
            [
                'name' => 'Rebecca Lindqvist',
                'email' => 'rebecca.lindqvist@example.com',
                'phone' => '+1 (206) 555-0131',
                'company' => 'Harborview Asset Group',
                'position_wanted' => 'Customer support & operations (6 seats)',
                'message' => 'Proposal received, thank you. Our board meets on the 18th and I will be presenting it then. One question: can the team be split across two of our brands without extra cost?',
                'status' => ConsultationStatus::ProposalSent,
                'owner' => 0,
                'received_days_ago' => 18,
                'follow_up_in_days' => -1,
                'notes' => [
                    'Six seats, biggest deal in the pipeline this quarter. Proposal sent on the 4th.',
                    'Confirmed the split across two brands is fine at no extra cost. Board presents on the 18th — do not let this go quiet before then.',
                ],
            ],
            [
                'name' => 'Marcus Delgado',
                'email' => 'marcus.delgado@example.com',
                'phone' => '+1 (312) 555-0107',
                'company' => 'Delgado Property Services',
                'position_wanted' => 'Admin assistant',
                'message' => 'Reviewing the proposal you sent. The rate is workable but I want to start with one seat instead of two and add the second after ninety days. Can we restructure it that way?',
                'status' => ConsultationStatus::ProposalSent,
                'owner' => 1,
                'received_days_ago' => 21,
                'follow_up_in_days' => 3,
                'notes' => [
                    'Wants to start at one seat, second at day 90. Fine by us — reissuing the proposal on that structure.',
                ],
            ],
            [
                'name' => 'Sandra Kim',
                'email' => 'sandra.kim@example.com',
                'phone' => '+1 (408) 555-0126',
                'company' => 'Pinecrest Management Co.',
                'position_wanted' => 'Customer support specialists (2 seats)',
                'message' => 'We spoke last month about two support seats for our leasing team. We are ready to sign. Who do I send the countersigned agreement to?',
                'status' => ConsultationStatus::Won,
                'owner' => 0,
                'received_days_ago' => 34,
                'follow_up_in_days' => null,
                'notes' => [
                    'Signed. Two seats, starting the 1st. Handed to onboarding.',
                ],
            ],
            [
                'name' => 'Grant Whitaker',
                'email' => 'grant.whitaker@example.com',
                'phone' => '+1 (720) 555-0198',
                'company' => 'Whitaker Commercial Group',
                'position_wanted' => 'Accounting support',
                'message' => 'We need help closing the books each month and cleaning up a backlog of unreconciled accounts. Two seats if the first works out.',
                'status' => ConsultationStatus::Won,
                'owner' => 2,
                'received_days_ago' => 47,
                'follow_up_in_days' => null,
                'notes' => [
                    'Closed at one seat with a written option on the second. Backlog cleanup is the first 60 days of work.',
                ],
            ],
            [
                'name' => 'Elena Vasquez',
                'email' => 'elena.vasquez@example.com',
                'phone' => '+1 (786) 555-0111',
                'company' => 'Vasquez Realty',
                'position_wanted' => 'Virtual assistant (part-time)',
                'message' => 'Looking for someone maybe 10 hours a week to handle my inbox and calendar. Is that something you offer or do you only do full-time placements?',
                'status' => ConsultationStatus::Unqualified,
                'owner' => 1,
                'received_days_ago' => 29,
                'follow_up_in_days' => null,
                'notes' => [
                    'Part-time only at 10 hrs/week — below our minimum engagement, so there is no deal here to lose. Referred her to a freelance marketplace. Worth revisiting if she scales.',
                ],
            ],
            [
                'name' => 'Dmitri Volkov',
                'email' => 'dmitri.volkov@example.com',
                'phone' => null,
                'company' => 'ScaleRank SEO',
                'position_wanted' => null,
                'message' => 'Hi, I noticed your website is not ranking for several high-value keywords. Our agency guarantees first-page Google results within 90 days. Reply to this message and I will send over a free audit of your domain.',
                'status' => ConsultationStatus::Unqualified,
                'owner' => 2,
                'received_days_ago' => 16,
                'follow_up_in_days' => null,
                'notes' => [
                    'Vendor pitching us, not a client. Closing it out — nothing to chase.',
                ],
            ],
            [
                'name' => 'Peter Brandt',
                'email' => 'peter.brandt@example.com',
                'phone' => null,
                'company' => 'Brandt Holdings',
                'position_wanted' => null,
                'message' => 'What are your rates?',
                'status' => ConsultationStatus::Lost,
                'owner' => 2,
                'received_days_ago' => 25,
                'follow_up_in_days' => null,
                'notes' => [
                    'Three emails and two calls, no response to any of them. No company detail, no scope. Closing it out.',
                ],
            ],
        ];
    }
}
