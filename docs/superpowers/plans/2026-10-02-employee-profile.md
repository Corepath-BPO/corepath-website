# Employee Profile Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A designed five-section employee profile, on screen (new "Profile" tab for HR and the employee) and as a five-page A4 PDF, plus editable About Me / quote / interests / skill levels.

**Architecture:** One builder, `App\Support\EmployeeProfile::for()`, turns an Employee into the whole profile payload; both Inertia pages and the DomPDF view read it, so screen and PDF never disagree. The new self-description fields are edited through one controller authorised by a new `EmployeePolicy::updateProfile`, which ignores the 201 lock on purpose.

**Tech Stack:** Laravel 13 / PHP 8.5, Inertia v3 + Vue 3 + Tailwind + shadcn-vue, Wayfinder, barryvdh/laravel-dompdf, Pest.

**Spec:** `docs/superpowers/specs/2026-10-02-employee-profile-design.md`

## Global Constraints

- About Me: plain text, max 2,000 chars. Personal quote: max 255 chars.
- Interests: list, max 10 items, each max 40 chars.
- Skill level: integer 1–5 or null; null renders the skill without dots.
- Profile fields are editable by the owner even when the 201 File is locked; skill *names* stay under the 201 lock.
- Profile-field edits are NOT written to the 201 File history.
- Employee views show published awards only; HR views show all, unpublished flagged.
- Core values come from `CompanyProfile::current()->core_values` (already sanitized HTML); hidden when empty.
- PDF: A4, one section per page, file name `Employee-Profile-<Str::slug(displayName)>.pdf`.
- Tests run against the `corepath_testing` MySQL schema — never against the real database.
- Commit straight to `main`; push only when asked. Run `vendor/bin/pint --dirty --format agent` after PHP edits; `graphify update .` after code changes.

## Review Focus

1. **Locked 201, owner edits profile** — a certified employee must still save About Me/quote/interests/levels (pinned in Task 3).
2. **Skill id from another employee** — the request must reject a `skills[].id` that is not the target employee's (pinned in Task 3).
3. **Brand-new employee with no PDS, no rows, no photo** — profile payload and PDF must render with empty states, not 500 (pinned in Tasks 2 and 4).
4. **Interests with blanks/duplicates** — `["", " Travel ", "travel"]` stores `["Travel"]` (pinned in Task 3).
5. **Unpublished award leaking to the employee** — absent from the employee payload, page and PDF (pinned in Tasks 2, 4 and 5).

---

## File Map

| File | Action | Responsibility |
| --- | --- | --- |
| `database/migrations/2026_10_02_000001_add_profile_fields_to_employees_table.php` | create | `about_me`, `personal_quote`, `interests` |
| `database/migrations/2026_10_02_000002_add_level_to_employee_skills_table.php` | create | `level` |
| `app/Models/Employee.php` | modify | fillable + `interests` cast |
| `app/Models/EmployeeSkill.php` | modify | fillable + `level` cast |
| `app/Policies/EmployeePolicy.php` | modify | `updateProfile` |
| `app/Support/EmployeeProfile.php` | create | the payload builder |
| `app/Http/Requests/UpdateEmployeeProfileRequest.php` | create | validation + authorisation |
| `app/Http/Controllers/Employee/EmployeeProfileController.php` | create | `update`, `updateOwn`, `pdf`, `pdfOwn` |
| `routes/web.php` | modify | 3 new routes, repoint `admin.staff.pdf` |
| `app/Http/Controllers/Employee/My201FileController.php` | modify | `profile` + endpoints props |
| `app/Http/Controllers/Admin/StaffController.php` | modify | `profile` props; drop old `pdf()` |
| `resources/views/reports/profile.blade.php` | create | five-page PDF |
| `resources/views/reports/staff.blade.php` | delete | replaced |
| `resources/js/types/employee-profile.ts` | create | TS payload type |
| `resources/js/components/employee-profile/EmployeeProfile.vue` | create | the designed profile |
| `resources/js/components/employee-profile/SkillLevel.vue` | create | 5 dots |
| `resources/js/components/employee-profile/EditProfileDialog.vue` | create | edit form |
| `resources/js/pages/employee-201/Show.vue`, `resources/js/pages/admin/staff/Show.vue` | modify | Profile tab |
| `tests/Feature/Hr/EmployeeProfileTest.php` | create | builder + update + pages |
| `tests/Feature/Hr/EmployeeProfilePdfTest.php` | create | PDF |
| `tests/Feature/Hr/StaffPdfTest.php` | modify | new file name |

---

### Task 1: Schema, model fields, and the profile policy

**Files:**
- Create: the two migrations above
- Modify: `app/Models/Employee.php`, `app/Models/EmployeeSkill.php`, `app/Policies/EmployeePolicy.php`
- Test: `tests/Feature/Hr/EmployeePolicyTest.php` (append)

**Interfaces:**
- Produces: `employees.about_me` (?string), `employees.personal_quote` (?string), `employees.interests` (array|null, cast `array`), `employee_skills.level` (?int, cast `integer`); `EmployeePolicy::updateProfile(User $user, Employee $employee): bool`.

- [ ] **Step 1: Write the failing tests** — append to `tests/Feature/Hr/EmployeePolicyTest.php`:

```php
it('lets the owner update their profile even after the 201 file is locked', function (): void {
    $employee = Employee::factory()->certified()->create();

    expect($employee->user->can('update', $employee))->toBeFalse()
        ->and($employee->user->can('updateProfile', $employee))->toBeTrue();
});

it('lets an admin update any profile', function (): void {
    $employee = Employee::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    expect($admin->can('updateProfile', $employee))->toBeTrue();
});

it('forbids a stranger from updating someone else profile', function (): void {
    $employee = Employee::factory()->create();
    $stranger = User::factory()->staff()->create();

    expect($stranger->can('updateProfile', $employee))->toBeFalse();
});

it('casts interests to a list and skill level to an integer', function (): void {
    $employee = Employee::factory()->create(['interests' => ['Travel', 'Music']]);
    $skill = $employee->skills()->create(['value' => 'Excel', 'level' => '4']);

    expect($employee->fresh()->interests)->toBe(['Travel', 'Music'])
        ->and($skill->fresh()->level)->toBe(4);
});
```

(Check the file's existing `use` lines include `App\Models\Employee` and `App\Models\User`; add them if not.)

- [ ] **Step 2: Run to verify failure**

Run: `php artisan test --compact tests/Feature/Hr/EmployeePolicyTest.php`
Expected: FAIL — unknown column `interests` / ability `updateProfile` not defined.

- [ ] **Step 3: Migrations**

```bash
php artisan make:migration add_profile_fields_to_employees_table --table=employees --no-interaction
php artisan make:migration add_level_to_employee_skills_table --table=employee_skills --no-interaction
```

Employees migration body:

```php
/**
 * Self-description for the employee profile: what they say about themselves,
 * not part of the declared 201 record, so the file's lock does not cover it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->text('about_me')->nullable();
            $table->string('personal_quote')->nullable();
            $table->json('interests')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['about_me', 'personal_quote', 'interests']);
        });
    }
};
```

Skills migration body:

```php
/**
 * How strong a skill is, 1 to 5, for the profile's dots. Null for skills
 * nobody has rated -- those print without dots rather than as zero.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_skills', function (Blueprint $table) {
            $table->unsignedTinyInteger('level')->nullable()->after('value');
        });
    }

    public function down(): void
    {
        Schema::table('employee_skills', function (Blueprint $table) {
            $table->dropColumn('level');
        });
    }
};
```

- [ ] **Step 4: Models and policy**

`app/Models/Employee.php` — add `'about_me', 'personal_quote', 'interests',` to the `#[Fillable]` list (after `'tin',`) and `'interests' => 'array',` to `casts()`.

`app/Models/EmployeeSkill.php` — `#[Fillable(['employee_id', 'value', 'level'])]` and add (or extend) `casts()` with `'level' => 'integer'`.

`app/Policies/EmployeePolicy.php` — add after `update()`:

```php
    /**
     * The profile's self-description -- about me, quote, interests, skill
     * levels. Not part of the declared record, so the 201 lock does not
     * apply: a certified employee can still describe themselves.
     */
    public function updateProfile(User $user, Employee $employee): bool
    {
        return $user->is_admin || $employee->user_id === $user->id;
    }
```

- [ ] **Step 5: Migrate the testing schema and run tests**

Run: `php artisan test --compact tests/Feature/Hr/EmployeePolicyTest.php` (RefreshDatabase migrates `corepath_testing`; do NOT run `php artisan migrate` against the real DB — ask the user first).
Expected: PASS.

- [ ] **Step 6: Pint and commit**

```bash
vendor/bin/pint --dirty --format agent
git add database/migrations app/Models/Employee.php app/Models/EmployeeSkill.php app/Policies/EmployeePolicy.php tests/Feature/Hr/EmployeePolicyTest.php
git commit -m "feat: profile fields an employee can always edit"
```

---

### Task 2: The profile payload builder

**Files:**
- Create: `app/Support/EmployeeProfile.php`
- Test: `tests/Feature/Hr/EmployeeProfileTest.php`

**Interfaces:**
- Consumes: Task 1 columns.
- Produces: `EmployeeProfile::for(Employee $employee, bool $includeUnpublishedAwards): array` with shape:

```
identity: {name, photo, position, department, employee_number, hire_date, reports_to, email, phone, address, birthdate, civil_status}  (strings|null)
about_me: ?string, personal_quote: ?string, interests: string[]
skills: [{id:int, name:string, level:?int}]
core_values: ?string (HTML)
educations: [{id, level, school, course, period, year_graduated, honors}]
work: [{key:string, title, organization, period, status, is_current_company:bool}]
trainings: [{id, title, period, hours, type, conducted_by}]
certificates: [{id, title, rating, license_number, valid_until}]
awards: [{id, title, period, citation, is_published:bool}]
honors: [{id, school, honors, year}]
```

- [ ] **Step 1: Write the failing tests** — create `tests/Feature/Hr/EmployeeProfileTest.php`:

```php
<?php

use App\Enums\AwardType;
use App\Enums\EducationLevel;
use App\Models\Award;
use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Support\EmployeeProfile;

it('builds an empty profile for a brand-new employee without failing', function (): void {
    $employee = Employee::factory()->create();

    $profile = EmployeeProfile::for($employee, false);

    expect($profile['identity']['name'])->toBe($employee->displayName())
        ->and($profile['interests'])->toBe([])
        ->and($profile['skills'])->toBe([])
        ->and($profile['educations'])->toBe([])
        ->and($profile['trainings'])->toBe([])
        ->and($profile['certificates'])->toBe([])
        ->and($profile['awards'])->toBe([])
        ->and($profile['honors'])->toBe([]);
});

it('lists skills with their levels and the self-description fields', function (): void {
    $employee = Employee::factory()->create([
        'about_me' => 'I like tidy books.',
        'personal_quote' => 'Measure twice.',
        'interests' => ['Running'],
    ]);
    $employee->skills()->create(['value' => 'Excel', 'level' => 5]);
    $employee->skills()->create(['value' => 'QuickBooks', 'level' => null]);

    $profile = EmployeeProfile::for($employee, false);

    expect($profile['about_me'])->toBe('I like tidy books.')
        ->and($profile['personal_quote'])->toBe('Measure twice.')
        ->and($profile['interests'])->toBe(['Running'])
        ->and(collect($profile['skills'])->pluck('level', 'name')->all())
        ->toBe(['Excel' => 5, 'QuickBooks' => null]);
});

it('puts the current role at the company first in work experience', function (): void {
    $employee = Employee::factory()->create(['hire_date' => '2024-03-01']);
    $employee->workExperiences()->create([
        'date_from' => '2020-01', 'date_to' => '2024-02',
        'position_title' => 'Bookkeeper', 'organization' => 'Acme',
    ]);

    $work = EmployeeProfile::for($employee->fresh(), false)['work'];

    expect($work[0]['is_current_company'])->toBeTrue()
        ->and($work[1]['title'])->toBe('Bookkeeper');
});

it('shows only published awards unless asked for all', function (): void {
    $employee = Employee::factory()->create();
    Award::factory()->for($employee)->create(['type' => AwardType::Excellence, 'is_published' => true]);
    Award::factory()->for($employee)->create(['type' => AwardType::EmployeeOfTheMonth, 'is_published' => false]);

    expect(EmployeeProfile::for($employee, false)['awards'])->toHaveCount(1)
        ->and(EmployeeProfile::for($employee, true)['awards'])->toHaveCount(2);
});

it('collects academic honors and the company core values', function (): void {
    CompanyProfile::current()->update(['core_values' => '<p>Integrity</p>']);
    $employee = Employee::factory()->create();
    $employee->educations()->create([
        'level' => EducationLevel::College, 'school_name' => 'UP Diliman',
        'degree_course' => 'BS Accountancy', 'year_graduated' => '2018', 'honors' => 'Cum Laude',
    ]);

    $profile = EmployeeProfile::for($employee, false);

    expect($profile['core_values'])->toBe('<p>Integrity</p>')
        ->and($profile['honors'][0]['honors'])->toBe('Cum Laude');
});
```

(If `Award::factory()` needs fields like `awarded_on`/`consent_confirmed`, the factory already supplies them — check `database/factories/AwardFactory.php` and adjust the `create([...])` overrides only if it lacks a default.)

- [ ] **Step 2: Run to verify failure**

Run: `php artisan test --compact tests/Feature/Hr/EmployeeProfileTest.php`
Expected: FAIL — class `App\Support\EmployeeProfile` not found.

- [ ] **Step 3: Implement** — `php artisan make:class Support/EmployeeProfile --no-interaction`, then:

```php
<?php

namespace App\Support;

use App\Models\Award;
use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\EmployeeEducation;
use App\Models\EmployeeEligibility;
use App\Models\EmployeeSkill;
use App\Models\EmployeeTraining;
use App\Models\EmployeeWorkExperience;
use Illuminate\Support\Carbon;

/**
 * The employee profile: the 201 File read as a five-part summary, plus the
 * self-description fields. The screen and the PDF both read this, so the two
 * can never disagree.
 */
class EmployeeProfile
{
    /**
     * @return array<string, mixed>
     */
    public static function for(Employee $employee, bool $includeUnpublishedAwards): array
    {
        $employee->loadMissing([
            'user', 'department', 'position', 'supervisor', 'pds',
            'educations', 'workExperiences', 'trainings', 'eligibilities', 'skills',
        ]);

        $awards = $employee->awards()
            ->when(! $includeUnpublishedAwards, fn ($query) => $query->published())
            ->get();

        $coreValues = CompanyProfile::current()->core_values;

        return [
            'identity' => [
                'name' => $employee->displayName(),
                'photo' => $employee->user?->photo_path,
                'position' => $employee->position?->title,
                'department' => $employee->department?->name,
                'employee_number' => $employee->employee_number,
                'hire_date' => $employee->hire_date?->toFormattedDateString(),
                'reports_to' => $employee->supervisor?->name,
                'email' => $employee->user?->email,
                'phone' => $employee->phone ?? $employee->pds?->mobile,
                'address' => $employee->address,
                'birthdate' => $employee->birthdate?->toFormattedDateString(),
                'civil_status' => $employee->civil_status === null ? null : ucfirst($employee->civil_status),
            ],
            'about_me' => $employee->about_me,
            'personal_quote' => $employee->personal_quote,
            'interests' => $employee->interests ?? [],
            'skills' => $employee->skills->map(fn (EmployeeSkill $skill): array => [
                'id' => $skill->id,
                'name' => $skill->value,
                'level' => $skill->level,
            ])->values()->all(),
            'core_values' => trim(strip_tags((string) $coreValues)) === '' ? null : $coreValues,
            'educations' => $employee->educations->map(fn (EmployeeEducation $education): array => [
                'id' => $education->id,
                'level' => $education->level?->label(),
                'school' => $education->school_name,
                'course' => $education->degree_course,
                'period' => self::yearRange($education->period_from, $education->period_to),
                'year_graduated' => $education->year_graduated,
                'honors' => $education->honors,
            ])->values()->all(),
            'work' => self::work($employee),
            'trainings' => $employee->trainings->map(fn (EmployeeTraining $training): array => [
                'id' => $training->id,
                'title' => $training->title,
                'period' => self::monthRange($training->date_from, $training->date_to),
                'hours' => $training->hours,
                'type' => $training->ld_type?->label(),
                'conducted_by' => $training->conducted_by,
            ])->values()->all(),
            'certificates' => $employee->eligibilities->map(fn (EmployeeEligibility $eligibility): array => [
                'id' => $eligibility->id,
                'title' => $eligibility->title,
                'rating' => $eligibility->rating,
                'license_number' => $eligibility->license_number,
                'valid_until' => $eligibility->validity_date?->toFormattedDateString(),
            ])->values()->all(),
            'awards' => $awards->map(fn (Award $award): array => [
                'id' => $award->id,
                'title' => $award->title(),
                'period' => $award->periodLabel(),
                'citation' => $award->citation,
                'is_published' => $award->is_published,
            ])->values()->all(),
            'honors' => $employee->educations
                ->filter(fn (EmployeeEducation $education): bool => filled($education->honors))
                ->map(fn (EmployeeEducation $education): array => [
                    'id' => $education->id,
                    'school' => $education->school_name,
                    'honors' => $education->honors,
                    'year' => $education->year_graduated,
                ])->values()->all(),
        ];
    }

    /**
     * The role held here first, then earlier jobs newest first.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function work(Employee $employee): array
    {
        $current = $employee->position === null ? [] : [[
            'key' => 'current',
            'title' => $employee->position->title,
            'organization' => config('app.name'),
            'period' => ($employee->hire_date?->format('M Y') ?? '—').' – Present',
            'status' => $employee->employment_status->label(),
            'is_current_company' => true,
        ]];

        $previous = $employee->workExperiences
            ->sortByDesc(fn (EmployeeWorkExperience $experience): string => (string) $experience->date_from?->toDateString())
            ->map(fn (EmployeeWorkExperience $experience): array => [
                'key' => 'work-'.$experience->id,
                'title' => $experience->position_title,
                'organization' => $experience->organization,
                'period' => $experience->is_current
                    ? ($experience->date_from?->format('M Y') ?? '—').' – Present'
                    : self::monthRange($experience->date_from, $experience->date_to),
                'status' => $experience->appointment_status?->label(),
                'is_current_company' => false,
            ]);

        return [...$current, ...$previous->values()->all()];
    }

    private static function monthRange(?Carbon $from, ?Carbon $to): ?string
    {
        if ($from === null && $to === null) {
            return null;
        }

        return collect([$from?->format('M Y'), $to?->format('M Y')])->filter()->unique()->implode(' – ');
    }

    private static function yearRange(?int $from, ?int $to): ?string
    {
        return collect([$from, $to])->filter()->unique()->implode(' – ') ?: null;
    }
}
```

Verify before running: `EmployeeWorkExperience::appointment_status` is cast to `AppointmentStatus` (if it is a plain string, replace `?->label()` with the raw value), and `Employee::pds()` exists (it is used by `displayName()`).

- [ ] **Step 4: Run tests**

Run: `php artisan test --compact tests/Feature/Hr/EmployeeProfileTest.php`
Expected: PASS.

- [ ] **Step 5: Pint and commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Support/EmployeeProfile.php tests/Feature/Hr/EmployeeProfileTest.php
git commit -m "feat: one builder for the employee profile"
```

---

### Task 3: Updating the profile fields

**Files:**
- Create: `app/Http/Requests/UpdateEmployeeProfileRequest.php`, `app/Http/Controllers/Employee/EmployeeProfileController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Hr/EmployeeProfileTest.php` (append)

**Interfaces:**
- Consumes: `EmployeePolicy::updateProfile`, Task 1 columns.
- Produces: routes `my.profile.update` (PUT `my/201-file/profile`), `admin.staff.profile.update` (PUT `admin/staff/{employee}/profile`). Payload: `{about_me: ?string, personal_quote: ?string, interests: string[], skills: [{id:int, level:?int}]}`.

- [ ] **Step 1: Write the failing tests** — append:

```php
function profilePayload(array $overrides = []): array
{
    return array_merge([
        'about_me' => 'Numbers person.',
        'personal_quote' => 'Keep it simple.',
        'interests' => ['Travel'],
        'skills' => [],
    ], $overrides);
}

it('lets an owner with a locked 201 file update their profile', function (): void {
    $employee = Employee::factory()->certified()->create();
    $skill = $employee->skills()->create(['value' => 'Excel']);

    $this->actingAs($employee->user)
        ->put(route('my.profile.update'), profilePayload(['skills' => [['id' => $skill->id, 'level' => 4]]]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($employee->fresh()->about_me)->toBe('Numbers person.')
        ->and($skill->fresh()->level)->toBe(4)
        ->and($skill->fresh()->value)->toBe('Excel');
});

it('lets an admin update any employee profile', function (): void {
    $employee = Employee::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->put(route('admin.staff.profile.update', $employee), profilePayload())
        ->assertRedirect();

    expect($employee->fresh()->personal_quote)->toBe('Keep it simple.');
});

it('forbids a stranger from updating another profile', function (): void {
    $employee = Employee::factory()->create();
    $stranger = User::factory()->staff()->create();

    $this->actingAs($stranger)
        ->put(route('admin.staff.profile.update', $employee), profilePayload())
        ->assertForbidden();
});

it('refuses to rate a skill that belongs to someone else', function (): void {
    $employee = Employee::factory()->create();
    $other = Employee::factory()->create();
    $foreignSkill = $other->skills()->create(['value' => 'Welding']);

    $this->actingAs($employee->user)
        ->put(route('my.profile.update'), profilePayload(['skills' => [['id' => $foreignSkill->id, 'level' => 5]]]))
        ->assertSessionHasErrors(['skills.0.id']);

    expect($foreignSkill->fresh()->level)->toBeNull();
});

it('validates profile field limits', function (array $overrides, string $field): void {
    $employee = Employee::factory()->create();

    $this->actingAs($employee->user)
        ->put(route('my.profile.update'), profilePayload($overrides))
        ->assertSessionHasErrors([$field]);
})->with([
    'about me too long' => [['about_me' => str_repeat('a', 2001)], 'about_me'],
    'quote too long' => [['personal_quote' => str_repeat('a', 256)], 'personal_quote'],
    'too many interests' => [['interests' => array_fill(0, 11, 'x')], 'interests'],
    'interest too long' => [['interests' => [str_repeat('a', 41)]], 'interests.0'],
]);

it('rejects a skill level outside 1 to 5', function (): void {
    $employee = Employee::factory()->create();
    $skill = $employee->skills()->create(['value' => 'Excel']);

    $this->actingAs($employee->user)
        ->put(route('my.profile.update'), profilePayload(['skills' => [['id' => $skill->id, 'level' => 6]]]))
        ->assertSessionHasErrors(['skills.0.level']);
});

it('tidies interests: trims, drops blanks and repeats', function (): void {
    $employee = Employee::factory()->create();

    $this->actingAs($employee->user)
        ->put(route('my.profile.update'), profilePayload(['interests' => ['', ' Travel ', 'travel']]))
        ->assertSessionHasNoErrors();

    expect($employee->fresh()->interests)->toBe(['Travel']);
});
```

Add `use App\Models\User;` to the file's imports.

- [ ] **Step 2: Run to verify failure**

Run: `php artisan test --compact tests/Feature/Hr/EmployeeProfileTest.php`
Expected: FAIL — route `my.profile.update` not defined.

- [ ] **Step 3: Request** — `php artisan make:request UpdateEmployeeProfileRequest --no-interaction`:

```php
<?php

namespace App\Http\Requests;

use App\Models\Employee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('updateProfile', $this->employee()) === true;
    }

    /**
     * The admin route names the employee; the self route is always the caller's own.
     */
    public function employee(): ?Employee
    {
        $employee = $this->route('employee') ?? $this->user()?->employee;

        return $employee instanceof Employee ? $employee : null;
    }

    /**
     * Interests arrive as typed: trimmed, blanks dropped, and repeats
     * removed case-insensitively so "Travel" and "travel" are one interest.
     */
    protected function prepareForValidation(): void
    {
        $interests = collect($this->input('interests', []))
            ->map(fn (mixed $interest): string => trim((string) $interest))
            ->filter(fn (string $interest): bool => $interest !== '')
            ->unique(fn (string $interest): string => mb_strtolower($interest))
            ->values()
            ->all();

        $this->merge(['interests' => $interests]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'about_me' => ['nullable', 'string', 'max:2000'],
            'personal_quote' => ['nullable', 'string', 'max:255'],
            'interests' => ['array', 'max:10'],
            'interests.*' => ['string', 'max:40'],
            'skills' => ['array'],
            'skills.*.id' => [
                'required',
                'integer',
                Rule::exists('employee_skills', 'id')->where('employee_id', $this->employee()?->id),
            ],
            'skills.*.level' => ['nullable', 'integer', 'between:1,5'],
        ];
    }
}
```

- [ ] **Step 4: Controller** — `php artisan make:controller Employee/EmployeeProfileController --no-interaction`:

```php
<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateEmployeeProfileRequest;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/**
 * The profile's self-description. Not written to the 201 File history: it is
 * how someone describes themselves, not part of the declared record.
 */
class EmployeeProfileController extends Controller
{
    public function update(UpdateEmployeeProfileRequest $request, Employee $employee): RedirectResponse
    {
        DB::transaction(function () use ($request, $employee): void {
            $employee->update($request->safe()->only(['about_me', 'personal_quote', 'interests']));

            foreach ($request->validated('skills', []) as $row) {
                $employee->skills()->whereKey($row['id'])->update(['level' => $row['level'] ?? null]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return back();
    }

    public function updateOwn(UpdateEmployeeProfileRequest $request): RedirectResponse
    {
        return $this->update($request, $request->employee());
    }
}
```

(`whereKey()->update()` on the query builder bypasses model events, so `LogsFileHistory` does not log the level change — intended, per spec. `$request->employee()` is non-null here because `authorize()` already passed.)

- [ ] **Step 5: Routes** — in `routes/web.php`, add to the self-service 201 block (after `my.pds.pdf`, ~line 330):

```php
        Route::put('my/201-file/profile', [EmployeeProfileController::class, 'updateOwn'])->name('my.profile.update');
```

and in the admin 201 block next to the skills routes (~line 618):

```php
            Route::put('staff/{employee}/profile', [EmployeeProfileController::class, 'update'])->name('staff.profile.update');
```

Import `use App\Http\Controllers\Employee\EmployeeProfileController;` with the other controller imports.

- [ ] **Step 6: Run tests**

Run: `php artisan test --compact tests/Feature/Hr/EmployeeProfileTest.php`
Expected: PASS.

- [ ] **Step 7: Pint and commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Http/Requests/UpdateEmployeeProfileRequest.php app/Http/Controllers/Employee/EmployeeProfileController.php routes/web.php tests/Feature/Hr/EmployeeProfileTest.php
git commit -m "feat: employees and HR can edit the profile's self-description"
```

---

### Task 4: The five-page profile PDF

**Files:**
- Create: `resources/views/reports/profile.blade.php`
- Delete: `resources/views/reports/staff.blade.php`
- Modify: `app/Http/Controllers/Employee/EmployeeProfileController.php`, `app/Http/Controllers/Admin/StaffController.php` (remove `pdf()`), `routes/web.php`, `tests/Feature/Hr/StaffPdfTest.php`
- Test: `tests/Feature/Hr/EmployeeProfilePdfTest.php`

**Interfaces:**
- Consumes: `EmployeeProfile::for()`.
- Produces: `my.profile.pdf` (GET `my/201-file/profile-pdf`); `admin.staff.pdf` now served by `EmployeeProfileController::pdf`.

- [ ] **Step 1: Write the failing tests** — create `tests/Feature/Hr/EmployeeProfilePdfTest.php`:

```php
<?php

use App\Models\Award;
use App\Models\Employee;
use App\Models\User;

it('streams the profile pdf for the owner', function (): void {
    $employee = Employee::factory()->create();

    $response = $this->actingAs($employee->user)->get(route('my.profile.pdf'));

    $response->assertOk();
    expect($response->getContent())->toStartWith('%PDF')
        ->and($response->headers->get('content-disposition'))->toContain('Employee-Profile-');
});

it('lets an admin download any profile pdf', function (): void {
    $employee = Employee::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $response = $this->actingAs($admin)->get(route('admin.staff.pdf', $employee));

    $response->assertOk();
    expect($response->getContent())->toStartWith('%PDF');
});

it('forbids a stranger from the admin profile pdf', function (): void {
    $employee = Employee::factory()->create();

    $this->actingAs(User::factory()->staff()->create())
        ->get(route('admin.staff.pdf', $employee))
        ->assertForbidden();
});

it('renders a fully filled profile without failing', function (): void {
    $employee = Employee::factory()->create([
        'about_me' => 'About & more <b>text</b>',
        'personal_quote' => 'Quote',
        'interests' => ['Travel', 'Music'],
    ]);
    $employee->skills()->create(['value' => 'Excel', 'level' => 3]);
    Award::factory()->for($employee)->create(['is_published' => true]);

    $this->actingAs($employee->user)->get(route('my.profile.pdf'))->assertOk();
});

it('leaves unpublished awards out of the employee pdf', function (): void {
    $employee = Employee::factory()->create();
    Award::factory()->for($employee)->create(['is_published' => false, 'citation' => 'SECRET-CITATION']);

    $view = $this->actingAs($employee->user)->get(route('my.profile.pdf'));

    // DomPDF compresses streams, so assert on the view data instead of bytes.
    expect(app('view')->make('reports.profile', [
        'profile' => App\Support\EmployeeProfile::for($employee, false),
        'logo' => null,
        'photo' => null,
    ])->render())->not->toContain('SECRET-CITATION');
    $view->assertOk();
});
```

In `tests/Feature/Hr/StaffPdfTest.php`, change the expected profile file name line to:

```php
    expect($profile->headers->get('content-disposition'))->toContain('Employee-Profile-dela-cruz-juan-santos-jr.pdf');
```

- [ ] **Step 2: Run to verify failure**

Run: `php artisan test --compact tests/Feature/Hr/EmployeeProfilePdfTest.php tests/Feature/Hr/StaffPdfTest.php`
Expected: FAIL — route `my.profile.pdf` not defined; file-name assertion fails.

- [ ] **Step 3: Controller methods** — add to `EmployeeProfileController` (with imports `App\Support\EmployeeProfile`, `Barryvdh\DomPDF\Facade\Pdf`, `Illuminate\Http\Request`, `Illuminate\Http\Response`, `Illuminate\Support\Str`, `Symfony\Component\HttpFoundation\Response as SymfonyResponse`):

```php
    /**
     * HR's copy: every award, unpublished ones included.
     */
    public function pdf(Request $request, Employee $employee): Response
    {
        $this->authorize('view', $employee);

        return $this->streamPdf($employee, $request->user()->is_admin);
    }

    /**
     * The employee's own copy: published awards only.
     */
    public function pdfOwn(Request $request): Response
    {
        $employee = $request->user()->employee;

        abort_if($employee === null, SymfonyResponse::HTTP_NOT_FOUND);

        $this->authorize('view', $employee);

        return $this->streamPdf($employee, false);
    }

    private function streamPdf(Employee $employee, bool $includeUnpublishedAwards): Response
    {
        return Pdf::loadView('reports.profile', [
            'profile' => EmployeeProfile::for($employee, $includeUnpublishedAwards),
            'logo' => self::dataUri(public_path('logo.png')),
            'photo' => $employee->user?->photo_path === null
                ? null
                : self::dataUri(public_path(ltrim($employee->user->photo_path, '/'))),
        ])->setPaper('a4')->stream('Employee-Profile-'.Str::slug($employee->displayName()).'.pdf');
    }

    private static function dataUri(string $path): ?string
    {
        if (! is_file($path)) {
            return null;
        }

        $mime = mime_content_type($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($path));
    }
```

- [ ] **Step 4: Routes** — self block: `Route::get('my/201-file/profile-pdf', [EmployeeProfileController::class, 'pdfOwn'])->name('my.profile.pdf');`. Admin block: change the existing `staff/{employee}/pdf` line to `[EmployeeProfileController::class, 'pdf']` (keep name `staff.pdf`). Delete `StaffController::pdf()`; keep `brandLogo()`/`employeePhoto()` only if something else in `StaffController` still calls them (`attendancePdf` uses `brandLogo`; remove `employeePhoto` if now unused). Delete `resources/views/reports/staff.blade.php`.

- [ ] **Step 5: The Blade view** — `resources/views/reports/profile.blade.php`. DomPDF has no flexbox/grid: layout is a `position: fixed` sidebar (repeats on every page) plus tables. Every value is escaped with `{{ }}` except `core_values`, which is already Purify-sanitized HTML.

```blade
@php
    /** @var array<string, mixed> $profile */
    $identity = $profile['identity'];
    $navy = '#0b2545';
    $accent = '#3b82c4';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Employee Profile — {{ $identity['name'] }}</title>
<style>
    @page { margin: 0; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1f2937; }
    .sidebar { position: fixed; top: 0; left: 0; bottom: 0; width: 210px; background: {{ $navy }}; color: #e5edf7; padding: 28px 20px; }
    .photo { width: 130px; height: 130px; border-radius: 65px; border: 4px solid {{ $accent }}; display: block; margin: 0 auto 14px; }
    .photo-ph { width: 130px; height: 130px; border-radius: 65px; background: {{ $accent }}; color: #fff; font-size: 48px; font-weight: bold; text-align: center; line-height: 130px; margin: 0 auto 14px; }
    .side-name { font-size: 14px; font-weight: bold; color: #fff; text-align: center; }
    .side-role { font-size: 10px; color: #9cc3ea; text-align: center; margin-top: 2px; }
    .side-h { font-size: 10px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; color: #fff; border-bottom: 1px solid #3d5a80; padding-bottom: 4px; margin: 20px 0 8px; }
    .side-row { margin-bottom: 6px; word-wrap: break-word; }
    .side-label { color: #9cc3ea; font-size: 8px; text-transform: uppercase; }
    .chip { display: inline-block; background: #1e3a5f; color: #fff; border-radius: 8px; padding: 2px 7px; margin: 0 3px 4px 0; font-size: 9px; }
    .core-values { color: #e5edf7; font-size: 9px; }
    .core-values p { margin: 0 0 4px; }
    .main { margin-left: 210px; padding: 32px 36px; }
    .page { page-break-after: always; }
    .page:last-child { page-break-after: auto; }
    .tag { display: inline-block; background: {{ $navy }}; color: #fff; font-size: 10px; font-weight: bold; padding: 5px 12px; border-radius: 0 0 0 10px; float: right; }
    .eyebrow { color: {{ $accent }}; font-size: 9px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; }
    h1 { font-size: 24px; color: {{ $navy }}; margin: 6px 0 2px; }
    .role { font-size: 13px; color: {{ $accent }}; margin-bottom: 14px; }
    h2 { font-size: 13px; color: {{ $navy }}; text-transform: uppercase; letter-spacing: 1px; border-bottom: 2px solid {{ $accent }}; padding-bottom: 4px; margin: 18px 0 10px; }
    .card { background: #eef4fb; border-radius: 8px; padding: 10px 12px; margin-bottom: 8px; }
    .card-title { font-weight: bold; font-size: 11px; color: {{ $navy }}; }
    .muted { color: #6b7280; }
    .kv td { padding: 3px 8px 3px 0; vertical-align: top; }
    .kv .k { color: #6b7280; width: 110px; }
    .quote { font-size: 13px; color: {{ $navy }}; font-style: italic; border-left: 3px solid {{ $accent }}; padding-left: 10px; margin: 10px 0; }
    .dot { display: inline-block; width: 8px; height: 8px; border-radius: 4px; margin-right: 2px; }
    .dot-on { background: {{ $accent }}; }
    .dot-off { background: #d1d5db; }
    .empty { color: #9ca3af; font-style: italic; }
    .badge { font-size: 8px; background: #fde68a; color: #92400e; padding: 1px 5px; border-radius: 4px; }
    table { width: 100%; border-collapse: collapse; }
    .footer { position: fixed; bottom: 12px; left: 246px; right: 36px; font-size: 8px; color: #9ca3af; text-align: right; }
</style>
</head>
<body>
<div class="sidebar">
    @if ($photo)
        <img class="photo" src="{{ $photo }}" alt="photo">
    @else
        <div class="photo-ph">{{ mb_substr($identity['name'], 0, 1) }}</div>
    @endif
    <div class="side-name">{{ $identity['name'] }}</div>
    <div class="side-role">{{ $identity['position'] ?? '—' }}</div>

    <div class="side-h">Contact</div>
    @foreach (['Email' => $identity['email'], 'Phone' => $identity['phone'], 'Address' => $identity['address']] as $label => $value)
        <div class="side-row"><div class="side-label">{{ $label }}</div>{{ $value ?? '—' }}</div>
    @endforeach

    @if ($profile['interests'])
        <div class="side-h">Interests</div>
        @foreach ($profile['interests'] as $interest)<span class="chip">{{ $interest }}</span>@endforeach
    @endif

    @if ($profile['core_values'])
        <div class="side-h">Core Values</div>
        <div class="core-values">{!! $profile['core_values'] !!}</div>
    @endif
</div>

<div class="footer">{{ config('app.name') }} · Employee Profile · Generated {{ now()->format('M d, Y') }}</div>

<div class="main">
    {{-- Page 1: Personal --}}
    <div class="page">
        <span class="tag">{{ $identity['employee_number'] ?? '—' }} | EMPLOYEE PROFILE</span>
        <div class="eyebrow">Page 1 · Personal Details</div>
        <h1>{{ $identity['name'] }}</h1>
        <div class="role">{{ $identity['position'] ?? 'No position' }}</div>

        <table class="kv">
            <tr><td class="k">Employee ID</td><td>{{ $identity['employee_number'] ?? '—' }}</td><td class="k">Date Hired</td><td>{{ $identity['hire_date'] ?? '—' }}</td></tr>
            <tr><td class="k">Department</td><td>{{ $identity['department'] ?? '—' }}</td><td class="k">Reports To</td><td>{{ $identity['reports_to'] ?? '—' }}</td></tr>
            <tr><td class="k">Birthdate</td><td>{{ $identity['birthdate'] ?? '—' }}</td><td class="k">Civil Status</td><td>{{ $identity['civil_status'] ?? '—' }}</td></tr>
        </table>

        @if ($profile['personal_quote'])
            <div class="quote">“{{ $profile['personal_quote'] }}”</div>
        @endif

        <h2>About Me</h2>
        @if ($profile['about_me'])
            <div>{!! nl2br(e($profile['about_me'])) !!}</div>
        @else
            <div class="empty">Not written yet.</div>
        @endif

        <h2>Skills</h2>
        @forelse ($profile['skills'] as $skill)
            <table><tr>
                <td>{{ $skill['name'] }}</td>
                <td style="width:70px;text-align:right;">
                    @if ($skill['level'])
                        @for ($i = 1; $i <= 5; $i++)<span class="dot {{ $i <= $skill['level'] ? 'dot-on' : 'dot-off' }}"></span>@endfor
                    @endif
                </td>
            </tr></table>
        @empty
            <div class="empty">No skills recorded yet.</div>
        @endforelse
    </div>

    {{-- Page 2: Education --}}
    <div class="page">
        <div class="eyebrow">Page 2</div>
        <h2>Educational Background</h2>
        @forelse ($profile['educations'] as $education)
            <div class="card">
                <div class="card-title">{{ $education['course'] ?: $education['level'] }}</div>
                <div>{{ $education['school'] }}</div>
                <div class="muted">{{ $education['level'] }}@if ($education['period']) · {{ $education['period'] }}@endif @if ($education['year_graduated']) · Graduated {{ $education['year_graduated'] }}@endif</div>
                @if ($education['honors'])<div>Honors: {{ $education['honors'] }}</div>@endif
            </div>
        @empty
            <div class="empty">No education recorded yet.</div>
        @endforelse
    </div>

    {{-- Page 3: Work Experience --}}
    <div class="page">
        <div class="eyebrow">Page 3</div>
        <h2>Work Experience</h2>
        @forelse ($profile['work'] as $job)
            <div class="card">
                <div class="card-title">{{ $job['title'] }}</div>
                <div>{{ $job['organization'] }}</div>
                <div class="muted">{{ $job['period'] }}@if ($job['status']) · {{ $job['status'] }}@endif</div>
            </div>
        @empty
            <div class="empty">No work experience recorded yet.</div>
        @endforelse
    </div>

    {{-- Page 4: Trainings & Certificates --}}
    <div class="page">
        <div class="eyebrow">Page 4</div>
        <h2>Trainings</h2>
        @forelse ($profile['trainings'] as $training)
            <div class="card">
                <div class="card-title">{{ $training['title'] }}</div>
                <div class="muted">
                    {{ collect([$training['period'], $training['hours'] ? $training['hours'].' hrs' : null, $training['type'], $training['conducted_by']])->filter()->implode(' · ') }}
                </div>
            </div>
        @empty
            <div class="empty">No trainings recorded yet.</div>
        @endforelse

        <h2>Certificates &amp; Licenses</h2>
        @forelse ($profile['certificates'] as $certificate)
            <div class="card">
                <div class="card-title">{{ $certificate['title'] }}</div>
                <div class="muted">
                    {{ collect([$certificate['rating'] ? 'Rating '.$certificate['rating'] : null, $certificate['license_number'] ? 'License '.$certificate['license_number'] : null, $certificate['valid_until'] ? 'Valid until '.$certificate['valid_until'] : null])->filter()->implode(' · ') }}
                </div>
            </div>
        @empty
            <div class="empty">No certificates recorded yet.</div>
        @endforelse
    </div>

    {{-- Page 5: Achievements --}}
    <div class="page">
        <div class="eyebrow">Page 5</div>
        <h2>Achievements &amp; Accomplishments</h2>
        @forelse ($profile['awards'] as $award)
            <div class="card">
                <div class="card-title">{{ $award['title'] }} @unless ($award['is_published'])<span class="badge">Unpublished</span>@endunless</div>
                <div class="muted">{{ $award['period'] }}</div>
                @if ($award['citation'])<div>{{ $award['citation'] }}</div>@endif
            </div>
        @empty
            <div class="empty">No awards yet.</div>
        @endforelse

        @if ($profile['honors'])
            <h2>Academic Honors</h2>
            @foreach ($profile['honors'] as $honor)
                <div class="card">
                    <div class="card-title">{{ $honor['honors'] }}</div>
                    <div class="muted">{{ $honor['school'] }}@if ($honor['year']) · {{ $honor['year'] }}@endif</div>
                </div>
            @endforeach
        @endif
    </div>
</div>
</body>
</html>
```

- [ ] **Step 6: Run tests**

Run: `php artisan test --compact tests/Feature/Hr/EmployeeProfilePdfTest.php tests/Feature/Hr/StaffPdfTest.php`
Expected: PASS. Then open one generated PDF locally (log in as an admin, visit `admin/staff/{id}/pdf`) and check it is five pages with the sidebar on each.

- [ ] **Step 7: Pint and commit**

```bash
vendor/bin/pint --dirty --format agent
git add -A resources/views/reports app/Http/Controllers routes/web.php tests/Feature/Hr
git commit -m "feat: five-page employee profile pdf"
```

---

### Task 5: Profile props on both pages

**Files:**
- Modify: `app/Http/Controllers/Employee/My201FileController.php`, `app/Http/Controllers/Admin/StaffController.php`
- Test: `tests/Feature/Hr/EmployeeProfileTest.php` (append)

**Interfaces:**
- Produces Inertia props on both pages: `profile` (Task 2 shape), `profileEndpoints: {update: string, pdf: string}`, `canEditProfile: bool`.

- [ ] **Step 1: Write the failing tests** — append:

```php
use Inertia\Testing\AssertableInertia as Assert;

it('gives the employee their profile on the 201 page, published awards only', function (): void {
    $employee = Employee::factory()->create();
    Award::factory()->for($employee)->create(['is_published' => false]);

    $this->actingAs($employee->user)
        ->get(route('my.pds.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('employee-201/Show')
            ->has('profile.identity')
            ->has('profile.awards', 0)
            ->where('canEditProfile', true)
            ->where('profileEndpoints.update', route('my.profile.update', absolute: false))
        );
});

it('gives HR the profile on the staff page with every award', function (): void {
    $employee = Employee::factory()->create();
    Award::factory()->for($employee)->create(['is_published' => false]);
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->get(route('admin.staff.show', $employee))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/staff/Show')
            ->has('profile.awards', 1)
            ->where('profileEndpoints.pdf', route('admin.staff.pdf', $employee, absolute: false))
        );
});
```

(Put the `use Inertia\...` line with the other imports at the top of the file. Check how sibling tests compare endpoint URLs — `EmployeeFilePayload` endpoints may be absolute or relative; match that.)

- [ ] **Step 2: Run to verify failure**

Run: `php artisan test --compact --filter="profile on the"`
Expected: FAIL — prop `profile` missing.

- [ ] **Step 3: Implement** — in `My201FileController::show()` add to the render array:

```php
            // The designed summary of the same file. Published awards only:
            // what the company recognised publicly is what they see here.
            'profile' => EmployeeProfile::for($employee, false),
            'canEditProfile' => $request->user()->can('updateProfile', $employee),
            'profileEndpoints' => [
                'update' => route('my.profile.update', absolute: false),
                'pdf' => route('my.profile.pdf', absolute: false),
            ],
```

In `StaffController::show()` add:

```php
            // HR sees every award, unpublished ones flagged.
            'profile' => EmployeeProfile::for($employee, true),
            'canEditProfile' => true,
            'profileEndpoints' => [
                'update' => route('admin.staff.profile.update', $employee, absolute: false),
                'pdf' => route('admin.staff.pdf', $employee, absolute: false),
            ],
```

Import `App\Support\EmployeeProfile` in both.

- [ ] **Step 4: Run tests**

Run: `php artisan test --compact tests/Feature/Hr/EmployeeProfileTest.php tests/Feature/Hr/StaffTest.php tests/Feature/Hr/AdminStaff201Test.php`
Expected: PASS.

- [ ] **Step 5: Pint and commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Http/Controllers tests/Feature/Hr/EmployeeProfileTest.php
git commit -m "feat: profile data on the staff and 201 pages"
```

---

### Task 6: The Profile tab (Vue)

Activate `inertia-vue-development`, `shadcn-vue-development`, `tailwindcss-development`, and `wayfinder-development` skills before this task.

**Files:**
- Create: `resources/js/types/employee-profile.ts`, `resources/js/components/employee-profile/SkillLevel.vue`, `resources/js/components/employee-profile/EditProfileDialog.vue`, `resources/js/components/employee-profile/EmployeeProfile.vue`
- Modify: `resources/js/pages/employee-201/Show.vue`, `resources/js/pages/admin/staff/Show.vue`

**Interfaces:**
- Consumes: Task 5 props.
- Produces: `<EmployeeProfile :profile :endpoints :can-edit />`.

- [ ] **Step 1: Types** — `resources/js/types/employee-profile.ts`:

```ts
export type EmployeeProfileData = {
    identity: {
        name: string;
        photo: string | null;
        position: string | null;
        department: string | null;
        employee_number: string | null;
        hire_date: string | null;
        reports_to: string | null;
        email: string | null;
        phone: string | null;
        address: string | null;
        birthdate: string | null;
        civil_status: string | null;
    };
    about_me: string | null;
    personal_quote: string | null;
    interests: string[];
    skills: { id: number; name: string; level: number | null }[];
    core_values: string | null;
    educations: {
        id: number;
        level: string | null;
        school: string | null;
        course: string | null;
        period: string | null;
        year_graduated: string | null;
        honors: string | null;
    }[];
    work: {
        key: string;
        title: string | null;
        organization: string | null;
        period: string | null;
        status: string | null;
        is_current_company: boolean;
    }[];
    trainings: {
        id: number;
        title: string | null;
        period: string | null;
        hours: number | string | null;
        type: string | null;
        conducted_by: string | null;
    }[];
    certificates: {
        id: number;
        title: string | null;
        rating: string | null;
        license_number: string | null;
        valid_until: string | null;
    }[];
    awards: {
        id: number;
        title: string;
        period: string;
        citation: string | null;
        is_published: boolean;
    }[];
    honors: {
        id: number;
        school: string | null;
        honors: string;
        year: string | null;
    }[];
};

export type EmployeeProfileEndpoints = { update: string; pdf: string };
```

- [ ] **Step 2: `SkillLevel.vue`**

```vue
<script setup lang="ts">
defineProps<{ level: number | null }>();
</script>

<template>
    <span
        v-if="level"
        class="inline-flex gap-1"
        :aria-label="`Level ${level} of 5`"
    >
        <span
            v-for="dot in 5"
            :key="dot"
            class="size-2.5 rounded-full"
            :class="dot <= level ? 'bg-primary' : 'bg-muted'"
        />
    </span>
</template>
```

- [ ] **Step 3: `EditProfileDialog.vue`**

```vue
<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { EmployeeProfileData } from '@/types/employee-profile';

const props = defineProps<{
    profile: EmployeeProfileData;
    endpoint: string;
}>();

const open = defineModel<boolean>('open', { required: true });

const form = useForm({
    about_me: props.profile.about_me ?? '',
    personal_quote: props.profile.personal_quote ?? '',
    interests: [...props.profile.interests],
    skills: props.profile.skills.map((skill) => ({
        id: skill.id,
        level: skill.level,
    })),
});

const newInterest = ref('');

function addInterest(): void {
    const value = newInterest.value.trim();

    if (value !== '' && form.interests.length < 10) {
        form.interests.push(value);
    }

    newInterest.value = '';
}

function skillName(id: number): string {
    return props.profile.skills.find((skill) => skill.id === id)?.name ?? '';
}

function submit(): void {
    form.put(props.endpoint, {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Edit profile</DialogTitle>
                <DialogDescription>
                    How you describe yourself on your profile. This is not part
                    of the certified 201 File, so you can change it any time.
                </DialogDescription>
            </DialogHeader>

            <form class="flex flex-col gap-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="about-me">About me</Label>
                    <Textarea
                        id="about-me"
                        v-model="form.about_me"
                        rows="4"
                        maxlength="2000"
                    />
                    <InputError :message="form.errors.about_me" />
                </div>

                <div class="grid gap-2">
                    <Label for="personal-quote">Personal quote</Label>
                    <Input
                        id="personal-quote"
                        v-model="form.personal_quote"
                        maxlength="255"
                    />
                    <InputError :message="form.errors.personal_quote" />
                </div>

                <div class="grid gap-2">
                    <Label for="new-interest">Interests</Label>
                    <div class="flex flex-wrap gap-2">
                        <span
                            v-for="(interest, index) in form.interests"
                            :key="interest"
                            class="inline-flex items-center gap-1 rounded-full bg-muted px-3 py-1 text-sm"
                        >
                            {{ interest }}
                            <button
                                type="button"
                                class="cursor-pointer text-muted-foreground hover:text-foreground"
                                :aria-label="`Remove ${interest}`"
                                @click="form.interests.splice(index, 1)"
                            >
                                <X class="size-3" />
                            </button>
                        </span>
                    </div>
                    <div class="flex gap-2">
                        <Input
                            id="new-interest"
                            v-model="newInterest"
                            maxlength="40"
                            placeholder="e.g. Photography"
                            :disabled="form.interests.length >= 10"
                            @keydown.enter.prevent="addInterest"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            :disabled="form.interests.length >= 10"
                            @click="addInterest"
                        >
                            Add
                        </Button>
                    </div>
                    <InputError :message="form.errors.interests" />
                </div>

                <div v-if="form.skills.length" class="grid gap-2">
                    <Label>Skill level</Label>
                    <p class="text-xs text-muted-foreground">
                        Add or rename skills on the Information Sheet.
                    </p>
                    <div
                        v-for="(skill, index) in form.skills"
                        :key="skill.id"
                        class="flex items-center justify-between gap-3"
                    >
                        <span class="text-sm">{{ skillName(skill.id) }}</span>
                        <div class="flex gap-1">
                            <button
                                v-for="level in 5"
                                :key="level"
                                type="button"
                                class="size-5 cursor-pointer rounded-full border"
                                :class="
                                    skill.level && level <= skill.level
                                        ? 'border-primary bg-primary'
                                        : 'border-muted-foreground/30 bg-muted'
                                "
                                :aria-label="`Set ${skillName(skill.id)} to ${level}`"
                                @click="
                                    form.skills[index].level =
                                        skill.level === level ? null : level
                                "
                            />
                        </div>
                    </div>
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                    >
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        Save profile
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
```

- [ ] **Step 4: `EmployeeProfile.vue`** — single root; brand navy sidebar via `bg-[#0b2545]` (match the PDF and the existing `#0b2545` brand colour in `reports/*.blade.php`); content in cards; one column on mobile, `lg:grid-cols-[300px_minmax(0,1fr)]` on desktop.

```vue
<script setup lang="ts">
import {
    Award,
    Briefcase,
    Download,
    GraduationCap,
    Mail,
    MapPin,
    Pencil,
    Phone,
    ScrollText,
    UserRound,
} from 'lucide-vue-next';
import { ref } from 'vue';
import EditProfileDialog from '@/components/employee-profile/EditProfileDialog.vue';
import SkillLevel from '@/components/employee-profile/SkillLevel.vue';
import StaffAvatar from '@/components/StaffAvatar.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type {
    EmployeeProfileData,
    EmployeeProfileEndpoints,
} from '@/types/employee-profile';

const props = defineProps<{
    profile: EmployeeProfileData;
    endpoints: EmployeeProfileEndpoints;
    canEdit: boolean;
}>();

const editing = ref(false);

const facts = [
    { label: 'Employee ID', value: props.profile.identity.employee_number },
    { label: 'Date Hired', value: props.profile.identity.hire_date },
    { label: 'Department', value: props.profile.identity.department },
    { label: 'Reports To', value: props.profile.identity.reports_to },
    { label: 'Birthdate', value: props.profile.identity.birthdate },
    { label: 'Civil Status', value: props.profile.identity.civil_status },
];
</script>

<template>
    <div
        class="grid overflow-hidden rounded-2xl border bg-card lg:grid-cols-[300px_minmax(0,1fr)]"
    >
        <!-- Sidebar -->
        <aside class="flex flex-col gap-6 bg-[#0b2545] p-6 text-slate-100">
            <div class="flex flex-col items-center gap-3 text-center">
                <StaffAvatar
                    :name="profile.identity.name"
                    :photo="profile.identity.photo"
                    size="size-36 ring-4 ring-sky-400/70 text-3xl"
                />
                <div>
                    <p class="text-lg font-bold text-white">
                        {{ profile.identity.name }}
                    </p>
                    <p class="text-sm text-sky-300">
                        {{ profile.identity.position ?? 'No position' }}
                    </p>
                </div>
            </div>

            <section>
                <h3
                    class="mb-3 border-b border-white/20 pb-1 text-xs font-bold tracking-wider text-white uppercase"
                >
                    Contact
                </h3>
                <ul class="flex flex-col gap-2 text-sm break-words">
                    <li class="flex items-start gap-2">
                        <Mail class="mt-0.5 size-4 shrink-0 text-sky-300" />
                        {{ profile.identity.email ?? '—' }}
                    </li>
                    <li class="flex items-start gap-2">
                        <Phone class="mt-0.5 size-4 shrink-0 text-sky-300" />
                        {{ profile.identity.phone ?? '—' }}
                    </li>
                    <li class="flex items-start gap-2">
                        <MapPin class="mt-0.5 size-4 shrink-0 text-sky-300" />
                        {{ profile.identity.address ?? '—' }}
                    </li>
                </ul>
            </section>

            <section v-if="profile.interests.length">
                <h3
                    class="mb-3 border-b border-white/20 pb-1 text-xs font-bold tracking-wider text-white uppercase"
                >
                    Interests
                </h3>
                <div class="flex flex-wrap gap-2">
                    <span
                        v-for="interest in profile.interests"
                        :key="interest"
                        class="rounded-full bg-white/10 px-3 py-1 text-xs"
                    >
                        {{ interest }}
                    </span>
                </div>
            </section>

            <section v-if="profile.core_values">
                <h3
                    class="mb-3 border-b border-white/20 pb-1 text-xs font-bold tracking-wider text-white uppercase"
                >
                    Core Values
                </h3>
                <!-- Sanitized on save by CompanyProfileController (Purify). -->
                <div
                    class="rich-text text-sm text-slate-200"
                    v-html="profile.core_values"
                />
            </section>
        </aside>

        <!-- Main -->
        <div class="flex min-w-0 flex-col gap-6 p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p
                        class="text-xs font-bold tracking-wider text-primary uppercase"
                    >
                        {{ profile.identity.employee_number ?? '—' }} · Employee
                        Profile
                    </p>
                    <h2 class="text-2xl font-bold sm:text-3xl">
                        {{ profile.identity.name }}
                    </h2>
                    <p class="text-primary">
                        {{ profile.identity.position ?? 'No position' }}
                    </p>
                </div>
                <div class="flex gap-2">
                    <Button
                        v-if="canEdit"
                        variant="outline"
                        size="sm"
                        @click="editing = true"
                    >
                        <Pencil class="size-4" /> Edit profile
                    </Button>
                    <Button as-child size="sm">
                        <a :href="endpoints.pdf" target="_blank" rel="noopener">
                            <Download class="size-4" /> Download PDF
                        </a>
                    </Button>
                </div>
            </div>

            <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <div v-for="fact in facts" :key="fact.label">
                    <dt class="text-xs text-muted-foreground">
                        {{ fact.label }}
                    </dt>
                    <dd class="text-sm font-medium">{{ fact.value ?? '—' }}</dd>
                </div>
            </dl>

            <blockquote
                v-if="profile.personal_quote"
                class="border-l-4 border-primary pl-4 text-lg text-primary italic"
            >
                “{{ profile.personal_quote }}”
            </blockquote>

            <!-- 1. Personal -->
            <section class="grid gap-6 md:grid-cols-2">
                <div>
                    <h3
                        class="mb-2 flex items-center gap-2 text-sm font-bold tracking-wider uppercase"
                    >
                        <UserRound class="size-4 text-primary" /> About Me
                    </h3>
                    <p
                        v-if="profile.about_me"
                        class="text-sm whitespace-pre-line"
                    >
                        {{ profile.about_me }}
                    </p>
                    <p v-else class="text-sm text-muted-foreground italic">
                        Not written yet.
                    </p>
                </div>
                <div>
                    <h3 class="mb-2 text-sm font-bold tracking-wider uppercase">
                        Skills
                    </h3>
                    <ul v-if="profile.skills.length" class="flex flex-col gap-2">
                        <li
                            v-for="skill in profile.skills"
                            :key="skill.id"
                            class="flex items-center justify-between gap-3 text-sm"
                        >
                            {{ skill.name }}
                            <SkillLevel :level="skill.level" />
                        </li>
                    </ul>
                    <p v-else class="text-sm text-muted-foreground italic">
                        No skills recorded yet.
                    </p>
                </div>
            </section>

            <!-- 2. Education -->
            <section class="rounded-xl bg-muted/50 p-5">
                <h3
                    class="mb-3 flex items-center gap-2 text-sm font-bold tracking-wider uppercase"
                >
                    <GraduationCap class="size-4 text-primary" /> Educational
                    Background
                </h3>
                <ul v-if="profile.educations.length" class="grid gap-3 md:grid-cols-2">
                    <li
                        v-for="education in profile.educations"
                        :key="education.id"
                        class="rounded-lg bg-card p-3 text-sm"
                    >
                        <p class="font-semibold">
                            {{ education.course || education.level }}
                        </p>
                        <p>{{ education.school }}</p>
                        <p class="text-muted-foreground">
                            {{ education.level }}
                            <template v-if="education.period">
                                · {{ education.period }}</template
                            >
                        </p>
                        <p v-if="education.honors" class="text-primary">
                            {{ education.honors }}
                        </p>
                    </li>
                </ul>
                <p v-else class="text-sm text-muted-foreground italic">
                    No education recorded yet.
                </p>
            </section>

            <!-- 3. Work Experience -->
            <section class="rounded-xl bg-muted/50 p-5">
                <h3
                    class="mb-3 flex items-center gap-2 text-sm font-bold tracking-wider uppercase"
                >
                    <Briefcase class="size-4 text-primary" /> Work Experience
                </h3>
                <ol
                    v-if="profile.work.length"
                    class="relative flex flex-col gap-4 border-l-2 border-primary/30 pl-5"
                >
                    <li v-for="job in profile.work" :key="job.key" class="relative">
                        <span
                            class="absolute top-1 -left-[27px] size-3 rounded-full border-2 border-card bg-primary"
                        />
                        <p class="text-sm font-semibold">
                            {{ job.title }}
                            <Badge
                                v-if="job.is_current_company"
                                variant="secondary"
                                class="ml-1"
                                >Current</Badge
                            >
                        </p>
                        <p class="text-sm">{{ job.organization }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ job.period }}
                            <template v-if="job.status"> · {{ job.status }}</template>
                        </p>
                    </li>
                </ol>
                <p v-else class="text-sm text-muted-foreground italic">
                    No work experience recorded yet.
                </p>
            </section>

            <!-- 4. Trainings & Certificates -->
            <section class="rounded-xl bg-muted/50 p-5">
                <h3
                    class="mb-3 flex items-center gap-2 text-sm font-bold tracking-wider uppercase"
                >
                    <ScrollText class="size-4 text-primary" /> Trainings &amp;
                    Certificates
                </h3>
                <div
                    v-if="profile.trainings.length || profile.certificates.length"
                    class="grid gap-3 md:grid-cols-2"
                >
                    <div
                        v-for="training in profile.trainings"
                        :key="`t-${training.id}`"
                        class="rounded-lg bg-card p-3 text-sm"
                    >
                        <p class="font-semibold">{{ training.title }}</p>
                        <p class="text-muted-foreground">
                            {{
                                [
                                    training.period,
                                    training.hours ? `${training.hours} hrs` : null,
                                    training.type,
                                    training.conducted_by,
                                ]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </p>
                    </div>
                    <div
                        v-for="certificate in profile.certificates"
                        :key="`c-${certificate.id}`"
                        class="rounded-lg bg-card p-3 text-sm"
                    >
                        <p class="font-semibold">{{ certificate.title }}</p>
                        <p class="text-muted-foreground">
                            {{
                                [
                                    certificate.rating
                                        ? `Rating ${certificate.rating}`
                                        : null,
                                    certificate.license_number
                                        ? `License ${certificate.license_number}`
                                        : null,
                                    certificate.valid_until
                                        ? `Valid until ${certificate.valid_until}`
                                        : null,
                                ]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </p>
                    </div>
                </div>
                <p v-else class="text-sm text-muted-foreground italic">
                    No trainings or certificates recorded yet.
                </p>
            </section>

            <!-- 5. Achievements -->
            <section class="rounded-xl bg-muted/50 p-5">
                <h3
                    class="mb-3 flex items-center gap-2 text-sm font-bold tracking-wider uppercase"
                >
                    <Award class="size-4 text-primary" /> Achievements &amp;
                    Accomplishments
                </h3>
                <div
                    v-if="profile.awards.length || profile.honors.length"
                    class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <div
                        v-for="award in profile.awards"
                        :key="`a-${award.id}`"
                        class="rounded-lg bg-card p-3 text-sm"
                    >
                        <p class="font-semibold">
                            {{ award.title }}
                            <Badge
                                v-if="!award.is_published"
                                variant="outline"
                                class="ml-1"
                                >Unpublished</Badge
                            >
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ award.period }}
                        </p>
                        <p v-if="award.citation" class="mt-1">
                            {{ award.citation }}
                        </p>
                    </div>
                    <div
                        v-for="honor in profile.honors"
                        :key="`h-${honor.id}`"
                        class="rounded-lg bg-card p-3 text-sm"
                    >
                        <p class="font-semibold">{{ honor.honors }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ honor.school }}
                            <template v-if="honor.year"> · {{ honor.year }}</template>
                        </p>
                    </div>
                </div>
                <p v-else class="text-sm text-muted-foreground italic">
                    No awards yet.
                </p>
            </section>
        </div>

        <EditProfileDialog
            v-if="canEdit && editing"
            v-model:open="editing"
            :profile="profile"
            :endpoint="endpoints.update"
        />
    </div>
</template>
```

(The dialog is mounted only while open, so its form re-seeds from fresh props each time it opens.)

- [ ] **Step 5: Wire the tabs**

`resources/js/pages/employee-201/Show.vue`: import `EmployeeProfile` and the types; add to `defineProps`:

```ts
    profile: EmployeeProfileData;
    profileEndpoints: EmployeeProfileEndpoints;
    canEditProfile: boolean;
```

Change `<Tabs default-value="201">` to `default-value="profile"`, add as the first trigger `<TabsTrigger value="profile" class="cursor-pointer">Profile</TabsTrigger>` and the content:

```vue
            <TabsContent value="profile">
                <EmployeeProfile
                    :profile="profile"
                    :endpoints="profileEndpoints"
                    :can-edit="canEditProfile"
                />
            </TabsContent>
```

`resources/js/pages/admin/staff/Show.vue`: same three props, prepend `{ key: 'profile', label: 'Profile' }` to `tabs`, set `const activeTab = ref<string>('profile');`, and add the same `<TabsContent value="profile">` block before `<!-- EMPLOYMENT -->`.

- [ ] **Step 6: Generate routes, type-check, lint, build**

```bash
php artisan wayfinder:generate --no-interaction
npm run types:check
npm run lint
npm run format
npm run build
```

Expected: all clean.

- [ ] **Step 7: See it** — use the `run` skill / Chrome to open `/my/201-file` and `/admin/staff/{id}`, check the Profile tab on desktop and phone width, open Edit profile, save, and download the PDF.

- [ ] **Step 8: Commit**

```bash
git add resources/js
git commit -m "feat: designed Profile tab for HR and the employee"
```

---

### Task 7: Rules and graph

- [ ] **Step 1:** Record the rule with the Boost `record-rule` tool — glob `app/Support/EmployeeProfile.php, app/Http/Controllers/Employee/EmployeeProfileController.php, resources/js/components/employee-profile/**`, title "Profile self-description ignores the 201 lock", note: "about_me, personal_quote, interests and employee_skills.level are self-description, edited via updateProfile which skips ownerCanEditFile(); never route them through update or LogsFileHistory. Screen and PDF both read EmployeeProfile::for(); employees get published awards only."
- [ ] **Step 2:** `php artisan test --compact tests/Feature/Hr` — full HR suite green.
- [ ] **Step 3:** `graphify update .`
- [ ] **Step 4:** Commit `.ai/rules` changes: `git commit -m "docs: rule for the employee profile"`.
