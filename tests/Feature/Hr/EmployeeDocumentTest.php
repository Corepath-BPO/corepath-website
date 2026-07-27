<?php

use App\Enums\DocumentCategory;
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

    $this->actingAs($employee->user)
        ->post(route('my.documents.store'), [
            'category' => DocumentCategory::Diploma->value,
            'title' => 'College Diploma',
            'file' => UploadedFile::fake()->create('diploma.pdf', 200, 'application/pdf'),
        ])
        ->assertRedirect();

    $document = $employee->documents()->sole();

    expect($document->category)->toBe(DocumentCategory::Diploma)
        ->and($document->title)->toBe('College Diploma')
        ->and($document->original_name)->toBe('diploma.pdf');

    Storage::disk('local')->assertExists($document->file_path);
});

it('lets an admin upload a document for any employee', function (): void {
    $employee = Employee::factory()->newHire()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.staff.documents.store', $employee), [
            'category' => DocumentCategory::Certificate->value,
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
            'category' => DocumentCategory::Other->value,
            'file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
        ])
        ->assertForbidden();

    expect($employee->documents()->count())->toBe(0);
});

it('validates the uploaded file and category', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.documents.store'), [
            'category' => 'nope',
        ])
        ->assertSessionHasErrors(['category', 'file']);
});

it('rejects a file over the size limit', function (): void {
    $employee = Employee::factory()->newHire()->create();

    $this->actingAs($employee->user)
        ->post(route('my.documents.store'), [
            'category' => DocumentCategory::Other->value,
            'file' => UploadedFile::fake()->create('big.pdf', 20000, 'application/pdf'),
        ])
        ->assertSessionHasErrors('file');
});

it('lets the owner download their document', function (): void {
    $employee = Employee::factory()->newHire()->create();
    Storage::disk('local')->put('employee-documents/sample.pdf', 'contents');
    $document = $employee->documents()->create([
        'category' => DocumentCategory::Diploma,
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
        'category' => DocumentCategory::Diploma,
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
        'category' => DocumentCategory::Other,
        'file_path' => 'employee-documents/sample.pdf',
        'original_name' => 'sample.pdf',
        'size' => 8,
    ]);

    $this->actingAs($stranger)
        ->get(route('my.documents.download', $document))
        ->assertForbidden();
});
