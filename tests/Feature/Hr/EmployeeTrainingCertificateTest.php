<?php

use App\Models\Employee;
use App\Models\EmployeeTraining;
use App\Models\EmployeeTrainingCertificate;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('local');
});

/**
 * A certificate with real bytes on disk, so preview can judge the file itself.
 */
function certificateWithBytes(EmployeeTraining $training, string $contents, string $claimedType = 'application/pdf'): EmployeeTrainingCertificate
{
    Storage::disk('local')->put('training-certificates/sample', $contents);

    return $training->certificates()->create([
        'employee_id' => $training->employee_id,
        'file_path' => 'training-certificates/sample',
        'original_name' => 'certificate.pdf',
        'mime_type' => $claimedType,
        'size' => strlen($contents),
    ]);
}

it('lets the owner attach several certificates to a training', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $training = EmployeeTraining::factory()->for($employee)->create();

    $this->actingAs($employee->user)
        ->post(route('my.trainings.certificates.store', $training), [
            'files' => [
                UploadedFile::fake()->create('completion.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->image('module-2.jpg'),
            ],
        ])
        ->assertRedirect();

    $certificates = $training->certificates()->get();

    expect($certificates)->toHaveCount(2)
        ->and($certificates->pluck('employee_id')->unique()->all())->toBe([$employee->id]);
    Storage::disk('local')->assertExists($certificates->pluck('file_path')->all());
});

it('lets an admin attach a certificate for any employee', function (): void {
    $training = EmployeeTraining::factory()->create();

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->post(route('admin.staff.trainings.certificates.store', [$training->employee, $training]), [
            'files' => [UploadedFile::fake()->create('completion.pdf', 100, 'application/pdf')],
        ])
        ->assertRedirect();

    expect($training->certificates()->count())->toBe(1);
});

it('refuses a certificate that is not a PDF or image', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $training = EmployeeTraining::factory()->for($employee)->create();

    $this->actingAs($employee->user)
        ->post(route('my.trainings.certificates.store', $training), [
            'files' => [UploadedFile::fake()->create('notes.docx', 10, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')],
        ])
        ->assertSessionHasErrors('files.0');

    expect($training->certificates()->count())->toBe(0);
});

it('404s when attaching to a training that belongs to someone else', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $otherTraining = EmployeeTraining::factory()->create();

    $this->actingAs($employee->user)
        ->post(route('my.trainings.certificates.store', $otherTraining), [
            'files' => [UploadedFile::fake()->create('completion.pdf', 10, 'application/pdf')],
        ])
        ->assertNotFound();

    expect($otherTraining->certificates()->count())->toBe(0);
});

it('locks a certified file against new certificates', function (): void {
    $employee = Employee::factory()->certified()->create();
    $training = EmployeeTraining::factory()->for($employee)->create();

    $this->actingAs($employee->user)
        ->post(route('my.trainings.certificates.store', $training), [
            'files' => [UploadedFile::fake()->create('completion.pdf', 10, 'application/pdf')],
        ])
        ->assertForbidden();
});

it('shows a certificate in place to the owner and to an admin', function (): void {
    $employee = Employee::factory()->certified()->create();
    $training = EmployeeTraining::factory()->for($employee)->create();
    $certificate = certificateWithBytes($training, "%PDF-1.4\n%âãÏÓ\n1 0 obj\n<<>>\nendobj\n");

    $this->actingAs($employee->user)
        ->get(route('my.trainings.certificates.preview', [$training, $certificate]))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->get(route('admin.staff.trainings.certificates.preview', [$employee, $training, $certificate]))
        ->assertOk();
});

it('never previews a file whose bytes are not an allowed type', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $training = EmployeeTraining::factory()->for($employee)->create();
    $certificate = certificateWithBytes($training, '<html><script>alert(1)</script></html>');

    $this->actingAs($employee->user)
        ->get(route('my.trainings.certificates.preview', [$training, $certificate]))
        ->assertNotFound();
});

it('lets the owner download a certificate', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $training = EmployeeTraining::factory()->for($employee)->create();
    $certificate = certificateWithBytes($training, "%PDF-1.4\n");

    $this->actingAs($employee->user)
        ->get(route('my.trainings.certificates.download', [$training, $certificate]))
        ->assertOk()
        ->assertDownload('certificate.pdf');
});

it('blocks reading a certificate that belongs to someone else', function (): void {
    $training = EmployeeTraining::factory()->create();
    $certificate = certificateWithBytes($training, "%PDF-1.4\n");
    $stranger = User::factory()->staff()->create();

    $this->actingAs($stranger)
        ->get(route('my.trainings.certificates.download', [$training, $certificate]))
        ->assertForbidden();

    $this->actingAs($stranger)
        ->get(route('my.trainings.certificates.preview', [$training, $certificate]))
        ->assertForbidden();
});

it('404s a certificate requested under the wrong training', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $training = EmployeeTraining::factory()->for($employee)->create();
    $otherTraining = EmployeeTraining::factory()->for($employee)->create();
    $certificate = certificateWithBytes($otherTraining, "%PDF-1.4\n");

    $this->actingAs($employee->user)
        ->get(route('my.trainings.certificates.download', [$training, $certificate]))
        ->assertNotFound();
});

it('removes the file when a certificate is deleted', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $training = EmployeeTraining::factory()->for($employee)->create();
    $certificate = certificateWithBytes($training, "%PDF-1.4\n");

    $this->actingAs($employee->user)
        ->delete(route('my.trainings.certificates.destroy', [$training, $certificate]))
        ->assertRedirect();

    expect(EmployeeTrainingCertificate::query()->find($certificate->id))->toBeNull();
    Storage::disk('local')->assertMissing('training-certificates/sample');
});

it('removes the certificate files when their training is deleted', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $training = EmployeeTraining::factory()->for($employee)->create();
    certificateWithBytes($training, "%PDF-1.4\n");

    $this->actingAs($employee->user)
        ->delete(route('my.trainings.destroy', $training))
        ->assertRedirect();

    expect(EmployeeTrainingCertificate::query()->count())->toBe(0);
    Storage::disk('local')->assertMissing('training-certificates/sample');
});

it('lists each training with its certificates on the 201 file', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $training = EmployeeTraining::factory()->for($employee)->create();
    $certificate = certificateWithBytes($training, "%PDF-1.4\n");

    $this->actingAs($employee->user)
        ->get(route('my.pds.show'))
        ->assertInertia(fn ($page) => $page
            ->where('trainings.0.id', $training->id)
            ->where('trainings.0.certificates_url', route('my.trainings.certificates.store', $training, absolute: false))
            ->where('trainings.0.certificates.0.id', $certificate->id)
            ->where('trainings.0.certificates.0.preview_kind', 'pdf')
            ->where('trainings.0.certificates.0.preview_url', route('my.trainings.certificates.preview', [$training, $certificate], absolute: false)));
});
