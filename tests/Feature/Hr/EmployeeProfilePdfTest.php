<?php

use App\Enums\EmploymentStatus;
use App\Models\Award;
use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\KpiReview;
use App\Models\User;
use App\Support\EmployeeProfile;
use Illuminate\Support\Facades\Storage;

function profileHtml(Employee $employee): string
{
    return view('reports.profile', [
        'profile' => EmployeeProfile::for($employee),
        'photo' => null,
    ])->render();
}

it('lets an admin download a staff profile pdf', function (): void {
    $employee = Employee::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $response = $this->actingAs($admin)->get(route('admin.staff.pdf', $employee));

    $response->assertOk();
    expect($response->getContent())->toStartWith('%PDF')
        ->and($response->headers->get('content-disposition'))->toContain('Employee-Profile-');
});

it('forbids staff from the profile pdf', function (): void {
    $employee = Employee::factory()->create();

    $this->actingAs($employee->user)
        ->get(route('admin.staff.pdf', $employee))
        ->assertForbidden();
});

it('renders a fully filled profile without failing', function (): void {
    $employee = Employee::factory()->create();
    $employee->skills()->create(['value' => 'Excel']);
    Award::factory()->for($employee)->create(['is_published' => false]);
    $admin = User::factory()->create(['is_admin' => true]);

    $response = $this->actingAs($admin)->get(route('admin.staff.pdf', $employee));

    $response->assertOk();
    expect($response->getContent())->toStartWith('%PDF');
});

it('prints the five pages in the agreed order', function (): void {
    $html = profileHtml(Employee::factory()->create());

    $positions = collect(['Personal Details', 'Educational Background', 'Work Experience', 'Trainings', 'Achievements'])
        ->map(fn (string $heading): int|false => strpos($html, $heading));

    expect($positions->contains(false))->toBeFalse()
        ->and($positions->all())->toBe($positions->sort()->values()->all());
});

it('flags unpublished awards in the pdf', function (): void {
    $employee = Employee::factory()->create();
    Award::factory()->for($employee)->create(['is_published' => false]);

    expect(profileHtml($employee))->toContain('Unpublished');
});

it('prints the employment status on page one even without a position', function (): void {
    $employee = Employee::factory()->create([
        'position_id' => null,
        'employment_status' => EmploymentStatus::EndOfContract,
    ]);

    expect(profileHtml($employee))->toContain('Terminated - End of Contract');
});

it('embeds the staff photo, stored as webp on the public disk, in the pdf', function (): void {
    $relative = 'staff-photos/profile-pdf-test-'.uniqid().'.webp';
    $image = imagecreatetruecolor(40, 40);
    ob_start();
    imagewebp($image);
    Storage::disk('public')->put($relative, (string) ob_get_clean());
    $admin = User::factory()->create(['is_admin' => true]);

    try {
        $withPhoto = Employee::factory()->create();
        $withPhoto->user->update(['photo_path' => '/storage/'.$relative]);
        $withoutPhoto = Employee::factory()->create();

        $withPhotoPdf = $this->actingAs($admin)->get(route('admin.staff.pdf', $withPhoto))->getContent();
        $withoutPhotoPdf = $this->actingAs($admin)->get(route('admin.staff.pdf', $withoutPhoto))->getContent();

        expect(substr_count($withPhotoPdf, '/Subtype /Image'))
            ->toBeGreaterThan(substr_count($withoutPhotoPdf, '/Subtype /Image'));
    } finally {
        Storage::disk('public')->delete($relative);
    }
});

it('prints no company logo', function (): void {
    $employee = Employee::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $pdf = $this->actingAs($admin)->get(route('admin.staff.pdf', $employee))->getContent();

    // No photo either, so the PDF should hold no images at all.
    expect(substr_count($pdf, '/Subtype /Image'))->toBe(0);
});

it('prints no company core values', function (): void {
    CompanyProfile::current()->update(['core_values' => '<p>Ownership values</p>']);

    expect(profileHtml(Employee::factory()->create()))->not->toContain('Ownership values')
        ->and(profileHtml(Employee::factory()->create()))->not->toContain('Core Values');
});

it('prints the at-a-glance figures on page one', function (): void {
    $employee = Employee::factory()->create(['leave_balance' => 7.5]);
    KpiReview::factory()->for($employee)->released(4.6)->create();

    $html = profileHtml($employee);
    $pageTwo = strpos($html, 'Educational Background');

    expect(strpos($html, 'At a Glance'))->toBeLessThan($pageTwo)
        ->and($html)->toContain('7.50 days')
        ->and($html)->toContain('4.60 · Outstanding');
});
