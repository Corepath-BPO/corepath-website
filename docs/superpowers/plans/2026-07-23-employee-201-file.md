# Employee 201 File (CSC PDS 2026) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build a per-employee 201 File modeled on the full CSC Personal Data Sheet (PDS) 2026 — viewable/editable by the employee (own file) and any admin, with official-format PDF export and file attachments.

**Architecture:** Fully normalized data model — a 1:1 `employee_pds` record for flat/single-value sections plus ten `hasMany` child tables for repeating sections and one `employee_documents` table. A single `EmployeePolicy` (own-user OR admin) authorizes every read/write. Two Inertia entry points (self-service `/my/201-file` and admin `/admin/staff/{employee}/201-file`) render one shared set of Vue section components driven by a `canEdit` prop and POST to the same section endpoints.

**Tech Stack:** Laravel 13 (PHP 8.5), Inertia v3 + Vue 3, Tailwind v4, Pest v4, Wayfinder, Barryvdh DomPDF.

## Global Constraints

- PHP: curly braces on all control structures; constructor property promotion; explicit return types + param type hints; TitleCase enum keys; PHPDoc array shapes.
- Every change is tested with Pest. Run affected tests with `php artisan test --compact --filter=<Name>`.
- After any PHP change run `vendor/bin/pint --dirty --format agent` before commit.
- Create files via `php artisan make:*` with `--no-interaction` where a generator exists.
- Vue components: single root element; follow `inertia-vue-development` patterns; deferred-prop empty states use a pulsing skeleton.
- Use Wayfinder-generated route functions in frontend code (import from `@/actions` / `@/routes`); never hardcode URLs. Regenerate with `php artisan wayfinder:generate` after adding routes.
- Access rule (verbatim, reused everywhere): a user may view/update an employee's 201 File **iff** the user IS that employee's user OR `user.is_admin === true`; otherwise 403.
- `User.name` is NOT refactored; structured name lives only on `employee_pds`.
- Money/number columns: `decimal` where noted; dates: `date` casts.

---

## Phase 1 — Foundation: enums, PDS record, policy

### Task 1: New enums

**Files:**
- Create: `app/Enums/EducationLevel.php`
- Create: `app/Enums/LdType.php`
- Create: `app/Enums/AppointmentStatus.php`
- Create: `app/Enums/DocumentCategory.php`
- Test: `tests/Unit/Enums/PdsEnumsTest.php`

**Interfaces:**
- Produces: `EducationLevel` (Elementary, Secondary, Vocational, College, Graduate), `LdType` (Managerial, Supervisory, Technical, Foundation), `AppointmentStatus` (Permanent, Temporary, Casual, Contractual, JobOrder, CoTerminous), `DocumentCategory` (Diploma, Certificate, Photo, Eligibility, Other) — all `string`-backed with a `label(): string`.

- [ ] **Step 1: Write the failing test**

```php
<?php

use App\Enums\AppointmentStatus;
use App\Enums\DocumentCategory;
use App\Enums\EducationLevel;
use App\Enums\LdType;

it('exposes labels and backed values for pds enums', function (): void {
    expect(EducationLevel::College->value)->toBe('college')
        ->and(EducationLevel::College->label())->toBe('College')
        ->and(LdType::Managerial->label())->toBe('Managerial')
        ->and(AppointmentStatus::JobOrder->value)->toBe('job_order')
        ->and(DocumentCategory::Diploma->label())->toBe('Diploma')
        ->and(count(EducationLevel::cases()))->toBe(5);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=PdsEnums`
Expected: FAIL — `Class "App\Enums\EducationLevel" not found`.

- [ ] **Step 3: Implement the enums**

`app/Enums/EducationLevel.php` (mirror the existing enum style in `app/Enums/LeaveType.php`):

```php
<?php

namespace App\Enums;

enum EducationLevel: string
{
    case Elementary = 'elementary';
    case Secondary = 'secondary';
    case Vocational = 'vocational';
    case College = 'college';
    case Graduate = 'graduate';

    public function label(): string
    {
        return match ($this) {
            self::Elementary => 'Elementary',
            self::Secondary => 'Secondary',
            self::Vocational => 'Vocational / Trade Course',
            self::College => 'College',
            self::Graduate => 'Graduate Studies',
        };
    }
}
```

`app/Enums/LdType.php`:

```php
<?php

namespace App\Enums;

enum LdType: string
{
    case Managerial = 'managerial';
    case Supervisory = 'supervisory';
    case Technical = 'technical';
    case Foundation = 'foundation';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
```

`app/Enums/AppointmentStatus.php`:

```php
<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case Permanent = 'permanent';
    case Temporary = 'temporary';
    case Casual = 'casual';
    case Contractual = 'contractual';
    case JobOrder = 'job_order';
    case CoTerminous = 'co_terminous';

    public function label(): string
    {
        return match ($this) {
            self::JobOrder => 'Job Order',
            self::CoTerminous => 'Co-Terminous',
            default => ucfirst($this->value),
        };
    }
}
```

`app/Enums/DocumentCategory.php`:

```php
<?php

namespace App\Enums;

enum DocumentCategory: string
{
    case Diploma = 'diploma';
    case Certificate = 'certificate';
    case Photo = 'photo';
    case Eligibility = 'eligibility';
    case Other = 'other';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=PdsEnums`
Expected: PASS.

- [ ] **Step 5: Pint + commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Enums tests/Unit/Enums/PdsEnumsTest.php
git commit -m "feat: PDS enums for 201 file"
```

---

### Task 2: `employee_pds` 1:1 table, model, relation, factory

**Files:**
- Create: migration `database/migrations/XXXX_create_employee_pds_table.php`
- Create: `app/Models/EmployeePds.php`
- Create: `database/factories/EmployeePdsFactory.php`
- Modify: `app/Models/Employee.php` (add `pds()` HasOne + `pds()` auto-provision accessor)
- Test: `tests/Feature/Hr/EmployeePdsRecordTest.php`

**Interfaces:**
- Produces: `Employee::pds(): HasOne<EmployeePds>`; `Employee::pdsRecord(): EmployeePds` (firstOrCreate helper); `EmployeePds` with `employee()` BelongsTo and casts for booleans/decimals. Name fields `surname, first_name, middle_name, name_extension`.

- [ ] **Step 1: Create the migration file**

Run: `php artisan make:migration create_employee_pds_table --no-interaction`

Fill it in (all nullable except FK — the PDS is filled incrementally):

```php
<?php

use App\Models\Employee;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_pds', function (Blueprint $table): void {
            $table->id();
            $table->foreignIdFor(Employee::class)->unique()->constrained()->cascadeOnDelete();

            // Structured name.
            $table->string('surname')->nullable();
            $table->string('first_name')->nullable();
            $table->string('middle_name')->nullable();
            $table->string('name_extension')->nullable();

            // Personal info extras.
            $table->string('place_of_birth')->nullable();
            $table->decimal('height_m', 4, 2)->nullable();
            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->string('blood_type')->nullable();
            $table->string('gsis_number')->nullable();
            $table->string('agency_employee_number')->nullable();
            $table->string('citizenship')->nullable();
            $table->string('dual_citizenship_type')->nullable();
            $table->string('dual_citizenship_country')->nullable();
            $table->string('telephone')->nullable();
            $table->string('mobile')->nullable();
            $table->string('personal_email')->nullable();

            // Residential address.
            $table->string('res_house_lot')->nullable();
            $table->string('res_street')->nullable();
            $table->string('res_subdivision')->nullable();
            $table->string('res_barangay')->nullable();
            $table->string('res_city')->nullable();
            $table->string('res_province')->nullable();
            $table->string('res_zip')->nullable();

            // Permanent address.
            $table->boolean('perm_same_as_residential')->default(false);
            $table->string('perm_house_lot')->nullable();
            $table->string('perm_street')->nullable();
            $table->string('perm_subdivision')->nullable();
            $table->string('perm_barangay')->nullable();
            $table->string('perm_city')->nullable();
            $table->string('perm_province')->nullable();
            $table->string('perm_zip')->nullable();

            // Family background — spouse.
            $table->string('spouse_surname')->nullable();
            $table->string('spouse_first_name')->nullable();
            $table->string('spouse_middle_name')->nullable();
            $table->string('spouse_name_extension')->nullable();
            $table->string('spouse_occupation')->nullable();
            $table->string('spouse_employer')->nullable();
            $table->string('spouse_business_address')->nullable();
            $table->string('spouse_telephone')->nullable();

            // Family background — parents.
            $table->string('father_surname')->nullable();
            $table->string('father_first_name')->nullable();
            $table->string('father_middle_name')->nullable();
            $table->string('father_name_extension')->nullable();
            $table->string('mother_surname')->nullable();
            $table->string('mother_first_name')->nullable();
            $table->string('mother_middle_name')->nullable();

            // Page-4 declarations (bool + details).
            foreach ([
                'related_to_appointing_authority',
                'guilty_admin_offense',
                'criminally_charged',
                'convicted',
                'separated_from_service',
                'candidate_resigned',
                'immigrant_or_resident_abroad',
                'is_indigenous',
                'is_pwd',
                'is_solo_parent',
            ] as $flag) {
                $table->boolean($flag)->nullable();
                $table->text($flag.'_details')->nullable();
            }

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_pds');
    }
};
```

- [ ] **Step 2: Write the failing test**

```php
<?php

use App\Models\Employee;
use App\Models\EmployeePds;

it('creates and casts a pds record for an employee', function (): void {
    $employee = Employee::factory()->create();

    $pds = $employee->pdsRecord();
    $pds->update(['first_name' => 'Juan', 'perm_same_as_residential' => true]);

    expect($pds)->toBeInstanceOf(EmployeePds::class)
        ->and($pds->employee->is($employee))->toBeTrue()
        ->and($pds->fresh()->perm_same_as_residential)->toBeTrue()
        ->and($employee->pds()->count())->toBe(1);

    // Calling again is idempotent.
    expect($employee->pdsRecord()->id)->toBe($pds->id);
});
```

- [ ] **Step 3: Run migration + test to verify it fails**

Run: `php artisan test --compact --filter=EmployeePdsRecord`
Expected: FAIL — `Class "App\Models\EmployeePds" not found`.

- [ ] **Step 4: Implement model, factory, and Employee relation**

`app/Models/EmployeePds.php` (guard fillable with a `#[Fillable([...])]` attribute listing every column above except `id`/timestamps; the codebase uses the `Fillable` attribute — see `app/Models/Employee.php`):

```php
<?php

namespace App\Models;

use Database\Factories\EmployeePdsFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'employee_id', 'surname', 'first_name', 'middle_name', 'name_extension',
    'place_of_birth', 'height_m', 'weight_kg', 'blood_type', 'gsis_number',
    'agency_employee_number', 'citizenship', 'dual_citizenship_type', 'dual_citizenship_country',
    'telephone', 'mobile', 'personal_email',
    'res_house_lot', 'res_street', 'res_subdivision', 'res_barangay', 'res_city', 'res_province', 'res_zip',
    'perm_same_as_residential', 'perm_house_lot', 'perm_street', 'perm_subdivision', 'perm_barangay', 'perm_city', 'perm_province', 'perm_zip',
    'spouse_surname', 'spouse_first_name', 'spouse_middle_name', 'spouse_name_extension', 'spouse_occupation', 'spouse_employer', 'spouse_business_address', 'spouse_telephone',
    'father_surname', 'father_first_name', 'father_middle_name', 'father_name_extension',
    'mother_surname', 'mother_first_name', 'mother_middle_name',
    'related_to_appointing_authority', 'related_to_appointing_authority_details',
    'guilty_admin_offense', 'guilty_admin_offense_details',
    'criminally_charged', 'criminally_charged_details',
    'convicted', 'convicted_details',
    'separated_from_service', 'separated_from_service_details',
    'candidate_resigned', 'candidate_resigned_details',
    'immigrant_or_resident_abroad', 'immigrant_or_resident_abroad_details',
    'is_indigenous', 'is_indigenous_details',
    'is_pwd', 'is_pwd_details',
    'is_solo_parent', 'is_solo_parent_details',
])]
class EmployeePds extends Model
{
    /** @use HasFactory<EmployeePdsFactory> */
    use HasFactory;

    protected $table = 'employee_pds';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'height_m' => 'float',
            'weight_kg' => 'float',
            'perm_same_as_residential' => 'boolean',
            'related_to_appointing_authority' => 'boolean',
            'guilty_admin_offense' => 'boolean',
            'criminally_charged' => 'boolean',
            'convicted' => 'boolean',
            'separated_from_service' => 'boolean',
            'candidate_resigned' => 'boolean',
            'immigrant_or_resident_abroad' => 'boolean',
            'is_indigenous' => 'boolean',
            'is_pwd' => 'boolean',
            'is_solo_parent' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
```

`database/factories/EmployeePdsFactory.php` — minimal (all fields nullable); set a name split:

```php
<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\EmployeePds;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeePds>
 */
class EmployeePdsFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'surname' => fake()->lastName(),
            'first_name' => fake()->firstName(),
            'citizenship' => 'Filipino',
        ];
    }
}
```

In `app/Models/Employee.php` add (import `HasOne`):

```php
/**
 * @return HasOne<EmployeePds, $this>
 */
public function pds(): HasOne
{
    return $this->hasOne(EmployeePds::class);
}

/**
 * The employee's PDS record, prefilling the name from the linked user on first creation.
 */
public function pdsRecord(): EmployeePds
{
    return $this->pds()->firstOrCreate([], $this->defaultPdsNameParts());

    // defaultPdsNameParts() best-effort splits $this->user->name; see below.
}

/**
 * @return array{surname: ?string, first_name: ?string}
 */
protected function defaultPdsNameParts(): array
{
    $name = trim((string) $this->user?->name);

    if ($name === '') {
        return ['surname' => null, 'first_name' => null];
    }

    $parts = preg_split('/\s+/', $name) ?: [];
    $surname = count($parts) > 1 ? array_pop($parts) : null;

    return ['surname' => $surname, 'first_name' => implode(' ', $parts)];
}
```

- [ ] **Step 5: Run test to verify it passes**

Run: `php artisan test --compact --filter=EmployeePdsRecord`
Expected: PASS.

- [ ] **Step 6: Pint + commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Models database/migrations database/factories tests/Feature/Hr/EmployeePdsRecordTest.php
git commit -m "feat: employee_pds 1:1 record for 201 file"
```

---

### Task 3: `EmployeePolicy` (own-user OR admin)

**Files:**
- Create: `app/Policies/EmployeePolicy.php`
- Modify: `app/Providers/AppServiceProvider.php` (register policy — check whether policies auto-discover; if `Gate::policy` is used elsewhere follow that, otherwise Laravel 13 auto-discovers `App\Policies\EmployeePolicy` for `App\Models\Employee`)
- Test: `tests/Feature/Hr/EmployeePolicyTest.php`

**Interfaces:**
- Produces: `EmployeePolicy::view(User $user, Employee $employee): bool` and `::update(User $user, Employee $employee): bool`, each returning `$user->is_admin || $employee->user_id === $user->id`.

- [ ] **Step 1: Write the failing test**

```php
<?php

use App\Models\Employee;
use App\Models\User;

it('authorizes own employee or any admin, denies other staff', function (): void {
    $owner = User::factory()->staff()->create();
    $employee = Employee::factory()->for($owner)->create();
    $admin = User::factory()->create(['is_admin' => true]);
    $stranger = User::factory()->staff()->create();

    expect($owner->can('view', $employee))->toBeTrue()
        ->and($owner->can('update', $employee))->toBeTrue()
        ->and($admin->can('view', $employee))->toBeTrue()
        ->and($admin->can('update', $employee))->toBeTrue()
        ->and($stranger->can('view', $employee))->toBeFalse()
        ->and($stranger->can('update', $employee))->toBeFalse();
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=EmployeePolicy`
Expected: FAIL — no policy, both admin/owner/stranger resolve the same (or class missing).

- [ ] **Step 3: Implement policy**

```php
<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;

class EmployeePolicy
{
    public function view(User $user, Employee $employee): bool
    {
        return $user->is_admin || $employee->user_id === $user->id;
    }

    public function update(User $user, Employee $employee): bool
    {
        return $this->view($user, $employee);
    }
}
```

If policies are NOT auto-discovered in this app, register in `AppServiceProvider::boot()`:

```php
use App\Models\Employee;
use App\Policies\EmployeePolicy;
use Illuminate\Support\Facades\Gate;

Gate::policy(Employee::class, EmployeePolicy::class);
```

(Verify by grepping `Gate::policy` in the repo; Laravel 13 auto-discovery usually makes this unnecessary.)

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=EmployeePolicy`
Expected: PASS.

- [ ] **Step 5: Pint + commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Policies tests/Feature/Hr/EmployeePolicyTest.php app/Providers/AppServiceProvider.php
git commit -m "feat: employee 201 file access policy"
```

---

## Phase 2 — Repeating child sections

### Child Section Recipe (apply once per table below)

Every repeating section is the same shape. For a section with **Model** `M`, **table** `t`, **columns** `C` (name → migration type), **enum casts** `E`, **fillable** `F`, and **factory defaults** `D`, produce:

1. **Migration** `create_t_table`: `id()`, `foreignIdFor(Employee::class)->constrained()->cascadeOnDelete()`, then each column in `C` (all nullable unless marked required), `timestamps()`.
2. **Model** `app/Models/M.php`: `#[Fillable([...F])]`, `casts()` for `E` (dates → `'date'`, enums → `Enum::class`, bools → `'boolean'`, money → `'float'`), `employee(): BelongsTo`.
3. **Employee relation:** add `public function <plural>(): HasMany { return $this->hasMany(M::class); }` to `app/Models/Employee.php`.
4. **Factory** `database/factories/MFactory.php`: `employee_id => Employee::factory()` + `D`.
5. **Form Request(s)** `Store<M>Request` / `Update<M>Request` in `app/Http/Requests/`: `authorize()` returns `$this->user()?->can('update', $this->route('employee')) === true`, `rules()` per `C`.
6. **Controller** `app/Http/Controllers/Employee/<M>Controller.php` (shared by self + admin — see Phase 4 for how `employee` is resolved): `store(Store<M>Request, Employee)`, `update(Update<M>Request, Employee, M)`, `destroy(Employee, M)`. Each: `$this->authorize('update', $employee)`, verify `$model->employee_id === $employee->id` else 404, mutate, `back()`.
7. **Tests** `tests/Feature/Hr/<M>Test.php`: owner can create/update/delete on own; admin can on any; **stranger gets 403**; validation rejects missing required fields.

Route wiring for all sections is centralized in Task 14 (Phase 4), not per-section.

Below, each task gives the concrete `C`, `E`, `F`, `D`, and validation rules. **Task 4 is written out in full as the worked exemplar**; Tasks 5–13 apply this recipe with the values given.

---

### Task 4: Education section (worked exemplar)

**Files:**
- Create: migration `create_employee_educations_table`, `app/Models/EmployeeEducation.php`, `database/factories/EmployeeEducationFactory.php`, `app/Http/Requests/StoreEmployeeEducationRequest.php`, `app/Http/Requests/UpdateEmployeeEducationRequest.php`, `app/Http/Controllers/Employee/EmployeeEducationController.php`
- Modify: `app/Models/Employee.php`
- Test: `tests/Feature/Hr/EmployeeEducationTest.php`

**Interfaces:**
- Produces: `Employee::educations(): HasMany<EmployeeEducation>`; controller actions `store/update/destroy` bound as `admin.staff.educations.*` and `my.educations.*` (Task 14).

- [ ] **Step 1: Migration**

Run `php artisan make:migration create_employee_educations_table --no-interaction`, then:

```php
Schema::create('employee_educations', function (Blueprint $table): void {
    $table->id();
    $table->foreignIdFor(\App\Models\Employee::class)->constrained()->cascadeOnDelete();
    $table->string('level');            // EducationLevel
    $table->string('school_name');
    $table->string('degree_course')->nullable();
    $table->date('period_from')->nullable();
    $table->date('period_to')->nullable();
    $table->string('highest_level_units')->nullable();
    $table->string('year_graduated')->nullable();
    $table->string('honors')->nullable();
    $table->timestamps();
});
```

- [ ] **Step 2: Write the failing test**

```php
<?php

use App\Enums\EducationLevel;
use App\Models\Employee;
use App\Models\User;

function educationPayload(array $overrides = []): array
{
    return array_merge([
        'level' => EducationLevel::College->value,
        'school_name' => 'State University',
        'degree_course' => 'BS Accountancy',
        'year_graduated' => '2018',
    ], $overrides);
}

it('lets the owner add an education row', function (): void {
    $employee = Employee::factory()->create();

    $this->actingAs($employee->user)
        ->post(route('my.educations.store'), educationPayload())
        ->assertRedirect();

    expect($employee->educations()->count())->toBe(1);
});

it('lets an admin add an education row for any employee', function (): void {
    $employee = Employee::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.staff.educations.store', $employee), educationPayload())
        ->assertRedirect();

    expect($employee->educations()->count())->toBe(1);
});

it('forbids a stranger from editing another employee education', function (): void {
    $employee = Employee::factory()->create();
    $stranger = User::factory()->staff()->create();

    $this->actingAs($stranger)
        ->post(route('admin.staff.educations.store', $employee), educationPayload())
        ->assertForbidden();

    expect($employee->educations()->count())->toBe(0);
});

it('validates required education fields', function (): void {
    $employee = Employee::factory()->create();

    $this->actingAs($employee->user)
        ->post(route('my.educations.store'), educationPayload(['school_name' => '', 'level' => 'nope']))
        ->assertSessionHasErrors(['school_name', 'level']);
});
```

- [ ] **Step 3: Run test to verify it fails**

Run: `php artisan test --compact --filter=EmployeeEducation`
Expected: FAIL — route `my.educations.store` not defined. (Routes come in Task 14; to keep this task self-testable, add the two routes for THIS controller now in `routes/web.php` — the self route inside the `onboarded` group and the admin route inside the `admin` group — then broaden in Task 14.)

Add now:

```php
// self group:
Route::post('my/201-file/educations', [EmployeeEducationController::class, 'store'])->name('my.educations.store');
Route::put('my/201-file/educations/{education}', [EmployeeEducationController::class, 'update'])->name('my.educations.update');
Route::delete('my/201-file/educations/{education}', [EmployeeEducationController::class, 'destroy'])->name('my.educations.destroy');
// admin group:
Route::post('staff/{employee}/educations', [EmployeeEducationController::class, 'store'])->name('staff.educations.store');
Route::put('staff/{employee}/educations/{education}', [EmployeeEducationController::class, 'update'])->name('staff.educations.update');
Route::delete('staff/{employee}/educations/{education}', [EmployeeEducationController::class, 'destroy'])->name('staff.educations.destroy');
```

- [ ] **Step 4: Model + factory + relation**

`app/Models/EmployeeEducation.php`:

```php
<?php

namespace App\Models;

use App\Enums\EducationLevel;
use Database\Factories\EmployeeEducationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['employee_id', 'level', 'school_name', 'degree_course', 'period_from', 'period_to', 'highest_level_units', 'year_graduated', 'honors'])]
class EmployeeEducation extends Model
{
    /** @use HasFactory<EmployeeEducationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => EducationLevel::class,
            'period_from' => 'date',
            'period_to' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
```

`database/factories/EmployeeEducationFactory.php`:

```php
<?php

namespace Database\Factories;

use App\Enums\EducationLevel;
use App\Models\Employee;
use App\Models\EmployeeEducation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeEducation>
 */
class EmployeeEducationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'level' => fake()->randomElement(EducationLevel::cases()),
            'school_name' => fake()->company().' University',
            'degree_course' => 'BS '.fake()->word(),
            'year_graduated' => (string) fake()->numberBetween(2000, 2022),
        ];
    }
}
```

Add to `app/Models/Employee.php`:

```php
/**
 * @return HasMany<EmployeeEducation, $this>
 */
public function educations(): HasMany
{
    return $this->hasMany(EmployeeEducation::class);
}
```

- [ ] **Step 5: Form requests**

`app/Http/Requests/StoreEmployeeEducationRequest.php`:

```php
<?php

namespace App\Http\Requests;

use App\Enums\EducationLevel;
use App\Models\Employee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreEmployeeEducationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $employee = $this->route('employee');

        // Self routes have no {employee}; fall back to the current user's employee.
        $employee ??= $this->user()?->employee;

        return $employee instanceof Employee
            && $this->user()?->can('update', $employee) === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'level' => ['required', new Enum(EducationLevel::class)],
            'school_name' => ['required', 'string', 'max:255'],
            'degree_course' => ['nullable', 'string', 'max:255'],
            'period_from' => ['nullable', 'date'],
            'period_to' => ['nullable', 'date', 'after_or_equal:period_from'],
            'highest_level_units' => ['nullable', 'string', 'max:255'],
            'year_graduated' => ['nullable', 'string', 'max:9'],
            'honors' => ['nullable', 'string', 'max:255'],
        ];
    }
}
```

`UpdateEmployeeEducationRequest.php` — identical body (same rules/authorize).

- [ ] **Step 6: Controller**

`app/Http/Controllers/Employee/EmployeeEducationController.php`:

```php
<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Concerns\ResolvesEmployeeFile;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeEducationRequest;
use App\Http\Requests\UpdateEmployeeEducationRequest;
use App\Models\Employee;
use App\Models\EmployeeEducation;
use Illuminate\Http\RedirectResponse;

class EmployeeEducationController extends Controller
{
    use ResolvesEmployeeFile;

    public function store(StoreEmployeeEducationRequest $request, ?Employee $employee = null): RedirectResponse
    {
        $employee = $this->resolveEmployee($employee);
        $this->authorize('update', $employee);

        $employee->educations()->create($request->validated());

        return back();
    }

    public function update(UpdateEmployeeEducationRequest $request, EmployeeEducation $education, ?Employee $employee = null): RedirectResponse
    {
        $employee = $this->resolveEmployee($employee);
        $this->authorize('update', $employee);
        abort_unless($education->employee_id === $employee->id, 404);

        $education->update($request->validated());

        return back();
    }

    public function destroy(EmployeeEducation $education, ?Employee $employee = null): RedirectResponse
    {
        $employee = $this->resolveEmployee($employee);
        $this->authorize('update', $employee);
        abort_unless($education->employee_id === $employee->id, 404);

        $education->delete();

        return back();
    }
}
```

The `ResolvesEmployeeFile` trait is created in Task 14; **for this task**, temporarily inline the resolution: replace `$this->resolveEmployee($employee)` with `$employee ??= $request->user()->employee;` in `store` and `$employee ??= $education->employee;` in `update`/`destroy`. Task 14 swaps in the trait.

- [ ] **Step 7: Run tests to verify they pass**

Run: `php artisan test --compact --filter=EmployeeEducation`
Expected: PASS (4 tests).

- [ ] **Step 8: Pint + commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Models app/Http database/migrations database/factories routes/web.php tests/Feature/Hr/EmployeeEducationTest.php
git commit -m "feat: 201 file education section"
```

---

### Tasks 5–13: remaining child sections (apply Child Section Recipe)

For each, follow Task 4's shape exactly with these concrete values. Each task ends with its own `*Test.php` (owner-create / admin-create / stranger-403 / validation) and a commit `feat: 201 file <section> section`. Route names follow `my.<plural>.*` and `admin.staff.<plural>.*` (added per-task now, centralized in Task 14).

- [ ] **Task 5 — Work Experience.** Model `EmployeeWorkExperience`, relation `workExperiences`, table `employee_work_experiences`.
  Columns: `date_from` date (required), `date_to` date nullable, `is_current` bool default false, `position_title` string (required), `organization` string (required), `monthly_salary` decimal(10,2) nullable, `salary_grade_step` string nullable, `appointment_status` string nullable (cast `AppointmentStatus`), `is_government_service` bool default false.
  Rules: `date_from` required date; `date_to` nullable date after_or_equal date_from; `is_current` boolean; `position_title`/`organization` required string max:255; `monthly_salary` nullable numeric min:0; `appointment_status` nullable Enum(AppointmentStatus); `is_government_service` boolean.

- [ ] **Task 6 — Trainings (Learning & Development).** Model `EmployeeTraining`, relation `trainings`, table `employee_trainings`.
  Columns: `title` string (required), `date_from` date nullable, `date_to` date nullable, `hours` unsignedInteger nullable, `ld_type` string nullable (cast `LdType`), `conducted_by` string nullable.
  Rules: `title` required max:255; dates nullable with `date_to` after_or_equal `date_from`; `hours` nullable integer min:0; `ld_type` nullable Enum(LdType); `conducted_by` nullable max:255.

- [ ] **Task 7 — Civil Service Eligibility.** Model `EmployeeEligibility`, relation `eligibilities`, table `employee_eligibilities`.
  Columns: `title` string (required), `rating` string nullable, `exam_date` date nullable, `exam_place` string nullable, `license_number` string nullable, `validity_date` date nullable.
  Rules: `title` required max:255; `rating` nullable max:50; dates nullable; strings nullable max:255.

- [ ] **Task 8 — Voluntary Work.** Model `EmployeeVoluntaryWork`, relation `voluntaryWorks`, table `employee_voluntary_works`.
  Columns: `organization_name_address` string (required), `date_from` date nullable, `date_to` date nullable, `hours` unsignedInteger nullable, `position_nature` string nullable.
  Rules: `organization_name_address` required max:255; dates nullable (`date_to` after_or_equal `date_from`); `hours` nullable integer min:0; `position_nature` nullable max:255.

- [ ] **Task 9 — Children.** Model `EmployeeChild`, relation `children`, table `employee_children`.
  Columns: `name` string (required), `date_of_birth` date nullable.
  Rules: `name` required max:255; `date_of_birth` nullable date before_or_equal today.

- [ ] **Task 10 — References.** Model `EmployeeReference`, relation `references`, table `employee_references`.
  Columns: `name` string (required), `address` string nullable, `telephone` string nullable.
  Rules: `name` required max:255; `address` nullable max:255; `telephone` nullable max:50.

- [ ] **Task 11 — Skills & Hobbies.** Model `EmployeeSkill`, relation `skills`, table `employee_skills`.
  Columns: `value` string (required). Rules: `value` required max:255.

- [ ] **Task 12 — Non-Academic Recognitions.** Model `EmployeeRecognition`, relation `recognitions`, table `employee_recognitions`.
  Columns: `value` string (required). Rules: `value` required max:255.

- [ ] **Task 13 — Memberships.** Model `EmployeeMembership`, relation `memberships`, table `employee_memberships`.
  Columns: `value` string (required). Rules: `value` required max:255.

Each: create Store/Update requests with the `authorize()` body from Task 4 Step 5 verbatim, the controller from Task 4 Step 6 verbatim (swapping model/relation/request class names), factory with `employee_id => Employee::factory()` plus faker for required columns, and the 4-test file adapted from Task 4 Step 2. Commit each.

---

## Phase 3 — Attachments

### Task 14: `ResolvesEmployeeFile` trait + centralized routes

**Files:**
- Create: `app/Http/Controllers/Concerns/ResolvesEmployeeFile.php`
- Modify: `routes/web.php` (group all section routes; keep the names already used)
- Modify: every `Employee/*Controller.php` from Phase 2 (replace inlined resolution with the trait — already `use`d in Task 4)
- Test: `tests/Feature/Hr/EmployeeFileRoutesTest.php`

**Interfaces:**
- Produces: `ResolvesEmployeeFile::resolveEmployee(?Employee $employee): Employee` — returns `$employee` when route-bound (admin), else the authenticated user's `employee`, aborting 403 if the user has no employee record.

- [ ] **Step 1: Write the failing test**

```php
<?php

use App\Models\Employee;
use App\Models\User;

it('routes self and admin section endpoints to the right employee', function (): void {
    $employee = Employee::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    // self add
    $this->actingAs($employee->user)
        ->post(route('my.skills.store'), ['value' => 'Chess'])->assertRedirect();
    // admin add for same employee
    $this->actingAs($admin)
        ->post(route('admin.staff.skills.store', $employee), ['value' => 'Guitar'])->assertRedirect();

    expect($employee->skills()->pluck('value')->all())->toContain('Chess', 'Guitar');
});

it('403s a user with no employee record on self endpoints', function (): void {
    $admin = User::factory()->create(['is_admin' => true]); // admin without employee row

    $this->actingAs($admin)
        ->post(route('my.skills.store'), ['value' => 'X'])->assertForbidden();
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=EmployeeFileRoutes`
Expected: FAIL — trait missing / route names not centralized.

- [ ] **Step 3: Implement the trait**

```php
<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Employee;

trait ResolvesEmployeeFile
{
    protected function resolveEmployee(?Employee $employee): Employee
    {
        if ($employee !== null) {
            return $employee;
        }

        $employee = request()->user()?->employee;

        abort_if($employee === null, 403);

        return $employee;
    }
}
```

Swap the inlined resolution in each Phase 2 controller for `$this->resolveEmployee($employee)` (Task 4 already uses the trait; Tasks 5–13 controllers were copied from it, so confirm each `use ResolvesEmployeeFile;`).

- [ ] **Step 4: Centralize routes**

In `routes/web.php`, group the self routes under a single prefix and the admin routes under the staff prefix. Confirm each section (`educations`, `work-experiences`, `trainings`, `eligibilities`, `voluntary-works`, `children`, `references`, `skills`, `recognitions`, `memberships`) has `store`/`update`/`destroy` for both `my.*` and `admin.staff.*`. Add the `User.employee` relation if missing:

In `app/Models/User.php` add (if not present):

```php
/**
 * @return HasOne<Employee, $this>
 */
public function employee(): HasOne
{
    return $this->hasOne(Employee::class);
}
```

- [ ] **Step 5: Run tests + full section suite**

Run: `php artisan test --compact --filter="EmployeeFileRoutes|Employee"`
Expected: PASS.

- [ ] **Step 6: Pint + commit**

```bash
vendor/bin/pint --dirty --format agent
git add app routes/web.php tests/Feature/Hr/EmployeeFileRoutesTest.php
git commit -m "refactor: centralize 201 file section routing + employee resolution"
```

---

### Task 15: `employee_documents` attachments

**Files:**
- Create: migration `create_employee_documents_table`, `app/Models/EmployeeDocument.php`, `database/factories/EmployeeDocumentFactory.php`, `app/Http/Requests/StoreEmployeeDocumentRequest.php`, `app/Http/Controllers/Employee/EmployeeDocumentController.php`
- Modify: `app/Models/Employee.php` (`documents()` HasMany), `routes/web.php`
- Test: `tests/Feature/Hr/EmployeeDocumentTest.php`

**Interfaces:**
- Produces: `Employee::documents(): HasMany<EmployeeDocument>`; controller `store` (upload), `download`, `destroy` under `my.documents.*` / `admin.staff.documents.*`.

- [ ] **Step 1: Migration**

```php
Schema::create('employee_documents', function (Blueprint $table): void {
    $table->id();
    $table->foreignIdFor(\App\Models\Employee::class)->constrained()->cascadeOnDelete();
    $table->string('category');           // DocumentCategory
    $table->string('label')->nullable();
    $table->string('path');
    $table->string('original_filename');
    $table->string('mime')->nullable();
    $table->unsignedBigInteger('size')->nullable();
    $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
    $table->foreignId('employee_education_id')->nullable()->constrained('employee_educations')->nullOnDelete();
    $table->foreignId('employee_training_id')->nullable()->constrained('employee_trainings')->nullOnDelete();
    $table->timestamps();
});
```

- [ ] **Step 2: Write the failing test**

```php
<?php

use App\Enums\DocumentCategory;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('public'));

it('lets the owner upload a document', function (): void {
    $employee = Employee::factory()->create();

    $this->actingAs($employee->user)
        ->post(route('my.documents.store'), [
            'category' => DocumentCategory::Diploma->value,
            'label' => 'College Diploma',
            'file' => UploadedFile::fake()->create('diploma.pdf', 200, 'application/pdf'),
        ])->assertRedirect();

    $doc = $employee->documents()->first();
    expect($doc)->not->toBeNull()
        ->and($doc->original_filename)->toBe('diploma.pdf')
        ->and($doc->uploaded_by)->toBe($employee->user_id);
    Storage::disk('public')->assertExists($doc->path);
});

it('forbids a stranger from uploading to another employee', function (): void {
    $employee = Employee::factory()->create();
    $stranger = User::factory()->staff()->create();

    $this->actingAs($stranger)
        ->post(route('admin.staff.documents.store', $employee), [
            'category' => DocumentCategory::Other->value,
            'file' => UploadedFile::fake()->create('x.pdf', 10),
        ])->assertForbidden();
});

it('forbids downloading another employee document', function (): void {
    $employee = Employee::factory()->create();
    $doc = $employee->documents()->create([
        'category' => DocumentCategory::Other->value,
        'path' => UploadedFile::fake()->create('a.pdf', 10)->store('employee-documents', 'public'),
        'original_filename' => 'a.pdf',
    ]);
    $stranger = User::factory()->staff()->create();

    $this->actingAs($stranger)
        ->get(route('admin.staff.documents.download', [$employee, $doc]))
        ->assertForbidden();
});
```

- [ ] **Step 3: Run test to verify it fails**

Run: `php artisan test --compact --filter=EmployeeDocument`
Expected: FAIL — model/routes missing.

- [ ] **Step 4: Model, factory, relation, request, controller**

Model `EmployeeDocument` — `#[Fillable([...])]` with all columns, cast `category` → `DocumentCategory::class`, `employee()` BelongsTo. Add `documents(): HasMany` to `Employee`.

`StoreEmployeeDocumentRequest` — `authorize()` per Task 4 Step 5 pattern; rules:

```php
return [
    'category' => ['required', new \Illuminate\Validation\Rules\Enum(\App\Enums\DocumentCategory::class)],
    'label' => ['nullable', 'string', 'max:255'],
    'file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png'],
    'employee_education_id' => ['nullable', 'integer', 'exists:employee_educations,id'],
    'employee_training_id' => ['nullable', 'integer', 'exists:employee_trainings,id'],
];
```

Controller `EmployeeDocumentController` (uses `ResolvesEmployeeFile`):

```php
public function store(StoreEmployeeDocumentRequest $request, ?Employee $employee = null): RedirectResponse
{
    $employee = $this->resolveEmployee($employee);
    $this->authorize('update', $employee);

    $file = $request->file('file');
    $employee->documents()->create([
        'category' => $request->validated('category'),
        'label' => $request->validated('label'),
        'path' => $file->store('employee-documents', 'public'),
        'original_filename' => $file->getClientOriginalName(),
        'mime' => $file->getClientMimeType(),
        'size' => $file->getSize(),
        'uploaded_by' => $request->user()->id,
        'employee_education_id' => $request->validated('employee_education_id'),
        'employee_training_id' => $request->validated('employee_training_id'),
    ]);

    return back();
}

public function download(?Employee $employee, EmployeeDocument $document): StreamedResponse
{
    $employee = $this->resolveEmployee($employee);
    $this->authorize('view', $employee);
    abort_unless($document->employee_id === $employee->id, 404);

    return Storage::disk('public')->download($document->path, $document->original_filename);
}

public function destroy(?Employee $employee, EmployeeDocument $document): RedirectResponse
{
    $employee = $this->resolveEmployee($employee);
    $this->authorize('update', $employee);
    abort_unless($document->employee_id === $employee->id, 404);

    Storage::disk('public')->delete($document->path);
    $document->delete();

    return back();
}
```

Add routes `my.documents.{store,download,destroy}` and `admin.staff.documents.{store,download,destroy}`.

- [ ] **Step 5: Run tests to verify they pass**

Run: `php artisan test --compact --filter=EmployeeDocument`
Expected: PASS.

- [ ] **Step 6: Pint + commit**

```bash
vendor/bin/pint --dirty --format agent
git add app database routes/web.php tests/Feature/Hr/EmployeeDocumentTest.php
git commit -m "feat: 201 file document attachments"
```

---

## Phase 4 — 1:1 section controllers + show endpoints

### Task 16: Personal / Family / Declarations update + show controllers

**Files:**
- Create: `app/Http/Controllers/Employee/EmployeePdsController.php` (update the 1:1 record), `app/Http/Controllers/My201FileController.php`, `app/Http/Controllers/Admin/Employee201FileController.php`
- Create: `app/Http/Requests/UpdateEmployeePdsRequest.php`
- Modify: `routes/web.php`
- Create: `app/Support/EmployeeFilePayload.php` (builds the shared Inertia payload — DRY between self & admin)
- Test: `tests/Feature/Hr/Employee201FileShowTest.php`, `tests/Feature/Hr/EmployeePdsUpdateTest.php`

**Interfaces:**
- Produces: `My201FileController@show` → `employee-201/Show`; `Admin\Employee201FileController@show(Employee)` → same page; `EmployeePdsController@update` bound `my.pds.update` / `admin.staff.pds.update`. `EmployeeFilePayload::for(Employee $employee, bool $canEdit): array` returns the full nested prop tree (pds + all relations + documents + enum option lists).

- [ ] **Step 1: Write the failing test**

```php
<?php

use App\Models\Employee;
use App\Models\User;

it('shows the owner their 201 file with edit enabled', function (): void {
    $employee = Employee::factory()->create();

    $this->actingAs($employee->user)
        ->get(route('my.201-file'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('employee-201/Show')
            ->where('canEdit', true)
            ->has('file.pds'));
});

it('lets an admin view any employee 201 file', function (): void {
    $employee = Employee::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->get(route('admin.staff.201-file', $employee))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('canEdit', true));
});

it('forbids a stranger from viewing another employee 201 file', function (): void {
    $employee = Employee::factory()->create();
    $stranger = User::factory()->staff()->create();

    $this->actingAs($stranger)
        ->get(route('admin.staff.201-file', $employee))
        ->assertForbidden();
});

it('updates personal + declaration fields', function (): void {
    $employee = Employee::factory()->create();

    $this->actingAs($employee->user)
        ->put(route('my.pds.update'), [
            'first_name' => 'Maria', 'surname' => 'Santos',
            'citizenship' => 'Filipino', 'is_solo_parent' => true,
            'is_solo_parent_details' => 'ID 12345',
        ])->assertRedirect();

    expect($employee->pds->fresh())
        ->first_name->toBe('Maria')
        ->is_solo_parent->toBeTrue();
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="Employee201FileShow|EmployeePdsUpdate"`
Expected: FAIL — routes/controllers missing.

- [ ] **Step 3: Build the payload support class**

`app/Support/EmployeeFilePayload.php` — `for(Employee $employee, bool $canEdit): array` eager-loads `pds`, all ten relations, `documents`, and returns:

```php
return [
    'canEdit' => $canEdit,
    'file' => [
        'employee' => ['id' => $employee->id, 'name' => $employee->user->name, 'employee_number' => $employee->employee_number, 'photo' => $employee->user->photo_path],
        'pds' => $employee->pdsRecord(),        // ensures a row exists w/ prefilled name
        'educations' => $employee->educations()->orderByDesc('period_to')->get(),
        'workExperiences' => $employee->workExperiences()->orderByDesc('date_from')->get(),
        'trainings' => $employee->trainings()->orderByDesc('date_from')->get(),
        'eligibilities' => $employee->eligibilities()->get(),
        'voluntaryWorks' => $employee->voluntaryWorks()->get(),
        'children' => $employee->children()->get(),
        'references' => $employee->references()->get(),
        'skills' => $employee->skills()->get(),
        'recognitions' => $employee->recognitions()->get(),
        'memberships' => $employee->memberships()->get(),
        'documents' => $employee->documents()->latest()->get(),
    ],
    'options' => [
        'educationLevels' => EducationLevel::cases(),   // map to {value,label}
        'ldTypes' => LdType::cases(),
        'appointmentStatuses' => AppointmentStatus::cases(),
        'documentCategories' => DocumentCategory::cases(),
    ],
];
```

Map each enum `cases()` to `['value' => $c->value, 'label' => $c->label()]`.

- [ ] **Step 4: Controllers + request + routes**

`My201FileController@show`: `$employee = $request->user()->employee; abort_if(null...); $this->authorize('view', $employee); return Inertia::render('employee-201/Show', EmployeeFilePayload::for($employee, $request->user()->can('update', $employee)));`

`Admin\Employee201FileController@show(Employee $employee)`: `$this->authorize('view', $employee); return Inertia::render('employee-201/Show', EmployeeFilePayload::for($employee, true));`

`EmployeePdsController@update(UpdateEmployeePdsRequest, ?Employee)`: resolve employee, authorize update, `$employee->pdsRecord()->update($request->validated())`, `back()`.

`UpdateEmployeePdsRequest` — `authorize()` per the Task 4 pattern; `rules()` covers every editable `employee_pds` column (strings `nullable|string|max:255`; `height_m`/`weight_kg` `nullable|numeric`; every declaration bool `nullable|boolean`, its `*_details` `nullable|string|max:1000`; `perm_same_as_residential` `boolean`).

Routes: `my.201-file` (GET), `my.pds.update` (PUT); `admin.staff.201-file` (GET), `admin.staff.pds.update` (PUT).

- [ ] **Step 5: Run tests to verify they pass**

Run: `php artisan test --compact --filter="Employee201FileShow|EmployeePdsUpdate"`
Expected: PASS.

- [ ] **Step 6: Pint + commit**

```bash
vendor/bin/pint --dirty --format agent
git add app routes/web.php tests/Feature/Hr
git commit -m "feat: 201 file show pages + personal/family/declarations update"
```

---

## Phase 5 — Frontend UI

### Task 17: Shared tabbed 201 File page + section components

**Files:**
- Create: `resources/js/pages/employee-201/Show.vue`
- Create: `resources/js/components/employee-201/` — `PersonalSection.vue`, `FamilySection.vue`, `EducationSection.vue`, `WorkSection.vue`, `TrainingSection.vue`, `EligibilitySection.vue`, `VoluntarySection.vue`, `OtherInfoSection.vue` (skills/recognitions/memberships/children/references), `DeclarationsSection.vue`, `DocumentsSection.vue`, plus a generic `RepeatingRows.vue` helper (add/edit/remove using existing `Dialog`).
- Modify: `resources/js/pages/admin/staff/Show.vue` (add a "201 File" tab/link rendering the same page component or linking to `admin.staff.201-file`)
- Test: `tests/Browser/Employee201FileTest.php` (Pest browser smoke — page renders, tabs switch, no console errors)

**Interfaces:**
- Consumes: props `{ canEdit: boolean, file: {...}, options: {...} }` from Task 16.
- Produces: forms POST/PUT/DELETE via Wayfinder actions for every section (`@/actions/App/Http/Controllers/Employee/*`).

- [ ] **Step 1: Regenerate Wayfinder + write browser smoke test**

Run `php artisan wayfinder:generate`. Browser test:

```php
<?php

use App\Models\Employee;

it('renders the 201 file with switchable tabs and no console errors', function (): void {
    $employee = Employee::factory()->create();

    $page = visit(route('my.201-file', absolute: false))->loginAs($employee->user);
    // NOTE: adjust to project's Pest browser auth helper; see tests/Browser existing files.

    $page->assertSee('Personal Information')
        ->click('Education')
        ->assertSee('Educational Background')
        ->assertNoJavascriptErrors();
});
```

(Read an existing file in `tests/Browser/` first to match the project's auth + visit conventions.)

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=Employee201File`
Expected: FAIL — page component missing.

- [ ] **Step 3: Build `Show.vue` + section components**

`Show.vue`: single root; a tab strip (reuse existing tab UI from `admin/staff/Show.vue` or the app's tab component) with tabs Personal · Family · Education · Eligibility · Work · Voluntary · Trainings · Other Info · Declarations · Documents. Pass `canEdit`, the relevant slice of `file`, and `options` into each section. Use `useForm` per section. Read-only mode renders values as text when `!canEdit`.

`RepeatingRows.vue`: props `{ rows, canEdit, columns, storeAction, updateAction, destroyAction, routeParams }`; renders a table + an "Add" `Dialog` form + per-row edit/delete. Submit via the passed Wayfinder action. Empty state uses a pulsing skeleton while deferred (if sections are converted to deferred props later).

Each `*Section.vue`: single root; binds to its slice; posts to the matching `my.*` action (self) — when embedded in the admin page, the parent passes admin actions + `{ employee }` route param. Drive which action set via a `mode: 'self' | 'admin'` prop plus `employeeId`.

- [ ] **Step 4: Wire the admin staff Show tab**

In `resources/js/pages/admin/staff/Show.vue`, add a "201 File" tab linking to `admin.staff.201-file` (via `<Link>` + Wayfinder) OR embed the same `employee-201/Show` component with `mode="admin"`. Prefer a `<Link>` to the dedicated admin route to keep the payload lazy.

- [ ] **Step 5: Run browser smoke + full suite**

Run: `npm run build` then `php artisan test --compact --filter=Employee201File`
Expected: PASS, no JS console errors.

- [ ] **Step 6: Lint + commit**

```bash
npx prettier --write resources/js/pages/employee-201 resources/js/components/employee-201
npx eslint resources/js/pages/employee-201 resources/js/components/employee-201 --fix
git add resources/js tests/Browser/Employee201FileTest.php
git commit -m "feat: 201 file tabbed UI (self + admin)"
```

---

### Task 18: Navigation entry points

**Files:**
- Modify: `resources/js/components/AppSidebar.vue` (admin: within staff/HR workspace already links to staff; add a "My 201 File" self link), `resources/js/components/NavBottom.vue` (mobile self nav), and the self area nav used by `MyTime.vue`/profile.
- Test: covered by existing sidebar tests; add an assertion that the `my.201-file` link renders for staff.

**Interfaces:** none new.

- [ ] **Step 1: Add "My 201 File" to the staff self-navigation**

Add a nav item pointing at `my.201-file` (Wayfinder route). Place it near "My Time"/"My Assets". For admins, the existing `admin.staff.show` page now exposes the 201 File tab (Task 17 Step 4), so no separate admin sidebar item is required.

- [ ] **Step 2: Build + manual check + commit**

```bash
npm run build
git add resources/js/components
git commit -m "feat: link to my 201 file in navigation"
```

---

## Phase 6 — PDF export

### Task 19: Official CSC PDS PDF

**Files:**
- Create: `resources/views/reports/pds.blade.php`
- Create: `app/Http/Controllers/Employee/Employee201FilePdfController.php`
- Modify: `routes/web.php` (`my.201-file.pdf`, `admin.staff.201-file.pdf`)
- Test: `tests/Feature/Hr/Employee201FilePdfTest.php`

**Interfaces:**
- Produces: `__invoke(?Employee $employee)` streaming `Pdf::loadView('reports.pds', ['employee' => ..., ...])`.

- [ ] **Step 1: Write the failing test**

```php
<?php

use App\Models\Employee;
use App\Models\User;

it('streams a pds pdf for the owner', function (): void {
    $employee = Employee::factory()->create();
    $employee->educations()->save(\App\Models\EmployeeEducation::factory()->make());

    $this->actingAs($employee->user)
        ->get(route('my.201-file.pdf'))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

it('forbids a stranger from downloading another pds pdf', function (): void {
    $employee = Employee::factory()->create();
    $stranger = User::factory()->staff()->create();

    $this->actingAs($stranger)
        ->get(route('admin.staff.201-file.pdf', $employee))
        ->assertForbidden();
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=Employee201FilePdf`
Expected: FAIL — view/route missing.

- [ ] **Step 3: Implement controller + Blade**

Controller (uses `ResolvesEmployeeFile`): resolve employee, `$this->authorize('view', $employee)`, eager-load all relations + `pds`, `return Pdf::loadView('reports.pds', [...])->stream('201-File-'.Str::slug($employee->user->name).'.pdf');`.

`resources/views/reports/pds.blade.php`: model on the existing `resources/views/reports/staff.blade.php` for base HTML/CSS scaffolding; lay out the four CSC PDS pages — Personal Information, Family Background, Educational Background table, Civil Service Eligibility table, Work Experience table, Voluntary Work table, L&D/Trainings table, Other Information, Declarations (Yes/No) and References. Photo: if a `DocumentCategory::Photo` document exists, embed via `storage_path`. Oath/thumbmark: render blank bordered boxes.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test --compact --filter=Employee201FilePdf`
Expected: PASS.

- [ ] **Step 5: Add "Download PDS" button + commit**

Add a Wayfinder-linked download button to `employee-201/Show.vue` header. Then:

```bash
vendor/bin/pint --dirty --format agent
npm run build
git add app routes/web.php resources/views/reports/pds.blade.php resources/js/pages/employee-201/Show.vue tests/Feature/Hr/Employee201FilePdfTest.php
git commit -m "feat: official CSC PDS pdf export for 201 file"
```

---

## Phase 7 — Final verification

### Task 20: Full-suite green + quality gates

- [ ] **Step 1:** `php artisan test --compact` — all pass.
- [ ] **Step 2:** `vendor/bin/pint --dirty --format agent` — clean.
- [ ] **Step 3:** `npx eslint resources/js --max-warnings=0` and `npx prettier --check resources/js` — clean.
- [ ] **Step 4:** `npx vue-tsc --noEmit` (if the project runs it in CI) — no type errors.
- [ ] **Step 5:** `php artisan migrate:fresh --seed` on the dev DB to confirm migrations apply cleanly, then re-run tests.
- [ ] **Step 6:** Commit any final fixups: `git commit -m "chore: 201 file final verification fixups"`.

---

## Self-Review Notes (author)

- **Spec coverage:** Personal (Task 2/16), Family (Task 2/16), Education (4), Work (5), Trainings (6), Eligibility (7), Voluntary (8), Children (9), References (10), Skills/Recognitions/Memberships (11–13), Declarations (2/16), Documents/attachments (15), PDF export (19), access policy (3), self+admin UI (17), nav (18). All spec sections mapped.
- **Types:** relation names (`educations`, `workExperiences`, `trainings`, `eligibilities`, `voluntaryWorks`, `children`, `references`, `skills`, `recognitions`, `memberships`, `documents`, `pds`) are used consistently across payload (Task 16) and controllers.
- **No placeholders:** each child section task carries its full column/rule set; the recipe is concrete, not a TODO.
- **Open verification during execution:** confirm policy auto-discovery vs `Gate::policy`; confirm Pest browser auth helper in `tests/Browser`; confirm the app's tab component before building `Show.vue`.
