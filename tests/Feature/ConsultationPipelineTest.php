<?php

use App\Enums\ConsultationEvent;
use App\Enums\ConsultationStatus;
use App\Enums\Module;
use App\Mail\ConsultationReceivedMail;
use App\Mail\NewConsultationMail;
use App\Models\Consultation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

beforeEach(function () {
    withoutInertiaPageCheck();
    Mail::fake();
});

/**
 * An admin who can actually reach /admin/consultations, which is what makes
 * them assignable as a lead's owner.
 */
function companyAdmin(string $name = 'Company Admin'): User
{
    return User::factory()->create([
        'name' => $name,
        'is_admin' => true,
        'module_access' => [Module::Company->value],
    ]);
}

test('a new lead lands on whoever is emailed about new leads', function () {
    $john = companyAdmin('John Reyes');
    $john->update(['email' => config('mail.contacts.general')]);

    $this->post(route('contact.store'), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'message' => 'We need help scaling a support team.',
    ]);

    $consultation = Consultation::sole();

    // Assigned from the general contact address rather than a hardcoded name,
    // so the person notified and the person who owns it cannot drift apart.
    expect($consultation->assigned_to)->toBe($john->id)
        // Recorded like any other assignment, so the queue never shows a lead
        // with an owner and no explanation of how it got one.
        ->and($consultation->activities()->get()->map->description())
        ->toContain('Assigned to John Reyes');
});

test('a new lead stays unassigned when nobody matches the contact address', function () {
    companyAdmin('Someone Else');

    $this->post(route('contact.store'), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'message' => 'We need help scaling a support team.',
    ]);

    // Unassigned is a state the queue shows and the filter finds, so it is a
    // safe fallback -- it must not swallow the submission.
    expect(Consultation::sole()->assigned_to)->toBeNull();
});

test('a lead cannot be auto-assigned to someone who cannot reach the queue', function () {
    // Right address, wrong access: assigning to them would hand over work they
    // can only get a 403 from.
    User::factory()->create([
        'name' => 'John Reyes',
        'email' => config('mail.contacts.general'),
        'is_admin' => true,
        'module_access' => [Module::Hr->value],
    ]);

    $this->post(route('contact.store'), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'message' => 'We need help scaling a support team.',
    ]);

    expect(Consultation::sole()->assigned_to)->toBeNull();
});

test('the confirmation sent to the client is written to the history', function () {
    $this->post(route('contact.store'), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'message' => 'We need help scaling a support team.',
    ]);

    $activity = Consultation::sole()->activities()
        ->where('action', ConsultationEvent::AcknowledgementSent)
        ->sole();

    expect($activity->description())->toBe('Confirmation emailed to client')
        ->and($activity->actorName())->toBe('System')
        ->and($activity->notifiedClient())->toBeTrue()
        ->and($activity->hasPreviewableEmail())->toBeTrue();
});

test('an admin can read back the email a lead entry sent', function () {
    $this->post(route('contact.store'), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'message' => 'We need help scaling a support team.',
    ]);

    $consultation = Consultation::sole();
    $activity = $consultation->activities()
        ->where('action', ConsultationEvent::AcknowledgementSent)
        ->sole();

    // Bare HTML, not an Inertia page: the mail's own layout has to survive.
    $this->actingAs(companyAdmin())
        ->get(route('admin.consultations.activities.email', [$consultation, $activity]))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
        ->assertSee('We received your request', false)
        ->assertSee('We need help scaling a support team.', false);
});

test('a lead entry that emailed nobody has no email to read back', function () {
    $admin = companyAdmin();
    $consultation = Consultation::factory()->create();

    // A lead's status never emails the client, so a status change is the
    // clearest case of an entry that must not offer a preview.
    $this->actingAs($admin)
        ->put(route('admin.consultations.update', $consultation), ['status' => 'lost']);

    $activity = $consultation->activities()->sole();

    expect($activity->hasPreviewableEmail())->toBeFalse();

    $this->actingAs($admin)
        ->get(route('admin.consultations.activities.email', [$consultation, $activity]))
        ->assertNotFound();
});

test('a lead email cannot be read through a consultation it does not belong to', function () {
    $mine = Consultation::factory()->create();
    $theirs = Consultation::factory()->create();

    $activity = $theirs->recordActivity(ConsultationEvent::AcknowledgementSent, ['notified' => true]);

    $this->actingAs(companyAdmin())
        ->get(route('admin.consultations.activities.email', [$mine, $activity]))
        ->assertNotFound();
});

test('an admin can move a lead through the pipeline', function () {
    $admin = companyAdmin();
    $consultation = Consultation::factory()->create(['status' => ConsultationStatus::New]);

    $this->actingAs($admin)
        ->from(route('admin.consultations.index'))
        ->put(route('admin.consultations.update', $consultation), ['status' => 'qualified'])
        ->assertRedirect(route('admin.consultations.index'));

    expect($consultation->fresh()->status)->toBe(ConsultationStatus::Qualified);
});

test('changing a lead never emails the client', function () {
    $admin = companyAdmin();
    $consultation = Consultation::factory()->create([
        'status' => ConsultationStatus::New,
        'email' => 'jane@example.com',
    ]);

    // These are internal sales vocabulary. A client told by email that they
    // are "lost" -- or worse, "unqualified" -- is a client the pipeline just
    // cost you.
    foreach (['contacted', 'qualified', 'proposal_sent', 'won', 'lost', 'unqualified'] as $status) {
        $this->actingAs($admin)
            ->put(route('admin.consultations.update', $consultation), ['status' => $status]);
    }

    Mail::assertNothingSent();
    Mail::assertNothingQueued();
});

test('the status a lead already has is not recorded as a change', function () {
    $admin = companyAdmin();
    $consultation = Consultation::factory()->create(['status' => ConsultationStatus::Qualified]);

    $this->actingAs($admin)
        ->put(route('admin.consultations.update', $consultation), ['status' => 'qualified']);

    expect($consultation->activities()->count())->toBe(0);
});

test('a status change is written to the history with both sides of it', function () {
    $admin = companyAdmin('Dana Cruz');
    $consultation = Consultation::factory()->create(['status' => ConsultationStatus::New]);

    $this->actingAs($admin)
        ->put(route('admin.consultations.update', $consultation), ['status' => 'won']);

    $activity = $consultation->activities()->sole();

    expect($activity->action)->toBe(ConsultationEvent::StatusChanged)
        ->and($activity->description())->toBe('Status changed from New to Won')
        ->and($activity->actorName())->toBe('Dana Cruz');
});

test('a lead can be handed to an owner, and handed back', function () {
    $admin = companyAdmin();
    $owner = companyAdmin('Rita Flores');
    $consultation = Consultation::factory()->create();

    $this->actingAs($admin)
        ->put(route('admin.consultations.update', $consultation), ['assigned_to' => $owner->id]);

    expect($consultation->fresh()->assigned_to)->toBe($owner->id);

    $this->actingAs($admin)
        ->put(route('admin.consultations.update', $consultation), ['assigned_to' => null]);

    expect($consultation->fresh()->assigned_to)->toBeNull();

    // Unassigning is a decision in its own right -- it puts the lead back in
    // the unclaimed pile -- so it reads as an event, not as a blank.
    expect($consultation->activities()->get()->map->description()->all())
        ->toBe(['Owner cleared', 'Assigned to Rita Flores']);
});

test('setting a status does not wipe the owner and follow-up it never showed', function () {
    $admin = companyAdmin();
    $owner = companyAdmin('Rita Flores');
    $consultation = Consultation::factory()->create([
        'assigned_to' => $owner->id,
        'follow_up_at' => today()->addWeek(),
    ]);

    // This is exactly what the queue's dropdown sends: a status and nothing else.
    $this->actingAs($admin)
        ->put(route('admin.consultations.update', $consultation), ['status' => 'contacted']);

    expect($consultation->fresh())
        ->assigned_to->toBe($owner->id)
        ->follow_up_at->not->toBeNull();
});

test('a follow-up date is recorded, and clearing it is too', function () {
    $admin = companyAdmin();
    $consultation = Consultation::factory()->create();

    $this->actingAs($admin)
        ->put(route('admin.consultations.update', $consultation), ['follow_up_at' => '2026-09-01']);

    expect($consultation->fresh()->follow_up_at->toDateString())->toBe('2026-09-01');

    $this->actingAs($admin)
        ->put(route('admin.consultations.update', $consultation), ['follow_up_at' => null]);

    expect($consultation->fresh()->follow_up_at)->toBeNull()
        ->and($consultation->activities()->get()->map->description()->all())
        ->toBe(['Follow-up cleared', 'Follow-up set for Sep 1, 2026']);
});

test('re-submitting the same follow-up date writes no history', function () {
    $admin = companyAdmin();
    $consultation = Consultation::factory()->create(['follow_up_at' => '2026-09-01']);

    $this->actingAs($admin)
        ->put(route('admin.consultations.update', $consultation), ['follow_up_at' => '2026-09-01']);

    expect($consultation->activities()->count())->toBe(0);
});

test('a follow-up counts as due today, and as overdue the day after', function () {
    $today = Consultation::factory()->create([
        'status' => ConsultationStatus::Contacted,
        'follow_up_at' => today(),
    ]);
    $late = Consultation::factory()->create([
        'status' => ConsultationStatus::Contacted,
        'follow_up_at' => today()->subDay(),
    ]);

    // Today is work owed today, not work that becomes real at midnight, so
    // both are in the queue -- but only yesterday's is late.
    expect(Consultation::query()->dueForFollowUp()->pluck('id')->all())
        ->toEqualCanonicalizing([$today->id, $late->id]);

    $this->actingAs(companyAdmin())
        ->get(route('admin.consultations.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('dueCount', 2)
            ->where('requests', fn ($requests) => collect($requests)
                ->firstWhere('id', $today->id)['is_due_today'] === true
                && collect($requests)->firstWhere('id', $today->id)['is_overdue'] === false
                && collect($requests)->firstWhere('id', $late->id)['is_overdue'] === true
            )
        );
});

test('a closed lead is not chased, whatever date it still carries', function () {
    foreach ([ConsultationStatus::Won, ConsultationStatus::Lost, ConsultationStatus::Unqualified] as $status) {
        Consultation::factory()->create([
            'status' => $status,
            'follow_up_at' => today()->subMonth(),
        ]);
    }

    // The date is a leftover from when the lead was still being worked, not a
    // job anybody owes.
    expect(Consultation::query()->dueForFollowUp()->count())->toBe(0);
});

test('unqualified is not a kind of lost', function () {
    // Lost is a prospect that was pursued and not won. Unqualified never was a
    // prospect -- spam, a vendor pitching us, somebody too small to engage.
    // Counting them together makes any win rate meaningless.
    expect(ConsultationStatus::Unqualified->isRealOpportunity())->toBeFalse()
        ->and(ConsultationStatus::Lost->isRealOpportunity())->toBeTrue()
        ->and(ConsultationStatus::Unqualified->isOpen())->toBeFalse();

    Consultation::factory()->create(['status' => ConsultationStatus::Unqualified]);
    Consultation::factory()->create(['status' => ConsultationStatus::Lost]);

    $this->actingAs(companyAdmin())
        ->get(route('admin.consultations.index', ['status' => 'lost']))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('requests', 1)
            ->where('requests.0.status', 'lost')
        );
});

test('the queue can be filtered by status, owner, and what is due', function () {
    $owner = companyAdmin('Rita Flores');

    $hers = Consultation::factory()->create([
        'name' => 'Assigned Lead',
        'status' => ConsultationStatus::Qualified,
        'assigned_to' => $owner->id,
        'follow_up_at' => today()->subDay(),
    ]);
    Consultation::factory()->create(['name' => 'Unclaimed Lead', 'status' => ConsultationStatus::New]);

    $admin = companyAdmin();

    $this->actingAs($admin)
        ->get(route('admin.consultations.index', ['status' => 'qualified']))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('requests', 1)
            ->where('requests.0.name', 'Assigned Lead')
        );

    $this->actingAs($admin)
        ->get(route('admin.consultations.index', ['owner' => 'unassigned']))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('requests', 1)
            ->where('requests.0.name', 'Unclaimed Lead')
        );

    $this->actingAs($admin)
        ->get(route('admin.consultations.index', ['owner' => $owner->id]))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('requests', 1)
            ->where('requests.0.id', $hers->id)
        );

    $this->actingAs($admin)
        ->get(route('admin.consultations.index', ['due' => 1]))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('requests', 1)
            ->where('requests.0.id', $hers->id)
        );
});

test('only admins who can reach the queue are offered as owners', function () {
    $company = companyAdmin('Rita Flores');
    User::factory()->create([
        'name' => 'HR Only',
        'is_admin' => true,
        'module_access' => [Module::Hr->value],
    ]);
    User::factory()->create(['name' => 'Not An Admin', 'is_admin' => false]);

    // Assigning a lead to someone who only gets a 403 from it is not a hand-off.
    $this->actingAs($company)
        ->get(route('admin.consultations.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('owners', fn ($owners) => collect($owners)->pluck('name')->all() === ['Rita Flores'])
        );
});

test('a lead cannot be handed to someone who does not exist', function () {
    $consultation = Consultation::factory()->create();

    $this->actingAs(companyAdmin())
        ->put(route('admin.consultations.update', $consultation), ['assigned_to' => 99999])
        ->assertSessionHasErrors('assigned_to');
});

test('an admin can read a lead with its notes and history', function () {
    $admin = companyAdmin();
    $consultation = Consultation::factory()->create(['name' => 'Jane Doe']);

    $this->actingAs($admin)
        ->post(route('admin.consultations.notes.store', $consultation), ['body' => 'Called, wants 12 seats.']);

    $this->actingAs($admin)
        ->get(route('admin.consultations.show', $consultation))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/consultations/Show')
            ->where('consultation.name', 'Jane Doe')
            ->has('consultation.notes', 1)
            ->where('consultation.notes.0.body', 'Called, wants 12 seats.')
            ->has('consultation.activities', 1)
            ->where('consultation.activities.0.description', 'Note added')
        );
});

test('deleting a lead takes its notes and history with it', function () {
    $admin = companyAdmin();
    $consultation = Consultation::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.consultations.notes.store', $consultation), ['body' => 'Called, wants 12 seats.']);

    $this->actingAs($admin)->delete(route('admin.consultations.destroy', $consultation));

    expect($consultation->fresh())->toBeNull()
        ->and(DB::table('consultation_notes')->count())->toBe(0)
        ->and(DB::table('consultation_activities')->count())->toBe(0);
});

test('a non-admin cannot touch the pipeline', function () {
    $user = User::factory()->create(['is_admin' => false]);
    $consultation = Consultation::factory()->create();

    $this->actingAs($user)
        ->put(route('admin.consultations.update', $consultation), ['status' => 'won'])
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('admin.consultations.notes.store', $consultation), ['body' => 'Nope.'])
        ->assertForbidden();

    expect($consultation->fresh()->status)->toBe(ConsultationStatus::New);
});

test('the company dashboard counts new, due, and won leads separately', function () {
    Consultation::factory()->count(2)->create(['status' => ConsultationStatus::New]);
    Consultation::factory()->create(['status' => ConsultationStatus::Won]);
    Consultation::factory()->overdue()->create();

    // The old "new" figure counted every consultation ever received, because
    // nothing in the app ever moved a lead off New.
    $this->actingAs(companyAdmin())
        ->get(route('admin.company.dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('stats.consultations', 4)
            ->where('stats.newConsultations', 2)
            ->where('stats.wonConsultations', 1)
            ->where('stats.dueConsultations', 1)
        );
});

test('the submission mails still go out alongside the pipeline', function () {
    $this->post(route('contact.store'), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'message' => 'We need help scaling a support team.',
    ]);

    Mail::assertSent(NewConsultationMail::class);
    Mail::assertQueued(ConsultationReceivedMail::class);
});
