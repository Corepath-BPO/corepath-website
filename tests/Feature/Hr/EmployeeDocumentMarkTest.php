<?php

use App\Enums\DocumentMark;
use App\Models\DocumentType;
use App\Models\Employee;
use App\Models\User;

test('an admin marks a required document received and it records who did', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();
    $type = DocumentType::factory()->required()->create();

    $this->actingAs($admin)
        ->put(route('admin.staff.document-marks.update', [$employee, $type]), ['kind' => 'received'])
        ->assertRedirect();

    $mark = $employee->documentMarks()->sole();
    expect($mark->kind)->toBe(DocumentMark::Received)
        ->and($mark->marked_by)->toBe($admin->id);
});

test('marking again replaces the earlier mark rather than adding one', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();
    $type = DocumentType::factory()->required()->create();

    $this->actingAs($admin)->put(route('admin.staff.document-marks.update', [$employee, $type]), ['kind' => 'received']);
    $this->actingAs($admin)->put(route('admin.staff.document-marks.update', [$employee, $type]), ['kind' => 'not_applicable']);

    expect($employee->documentMarks()->sole()->kind)->toBe(DocumentMark::NotApplicable);
});

test('undo removes the mark', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();
    $type = DocumentType::factory()->required()->create();
    $employee->documentMarks()->create(['document_type_id' => $type->id, 'kind' => DocumentMark::Received, 'marked_by' => $admin->id]);

    $this->actingAs($admin)
        ->delete(route('admin.staff.document-marks.destroy', [$employee, $type]))
        ->assertRedirect();

    expect($employee->documentMarks()->count())->toBe(0);
});

test('a mark must be received or not applicable', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();
    $type = DocumentType::factory()->required()->create();

    $this->actingAs($admin)
        ->put(route('admin.staff.document-marks.update', [$employee, $type]), ['kind' => 'uploaded'])
        ->assertSessionHasErrors('kind');
});

test('staff cannot mark their own documents', function () {
    $employee = Employee::factory()->create();
    $type = DocumentType::factory()->required()->create();

    $this->actingAs($employee->user)
        ->put(route('admin.staff.document-marks.update', [$employee, $type]), ['kind' => 'received'])
        ->assertForbidden();

    expect($employee->documentMarks()->count())->toBe(0);
});

test('staff cannot undo a mark', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();
    $type = DocumentType::factory()->required()->create();
    $employee->documentMarks()->create(['document_type_id' => $type->id, 'kind' => DocumentMark::Received, 'marked_by' => $admin->id]);

    $this->actingAs($employee->user)
        ->delete(route('admin.staff.document-marks.destroy', [$employee, $type]))
        ->assertForbidden();

    expect($employee->documentMarks()->count())->toBe(1);
});
