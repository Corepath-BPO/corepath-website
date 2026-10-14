<?php

use App\Enums\DocumentMark;
use App\Enums\EmploymentStatus;
use App\Models\DocumentType;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\User;

beforeEach(fn () => DocumentType::query()->delete());

test('the grid lists current staff by legal name against each required document', function () {
    $admin = User::factory()->admin()->create();
    $nbi = DocumentType::factory()->required()->create(['name' => 'NBI', 'sort_order' => 1]);
    DocumentType::factory()->create(['name' => 'Photo', 'is_required' => false]);

    $zamora = Employee::factory()->create();
    $zamora->pds()->create(['surname' => 'Zamora', 'first_name' => 'Ana']);
    $abad = Employee::factory()->create();
    $abad->pds()->create(['surname' => 'Abad', 'first_name' => 'Ben']);
    EmployeeDocument::factory()->for($abad)->create(['document_type_id' => $nbi->id, 'original_name' => 'nbi.pdf']);
    Employee::factory()->create(['employment_status' => EmploymentStatus::Resigned, 'separated_on' => now()->subDay()]);

    $this->actingAs($admin)->get(route('admin.documents.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('admin/documents/Index')
            ->has('types', 1)
            ->where('types.0.name', 'NBI')
            ->has('rows', 2)
            ->where('rows.0.display_name', 'ABAD, BEN')
            ->where("rows.0.cells.{$nbi->id}.status", 'uploaded')
            ->where("rows.0.cells.{$nbi->id}.files.0.name", 'nbi.pdf')
            ->where("rows.1.cells.{$nbi->id}.status", 'missing')
            ->where('rows.1.submitted', 0)
            ->where('rows.1.applicable', 1));
});

test('the grid narrows to people who still owe something', function () {
    $admin = User::factory()->admin()->create();
    $type = DocumentType::factory()->required()->create();
    $done = Employee::factory()->create();
    EmployeeDocument::factory()->for($done)->create(['document_type_id' => $type->id]);
    $owing = Employee::factory()->create();

    $this->actingAs($admin)->get(route('admin.documents.index', ['missing' => 1]))
        ->assertInertia(fn ($page) => $page
            ->where('onlyMissing', true)
            ->has('rows', 1)
            ->where('rows.0.id', $owing->id));
});

test('staff cannot open the documents grid', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->get(route('admin.documents.index'))
        ->assertForbidden();
});

test('hr without the HR module cannot reach the documents pages', function () {
    $recruiter = User::factory()->withModules(['recruitment'])->create();

    $this->actingAs($recruiter)->get(route('admin.documents.index'))->assertForbidden();
    $this->actingAs($recruiter)->get(route('admin.document-types.index'))->assertForbidden();
});

test('an uploaded document does not carry the mark attribution', function () {
    $admin = User::factory()->admin()->create(['name' => 'HR Officer']);
    $type = DocumentType::factory()->required()->create();
    $employee = Employee::factory()->create();
    EmployeeDocument::factory()->for($employee)->create(['document_type_id' => $type->id]);
    $employee->documentMarks()->create(['document_type_id' => $type->id, 'kind' => DocumentMark::Received, 'marked_by' => $admin->id]);

    $this->actingAs($admin)->get(route('admin.documents.index'))
        ->assertInertia(fn ($page) => $page
            ->where("rows.0.cells.{$type->id}.status", 'uploaded')
            ->where("rows.0.cells.{$type->id}.marked_by", null)
            ->where("rows.0.cells.{$type->id}.marked_at", null));

    $this->actingAs($admin)->get(route('admin.staff.show', $employee))
        ->assertInertia(fn ($page) => $page
            ->where('file201.checklist.0.status', 'uploaded')
            ->where('file201.checklist.0.marked_by', null));
});
