<?php

use App\Enums\DocumentMark;
use App\Enums\DocumentStatus;
use App\Models\DocumentType;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\User;
use App\Support\DocumentChecklist;
use Illuminate\Database\UniqueConstraintViolationException;

beforeEach(function (): void {
    // The migration seeds HR's real list; these tests build their own.
    DocumentType::query()->delete();
});

function markDocument(Employee $employee, DocumentType $type, DocumentMark $kind): void
{
    $employee->documentMarks()->create([
        'document_type_id' => $type->id,
        'kind' => $kind,
        'marked_by' => User::factory()->admin()->create()->id,
    ]);
}

test('each required document is uploaded, received, not applicable or missing', function () {
    $employee = Employee::factory()->create();
    [$uploaded, $received, $exempt, $missing] = DocumentType::factory()->required()->count(4)->create();

    EmployeeDocument::factory()->for($employee)->create(['document_type_id' => $uploaded->id]);
    markDocument($employee, $received, DocumentMark::Received);
    markDocument($employee, $exempt, DocumentMark::NotApplicable);

    $row = DocumentChecklist::forEmployee($employee);

    expect($row['items'][$uploaded->id]['status'])->toBe(DocumentStatus::Uploaded)
        ->and($row['items'][$received->id]['status'])->toBe(DocumentStatus::Received)
        ->and($row['items'][$exempt->id]['status'])->toBe(DocumentStatus::NotApplicable)
        ->and($row['items'][$missing->id]['status'])->toBe(DocumentStatus::Missing)
        ->and($row['submitted'])->toBe(2)
        ->and($row['applicable'])->toBe(3);
});

test('an upload counts even when HR had marked the document', function (DocumentMark $kind) {
    $employee = Employee::factory()->create();
    $type = DocumentType::factory()->required()->create();
    markDocument($employee, $type, $kind);
    EmployeeDocument::factory()->for($employee)->create(['document_type_id' => $type->id]);

    $row = DocumentChecklist::forEmployee($employee);

    expect($row['items'][$type->id]['status'])->toBe(DocumentStatus::Uploaded)
        ->and($row['submitted'])->toBe(1)
        ->and($row['applicable'])->toBe(1);
})->with([DocumentMark::Received, DocumentMark::NotApplicable]);

test('a document that is not required never shows as missing', function () {
    $employee = Employee::factory()->create();
    $optional = DocumentType::factory()->create(['is_required' => false]);

    $row = DocumentChecklist::forEmployee($employee);

    expect($row['items'])->not->toHaveKey($optional->id)
        ->and($row['applicable'])->toBe(0);
});

test('switching a type off and on again keeps the marks HR made', function () {
    $employee = Employee::factory()->create();
    $type = DocumentType::factory()->required()->create();
    markDocument($employee, $type, DocumentMark::NotApplicable);

    $type->update(['is_required' => false]);
    expect(DocumentChecklist::forEmployee($employee)['items'])->toBeEmpty();

    $type->update(['is_required' => true]);
    expect(DocumentChecklist::forEmployee($employee)['items'][$type->id]['status'])
        ->toBe(DocumentStatus::NotApplicable);
});

test('a document is either received or not applicable for someone, never both', function () {
    $employee = Employee::factory()->create();
    $type = DocumentType::factory()->required()->create();
    markDocument($employee, $type, DocumentMark::Received);

    expect(fn () => markDocument($employee, $type, DocumentMark::NotApplicable))
        ->toThrow(UniqueConstraintViolationException::class);
});

test('the whole company resolves in a fixed number of queries', function () {
    $types = DocumentType::factory()->required()->count(3)->create();
    $employees = Employee::factory()->count(5)->create();
    $employees->each(fn (Employee $e) => EmployeeDocument::factory()->for($e)->create(['document_type_id' => $types[0]->id]));

    markDocument($employees[0], $types[1], DocumentMark::Received);

    DB::enableQueryLog();
    $rows = DocumentChecklist::forEmployees($types, $employees->modelKeys());
    $queries = count(DB::getQueryLog());

    // Uploads, marks, and the names of who marked them -- however many employees.
    expect($rows)->toHaveCount(5)->and($queries)->toBe(3);
});
