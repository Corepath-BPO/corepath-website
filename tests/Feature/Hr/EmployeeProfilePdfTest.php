<?php

use App\Enums\EmploymentStatus;
use App\Models\Award;
use App\Models\Employee;
use App\Models\User;
use App\Support\EmployeeProfile;
use Illuminate\Support\Facades\Storage;

it('streams the profile pdf for the owner', function (): void {
    $employee = Employee::factory()->create();

    $response = $this->actingAs($employee->user)->get(route('my.profile.pdf'));

    $response->assertOk();
    expect($response->getContent())->toStartWith('%PDF')
        ->and($response->headers->get('content-disposition'))->toContain('Employee-Profile-');
});

it('lets an admin download any profile pdf', function (): void {
    $employee = Employee::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $response = $this->actingAs($admin)->get(route('admin.staff.pdf', $employee));

    $response->assertOk();
    expect($response->getContent())->toStartWith('%PDF')
        ->and($response->headers->get('content-disposition'))->toContain('Employee-Profile-');
});

it('forbids a stranger from the admin profile pdf', function (): void {
    $employee = Employee::factory()->create();

    $this->actingAs(User::factory()->staff()->create())
        ->get(route('admin.staff.pdf', $employee))
        ->assertForbidden();
});

it('renders a fully filled profile without failing', function (): void {
    $employee = Employee::factory()->create([
        'about_me' => 'About & more <b>text</b>',
        'personal_quote' => 'Quote',
        'interests' => ['Travel', 'Music'],
    ]);
    $employee->skills()->create(['value' => 'Excel', 'level' => 3]);
    Award::factory()->for($employee)->create(['is_published' => true]);

    $response = $this->actingAs($employee->user)->get(route('my.profile.pdf'));

    $response->assertOk();
    expect($response->getContent())->toStartWith('%PDF');
});

it('leaves unpublished awards out of the employee profile view', function (): void {
    $employee = Employee::factory()->create();
    Award::factory()->for($employee)->create(['is_published' => false, 'citation' => 'SECRET-CITATION']);

    $html = view('reports.profile', [
        'profile' => EmployeeProfile::for($employee, false),
        'logo' => null,
        'photo' => null,
    ])->render();

    expect($html)->not->toContain('SECRET-CITATION');
});

it('escapes self-description text in the profile view', function (): void {
    $employee = Employee::factory()->create(['about_me' => '<script>alert(1)</script>']);

    $html = view('reports.profile', [
        'profile' => EmployeeProfile::for($employee, false),
        'logo' => null,
        'photo' => null,
    ])->render();

    expect($html)->not->toContain('<script>alert(1)</script>');
});

it('prints the employment status on page one even without a position', function (): void {
    $employee = Employee::factory()->create([
        'position_id' => null,
        'employment_status' => EmploymentStatus::EndOfContract,
    ]);

    $html = view('reports.profile', [
        'profile' => EmployeeProfile::for($employee, true),
        'logo' => null,
        'photo' => null,
    ])->render();

    expect($html)->toContain('Terminated - End of Contract');
});

it('embeds the staff photo, stored as webp on the public disk, in the pdf', function (): void {
    $relative = 'staff-photos/profile-pdf-test-'.uniqid().'.webp';
    $image = imagecreatetruecolor(40, 40);
    ob_start();
    imagewebp($image);
    Storage::disk('public')->put($relative, (string) ob_get_clean());

    try {
        $withPhotoEmployee = Employee::factory()->create();
        $withPhotoEmployee->user->update(['photo_path' => '/storage/'.$relative]);
        $withoutPhotoEmployee = Employee::factory()->create();

        $withPhoto = $this->actingAs($withPhotoEmployee->user)->get(route('my.profile.pdf'))->getContent();
        $withoutPhoto = $this->actingAs($withoutPhotoEmployee->user)->get(route('my.profile.pdf'))->getContent();

        // The logo is the one image both share; the photo adds a second.
        expect(substr_count($withPhoto, '/Subtype /Image'))
            ->toBeGreaterThan(substr_count($withoutPhoto, '/Subtype /Image'));
    } finally {
        Storage::disk('public')->delete($relative);
    }
});
