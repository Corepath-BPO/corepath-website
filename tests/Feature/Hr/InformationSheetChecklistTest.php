<?php

use App\Enums\DocumentMark;
use App\Models\DocumentType;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\User;

beforeEach(fn () => DocumentType::query()->delete());

test('staff see what they still have to submit on their information sheet', function () {
    $employee = Employee::factory()->create();
    $missing = DocumentType::factory()->required()->create(['name' => 'NBI', 'sort_order' => 1]);
    $handedIn = DocumentType::factory()->required()->create(['name' => 'Resume', 'sort_order' => 2]);
    EmployeeDocument::factory()->for($employee)->create(['document_type_id' => $handedIn->id]);

    $this->actingAs($employee->user)->get(route('my.pds.show'))
        ->assertInertia(fn ($page) => $page
            ->has('checklist', 2)
            ->where('checklist.0.name', 'NBI')
            ->where('checklist.0.status', 'missing')
            ->where('checklist.0.mark_url', null)
            ->where('checklist.1.status', 'uploaded'));
});

test('admins get the mark endpoint and who marked each document', function () {
    $admin = User::factory()->admin()->create(['name' => 'HR Officer']);
    $employee = Employee::factory()->create();
    $type = DocumentType::factory()->required()->create();
    $employee->documentMarks()->create(['document_type_id' => $type->id, 'kind' => DocumentMark::Received, 'marked_by' => $admin->id]);

    $this->actingAs($admin)->get(route('admin.staff.show', $employee))
        ->assertInertia(fn ($page) => $page
            ->where('file201.checklist.0.status', 'received')
            ->where('file201.checklist.0.marked_by', 'HR Officer')
            ->where('file201.checklist.0.mark_url', route('admin.staff.document-marks.update', [$employee, $type], absolute: false)));
});
