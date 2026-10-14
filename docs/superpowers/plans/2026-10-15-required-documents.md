# Required Documents Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace HR's document-checklist spreadsheet with a Documents grid driven by 201-file uploads and HR marks (Received / N/A), shown on the grid, the Employees list, the Information Sheet and its PDF.

**Architecture:** A `document_types` table (HR-managed, with a Required flag) replaces the `DocumentCategory` enum on `employee_documents`. An `employee_document_marks` table holds HR's Received / N/A per employee and type. One support class, `App\Support\DocumentChecklist`, resolves each employee's status per required type in three queries; every screen and the PDF read it.

**Tech Stack:** Laravel 13 / PHP 8.5, Inertia v3 + Vue 3 + shadcn-vue, Wayfinder, Pest on the `corepath_testing` MySQL schema, DomPDF.

**Spec:** `docs/superpowers/specs/2026-10-15-required-documents-design.md`

## Global Constraints

- Never run migrations or commands against the live database. Tests use the `corepath_testing` MySQL schema. The production migration is run only when the user says so.
- HR lists print names with `Employee::displayName()` and sort A→Z by it (`.ai/rules/models.md`).
- Any new admin route group must be added to `Module::Hr->routeGroups()` — an unmapped admin route group fails open.
- Status precedence, exactly: **Uploaded > Received > N/A > Missing**. "Submitted" in counts = Uploaded or Received. N/A leaves the denominator.
- Marking (Received / N/A) and undo are admin-only. Staff never set or clear marks.
- Separated employees (`employment_status != active`) are not on the Documents grid; use `Employee::currentlyEmployed()`.
- PHP: curly braces always, explicit return types, PHPDoc array shapes, run `vendor/bin/pint --dirty --format agent` before each commit.
- Vue: shadcn-vue primitives from `@/components/ui/*`; route URLs from Wayfinder (`@/actions/...` / `@/routes/...`), never hard-coded.
- Commits go straight to `main`; do not push.

## Review Focus

1. **A staff member whose Information Sheet is already declared (locked) has a missing required document.** Today `EmployeePolicy::update` blocks all their uploads, so "Still to submit" would be a list they cannot act on. Expected: they can upload a document of a *required* type even when the file is locked; they still cannot upload non-required types or delete anything. Pinned in Task 4.
2. **A document type is switched from Required to not required after people have marks on it.** Expected: it disappears from the grid, counts and staff list; its marks are kept (switching it back restores them). Pinned in Task 2.
3. **HR deletes a document type that still has uploads.** Expected: refused with a message, nothing deleted (FK is `restrictOnDelete`). A type with only marks deletes and takes the marks with it. Pinned in Task 5.
4. **An upload arrives for a document HR already marked N/A or Received.** Expected: status becomes Uploaded; the mark stays in the table but no longer decides the status. Pinned in Task 2.
5. **An existing upload has a `category` the backfill map doesn't know** (hand-edited row). Expected: it lands on "Other" instead of failing the NOT NULL change. Covered by the manual migration check in Task 1.

---

### Task 1: Document types table replaces the `DocumentCategory` enum

**Files:**
- Create: `database/migrations/2026_10_15_000001_create_document_types_table.php`
- Create: `database/migrations/2026_10_15_000002_link_employee_documents_to_document_types.php`
- Create: `app/Models/DocumentType.php`
- Create: `database/factories/DocumentTypeFactory.php`
- Modify: `app/Models/EmployeeDocument.php`
- Modify: `database/factories/EmployeeDocumentFactory.php`
- Modify: `app/Http/Requests/StoreEmployeeDocumentRequest.php`
- Modify: `app/Http/Controllers/Employee/EmployeeDocumentController.php` (`store`)
- Modify: `app/Support/EmployeeFilePayload.php` (`documents()`, `options`, `enumOptions` union)
- Modify: `resources/js/components/employee-201/DocumentsSection.vue`
- Modify: `resources/js/components/employee-201/Employee201Form.vue` (types + prop rename)
- Delete: `app/Enums/DocumentCategory.php`
- Modify: `tests/Unit/Enums/PdsEnumsTest.php` (drop the DocumentCategory line)
- Test: `tests/Feature/Hr/EmployeeDocumentTest.php`

**Interfaces:**
- Produces: `App\Models\DocumentType` with `name`, `is_required`, `sort_order`; scopes `ordered()`, `required()`; relations `documents(): HasMany<EmployeeDocument>`.
- Produces: `EmployeeDocument::documentType(): BelongsTo<DocumentType>`; column `document_type_id`.
- Produces: upload field name `document_type_id` (was `category`).
- Produces: payload `options.documentTypes: list<{value: string, label: string}>` (value = id as string); document rows carry `document_type_id: int`, `type_name: string` (replacing `category`, `category_label`).

- [ ] **Step 1: Update the existing document tests to the new field, and add the type-validation test**

In `tests/Feature/Hr/EmployeeDocumentTest.php`: replace `use App\Enums\DocumentCategory;` with `use App\Models\DocumentType;`. Every `'category' => DocumentCategory::X->value` in a POST becomes `'document_type_id' => DocumentType::factory()->create()->id`, and every `'category' => DocumentCategory::X` in a direct `create([...])` becomes `'document_type_id' => DocumentType::factory()->create()->id`. Change the first test's expectation to:

```php
    $type = DocumentType::factory()->create(['name' => 'Diploma Test']);
    // ...post with 'document_type_id' => $type->id ...
    expect($document->documentType->is($type))->toBeTrue()
        ->and($document->title)->toBe('College Diploma')
        ->and($document->original_name)->toBe('diploma.pdf');
```

Change `'validates the uploaded file and category'` to post `'document_type_id' => 999999` and assert `->assertSessionHasErrors(['document_type_id', 'file'])`.

Add:

```php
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
```

In `tests/Unit/Enums/PdsEnumsTest.php` delete the `use App\Enums\DocumentCategory;` line and the `->and(DocumentCategory::Diploma->label())->toBe('Diploma')` line.

- [ ] **Step 2: Run to see it fail**

Run: `php artisan test --compact tests/Feature/Hr/EmployeeDocumentTest.php`
Expected: FAIL — `Class "App\Models\DocumentType" not found`.

- [ ] **Step 3: Create the model, factory and the two migrations**

```bash
php artisan make:model DocumentType --factory --no-interaction
php artisan make:migration create_document_types_table --no-interaction
php artisan make:migration link_employee_documents_to_document_types --no-interaction
```

Rename the two migration files to the names in **Files** so they run in that order.

`create_document_types_table`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * HR's checklist sheet, then the five upload categories the enum had, so
     * every existing upload keeps its label. Seeded here rather than in a
     * seeder because production needs the rows and only migrations run there.
     *
     * @var list<array{0: string, 1: bool}>
     */
    private const TYPES = [
        ['Job Application', true],
        ['TOR', true],
        ['Resume', true],
        ['Employment Agreement', true],
        ['NDA', true],
        ['NSA', true],
        ['Drug Test', true],
        ['Professional License', true],
        ['National Police Clearance', true],
        ['PSA Birth Certificate', true],
        ['Marriage Contract', true],
        ['Diploma', false],
        ['Certificate', false],
        ['Photo', false],
        ['Eligibility', false],
        ['Other', false],
    ];

    public function up(): void
    {
        Schema::create('document_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();

        DB::table('document_types')->insert(array_map(
            fn (array $type, int $index): array => [
                'name' => $type[0],
                'is_required' => $type[1],
                'sort_order' => ($index + 1) * 10,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            self::TYPES,
            array_keys(self::TYPES),
        ));
    }

    public function down(): void
    {
        Schema::dropIfExists('document_types');
    }
};
```

`link_employee_documents_to_document_types`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The retired DocumentCategory enum's values and the seeded type each one
     * becomes.
     *
     * @var array<string, string>
     */
    private const CATEGORIES = [
        'diploma' => 'Diploma',
        'certificate' => 'Certificate',
        'photo' => 'Photo',
        'eligibility' => 'Eligibility',
        'other' => 'Other',
    ];

    public function up(): void
    {
        Schema::table('employee_documents', function (Blueprint $table) {
            $table->foreignId('document_type_id')->nullable()->after('employee_id')
                ->constrained()->restrictOnDelete();
        });

        foreach (self::CATEGORIES as $category => $name) {
            DB::table('employee_documents')
                ->where('category', $category)
                ->update(['document_type_id' => $this->typeId($name)]);
        }

        // A value the enum never had (a hand-edited row) lands on Other rather
        // than failing the NOT NULL below and stopping the deploy.
        DB::table('employee_documents')
            ->whereNull('document_type_id')
            ->update(['document_type_id' => $this->typeId('Other')]);

        Schema::table('employee_documents', function (Blueprint $table) {
            $table->foreignId('document_type_id')->nullable(false)->change();
            $table->dropColumn('category');
        });
    }

    public function down(): void
    {
        Schema::table('employee_documents', function (Blueprint $table) {
            $table->string('category')->default('other')->after('employee_id');
        });

        foreach (self::CATEGORIES as $category => $name) {
            DB::table('employee_documents')
                ->where('document_type_id', $this->typeId($name))
                ->update(['category' => $category]);
        }

        Schema::table('employee_documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('document_type_id');
        });
    }

    private function typeId(string $name): int
    {
        return (int) DB::table('document_types')->where('name', $name)->value('id');
    }
};
```

`app/Models/DocumentType.php`:

```php
<?php

namespace App\Models;

use Database\Factories\DocumentTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A kind of document a 201 file can hold. HR keeps the list; the required ones
 * are the columns of the Documents checklist.
 */
#[Fillable(['name', 'is_required', 'sort_order'])]
class DocumentType extends Model
{
    /** @use HasFactory<DocumentTypeFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<EmployeeDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class);
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopeRequired(Builder $query): void
    {
        $query->where('is_required', true);
    }
}
```

`database/factories/DocumentTypeFactory.php`:

```php
<?php

namespace Database\Factories;

use App\Models\DocumentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentType>
 */
class DocumentTypeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'is_required' => false,
            'sort_order' => fake()->numberBetween(1, 1000),
        ];
    }

    public function required(): static
    {
        return $this->state(fn (): array => ['is_required' => true]);
    }
}
```

- [ ] **Step 4: Point `EmployeeDocument`, its factory, the request, the controller and the payload at the table**

`app/Models/EmployeeDocument.php`: fillable becomes `['employee_id', 'document_type_id', 'title', 'file_path', 'original_name', 'mime_type', 'size']`; remove `use App\Enums\DocumentCategory;` and the `'category'` cast; add

```php
    /**
     * @return BelongsTo<DocumentType, $this>
     */
    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }
```

`database/factories/EmployeeDocumentFactory.php`: replace the `DocumentCategory` import with `use App\Models\DocumentType;` and `'category' => ...` with `'document_type_id' => DocumentType::factory(),`.

`StoreEmployeeDocumentRequest::rules()`:

```php
        return [
            'document_type_id' => ['required', 'integer', 'exists:document_types,id'],
            'title' => ['nullable', 'string', 'max:255'],
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx'],
        ];
```

(remove the `DocumentCategory` and `Enum` imports).

`EmployeeDocumentController::store`: `'category' => $request->validated('category'),` → `'document_type_id' => $request->validated('document_type_id'),`.

`EmployeeFilePayload`:
- `loadMissing([... 'documents' ...])` → `'documents.documentType'`.
- In `documents()` replace the two category keys with
  ```php
                    'document_type_id' => $document->document_type_id,
                    'type_name' => $document->documentType->name,
  ```
- In `options` replace the `documentCategories` line with
  ```php
                'documentTypes' => DocumentType::query()->ordered()->get()
                    ->map(fn (DocumentType $type): array => ['value' => (string) $type->id, 'label' => $type->name])
                    ->all(),
  ```
- Remove `DocumentCategory` from the import list and from both `enumOptions` union types; add `use App\Models\DocumentType;`.

Delete `app/Enums/DocumentCategory.php`.

- [ ] **Step 5: Frontend — rename the field**

`Employee201Form.vue`: in `DocumentRow` replace `category: string; category_label: string;` with `document_type_id: number; type_name: string;`; in `options` replace `documentCategories: Option[];` with `documentTypes: Option[];`; change `:categories="options.documentCategories"` to `:types="options.documentTypes"`.

`DocumentsSection.vue`: same `DocumentRow` change; prop `categories: Option[]` → `types: Option[]`; form field `category` → `document_type_id` initialised to `props.types.find((t) => t.label === 'Other')?.value ?? props.types[0]?.value ?? ''`; the Select binds `form.document_type_id`, iterates `types`, label text "Type", error `form.errors.document_type_id`; list line `{{ document.category_label }}` → `{{ document.type_name }}`.

- [ ] **Step 6: Run the tests**

Run: `php artisan test --compact tests/Feature/Hr/EmployeeDocumentTest.php tests/Unit/Enums/PdsEnumsTest.php tests/Feature/Hr/StaffTest.php`
Expected: PASS.

Then `grep -rn "DocumentCategory\|documentCategories" app resources tests database` — expected: no output.

- [ ] **Step 7: Check the backfill by hand on the testing schema (never the live one)**

There is no `.env.testing`: the test database comes from `phpunit.xml` (`DB_DATABASE=corepath_testing`). `--env=testing` would fall back to `.env` — the **live** database — so never use it. Every command below sets the database explicitly. First confirm:

```bash
DB_DATABASE=corepath_testing php artisan config:show database.connections.mysql.database
```

Expected: `corepath_testing`. If it prints anything else, stop and ask the user.

```bash
DB_DATABASE=corepath_testing php artisan migrate:fresh --no-interaction
DB_DATABASE=corepath_testing php artisan migrate:rollback --step=1 --no-interaction
DB_DATABASE=corepath_testing php artisan tinker --execute '$e = App\Models\Employee::factory()->create(); foreach (["diploma","photo","bogus"] as $c) { DB::table("employee_documents")->insert(["employee_id"=>$e->id,"category"=>$c,"file_path"=>"x","original_name"=>"x","created_at"=>now(),"updated_at"=>now()]); }'
DB_DATABASE=corepath_testing php artisan migrate --no-interaction
DB_DATABASE=corepath_testing php artisan tinker --execute 'dump(DB::table("employee_documents")->join("document_types","document_types.id","=","employee_documents.document_type_id")->orderBy("employee_documents.id")->pluck("document_types.name")->all());'
```

Expected: `["Diploma", "Photo", "Other"]`. Then:

```bash
DB_DATABASE=corepath_testing php artisan migrate:rollback --step=1 --no-interaction
DB_DATABASE=corepath_testing php artisan tinker --execute 'dump(DB::table("employee_documents")->orderBy("id")->pluck("category")->all());'
DB_DATABASE=corepath_testing php artisan migrate:fresh --no-interaction
```

Expected: `["diploma", "photo", "other"]`.

- [ ] **Step 8: Format, build, commit**

```bash
vendor/bin/pint --dirty --format agent
npm run build
git add -A app database resources tests
git commit -m "feat: document types are a list HR keeps, not a fixed enum"
```

---

### Task 2: HR marks and the checklist resolver

**Files:**
- Create: `app/Enums/DocumentMark.php`
- Create: `app/Enums/DocumentStatus.php`
- Create: `database/migrations/2026_10_15_000003_create_employee_document_marks_table.php`
- Create: `app/Models/EmployeeDocumentMark.php`
- Modify: `app/Models/Employee.php` (add `documentMarks()`)
- Create: `app/Support/DocumentChecklist.php`
- Test: `tests/Feature/Hr/DocumentChecklistTest.php`

**Interfaces:**
- Consumes: `DocumentType::required()`, `DocumentType::ordered()`, `EmployeeDocument.document_type_id` (Task 1).
- Produces:
  - `enum DocumentMark: string { Received = 'received'; NotApplicable = 'not_applicable'; label(): string }`
  - `enum DocumentStatus: string { Uploaded = 'uploaded'; Received = 'received'; NotApplicable = 'not_applicable'; Missing = 'missing'; label(): string; isSubmitted(): bool }`
  - `EmployeeDocumentMark` (`employee_id`, `document_type_id`, `kind: DocumentMark`, `marked_by`), relations `markedBy(): BelongsTo<User>`.
  - `Employee::documentMarks(): HasMany<EmployeeDocumentMark>`
  - `DocumentChecklist::requiredTypes(): Collection<int, DocumentType>`
  - `DocumentChecklist::forEmployees(Collection<int, DocumentType> $types, array<int> $employeeIds): array<int, ChecklistRow>` where
    `ChecklistRow = array{items: array<int, array{status: DocumentStatus, mark: EmployeeDocumentMark|null}>, submitted: int, applicable: int}` keyed by employee id, `items` keyed by document type id.
  - `DocumentChecklist::forEmployee(Employee $employee): ChecklistRow` (uses `requiredTypes()`).

- [ ] **Step 1: Write the failing tests**

```php
<?php

use App\Enums\DocumentMark;
use App\Enums\DocumentStatus;
use App\Models\DocumentType;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\User;
use App\Support\DocumentChecklist;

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
        ->toThrow(Illuminate\Database\UniqueConstraintViolationException::class);
});

test('the whole company resolves in a fixed number of queries', function () {
    $types = DocumentType::factory()->required()->count(3)->create();
    $employees = Employee::factory()->count(5)->create();
    $employees->each(fn (Employee $e) => EmployeeDocument::factory()->for($e)->create(['document_type_id' => $types[0]->id]));

    DB::enableQueryLog();
    $rows = DocumentChecklist::forEmployees($types, $employees->modelKeys());
    $queries = count(DB::getQueryLog());

    // Uploads, marks, and the names of who marked them -- however many employees.
    expect($rows)->toHaveCount(5)->and($queries)->toBe(3);
});
```

- [ ] **Step 2: Run to see it fail**

Run: `php artisan test --compact tests/Feature/Hr/DocumentChecklistTest.php`
Expected: FAIL — `Class "App\Enums\DocumentMark" not found`.

- [ ] **Step 3: Enums, migration, model, relation**

`app/Enums/DocumentMark.php`:

```php
<?php

namespace App\Enums;

/**
 * What HR has said about a required document without a file to show for it.
 */
enum DocumentMark: string
{
    case Received = 'received';
    case NotApplicable = 'not_applicable';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Received',
            self::NotApplicable => 'N/A',
        };
    }
}
```

`app/Enums/DocumentStatus.php`:

```php
<?php

namespace App\Enums;

/**
 * Where one required document stands for one employee. Resolved by
 * DocumentChecklist in this precedence: an upload beats any mark, Received
 * beats N/A only because a row can hold one mark, Missing is what is left.
 */
enum DocumentStatus: string
{
    case Uploaded = 'uploaded';
    case Received = 'received';
    case NotApplicable = 'not_applicable';
    case Missing = 'missing';

    public function label(): string
    {
        return match ($this) {
            self::Uploaded => 'Uploaded',
            self::Received => 'Received by HR',
            self::NotApplicable => 'N/A',
            self::Missing => 'Missing',
        };
    }

    public function isSubmitted(): bool
    {
        return $this === self::Uploaded || $this === self::Received;
    }
}
```

Migration (`php artisan make:migration create_employee_document_marks_table --no-interaction`, renamed per **Files**):

```php
        Schema::create('employee_document_marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_type_id')->constrained()->cascadeOnDelete();
            $table->string('kind');
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['employee_id', 'document_type_id']);
        });
```

`down()`: `Schema::dropIfExists('employee_document_marks');`

`app/Models/EmployeeDocumentMark.php` (`php artisan make:model EmployeeDocumentMark --no-interaction`):

```php
<?php

namespace App\Models;

use App\Enums\DocumentMark;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * HR's word on one required document for one employee: they have the paper
 * original, or it does not apply to this person.
 */
#[Fillable(['employee_id', 'document_type_id', 'kind', 'marked_by'])]
class EmployeeDocumentMark extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['kind' => DocumentMark::class];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function markedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }
}
```

`Employee.php`, beside `documents()`:

```php
    /**
     * @return HasMany<EmployeeDocumentMark, $this>
     */
    public function documentMarks(): HasMany
    {
        return $this->hasMany(EmployeeDocumentMark::class);
    }
```

- [ ] **Step 4: The resolver**

`app/Support/DocumentChecklist.php`:

```php
<?php

namespace App\Support;

use App\Enums\DocumentMark;
use App\Enums\DocumentStatus;
use App\Models\DocumentType;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\EmployeeDocumentMark;
use Illuminate\Support\Collection;

/**
 * Which required documents each employee has handed in.
 *
 * The one reckoning the Documents grid, the Employees list, the Information
 * Sheet, its PDF and the staff "still to submit" list all read, so a document
 * cannot be in on one screen and missing on another.
 *
 * @phpstan-type ChecklistItem array{status: DocumentStatus, mark: EmployeeDocumentMark|null}
 * @phpstan-type ChecklistRow array{items: array<int, ChecklistItem>, submitted: int, applicable: int}
 */
class DocumentChecklist
{
    /**
     * @return Collection<int, DocumentType>
     */
    public static function requiredTypes(): Collection
    {
        return DocumentType::query()->required()->ordered()->get();
    }

    /**
     * @return ChecklistRow
     */
    public static function forEmployee(Employee $employee): array
    {
        return self::forEmployees(self::requiredTypes(), [$employee->id])[$employee->id];
    }

    /**
     * Three queries for any number of employees: the uploads by type, HR's
     * marks, and who made them.
     *
     * @param  Collection<int, DocumentType>  $types
     * @param  array<int, int>  $employeeIds
     * @return array<int, ChecklistRow>
     */
    public static function forEmployees(Collection $types, array $employeeIds): array
    {
        $typeIds = $types->modelKeys();

        $uploaded = EmployeeDocument::query()
            ->whereIn('employee_id', $employeeIds)
            ->whereIn('document_type_id', $typeIds)
            ->distinct()
            ->get(['employee_id', 'document_type_id'])
            ->groupBy('employee_id')
            ->map(fn (Collection $rows): array => $rows->pluck('document_type_id')->map(fn (mixed $id): int => (int) $id)->all());

        $marks = EmployeeDocumentMark::query()
            ->with('markedBy:id,name')
            ->whereIn('employee_id', $employeeIds)
            ->whereIn('document_type_id', $typeIds)
            ->get()
            ->groupBy('employee_id')
            ->map(fn (Collection $rows): Collection => $rows->keyBy('document_type_id'));

        $rows = [];

        foreach ($employeeIds as $employeeId) {
            $theirUploads = $uploaded->get($employeeId, []);
            $theirMarks = $marks->get($employeeId, collect());
            $items = [];

            foreach ($types as $type) {
                $mark = $theirMarks->get($type->id);

                $items[$type->id] = [
                    'status' => self::status(in_array($type->id, $theirUploads, true), $mark),
                    'mark' => $mark,
                ];
            }

            $statuses = array_column($items, 'status');

            $rows[$employeeId] = [
                'items' => $items,
                'submitted' => count(array_filter($statuses, fn (DocumentStatus $s): bool => $s->isSubmitted())),
                'applicable' => count(array_filter($statuses, fn (DocumentStatus $s): bool => $s !== DocumentStatus::NotApplicable)),
            ];
        }

        return $rows;
    }

    private static function status(bool $isUploaded, ?EmployeeDocumentMark $mark): DocumentStatus
    {
        return match (true) {
            $isUploaded => DocumentStatus::Uploaded,
            $mark?->kind === DocumentMark::Received => DocumentStatus::Received,
            $mark?->kind === DocumentMark::NotApplicable => DocumentStatus::NotApplicable,
            default => DocumentStatus::Missing,
        };
    }
}
```

- [ ] **Step 5: Run the tests**

Run: `php artisan test --compact tests/Feature/Hr/DocumentChecklistTest.php`
Expected: PASS.

- [ ] **Step 6: Format and commit**

```bash
vendor/bin/pint --dirty --format agent
git add -A app database tests
git commit -m "feat: resolve each employee's required documents from uploads and HR marks"
```

---

### Task 3: HR marks a document Received or N/A, and undoes it

**Files:**
- Create: `app/Http/Controllers/Admin/EmployeeDocumentMarkController.php`
- Create: `app/Http/Requests/UpdateEmployeeDocumentMarkRequest.php`
- Modify: `routes/web.php` (beside the `staff.documents.*` routes, ~line 619)
- Test: `tests/Feature/Hr/EmployeeDocumentMarkTest.php`

**Interfaces:**
- Consumes: `EmployeeDocumentMark`, `DocumentMark`, `Employee::documentMarks()` (Task 2).
- Produces routes:
  - `PUT admin/staff/{employee}/document-marks/{documentType}` → `admin.staff.document-marks.update`, body `{kind: 'received'|'not_applicable'}`
  - `DELETE admin/staff/{employee}/document-marks/{documentType}` → `admin.staff.document-marks.destroy`
  Both under the `staff` group name, so the HR module gate covers them with no `routeGroups()` change.

- [ ] **Step 1: Write the failing tests**

```php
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
```

- [ ] **Step 2: Run to see it fail**

Run: `php artisan test --compact tests/Feature/Hr/EmployeeDocumentMarkTest.php`
Expected: FAIL — `Route [admin.staff.document-marks.update] not defined.`

- [ ] **Step 3: Request, controller, routes**

`php artisan make:request UpdateEmployeeDocumentMarkRequest --no-interaction`:

```php
<?php

namespace App\Http\Requests;

use App\Enums\DocumentMark;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateEmployeeDocumentMarkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kind' => ['required', new Enum(DocumentMark::class)],
        ];
    }
}
```

`php artisan make:controller Admin/EmployeeDocumentMarkController --no-interaction`:

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateEmployeeDocumentMarkRequest;
use App\Models\DocumentType;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;

class EmployeeDocumentMarkController extends Controller
{
    /**
     * One mark per employee and document: marking again changes it.
     */
    public function update(UpdateEmployeeDocumentMarkRequest $request, Employee $employee, DocumentType $documentType): RedirectResponse
    {
        $employee->documentMarks()->updateOrCreate(
            ['document_type_id' => $documentType->id],
            ['kind' => $request->validated('kind'), 'marked_by' => $request->user()->id],
        );

        return back();
    }

    public function destroy(Employee $employee, DocumentType $documentType): RedirectResponse
    {
        $this->authorize('update', $employee);

        $employee->documentMarks()->where('document_type_id', $documentType->id)->delete();

        return back();
    }
}
```

`routes/web.php`, directly after the `staff.documents.destroy` line:

```php
            // HR's word on a required document with no file behind it: the
            // paper original is in the folder, or it does not apply to them.
            Route::put('staff/{employee}/document-marks/{documentType}', [EmployeeDocumentMarkController::class, 'update'])->name('staff.document-marks.update');
            Route::delete('staff/{employee}/document-marks/{documentType}', [EmployeeDocumentMarkController::class, 'destroy'])->name('staff.document-marks.destroy');
```

Add `use App\Http\Controllers\Admin\EmployeeDocumentMarkController;` with the other admin controller imports.

- [ ] **Step 4: Run the tests**

Run: `php artisan test --compact tests/Feature/Hr/EmployeeDocumentMarkTest.php`
Expected: PASS. (Staff get 403 from the `admin` middleware before the request's `authorize()`.)

- [ ] **Step 5: Format and commit**

```bash
vendor/bin/pint --dirty --format agent
git add -A app routes tests
git commit -m "feat: HR marks a required document received or not applicable"
```

---

### Task 4: Staff can hand in a required document after their file is locked

**Files:**
- Modify: `app/Http/Requests/StoreEmployeeDocumentRequest.php` (`authorize`)
- Test: `tests/Feature/Hr/EmployeeDocumentTest.php`

**Interfaces:**
- Consumes: `DocumentType.is_required` (Task 1).
- Produces: owners may POST `my.documents.store` with a required `document_type_id` even when `EmployeePolicy::update` denies them.

- [ ] **Step 1: Write the failing tests**

Append to `tests/Feature/Hr/EmployeeDocumentTest.php`:

```php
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
```

- [ ] **Step 2: Run to see the first fail**

Run: `php artisan test --compact tests/Feature/Hr/EmployeeDocumentTest.php --filter="certified"`
Expected: the "lets staff hand in" test FAILS with 403; the other two pass.

- [ ] **Step 3: Widen `authorize()` for required types only**

```php
    /**
     * The 201 file lock (EmployeePolicy::update) is about changing what was
     * declared. Handing in a document HR requires adds to the file without
     * changing it, and it is the only way off the "still to submit" list --
     * so the owner may always upload a required type, locked or not.
     */
    public function authorize(): bool
    {
        $employee = $this->route('employee');

        // Self routes have no {employee}; fall back to the current user's employee.
        $employee ??= $this->user()?->employee;

        if (! $employee instanceof Employee) {
            return false;
        }

        if ($this->user()?->can('update', $employee) === true) {
            return true;
        }

        return $employee->user_id === $this->user()?->id
            && DocumentType::query()
                ->required()
                ->whereKey($this->integer('document_type_id'))
                ->exists();
    }
```

Add `use App\Models\DocumentType;`.

- [ ] **Step 4: Run the whole file**

Run: `php artisan test --compact tests/Feature/Hr/EmployeeDocumentTest.php`
Expected: PASS.

- [ ] **Step 5: Format and commit**

```bash
vendor/bin/pint --dirty --format agent
git add -A app tests
git commit -m "feat: staff can hand in a required document after certifying their file"
```

---

### Task 5: Manage document types

**Files:**
- Create: `app/Http/Controllers/Admin/DocumentTypeController.php`
- Create: `app/Http/Requests/StoreDocumentTypeRequest.php`
- Create: `app/Http/Requests/UpdateDocumentTypeRequest.php`
- Create: `resources/js/pages/admin/document-types/Index.vue`
- Modify: `routes/web.php` (HR admin block)
- Modify: `app/Enums/Module.php` (`routeGroups()` Hr: add `'document-types'`)
- Test: `tests/Feature/Hr/DocumentTypeTest.php`

**Interfaces:**
- Consumes: `DocumentType` (Task 1), `EmployeeDocument.document_type_id` (restrictOnDelete).
- Produces routes `admin.document-types.index|store|update|destroy` (`admin/document-types`, `{documentType}`). Page props: `types: list<{id, name, is_required, sort_order, documents_count}>`.

- [ ] **Step 1: Write the failing tests**

```php
<?php

use App\Models\DocumentType;
use App\Models\EmployeeDocument;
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
            ->where('types.1.documents_count', 1));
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

test('staff cannot manage document types', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->get(route('admin.document-types.index'))
        ->assertForbidden();
});
```

- [ ] **Step 2: Run to see it fail**

Run: `php artisan test --compact tests/Feature/Hr/DocumentTypeTest.php`
Expected: FAIL — route not defined.

- [ ] **Step 3: Requests, controller, routes, module**

`StoreDocumentTypeRequest` (mirror `StoreDepartmentRequest`):

```php
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:document_types,name'],
            'is_required' => ['boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
        ];
    }
```

`UpdateDocumentTypeRequest`: identical except `Rule::unique('document_types', 'name')->ignore($this->route('documentType'))` (import `Illuminate\Validation\Rule`).

`DocumentTypeController`:

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDocumentTypeRequest;
use App\Http\Requests\UpdateDocumentTypeRequest;
use App\Models\DocumentType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DocumentTypeController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/document-types/Index', [
            'types' => DocumentType::query()
                ->withCount('documents')
                ->ordered()
                ->get()
                ->map(fn (DocumentType $type): array => [
                    'id' => $type->id,
                    'name' => $type->name,
                    'is_required' => $type->is_required,
                    'sort_order' => $type->sort_order,
                    'documents_count' => $type->documents_count,
                ]),
        ]);
    }

    public function store(StoreDocumentTypeRequest $request): RedirectResponse
    {
        DocumentType::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Document type added.')]);

        return to_route('admin.document-types.index');
    }

    public function update(UpdateDocumentTypeRequest $request, DocumentType $documentType): RedirectResponse
    {
        $documentType->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Document type updated.')]);

        return to_route('admin.document-types.index');
    }

    /**
     * Refused while files are filed under it: deleting would orphan them, and
     * switching Required off already takes it off every checklist.
     */
    public function destroy(DocumentType $documentType): RedirectResponse
    {
        if ($documentType->documents()->exists()) {
            throw ValidationException::withMessages([
                'type' => __('Files are filed under :name. Switch Required off instead.', ['name' => $documentType->name]),
            ]);
        }

        $documentType->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Document type deleted.')]);

        return to_route('admin.document-types.index');
    }
}
```

`routes/web.php`, in the HR admin block near `departments`:

```php
            Route::get('document-types', [DocumentTypeController::class, 'index'])->name('document-types.index');
            Route::post('document-types', [DocumentTypeController::class, 'store'])->name('document-types.store');
            Route::put('document-types/{documentType}', [DocumentTypeController::class, 'update'])->name('document-types.update');
            Route::delete('document-types/{documentType}', [DocumentTypeController::class, 'destroy'])->name('document-types.destroy');
```

`Module.php` Hr `routeGroups()`: append `'document-types'` (and `'documents'` now, for Task 7).

- [ ] **Step 4: The page**

`resources/js/pages/admin/document-types/Index.vue` — copy the structure of `resources/js/pages/admin/departments/Index.vue` (PageHeader with **Add Type**, a table in a `Card`, one `Dialog` with `useForm` for add/edit, `useConfirm` before delete). Differences:

- `type DocumentTypeRow = { id: number; name: string; is_required: boolean; sort_order: number; documents_count: number }`; prop `types: DocumentTypeRow[]`.
- Form: `{ name: '', is_required: false, sort_order: 0 as number }`. Fields: Name (`Input`), Order (`Input type="number"`), Required (`Switch` from `@/components/ui/switch`, `v-model="form.is_required"`), with a one-line hint: "Required types are the columns of the Documents checklist."
- Columns: Order, Name, Required (`Badge` "Required" when true, "—" otherwise), Files (`documents_count`), Actions (edit, delete).
- Delete button `:disabled="type.documents_count > 0"` with `title="Has files — switch Required off instead"`; `router.delete(destroy.url(type.id), { preserveScroll: true })`; show `page.props.errors.type` in an `InputError` above the table.
- Breadcrumbs: Dashboard → Documents (`adminDocuments.index()` — available after Task 7; until then use `adminDocumentTypes.index()` for both) → Document Types.
- Imports from `@/actions/App/Http/Controllers/Admin/DocumentTypeController` and `@/routes/admin/document-types`.

- [ ] **Step 5: Run tests, build, commit**

```bash
php artisan test --compact tests/Feature/Hr/DocumentTypeTest.php
vendor/bin/pint --dirty --format agent
npm run build
git add -A app routes resources tests
git commit -m "feat: HR manages the list of document types"
```

Expected: PASS and a clean build.

---

### Task 6: The checklist on the Information Sheet

**Files:**
- Create: `resources/js/components/employee-201/DocumentUploadDialog.vue`
- Create: `resources/js/components/employee-201/RequiredDocuments.vue`
- Modify: `resources/js/components/employee-201/DocumentsSection.vue` (use the dialog; render `RequiredDocuments` above the list)
- Modify: `resources/js/components/employee-201/Employee201Form.vue` (new `checklist` prop, pass through)
- Modify: `resources/js/pages/employee-201/Show.vue` and `resources/js/pages/admin/staff/Show.vue` (pass `checklist`)
- Modify: `app/Support/EmployeeFilePayload.php` (add `checklist`)
- Test: `tests/Feature/Hr/InformationSheetChecklistTest.php`

**Interfaces:**
- Consumes: `DocumentChecklist::forEmployee()` (Task 2), `admin.staff.document-marks.*` (Task 3).
- Produces payload key `checklist: list<ChecklistEntry>`:
  ```ts
  type ChecklistEntry = {
      document_type_id: number;
      name: string;
      status: 'uploaded' | 'received' | 'not_applicable' | 'missing';
      status_label: string;
      marked_by: string | null;
      marked_at: string | null;      // "Oct 15, 2026"
      mark_url: string | null;       // admin mode only (PUT kind / DELETE)
  };
  ```
- Produces `DocumentUploadDialog.vue` props: `open: boolean`, `storeUrl: string`, `types: Option[]`, `presetTypeId?: string`; emits `update:open`. Used again in Task 7.

- [ ] **Step 1: Write the failing tests**

```php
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
```

- [ ] **Step 2: Run to see it fail**

Run: `php artisan test --compact tests/Feature/Hr/InformationSheetChecklistTest.php`
Expected: FAIL — `Property [checklist] does not exist.`

- [ ] **Step 3: Payload**

In `EmployeeFilePayload::for()`, after `'documents' => ...`:

```php
            'checklist' => self::checklist($employee, $mode),
```

and the method:

```php
    /**
     * The required documents and where each stands, for the Information
     * Sheet's checklist. Admins get the endpoint that marks or unmarks one.
     *
     * @param  'self'|'admin'  $mode
     * @return list<array{document_type_id: int, name: string, status: string, status_label: string, marked_by: string|null, marked_at: string|null, mark_url: string|null}>
     */
    private static function checklist(Employee $employee, string $mode): array
    {
        $types = DocumentChecklist::requiredTypes();
        $row = DocumentChecklist::forEmployees($types, [$employee->id])[$employee->id];

        return $types->map(function (DocumentType $type) use ($row, $employee, $mode): array {
            $item = $row['items'][$type->id];

            return [
                'document_type_id' => $type->id,
                'name' => $type->name,
                'status' => $item['status']->value,
                'status_label' => $item['status']->label(),
                'marked_by' => $item['mark']?->markedBy?->name,
                'marked_at' => $item['mark']?->updated_at?->toFormattedDateString(),
                'mark_url' => $mode === 'admin'
                    ? route('admin.staff.document-marks.update', [$employee, $type], absolute: false)
                    : null,
            ];
        })->values()->all();
    }
```

(`My201FileController` spreads the payload, so `checklist` reaches the staff page at the top level; admin gets it under `file201`.)

- [ ] **Step 4: Run the tests**

Run: `php artisan test --compact tests/Feature/Hr/InformationSheetChecklistTest.php`
Expected: PASS.

- [ ] **Step 5: Extract the upload dialog**

`DocumentUploadDialog.vue` — move the `Dialog` block, `useForm`, `onFileChange` and `submit` out of `DocumentsSection.vue`:

```vue
<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Upload } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';

type Option = { value: string; label: string };

const props = defineProps<{
    open: boolean;
    storeUrl: string;
    types: Option[];
    /** Opened from a checklist row: the type is already known. */
    presetTypeId?: string;
}>();

const emit = defineEmits<{ 'update:open': [value: boolean] }>();

const fileInput = ref<HTMLInputElement | null>(null);

const defaultType = () =>
    props.presetTypeId ??
    props.types.find((type) => type.label === 'Other')?.value ??
    props.types[0]?.value ??
    '';

const form = useForm<{ document_type_id: string; title: string; file: File | null }>({
    document_type_id: defaultType(),
    title: '',
    file: null,
});

watch(
    () => props.open,
    (open) => {
        if (open) {
            form.reset();
            form.clearErrors();
            form.document_type_id = defaultType();
        }
    },
);

function onFileChange(event: Event): void {
    form.file = (event.target as HTMLInputElement).files?.[0] ?? null;
}

function submit(): void {
    form.post(props.storeUrl, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            if (fileInput.value) {
                fileInput.value.value = '';
            }
            emit('update:open', false);
        },
    });
}
</script>
```

Template: the existing dialog markup from `DocumentsSection.vue`, with `:open="open" @update:open="(value) => emit('update:open', value)"`, the Select bound to `form.document_type_id` over `types` and `:disabled="presetTypeId !== undefined"`, label "Type", error `form.errors.document_type_id`. Prettier will wrap the long imports.

In `DocumentsSection.vue` delete the moved code and render `<DocumentUploadDialog v-model:open="dialogOpen" :store-url="storeUrl" :types="types" :preset-type-id="presetTypeId" />`, with `const presetTypeId = ref<string | undefined>()`; the header's **Add** sets `presetTypeId.value = undefined` before opening.

- [ ] **Step 6: `RequiredDocuments.vue` and wiring**

```vue
<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Check, CircleDashed, MinusCircle, Upload } from 'lucide-vue-next';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

export type ChecklistEntry = {
    document_type_id: number;
    name: string;
    status: 'uploaded' | 'received' | 'not_applicable' | 'missing';
    status_label: string;
    marked_by: string | null;
    marked_at: string | null;
    mark_url: string | null;
};

const props = defineProps<{
    checklist: ChecklistEntry[];
    /** Admins and the owner may upload a missing document. */
    canUpload: boolean;
}>();

const emit = defineEmits<{ upload: [documentTypeId: number] }>();

const outstanding = computed(() => props.checklist.filter((entry) => entry.status === 'missing'));

function mark(entry: ChecklistEntry, kind: 'received' | 'not_applicable'): void {
    if (entry.mark_url) {
        router.put(entry.mark_url, { kind }, { preserveScroll: true });
    }
}

function unmark(entry: ChecklistEntry): void {
    if (entry.mark_url) {
        router.delete(entry.mark_url, { preserveScroll: true });
    }
}
</script>

<template>
    <div v-if="checklist.length > 0" class="border-b p-4">
        <div class="mb-3 flex items-center justify-between gap-2">
            <h4 class="text-sm font-semibold">Required documents</h4>
            <Badge
                variant="secondary"
                :class="outstanding.length > 0 ? 'bg-amber-500/10 text-amber-600' : 'bg-emerald-500/10 text-emerald-600'"
            >
                {{ outstanding.length > 0 ? `${outstanding.length} still to submit` : 'All in' }}
            </Badge>
        </div>
        <ul class="divide-y rounded-lg border">
            <li
                v-for="entry in checklist"
                :key="entry.document_type_id"
                class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 text-sm"
            >
                <span class="flex items-center gap-2">
                    <Check v-if="entry.status === 'uploaded'" class="size-4 text-emerald-600" />
                    <Check v-else-if="entry.status === 'received'" class="size-4 text-emerald-600/60" />
                    <MinusCircle v-else-if="entry.status === 'not_applicable'" class="size-4 text-muted-foreground" />
                    <CircleDashed v-else class="size-4 text-amber-600" />
                    {{ entry.name }}
                    <span class="text-xs text-muted-foreground">
                        {{ entry.status_label }}<template v-if="entry.marked_by"> · {{ entry.marked_by }}, {{ entry.marked_at }}</template>
                    </span>
                </span>
                <span class="flex gap-1">
                    <Button
                        v-if="canUpload && entry.status !== 'uploaded' && entry.status !== 'not_applicable'"
                        size="sm"
                        variant="outline"
                        @click="emit('upload', entry.document_type_id)"
                    >
                        <Upload class="mr-1 size-3.5" /> Upload
                    </Button>
                    <template v-if="entry.mark_url && entry.status === 'missing'">
                        <Button size="sm" variant="ghost" @click="mark(entry, 'received')">Mark received</Button>
                        <Button size="sm" variant="ghost" @click="mark(entry, 'not_applicable')">N/A</Button>
                    </template>
                    <Button
                        v-if="entry.mark_url && (entry.status === 'received' || entry.status === 'not_applicable')"
                        size="sm"
                        variant="ghost"
                        @click="unmark(entry)"
                    >
                        Undo
                    </Button>
                </span>
            </li>
        </ul>
    </div>
</template>
```

`DocumentsSection.vue`: add prop `checklist: ChecklistEntry[]` (import the type from `RequiredDocuments.vue`) and render, between the header and the list:

```vue
        <RequiredDocuments
            :checklist="checklist"
            :can-upload="true"
            @upload="(id) => { presetTypeId = String(id); dialogOpen = true; }"
        />
```

`canUpload` is always true: admins may always upload, and Task 4 lets the owner upload a required type even when locked. Change the header copy to "Required documents, then everything else on file."

`Employee201Form.vue`: add `checklist: ChecklistEntry[]` to props and `:checklist="checklist"` on `<DocumentsSection>`. `pages/employee-201/Show.vue`: add `checklist` to its props type and `:checklist="checklist"` on `<Employee201Form>`. `pages/admin/staff/Show.vue`: `:checklist="file201.checklist"` and add `checklist` to the `file201` type.

- [ ] **Step 7: Lint, types, build, look at it, commit**

```bash
npx prettier --write resources/js/components/employee-201 resources/js/pages/employee-201/Show.vue resources/js/pages/admin/staff/Show.vue
npx eslint resources/js/components/employee-201
npx vue-tsc --noEmit 2>&1 | grep -v "actions/Illuminate/Routing/RedirectController"
npm run build
php artisan test --compact tests/Feature/Hr
```

Expected: no new type errors (the RedirectController ones pre-exist), build passes, HR tests pass. Ask the user to open an employee's Information Sheet tab and confirm the checklist and mark buttons before committing.

```bash
vendor/bin/pint --dirty --format agent
git add -A app resources tests
git commit -m "feat: the Information Sheet lists required documents and what is still owed"
```

---

### Task 7: The Documents grid page

**Files:**
- Create: `app/Http/Controllers/Admin/DocumentController.php`
- Create: `resources/js/pages/admin/documents/Index.vue`
- Modify: `routes/web.php`
- Modify: `resources/js/components/AppSidebar.vue` (People group, after Employees)
- Modify: `resources/js/pages/admin/document-types/Index.vue` (breadcrumb now points at Documents)
- Test: `tests/Feature/Hr/DocumentsGridTest.php`

**Interfaces:**
- Consumes: `DocumentChecklist::requiredTypes()`, `::forEmployees()` (Task 2); mark routes (Task 3); `DocumentUploadDialog.vue` (Task 6); `admin.staff.documents.store|download`.
- Produces route `GET admin/documents` → `admin.documents.index`, query `missing=1`. Props:
  ```ts
  types: { id: number; name: string }[];
  uploadTypes: { value: string; label: string }[];
  rows: {
      id: number;
      display_name: string;
      submitted: number;
      applicable: number;
      upload_url: string;
      cells: Record<number, {
          status: 'uploaded' | 'received' | 'not_applicable' | 'missing';
          marked_by: string | null;
          marked_at: string | null;
          files: { name: string; download_url: string }[];
          mark_url: string;
      }>;
  }[];
  onlyMissing: boolean;
  ```

- [ ] **Step 1: Write the failing tests**

```php
<?php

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
```

- [ ] **Step 2: Run to see it fail**

Run: `php artisan test --compact tests/Feature/Hr/DocumentsGridTest.php`
Expected: FAIL — route not defined.

- [ ] **Step 3: Controller and route**

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocumentType;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Support\DocumentChecklist;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DocumentController extends Controller
{
    /**
     * HR's checklist sheet: current staff down the side, required documents
     * across the top, each cell read from DocumentChecklist.
     */
    public function index(Request $request): Response
    {
        $onlyMissing = $request->boolean('missing');
        $types = DocumentChecklist::requiredTypes();

        $employees = Employee::query()
            ->currentlyEmployed()
            ->with(['user:id,name', 'pds:id,employee_id,surname,first_name,middle_name,name_extension'])
            ->get()
            ->sortBy(fn (Employee $employee): string => $employee->displayName(), SORT_NATURAL)
            ->values();

        $checklist = DocumentChecklist::forEmployees($types, $employees->modelKeys());

        $files = EmployeeDocument::query()
            ->whereIn('employee_id', $employees->modelKeys())
            ->whereIn('document_type_id', $types->modelKeys())
            ->get(['id', 'employee_id', 'document_type_id', 'original_name'])
            ->groupBy(['employee_id', 'document_type_id']);

        $rows = $employees
            ->map(function (Employee $employee) use ($types, $checklist, $files): array {
                $row = $checklist[$employee->id];

                return [
                    'id' => $employee->id,
                    'display_name' => $employee->displayName(),
                    'submitted' => $row['submitted'],
                    'applicable' => $row['applicable'],
                    'upload_url' => route('admin.staff.documents.store', $employee, absolute: false),
                    'cells' => $types->mapWithKeys(fn (DocumentType $type): array => [$type->id => [
                        'status' => $row['items'][$type->id]['status']->value,
                        'marked_by' => $row['items'][$type->id]['mark']?->markedBy?->name,
                        'marked_at' => $row['items'][$type->id]['mark']?->updated_at?->toFormattedDateString(),
                        'files' => collect($files->get($employee->id)?->get($type->id) ?? [])
                            ->map(fn (EmployeeDocument $document): array => [
                                'name' => $document->original_name,
                                'download_url' => route('admin.staff.documents.download', [$employee, $document], absolute: false),
                            ])
                            ->values()
                            ->all(),
                        'mark_url' => route('admin.staff.document-marks.update', [$employee, $type], absolute: false),
                    ]])->all(),
                ];
            })
            ->when($onlyMissing, fn ($rows) => $rows->filter(fn (array $row): bool => $row['submitted'] < $row['applicable']))
            ->values();

        return Inertia::render('admin/documents/Index', [
            'types' => $types->map(fn (DocumentType $type): array => ['id' => $type->id, 'name' => $type->name])->values(),
            'uploadTypes' => DocumentType::query()->ordered()->get()
                ->map(fn (DocumentType $type): array => ['value' => (string) $type->id, 'label' => $type->name])
                ->values(),
            'rows' => $rows,
            'onlyMissing' => $onlyMissing,
        ]);
    }
}
```

`routes/web.php`, beside the document-types routes:

```php
            Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
```

(`'documents'` was added to `Module::Hr->routeGroups()` in Task 5; confirm it is there.)

- [ ] **Step 4: Run the tests**

Run: `php artisan test --compact tests/Feature/Hr/DocumentsGridTest.php`
Expected: PASS.

- [ ] **Step 5: The page**

`resources/js/pages/admin/documents/Index.vue`:

```vue
<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Check, CircleDashed, Download, FileStack, Settings2, Upload } from 'lucide-vue-next';
import { ref } from 'vue';
import DocumentUploadDialog from '@/components/employee-201/DocumentUploadDialog.vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Switch } from '@/components/ui/switch';
import { dashboard } from '@/routes';
import * as adminDocuments from '@/routes/admin/documents';
import * as adminDocumentTypes from '@/routes/admin/document-types';
import * as adminStaff from '@/routes/admin/staff';

type Status = 'uploaded' | 'received' | 'not_applicable' | 'missing';
type Cell = {
    status: Status;
    marked_by: string | null;
    marked_at: string | null;
    files: { name: string; download_url: string }[];
    mark_url: string;
};
type Row = {
    id: number;
    display_name: string;
    submitted: number;
    applicable: number;
    upload_url: string;
    cells: Record<number, Cell>;
};

const props = defineProps<{
    types: { id: number; name: string }[];
    uploadTypes: { value: string; label: string }[];
    rows: Row[];
    onlyMissing: boolean;
}>();

const uploadOpen = ref(false);
const uploadUrl = ref('');
const uploadTypeId = ref<string | undefined>();

function openUpload(row: Row, typeId: number): void {
    uploadUrl.value = row.upload_url;
    uploadTypeId.value = String(typeId);
    uploadOpen.value = true;
}

function mark(cell: Cell, kind: 'received' | 'not_applicable'): void {
    router.put(cell.mark_url, { kind }, { preserveScroll: true, preserveState: true });
}

function unmark(cell: Cell): void {
    router.delete(cell.mark_url, { preserveScroll: true, preserveState: true });
}

function setOnlyMissing(value: boolean): void {
    router.get(adminDocuments.index.url({ query: value ? { missing: 1 } : {} }), {}, { preserveScroll: true });
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Documents', href: adminDocuments.index() },
        ],
    },
});
</script>

<template>
    <Head title="Documents" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Documents"
            description="Which required documents each employee has handed in. A file on the Information Sheet ticks the box; HR can also mark a paper original received, or a document not applicable to someone."
        >
            <template #actions>
                <Button as-child variant="outline">
                    <Link :href="adminDocumentTypes.index().url">
                        <Settings2 class="h-4 w-4" /> Manage types
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <label class="flex items-center gap-2 text-sm">
            <Switch :model-value="onlyMissing" @update:model-value="setOnlyMissing" />
            Only people missing something
        </label>

        <EmptyState
            v-if="types.length === 0"
            :icon="FileStack"
            title="No document is required yet"
            description="Switch Required on for the documents everyone must hand in."
        />
        <EmptyState
            v-else-if="rows.length === 0"
            :icon="FileStack"
            :title="onlyMissing ? 'Everyone is complete' : 'No current staff'"
        />

        <Card v-else class="gap-0 overflow-x-auto py-0">
            <table class="w-full text-sm">
                <thead class="border-b border-sidebar-border/60 bg-muted/30">
                    <tr class="text-xs text-muted-foreground">
                        <th class="sticky left-0 z-10 bg-card px-5 py-3 text-left font-semibold">Employee</th>
                        <th v-for="type in types" :key="type.id" class="px-2 py-3 text-center font-semibold">
                            {{ type.name }}
                        </th>
                        <th class="px-4 py-3 text-right font-semibold">Complete</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sidebar-border/60">
                    <tr v-for="row in rows" :key="row.id" class="hover:bg-muted/20">
                        <td class="sticky left-0 z-10 bg-card px-5 py-2 whitespace-nowrap">
                            <Link :href="adminStaff.show(row.id).url" class="font-medium hover:underline">
                                {{ row.display_name }}
                            </Link>
                        </td>
                        <td v-for="type in types" :key="type.id" class="px-2 py-2 text-center">
                            <DropdownMenu>
                                <DropdownMenuTrigger as-child>
                                    <button
                                        type="button"
                                        class="inline-flex size-8 items-center justify-center rounded-md hover:bg-accent"
                                        :aria-label="`${type.name} for ${row.display_name}`"
                                    >
                                        <Check v-if="row.cells[type.id].status === 'uploaded'" class="size-4 text-emerald-600" />
                                        <Check
                                            v-else-if="row.cells[type.id].status === 'received'"
                                            class="size-4 rounded-sm text-emerald-600/60 ring-1 ring-emerald-600/40"
                                        />
                                        <span v-else-if="row.cells[type.id].status === 'not_applicable'" class="text-xs text-muted-foreground">N/A</span>
                                        <CircleDashed v-else class="size-4 text-muted-foreground/60" />
                                    </button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="center">
                                    <DropdownMenuLabel class="text-xs">
                                        {{ type.name }}
                                        <span v-if="row.cells[type.id].marked_by" class="block font-normal text-muted-foreground">
                                            Marked by {{ row.cells[type.id].marked_by }}, {{ row.cells[type.id].marked_at }}
                                        </span>
                                    </DropdownMenuLabel>
                                    <DropdownMenuSeparator />
                                    <DropdownMenuItem v-for="file in row.cells[type.id].files" :key="file.download_url" as-child>
                                        <a :href="file.download_url"><Download class="size-4" /> {{ file.name }}</a>
                                    </DropdownMenuItem>
                                    <DropdownMenuItem
                                        v-if="row.cells[type.id].status !== 'not_applicable'"
                                        @select="openUpload(row, type.id)"
                                    >
                                        <Upload class="size-4" /> Upload
                                    </DropdownMenuItem>
                                    <template v-if="row.cells[type.id].status === 'missing'">
                                        <DropdownMenuItem @select="mark(row.cells[type.id], 'received')">Mark received</DropdownMenuItem>
                                        <DropdownMenuItem @select="mark(row.cells[type.id], 'not_applicable')">Mark N/A</DropdownMenuItem>
                                    </template>
                                    <DropdownMenuItem
                                        v-if="row.cells[type.id].status === 'received' || row.cells[type.id].status === 'not_applicable'"
                                        @select="unmark(row.cells[type.id])"
                                    >
                                        Undo
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </td>
                        <td
                            class="px-4 py-2 text-right tabular-nums"
                            :class="row.submitted < row.applicable ? 'text-amber-600' : 'text-emerald-600'"
                        >
                            {{ row.submitted }} / {{ row.applicable }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </Card>

        <DocumentUploadDialog
            v-model:open="uploadOpen"
            :store-url="uploadUrl"
            :types="uploadTypes"
            :preset-type-id="uploadTypeId"
        />
    </div>
</template>
```

If Wayfinder's `index.url()` does not accept `{ query }`, check `resources/js/routes/admin/documents/index.ts` for the generated signature.

Sidebar, `AppSidebar.vue` People group, after Employees:

```ts
            { title: 'Documents', href: adminDocuments.index(), icon: FileStack },
```

with `import * as adminDocuments from '@/routes/admin/documents';` and `FileStack` added to the `lucide-vue-next` import. In `document-types/Index.vue` set the middle breadcrumb to `{ title: 'Documents', href: adminDocuments.index() }`.

- [ ] **Step 6: Lint, build, test, look at it, commit**

```bash
npx prettier --write resources/js/pages/admin/documents resources/js/pages/admin/document-types resources/js/components/AppSidebar.vue
npx eslint resources/js/pages/admin/documents resources/js/components/AppSidebar.vue
npx vue-tsc --noEmit 2>&1 | grep -v "actions/Illuminate/Routing/RedirectController"
npm run build
php artisan test --compact tests/Feature/Hr
vendor/bin/pint --dirty --format agent
```

Ask the user to open **HR → Documents** and try a mark, an undo and an upload before committing.

```bash
git add -A app routes resources tests
git commit -m "feat: Documents grid shows who has handed in what"
```

---

### Task 8: Documents count on the Employees list

**Files:**
- Modify: `app/Http/Controllers/Admin/StaffController.php` (`index`)
- Modify: `resources/js/pages/admin/staff/Index.vue`
- Test: `tests/Feature/Hr/StaffTest.php`

**Interfaces:**
- Consumes: `DocumentChecklist::requiredTypes()`, `::forEmployees()`.
- Produces per staff row: `documents_submitted: int`, `documents_applicable: int`.

- [ ] **Step 1: Write the failing test**

Append to `tests/Feature/Hr/StaffTest.php` (add `use App\Models\DocumentType;` and `use App\Models\EmployeeDocument;` if missing):

```php
test('the staff list counts each employee\'s required documents', function () {
    DocumentType::query()->delete();
    $admin = User::factory()->admin()->create();
    [$first] = DocumentType::factory()->required()->count(3)->create();
    $employee = Employee::factory()->create();
    EmployeeDocument::factory()->for($employee)->create(['document_type_id' => $first->id]);

    $this->actingAs($admin)->get(route('admin.staff.index'))
        ->assertInertia(fn ($page) => $page
            ->where('staff.0.documents_submitted', 1)
            ->where('staff.0.documents_applicable', 3));
});
```

- [ ] **Step 2: Run to see it fail**

Run: `php artisan test --compact tests/Feature/Hr/StaffTest.php --filter="required documents"`
Expected: FAIL — `Property [staff.0.documents_submitted] does not exist.`

- [ ] **Step 3: Implement**

In `StaffController::index()`, change `->get()` … `->map(...)` so the collection is held first:

```php
        $employees = Employee::query()
            ->with([...as now...])
            ->when(...as now...)
            ->get()
            ->sortBy(fn (Employee $employee): string => $employee->displayName(), SORT_NATURAL)
            ->values();

        $documents = DocumentChecklist::forEmployees(DocumentChecklist::requiredTypes(), $employees->modelKeys());
```

then `'staff' => $employees->map(fn (Employee $employee): array => [...])` with two new keys:

```php
                    'documents_submitted' => $documents[$employee->id]['submitted'],
                    'documents_applicable' => $documents[$employee->id]['applicable'],
```

Add `use App\Support\DocumentChecklist;`.

`staff/Index.vue`: add both fields to the `Staff` type; add a **Documents** `<th>` before Status and a cell:

```vue
                            <td class="px-4 py-3 tabular-nums">
                                <Link
                                    :href="adminDocuments.index().url"
                                    :class="
                                        member.documents_submitted < member.documents_applicable
                                            ? 'text-amber-600'
                                            : 'text-emerald-600'
                                    "
                                    class="hover:underline"
                                >
                                    {{ member.documents_submitted }} / {{ member.documents_applicable }}
                                </Link>
                            </td>
```

with `import * as adminDocuments from '@/routes/admin/documents';`, and bump the expanded row's `colspan` by one (11 → 12).

- [ ] **Step 4: Run, build, commit**

```bash
php artisan test --compact tests/Feature/Hr/StaffTest.php
npx prettier --write resources/js/pages/admin/staff/Index.vue && npx eslint resources/js/pages/admin/staff/Index.vue
npm run build
vendor/bin/pint --dirty --format agent
git add -A app resources tests
git commit -m "feat: Employees list shows each person's document count"
```

Expected: PASS.

---

### Task 9: Documents Submitted on the printed Information Sheet

**Files:**
- Modify: `app/Support/Employee201Pdf.php` (split view data from streaming)
- Modify: `resources/views/reports/pds.blade.php` (new section before "XV. Certification & Consent", renumbered)
- Test: `tests/Feature/Hr/Employee201FilePdfTest.php`

**Interfaces:**
- Consumes: `DocumentChecklist::requiredTypes()`, `::forEmployees()`.
- Produces: `Employee201Pdf::viewData(Employee $employee): array<string, mixed>` (public, used by `stream()` and the test); view variable `documents: list<array{name: string, status: DocumentStatus}>`.

- [ ] **Step 1: Write the failing test**

Append to `tests/Feature/Hr/Employee201FilePdfTest.php` (imports: `App\Models\DocumentType`, `App\Models\EmployeeDocument`, `App\Enums\DocumentMark`, `App\Support\Employee201Pdf`):

```php
it('prints which required documents are on file', function (): void {
    DocumentType::query()->delete();
    $employee = Employee::factory()->newHire()->create();
    $uploaded = DocumentType::factory()->required()->create(['name' => 'Resume', 'sort_order' => 1]);
    $exempt = DocumentType::factory()->required()->create(['name' => 'Marriage Contract', 'sort_order' => 2]);
    DocumentType::factory()->required()->create(['name' => 'NBI Clearance', 'sort_order' => 3]);
    EmployeeDocument::factory()->for($employee)->create(['document_type_id' => $uploaded->id]);
    $employee->documentMarks()->create(['document_type_id' => $exempt->id, 'kind' => DocumentMark::NotApplicable]);

    $html = view('reports.pds', Employee201Pdf::viewData($employee))->render();

    expect($html)->toContain('Documents Submitted')
        ->and($html)->toMatch('/Resume<\/td>\s*<td[^>]*>✔/')
        ->and($html)->toMatch('/Marriage Contract<\/td>\s*<td[^>]*>N\/A/')
        ->and($html)->toMatch('/NBI Clearance<\/td>\s*<td[^>]*><\/td>/');
});
```

- [ ] **Step 2: Run to see it fail**

Run: `php artisan test --compact tests/Feature/Hr/Employee201FilePdfTest.php --filter="required documents"`
Expected: FAIL — `Call to undefined method App\Support\Employee201Pdf::viewData()`.

- [ ] **Step 3: Split the view data and add the documents**

In `Employee201Pdf`:

```php
    public static function stream(Employee $employee): Response
    {
        return Pdf::loadView('reports.pds', self::viewData($employee))
            ->setPaper('a4')
            ->stream('Employee-Information-Sheet-'.Str::slug((string) $employee->user?->name).'.pdf');
    }

    /**
     * @return array<string, mixed>
     */
    public static function viewData(Employee $employee): array
    {
        $employee->loadMissing([...the existing list...]);

        $types = DocumentChecklist::requiredTypes();
        $checklist = DocumentChecklist::forEmployees($types, [$employee->id])[$employee->id];

        return [
            'employee' => $employee,
            'pds' => $employee->pdsRecord(),
            'logo' => self::brandLogo(),
            'photo' => self::employeePhoto($employee),
            // ...the two declaration keys and their comment, unchanged...
            'documents' => $types->map(fn (DocumentType $type): array => [
                'name' => $type->name,
                'status' => $checklist['items'][$type->id]['status'],
            ])->all(),
        ];
    }
```

(imports `App\Models\DocumentType`, `App\Support\DocumentChecklist`; `DocumentChecklist` is in the same namespace so no import is needed there.)

In `reports/pds.blade.php`, before the `XV. Certification & Consent` block, add — and renumber that block to `XVI.`:

```blade
    @if (count($documents) > 0)
    <div class="section-block">
        <div class="section-bar">XV. Documents Submitted</div>
        <div class="panel">
        <table class="kv">
            @foreach ($documents as $document)
                <tr>
                    <td style="width:80%;">{{ $document['name'] }}</td>
                    <td style="width:20%;text-align:center;font-weight:bold;">@if ($document['status']->isSubmitted())✔@elseif ($document['status'] === \App\Enums\DocumentStatus::NotApplicable)N/A@endif</td>
                </tr>
            @endforeach
        </table>
        </div>
    </div>
    @endif
```

Keep the `<td ...>` and its content on one line so the test's regex and DomPDF see an empty cell for missing documents. If DomPDF's default font lacks ✔, use the same `DejaVu Sans` the stylesheet uses (check the `<style>` block at the top of the view) or fall back to the text `YES`, and update the test to match.

- [ ] **Step 4: Run, then render one PDF to eyeball**

Run: `php artisan test --compact tests/Feature/Hr/Employee201FilePdfTest.php`
Expected: PASS (including the existing `%PDF` tests).

Ask the user to download one employee's 201 PDF and check the new section prints the ticks.

- [ ] **Step 5: Commit**

```bash
vendor/bin/pint --dirty --format agent
git add -A app resources tests
git commit -m "feat: printed Information Sheet lists the documents submitted"
```

---

### Task 10: Whole-suite check and graph refresh

- [ ] **Step 1:** `php artisan test --compact tests/Feature/Hr tests/Unit` — expected PASS.
- [ ] **Step 2:** Ask the user to run the full suite: `php artisan test --compact`.
- [ ] **Step 3:** `graphify update .`
- [ ] **Step 4:** Remind the user the two `employee_documents` migrations touch live rows; production `php artisan migrate` runs only when they say so, after a database backup.
