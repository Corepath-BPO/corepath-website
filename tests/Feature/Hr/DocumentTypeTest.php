<?php

use App\Enums\DocumentMark;
use App\Models\DocumentType;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\EmployeeDocumentMark;
use App\Models\User;

test('admins see the document types in order with how many files each holds', function () {
    $admin = User::factory()->admin()->create();
    DocumentType::query()->delete();
    $second = DocumentType::factory()->create(['name' => 'B', 'sort_order' => 20]);
    DocumentType::factory()->create(['name' => 'A', 'sort_order' => 10]);
    EmployeeDocument::factory()->create(['document_type_id' => $second->id]);

    $this->actingAs($admin)->get(route('admin.document-types.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('admin/document-types/Index')
            ->where('types.0.name', 'A')
            ->where('types.1.documents_count', 1)
            ->where('types.1.marks_count', 0));
});

test('an admin adds a required type and renames it', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.document-types.store'), ['name' => 'Medical Certificate', 'is_required' => true, 'sort_order' => 125])
        ->assertRedirect(route('admin.document-types.index'));

    $type = DocumentType::query()->where('name', 'Medical Certificate')->sole();
    expect($type->is_required)->toBeTrue();

    $this->actingAs($admin)
        ->put(route('admin.document-types.update', $type), ['name' => 'Medical Clearance', 'is_required' => false, 'sort_order' => 125])
        ->assertRedirect();

    expect($type->fresh()->name)->toBe('Medical Clearance')
        ->and($type->fresh()->is_required)->toBeFalse();
});

test('two types cannot share a name', function () {
    $admin = User::factory()->admin()->create();
    DocumentType::factory()->create(['name' => 'Resume Copy']);

    $this->actingAs($admin)
        ->post(route('admin.document-types.store'), ['name' => 'Resume Copy', 'is_required' => false, 'sort_order' => 1])
        ->assertSessionHasErrors('name');
});

test('a type that holds uploads cannot be deleted', function () {
    $admin = User::factory()->admin()->create();
    $type = DocumentType::factory()->create();
    EmployeeDocument::factory()->create(['document_type_id' => $type->id]);

    $this->actingAs($admin)
        ->delete(route('admin.document-types.destroy', $type))
        ->assertSessionHasErrors('type');

    expect($type->fresh())->not->toBeNull();
});

test('an unused type can be deleted', function () {
    $admin = User::factory()->admin()->create();
    $type = DocumentType::factory()->create();

    $this->actingAs($admin)->delete(route('admin.document-types.destroy', $type))->assertRedirect();

    expect($type->fresh())->toBeNull();
});

test('a type that only has HR marks can be deleted and its marks go with it', function () {
    $admin = User::factory()->admin()->create();
    DocumentType::query()->delete();
    $type = DocumentType::factory()->required()->create();
    $employee = Employee::factory()->create();
    $employee->documentMarks()->create(['document_type_id' => $type->id, 'kind' => DocumentMark::Received, 'marked_by' => $admin->id]);

    $this->actingAs($admin)->get(route('admin.document-types.index'))
        ->assertInertia(fn ($page) => $page->where('types.0.marks_count', 1));

    $this->actingAs($admin)->delete(route('admin.document-types.destroy', $type))->assertRedirect();

    expect($type->fresh())->toBeNull()
        ->and(EmployeeDocumentMark::query()->count())->toBe(0);
});

test('staff cannot manage document types', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->get(route('admin.document-types.index'))
        ->assertForbidden();
});
