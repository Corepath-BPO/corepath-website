<?php

use App\Models\DocumentType;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('local');
});

it('lets the owner upload a document', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $type = DocumentType::factory()->create(['name' => 'Diploma Test']);

    $this->actingAs($employee->user)
        ->post(route('my.documents.store'), [
            'document_type_id' => $type->id,
            'title' => 'College Diploma',
            'file' => UploadedFile::fake()->create('diploma.pdf', 200, 'application/pdf'),
        ])
        ->assertRedirect();

    $document = $employee->documents()->sole();

    expect($document->documentType->is($type))->toBeTrue()
        ->and($document->title)->toBe('College Diploma')
        ->and($document->original_name)->toBe('diploma.pdf');

    Storage::disk('local')->assertExists($document->file_path);
});

it('lets an admin upload a document for any employee', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.staff.documents.store', $employee), [
            'document_type_id' => DocumentType::factory()->create()->id,
            'file' => UploadedFile::fake()->create('cert.pdf', 100, 'application/pdf'),
        ])
        ->assertRedirect();

    expect($employee->documents()->count())->toBe(1);
});

it('forbids a stranger from uploading for another employee', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $stranger = User::factory()->staff()->create();

    $this->actingAs($stranger)
        ->post(route('admin.staff.documents.store', $employee), [
            'document_type_id' => DocumentType::factory()->create()->id,
            'file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
        ])
        ->assertForbidden();

    expect($employee->documents()->count())->toBe(0);
});

it('validates the uploaded file and category', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.documents.store'), [
            'document_type_id' => 999999,
        ])
        ->assertSessionHasErrors(['document_type_id', 'file']);
});

it('rejects a file over the size limit', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.documents.store'), [
            'document_type_id' => DocumentType::factory()->create()->id,
            'file' => UploadedFile::fake()->create('big.pdf', 20000, 'application/pdf'),
        ])
        ->assertSessionHasErrors('file');
});

it('lets the owner download their document', function (): void {
    $employee = Employee::factory()->newHire()->create();
    Storage::disk('local')->put('employee-documents/sample.pdf', 'contents');
    $document = $employee->documents()->create([
        'document_type_id' => DocumentType::factory()->create()->id,
        'file_path' => 'employee-documents/sample.pdf',
        'original_name' => 'sample.pdf',
        'mime_type' => 'application/pdf',
        'size' => 8,
    ]);

    $this->actingAs($employee->user)
        ->get(route('my.documents.download', $document))
        ->assertOk()
        ->assertDownload('sample.pdf');
});

it('lets the owner delete a document and removes the file', function (): void {
    $employee = Employee::factory()->newHire()->create();
    Storage::disk('local')->put('employee-documents/sample.pdf', 'contents');
    $document = $employee->documents()->create([
        'document_type_id' => DocumentType::factory()->create()->id,
        'file_path' => 'employee-documents/sample.pdf',
        'original_name' => 'sample.pdf',
        'size' => 8,
    ]);

    $this->actingAs($employee->user)
        ->delete(route('my.documents.destroy', $document))
        ->assertRedirect();

    expect(EmployeeDocument::find($document->id))->toBeNull();
    Storage::disk('local')->assertMissing('employee-documents/sample.pdf');
});

it('blocks downloading a document that belongs to someone else', function (): void {
    $owner = Employee::factory()->newHire()->create();
    $stranger = User::factory()->staff()->create();
    $document = $owner->documents()->create([
        'document_type_id' => DocumentType::factory()->create()->id,
        'file_path' => 'employee-documents/sample.pdf',
        'original_name' => 'sample.pdf',
        'size' => 8,
    ]);

    $this->actingAs($stranger)
        ->get(route('my.documents.download', $document))
        ->assertForbidden();
});

it('stores every document against a type from the managed list', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $type = DocumentType::factory()->create();

    $this->actingAs($employee->user)
        ->post(route('my.documents.store'), [
            'document_type_id' => $type->id,
            'file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
        ])
        ->assertRedirect();

    expect($employee->documents()->sole()->document_type_id)->toBe($type->id);
});

it('lets staff hand in a required document after their file is certified', function (): void {
    $employee = Employee::factory()->certified()->create();
    $type = DocumentType::factory()->required()->create();

    $this->actingAs($employee->user)
        ->post(route('my.documents.store'), [
            'document_type_id' => $type->id,
            'file' => UploadedFile::fake()->create('nbi.pdf', 50, 'application/pdf'),
        ])
        ->assertRedirect();

    expect($employee->documents()->count())->toBe(1);
});

it('still locks a certified file against documents that are not required', function (): void {
    $employee = Employee::factory()->certified()->create();
    $type = DocumentType::factory()->create(['is_required' => false]);

    $this->actingAs($employee->user)
        ->post(route('my.documents.store'), [
            'document_type_id' => $type->id,
            'file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
        ])
        ->assertForbidden();
});

it('still stops staff deleting a document from a certified file', function (): void {
    $employee = Employee::factory()->certified()->create();
    $document = EmployeeDocument::factory()->for($employee)->create([
        'document_type_id' => DocumentType::factory()->required()->create()->id,
    ]);

    $this->actingAs($employee->user)
        ->delete(route('my.documents.destroy', $document))
        ->assertForbidden();
});

it('lets an admin re-file an uploaded document under another type', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $other = DocumentType::factory()->create(['name' => 'Other Test']);
    $resume = DocumentType::factory()->create(['name' => 'Resume Test']);
    $document = EmployeeDocument::factory()->for($employee)->create(['document_type_id' => $other->id]);

    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.staff.documents.update', [$employee, $document]), ['document_type_id' => $resume->id])
        ->assertRedirect();

    expect($document->fresh()->document_type_id)->toBe($resume->id);
});

it('stops staff re-filing a document', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $other = DocumentType::factory()->create();
    $document = EmployeeDocument::factory()->for($employee)->create(['document_type_id' => $other->id]);

    $this->actingAs(User::factory()->staff()->create())
        ->patch(route('admin.staff.documents.update', [$employee, $document]), [
            'document_type_id' => DocumentType::factory()->create()->id,
        ])
        ->assertForbidden();

    expect($document->fresh()->document_type_id)->toBe($other->id);
});

it('404s when re-filing a document that belongs to another employee', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $owner = Employee::factory()->newHire()->create();
    $other = DocumentType::factory()->create();
    $document = EmployeeDocument::factory()->for($owner)->create(['document_type_id' => $other->id]);

    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.staff.documents.update', [$employee, $document]), [
            'document_type_id' => DocumentType::factory()->create()->id,
        ])
        ->assertNotFound();

    expect($document->fresh()->document_type_id)->toBe($other->id);
});

it('rejects re-filing under an unknown type', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $other = DocumentType::factory()->create();
    $document = EmployeeDocument::factory()->for($employee)->create(['document_type_id' => $other->id]);

    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.staff.documents.update', [$employee, $document]), ['document_type_id' => 999999])
        ->assertSessionHasErrors('document_type_id');

    expect($document->fresh()->document_type_id)->toBe($other->id);
});

it('gives only admins the re-file url on a document row', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $document = EmployeeDocument::factory()->for($employee)->create();

    $this->actingAs(User::factory()->admin()->create())->get(route('admin.staff.show', $employee))
        ->assertInertia(fn ($page) => $page
            ->where('file201.documents.0.update_url', route('admin.staff.documents.update', [$employee, $document], absolute: false)));

    $this->actingAs($employee->user)->get(route('my.pds.show'))
        ->assertInertia(fn ($page) => $page
            ->where('documents.0.update_url', null));
});

/**
 * A stored document whose bytes are $contents but whose recorded type is
 * whatever the uploader's browser claimed.
 */
function documentWithBytes(Employee $employee, string $contents, string $claimedType): EmployeeDocument
{
    Storage::disk('local')->put('employee-documents/sample', $contents);

    return $employee->documents()->create([
        'document_type_id' => DocumentType::factory()->create()->id,
        'file_path' => 'employee-documents/sample',
        'original_name' => 'sample.pdf',
        'mime_type' => $claimedType,
        'size' => strlen($contents),
    ]);
}

it('shows a PDF in place to the owner and to an admin', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $document = documentWithBytes($employee, "%PDF-1.4\n%âãÏÓ\n1 0 obj\n<<>>\nendobj\n", 'application/pdf');

    $this->actingAs($employee->user)
        ->get(route('my.documents.preview', $document))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->get(route('admin.staff.documents.preview', [$employee, $document]))
        ->assertOk();
});

it('never previews a file whose bytes are not an allowed type, whatever was claimed', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $document = documentWithBytes($employee, '<html><script>alert(1)</script></html>', 'application/pdf');

    $this->actingAs($employee->user)
        ->get(route('my.documents.preview', $document))
        ->assertNotFound();
});

it('blocks previewing a document that belongs to someone else', function (): void {
    $owner = Employee::factory()->newHire()->create();
    $document = documentWithBytes($owner, "%PDF-1.4\n", 'application/pdf');

    $this->actingAs(User::factory()->staff()->create())
        ->get(route('my.documents.preview', $document))
        ->assertForbidden();
});

it('lets an admin download an employee document', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $document = documentWithBytes($employee, "%PDF-1.4\n", 'application/pdf');

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->get(route('admin.staff.documents.download', [$employee, $document]))
        ->assertOk()
        ->assertDownload('sample.pdf');
});
