# Careers & Applications Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Let the public browse job postings on the marketing site and apply with a resume PDF, and let HR manage postings and review applicants (with extracted resume text) inside the admin area.

**Architecture:** Standard Laravel + Inertia (Vue 3) feature. Three new tables (`job_postings`, `job_applications`, `job_application_notes`). Public controller renders marketing pages and accepts throttled applications; admin controllers handle posting CRUD (with server-side HTML sanitization of a TipTap body + optional banner image) and applicant review. Resume PDFs live on the private `local` disk; banner images on the `public` disk. Resume text is extracted synchronously and failure-safe.

**Tech Stack:** PHP 8.4, Laravel, Inertia v3, Vue 3, Tailwind v4, Pest v4. New deps: `smalot/pdfparser`, `stevebauman/purify`, TipTap (`@tiptap/vue-3`, `@tiptap/pm`, `@tiptap/starter-kit`, `@tiptap/extension-link`).

## Global Constraints

- PHP: curly braces on all control structures; constructor property promotion; explicit return types and param type hints; PHPDoc array shapes.
- Use `php artisan make:` generators for new files; pass `--no-interaction`.
- Follow existing conventions exactly — mirror `PositionController`/`PartnerLogoController`, `StorePositionRequest`, `Position` model/factory, `positions/Index.vue`.
- Admin routes live under the existing `admin` middleware group (`is_admin` gate) with the `admin.` name prefix.
- Resume files: private `local` disk under `resumes/`. Banner images: `public` disk under `job-banners/`, stored as `/storage/...` (mirror `PartnerLogoController`).
- Enum keys use TitleCase; `ApplicationStatus` mirrors `App\Enums\UserRole`.
- After any PHP change: run `vendor/bin/pint --dirty --format agent`.
- Every task ends green: run the task's tests with `php artisan test --compact --filter=...`.
- Frontend tasks are verified with `npm run build` (this project has no Vue unit tests; the Inertia contract is covered by the backend feature tests).

---

## File Structure

**New — backend**
- `app/Enums/ApplicationStatus.php`
- `database/migrations/xxxx_create_job_postings_table.php`
- `database/migrations/xxxx_create_job_applications_table.php`
- `database/migrations/xxxx_create_job_application_notes_table.php`
- `app/Models/JobPosting.php`, `app/Models/JobApplication.php`, `app/Models/JobApplicationNote.php`
- `database/factories/JobPostingFactory.php`, `JobApplicationFactory.php`, `JobApplicationNoteFactory.php`
- `app/Services/ResumeTextExtractor.php`
- `app/Http/Controllers/CareerController.php` (public)
- `app/Http/Requests/StoreJobApplicationRequest.php`
- `app/Http/Requests/StoreJobPostingRequest.php`, `UpdateJobPostingRequest.php`
- `app/Http/Controllers/Admin/JobApplicationController.php`
- `app/Http/Requests/StoreJobApplicationNoteRequest.php`, `UpdateJobApplicationStatusRequest.php`
- `app/Mail/NewJobApplicationMail.php` + `resources/views/mail/job-applications/new.blade.php`

**New — frontend**
- `resources/js/components/RichTextEditor.vue`
- `resources/js/pages/public/Careers/Index.vue`, `resources/js/pages/public/Careers/Show.vue`
- `resources/js/pages/admin/applications/Index.vue`, `resources/js/pages/admin/applications/Show.vue`

**Modified**
- `app/Http/Controllers/Admin/CareerController.php` (placeholder → postings CRUD)
- `resources/js/pages/admin/careers/Index.vue` (placeholder → postings CRUD UI)
- `routes/web.php`, `resources/js/components/AppSidebar.vue`, `resources/js/layouts/MarketingLayout.vue`
- `composer.json`, `package.json`, `config/purify.php` (published)

---

## Task 1: Install dependencies & publish config

**Files:**
- Modify: `composer.json`, `package.json`
- Create: `config/purify.php` (via publish)

- [ ] **Step 1: Install Composer packages**

Run:
```bash
composer require smalot/pdfparser stevebauman/purify
```
Expected: both install; `composer.json` gains `"smalot/pdfparser"` and `"stevebauman/purify"`.

- [ ] **Step 2: Publish the Purify config**

Run:
```bash
php artisan vendor:publish --tag="purify-config" --no-interaction
```
Expected: creates `config/purify.php`. (The default config already strips `<script>`, `<iframe>`, and `on*` handlers — no edits needed.)

- [ ] **Step 3: Install TipTap npm packages**

Run:
```bash
npm install @tiptap/vue-3 @tiptap/pm @tiptap/starter-kit @tiptap/extension-link
```
Expected: `package.json` `dependencies` gains the four `@tiptap/*` entries.

- [ ] **Step 4: Verify autoload + build still work**

Run:
```bash
composer dump-autoload && npm run build
```
Expected: no errors.

- [ ] **Step 5: Commit**

```bash
git add composer.json composer.lock package.json package-lock.json config/purify.php
git commit -m "chore: add pdfparser, purify, and tiptap dependencies"
```

---

## Task 2: Enum, migrations, models, factories

**Files:**
- Create: `app/Enums/ApplicationStatus.php`
- Create: 3 migrations, 3 models, 3 factories (paths above)
- Test: `tests/Feature/Hr/CareerModelTest.php`

**Interfaces:**
- Produces:
  - `ApplicationStatus` (string enum): `New='new'`, `Reviewing='reviewing'`, `Shortlisted='shortlisted'`, `Rejected='rejected'`, `Hired='hired'`; method `label(): string`.
  - `JobPosting` fillable: `title, slug, department_id, location, employment_type, description, banner_path, is_published, published_at, closes_at, created_by`. Casts: `is_published:boolean`, `published_at:datetime`, `closes_at:date`. Relations: `department()`, `creator()`, `applications()`. Scope: `scopeOpen()`.
  - `JobApplication` fillable: `job_posting_id, full_name, email, phone, linkedin_url, portfolio_url, expected_salary, available_from, resume_path, extracted_text, status, ip_address, user_agent`. Casts: `status:ApplicationStatus`, `available_from:date`. Relations: `jobPosting()`, `notes()`.
  - `JobApplicationNote` fillable: `job_application_id, user_id, body`. Relations: `jobApplication()`, `author()`.

- [ ] **Step 1: Create the enum**

Create `app/Enums/ApplicationStatus.php`:
```php
<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case New = 'new';
    case Reviewing = 'reviewing';
    case Shortlisted = 'shortlisted';
    case Rejected = 'rejected';
    case Hired = 'hired';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Reviewing => 'Reviewing',
            self::Shortlisted => 'Shortlisted',
            self::Rejected => 'Rejected',
            self::Hired => 'Hired',
        };
    }
}
```

- [ ] **Step 2: Generate the migrations**

Run:
```bash
php artisan make:migration create_job_postings_table --no-interaction
php artisan make:migration create_job_applications_table --no-interaction
php artisan make:migration create_job_application_notes_table --no-interaction
```

- [ ] **Step 3: Fill the `job_postings` migration**

In the generated `*_create_job_postings_table.php`, set `up()`:
```php
Schema::create('job_postings', function (Blueprint $table) {
    $table->id();
    $table->string('title');
    $table->string('slug')->unique();
    $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
    $table->string('location')->nullable();
    $table->string('employment_type')->default('Full-time');
    $table->longText('description');
    $table->string('banner_path')->nullable();
    $table->boolean('is_published')->default(false);
    $table->timestamp('published_at')->nullable();
    $table->date('closes_at')->nullable();
    $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
    $table->timestamps();
});
```
`down()`: `Schema::dropIfExists('job_postings');`

- [ ] **Step 4: Fill the `job_applications` migration**

```php
Schema::create('job_applications', function (Blueprint $table) {
    $table->id();
    $table->foreignId('job_posting_id')->constrained()->cascadeOnDelete();
    $table->string('full_name');
    $table->string('email');
    $table->string('phone');
    $table->string('linkedin_url')->nullable();
    $table->string('portfolio_url')->nullable();
    $table->string('expected_salary')->nullable();
    $table->date('available_from')->nullable();
    $table->string('resume_path');
    $table->longText('extracted_text')->nullable();
    $table->string('status')->default('new');
    $table->string('ip_address')->nullable();
    $table->string('user_agent')->nullable();
    $table->timestamps();
});
```
`down()`: `Schema::dropIfExists('job_applications');`

- [ ] **Step 5: Fill the `job_application_notes` migration**

```php
Schema::create('job_application_notes', function (Blueprint $table) {
    $table->id();
    $table->foreignId('job_application_id')->constrained()->cascadeOnDelete();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->text('body');
    $table->timestamps();
});
```
`down()`: `Schema::dropIfExists('job_application_notes');`

- [ ] **Step 6: Create the models**

`app/Models/JobPosting.php`:
```php
<?php

namespace App\Models;

use Database\Factories\JobPostingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'title',
    'slug',
    'department_id',
    'location',
    'employment_type',
    'description',
    'banner_path',
    'is_published',
    'published_at',
    'closes_at',
    'created_by',
])]
class JobPosting extends Model
{
    /** @use HasFactory<JobPostingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'closes_at' => 'date',
        ];
    }

    /**
     * Published postings that have not closed.
     *
     * @param  Builder<JobPosting>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->where('is_published', true)
            ->where(function (Builder $q): void {
                $q->whereNull('closes_at')->orWhereDate('closes_at', '>=', now());
            });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<JobApplication, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }
}
```

`app/Models/JobApplication.php`:
```php
<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Database\Factories\JobApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'job_posting_id',
    'full_name',
    'email',
    'phone',
    'linkedin_url',
    'portfolio_url',
    'expected_salary',
    'available_from',
    'resume_path',
    'extracted_text',
    'status',
    'ip_address',
    'user_agent',
])]
class JobApplication extends Model
{
    /** @use HasFactory<JobApplicationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'available_from' => 'date',
        ];
    }

    /**
     * @return BelongsTo<JobPosting, $this>
     */
    public function jobPosting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class);
    }

    /**
     * @return HasMany<JobApplicationNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(JobApplicationNote::class)->latest();
    }
}
```

`app/Models/JobApplicationNote.php`:
```php
<?php

namespace App\Models;

use Database\Factories\JobApplicationNoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'job_application_id',
    'user_id',
    'body',
])]
class JobApplicationNote extends Model
{
    /** @use HasFactory<JobApplicationNoteFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<JobApplication, $this>
     */
    public function jobApplication(): BelongsTo
    {
        return $this->belongsTo(JobApplication::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
```

- [ ] **Step 7: Create the factories**

`database/factories/JobPostingFactory.php`:
```php
<?php

namespace Database\Factories;

use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<JobPosting>
 */
class JobPostingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->jobTitle();

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 100000),
            'department_id' => null,
            'location' => fake()->randomElement(['Remote', 'Manila', 'Cebu']),
            'employment_type' => 'Full-time',
            'description' => '<p>'.fake()->paragraph().'</p>',
            'banner_path' => null,
            'is_published' => true,
            'published_at' => now(),
            'closes_at' => null,
            'created_by' => User::factory(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['is_published' => false, 'published_at' => null]);
    }

    public function closed(): static
    {
        return $this->state(fn (): array => ['closes_at' => now()->subDay()->toDateString()]);
    }
}
```

`database/factories/JobApplicationFactory.php`:
```php
<?php

namespace Database\Factories;

use App\Enums\ApplicationStatus;
use App\Models\JobApplication;
use App\Models\JobPosting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobApplication>
 */
class JobApplicationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'job_posting_id' => JobPosting::factory(),
            'full_name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'linkedin_url' => null,
            'portfolio_url' => null,
            'expected_salary' => fake()->numerify('##,###'),
            'available_from' => now()->addWeek()->toDateString(),
            'resume_path' => 'resumes/'.fake()->uuid().'.pdf',
            'extracted_text' => fake()->paragraph(),
            'status' => ApplicationStatus::New,
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
        ];
    }
}
```

`database/factories/JobApplicationNoteFactory.php`:
```php
<?php

namespace Database\Factories;

use App\Models\JobApplication;
use App\Models\JobApplicationNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobApplicationNote>
 */
class JobApplicationNoteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'job_application_id' => JobApplication::factory(),
            'user_id' => User::factory(),
            'body' => fake()->sentence(),
        ];
    }
}
```

- [ ] **Step 8: Write the model/migration test**

Create `tests/Feature/Hr/CareerModelTest.php`:
```php
<?php

use App\Enums\ApplicationStatus;
use App\Models\JobApplication;
use App\Models\JobApplicationNote;
use App\Models\JobPosting;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('open scope returns only published, non-closed postings', function () {
    $open = JobPosting::factory()->create();
    JobPosting::factory()->draft()->create();
    JobPosting::factory()->closed()->create();

    $results = JobPosting::query()->open()->get();

    expect($results)->toHaveCount(1)
        ->and($results->first()->id)->toBe($open->id);
});

test('a posting has applications and each application has notes', function () {
    $application = JobApplication::factory()->create();
    JobApplicationNote::factory()->create(['job_application_id' => $application->id]);

    expect($application->jobPosting)->toBeInstanceOf(JobPosting::class)
        ->and($application->notes)->toHaveCount(1)
        ->and($application->status)->toBe(ApplicationStatus::New);
});

test('slug is the route key', function () {
    $posting = JobPosting::factory()->create(['slug' => 'senior-agent']);

    expect($posting->getRouteKey())->toBe('senior-agent');
});
```

- [ ] **Step 9: Run migrations & tests**

Run:
```bash
php artisan migrate --no-interaction
php artisan test --compact --filter=CareerModelTest
```
Expected: migrations run; 3 tests PASS.

- [ ] **Step 10: Pint + commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Enums app/Models database/migrations database/factories tests/Feature/Hr/CareerModelTest.php
git commit -m "feat: add job posting, application, and note models"
```

---

## Task 3: ResumeTextExtractor service

**Files:**
- Create: `app/Services/ResumeTextExtractor.php`
- Test: `tests/Feature/Hr/ResumeTextExtractorTest.php`

**Interfaces:**
- Produces: `ResumeTextExtractor::extract(string $absolutePath): ?string` — trimmed text, or `null` on any failure.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Hr/ResumeTextExtractorTest.php`:
```php
<?php

use App\Services\ResumeTextExtractor;
use Barryvdh\DomPDF\Facade\Pdf;

test('it extracts text from a real pdf', function () {
    $pdf = Pdf::loadHTML('<p>Known Resume Text 12345</p>')->output();
    $path = tempnam(sys_get_temp_dir(), 'resume').'.pdf';
    file_put_contents($path, $pdf);

    $text = app(ResumeTextExtractor::class)->extract($path);

    unlink($path);

    expect($text)->toContain('Known Resume Text 12345');
});

test('it returns null for a non-pdf file', function () {
    $path = tempnam(sys_get_temp_dir(), 'junk').'.pdf';
    file_put_contents($path, 'this is not a pdf');

    $text = app(ResumeTextExtractor::class)->extract($path);

    unlink($path);

    expect($text)->toBeNull();
});

test('it returns null for a missing file', function () {
    expect(app(ResumeTextExtractor::class)->extract('/no/such/file.pdf'))->toBeNull();
});
```

- [ ] **Step 2: Run it to confirm failure**

Run: `php artisan test --compact --filter=ResumeTextExtractorTest`
Expected: FAIL — `Class "App\Services\ResumeTextExtractor" not found`.

- [ ] **Step 3: Implement the service**

Create `app/Services/ResumeTextExtractor.php`:
```php
<?php

namespace App\Services;

use Smalot\PdfParser\Parser;
use Throwable;

class ResumeTextExtractor
{
    public function __construct(private Parser $parser = new Parser) {}

    /**
     * Extract the plain text of a PDF resume, or null if it cannot be parsed.
     */
    public function extract(string $absolutePath): ?string
    {
        try {
            $text = trim($this->parser->parseFile($absolutePath)->getText());

            return $text === '' ? null : $text;
        } catch (Throwable) {
            return null;
        }
    }
}
```

- [ ] **Step 4: Run tests to confirm pass**

Run: `php artisan test --compact --filter=ResumeTextExtractorTest`
Expected: 3 tests PASS.

- [ ] **Step 5: Pint + commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Services/ResumeTextExtractor.php tests/Feature/Hr/ResumeTextExtractorTest.php
git commit -m "feat: add failure-safe resume text extractor"
```

---

## Task 4: Public careers listing & detail (backend)

**Files:**
- Create: `app/Http/Controllers/CareerController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/CareersPublicTest.php`

**Interfaces:**
- Consumes: `JobPosting::scopeOpen`, `getRouteKeyName='slug'`.
- Produces: routes `careers.index` (`GET /careers`), `careers.show` (`GET /careers/{jobPosting:slug}`), `careers.apply` (`POST /careers/{jobPosting:slug}/apply` — implemented in Task 5). Inertia pages `public/Careers/Index`, `public/Careers/Show` with the prop shapes below.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/CareersPublicTest.php`:
```php
<?php

use App\Models\JobPosting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('careers index lists only open postings', function () {
    $open = JobPosting::factory()->create(['title' => 'Open Role']);
    JobPosting::factory()->draft()->create(['title' => 'Draft Role']);
    JobPosting::factory()->closed()->create(['title' => 'Closed Role']);

    $this->get(route('careers.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/Careers/Index')
            ->has('jobs', 1)
            ->where('jobs.0.title', 'Open Role')
            ->where('jobs.0.slug', $open->slug)
        );
});

test('careers show renders an open posting', function () {
    $posting = JobPosting::factory()->create(['title' => 'Support Agent']);

    $this->get(route('careers.show', $posting))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/Careers/Show')
            ->where('job.title', 'Support Agent')
        );
});

test('careers show 404s for a draft posting', function () {
    $posting = JobPosting::factory()->draft()->create();

    $this->get(route('careers.show', $posting))->assertNotFound();
});
```

- [ ] **Step 2: Run it to confirm failure**

Run: `php artisan test --compact --filter=CareersPublicTest`
Expected: FAIL — route `careers.index` not defined.

- [ ] **Step 3: Create the controller**

Create `app/Http/Controllers/CareerController.php`:
```php
<?php

namespace App\Http\Controllers;

use App\Models\JobPosting;
use Inertia\Inertia;
use Inertia\Response;

class CareerController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('public/Careers/Index', [
            'jobs' => JobPosting::query()
                ->open()
                ->with('department:id,name')
                ->latest('published_at')
                ->get()
                ->map(fn (JobPosting $job): array => [
                    'title' => $job->title,
                    'slug' => $job->slug,
                    'location' => $job->location,
                    'employment_type' => $job->employment_type,
                    'department_name' => $job->department?->name,
                    'banner_path' => $job->banner_path,
                ]),
        ]);
    }

    public function show(JobPosting $jobPosting): Response
    {
        abort_unless($jobPosting->is_published, 404);

        if ($jobPosting->closes_at !== null && $jobPosting->closes_at->isPast()) {
            abort(404);
        }

        $jobPosting->load('department:id,name');

        return Inertia::render('public/Careers/Show', [
            'job' => [
                'title' => $jobPosting->title,
                'slug' => $jobPosting->slug,
                'location' => $jobPosting->location,
                'employment_type' => $jobPosting->employment_type,
                'department_name' => $jobPosting->department?->name,
                'description' => $jobPosting->description,
                'banner_path' => $jobPosting->banner_path,
            ],
        ]);
    }
}
```

- [ ] **Step 4: Register the routes**

In `routes/web.php`, add the public controller import with the other public imports:
```php
use App\Http\Controllers\CareerController;
```
Add the routes inside the existing `Route::middleware('track.pageview')->group(...)` block (next to the other public `Route::inertia` lines):
```php
Route::get('/careers', [CareerController::class, 'index'])->name('careers.index');
Route::get('/careers/{jobPosting:slug}', [CareerController::class, 'show'])->name('careers.show');
```
Add the apply route just AFTER that group closes (next to `contact.store`), so it carries its own throttle (filled in Task 5):
```php
Route::post('/careers/{jobPosting:slug}/apply', [JobApplicationController::class, 'store'])
    ->middleware('throttle:3,10')
    ->name('careers.apply');
```
> NOTE: `JobApplicationController` (public store) is created in Task 5. If executing strictly in order, temporarily point this at a closure or add the route in Task 5. Recommended: add the `careers.index`/`careers.show` routes now; add the `careers.apply` route in Task 5 Step 4.

- [ ] **Step 5: Run tests to confirm pass**

Run: `php artisan test --compact --filter=CareersPublicTest`
Expected: 3 tests PASS. (The Vue pages don't exist yet — Inertia server-side assertions pass regardless.)

- [ ] **Step 6: Pint + commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Http/Controllers/CareerController.php routes/web.php tests/Feature/CareersPublicTest.php
git commit -m "feat: add public careers listing and detail endpoints"
```

---

## Task 5: Public application submit (backend + mail)

**Files:**
- Create: `app/Http/Requests/StoreJobApplicationRequest.php`
- Create: `app/Http/Controllers/Admin/JobApplicationController.php` (add `store` here; admin methods land in Task 7)
- Create: `app/Mail/NewJobApplicationMail.php`, `resources/views/mail/job-applications/new.blade.php`
- Modify: `routes/web.php` (apply route + import)
- Test: `tests/Feature/CareersApplyTest.php`

> DECISION: the public `store` lives on `App\Http\Controllers\Admin\JobApplicationController` alongside the admin review methods so all application logic sits in one class. The public route simply targets its `store`.

**Interfaces:**
- Consumes: `careers.apply` route, `ResumeTextExtractor`, `JobPosting::scopeOpen`.
- Produces: a persisted `JobApplication`, a stored PDF on the `local` disk, `NewJobApplicationMail` sent to HR.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/CareersApplyTest.php`:
```php
<?php

use App\Mail\NewJobApplicationMail;
use App\Models\JobApplication;
use App\Models\JobPosting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    Mail::fake();
});

test('a visitor can apply to an open posting', function () {
    $posting = JobPosting::factory()->create();

    $response = $this->post(route('careers.apply', $posting), [
        'full_name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'phone' => '09171234567',
        'linkedin_url' => 'https://linkedin.com/in/jane',
        'portfolio_url' => null,
        'expected_salary' => '45,000',
        'available_from' => now()->addWeek()->toDateString(),
        'resume' => UploadedFile::fake()->create('resume.pdf', 200, 'application/pdf'),
    ]);

    $response->assertRedirect();

    $application = JobApplication::query()->first();
    expect($application)->not->toBeNull()
        ->and($application->full_name)->toBe('Jane Doe')
        ->and($application->job_posting_id)->toBe($posting->id);

    Storage::disk('local')->assertExists($application->resume_path);
    Mail::assertSent(NewJobApplicationMail::class);
});

test('application requires a pdf resume and core fields', function () {
    $posting = JobPosting::factory()->create();

    $this->post(route('careers.apply', $posting), [
        'full_name' => '',
        'email' => 'not-an-email',
        'resume' => UploadedFile::fake()->create('resume.txt', 10, 'text/plain'),
    ])->assertSessionHasErrors(['full_name', 'email', 'phone', 'resume']);

    expect(JobApplication::query()->count())->toBe(0);
});

test('cannot apply to a draft posting', function () {
    $posting = JobPosting::factory()->draft()->create();

    $this->post(route('careers.apply', $posting), [
        'full_name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'phone' => '09171234567',
        'resume' => UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf'),
    ])->assertNotFound();
});

test('applications are throttled', function () {
    $posting = JobPosting::factory()->create();

    $payload = fn () => [
        'full_name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'phone' => '09171234567',
        'resume' => UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf'),
    ];

    for ($i = 0; $i < 3; $i++) {
        $this->post(route('careers.apply', $posting), $payload())->assertRedirect();
    }

    $this->post(route('careers.apply', $posting), $payload())->assertStatus(429);
});
```

- [ ] **Step 2: Run it to confirm failure**

Run: `php artisan test --compact --filter=CareersApplyTest`
Expected: FAIL — request/controller/route missing.

- [ ] **Step 3: Create the form request**

Create `app/Http/Requests/StoreJobApplicationRequest.php`:
```php
<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreJobApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'portfolio_url' => ['nullable', 'url', 'max:255'],
            'expected_salary' => ['nullable', 'string', 'max:100'],
            'available_from' => ['nullable', 'date', 'after_or_equal:today'],
            'resume' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ];
    }
}
```

- [ ] **Step 4: Create the controller with the public `store`**

Create `app/Http/Controllers/Admin/JobApplicationController.php`:
```php
<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobApplicationRequest;
use App\Mail\NewJobApplicationMail;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Services\ResumeTextExtractor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class JobApplicationController extends Controller
{
    public function store(
        StoreJobApplicationRequest $request,
        JobPosting $jobPosting,
        ResumeTextExtractor $extractor
    ): RedirectResponse {
        abort_unless($jobPosting->is_published, 404);

        if ($jobPosting->closes_at !== null && $jobPosting->closes_at->isPast()) {
            abort(404);
        }

        $resumePath = $request->file('resume')->store('resumes', 'local');
        $extractedText = $extractor->extract(Storage::disk('local')->path($resumePath));

        $application = $jobPosting->applications()->create([
            ...$request->safe()->except('resume'),
            'resume_path' => $resumePath,
            'extracted_text' => $extractedText,
            'status' => ApplicationStatus::New,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $recipient = config('app.env') === 'local'
            ? 'it@texasrenters.com'
            : 'john@corepathbpo.com';

        Mail::to($recipient)->send(new NewJobApplicationMail($application));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Thanks for applying. Our team will review your application and reach out.'),
        ]);

        return back();
    }
}
```

- [ ] **Step 5: Wire the apply route**

In `routes/web.php` add the import:
```php
use App\Http\Controllers\Admin\JobApplicationController;
```
And (if not added in Task 4) the throttled route after the `track.pageview` group:
```php
Route::post('/careers/{jobPosting:slug}/apply', [JobApplicationController::class, 'store'])
    ->middleware('throttle:3,10')
    ->name('careers.apply');
```

- [ ] **Step 6: Create the mail class**

Create `app/Mail/NewJobApplicationMail.php`:
```php
<?php

namespace App\Mail;

use App\Models\JobApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewJobApplicationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public JobApplication $application) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [$this->application->email],
            subject: "New application from {$this->application->full_name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.job-applications.new',
            with: [
                'logoUrl' => 'https://corepathbpo.com/logo-transparent.png',
            ],
        );
    }
}
```

- [ ] **Step 7: Create the mail view**

Create `resources/views/mail/job-applications/new.blade.php`:
```blade
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New Job Application</title>
</head>
<body style="margin:0;padding:0;background:#f5f7f9;color:#0b2545;font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f5f7f9;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;border-radius:18px;background:#fff;border:1px solid #e5ece2;overflow:hidden;">
                    <tr>
                        <td style="background:#0b2545;padding:28px 32px;">
                            <img src="{{ $logoUrl }}" alt="CorePathBPO" width="210" style="display:block;max-width:210px;height:auto;">
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 10px;color:#7bc043;font-size:12px;font-weight:700;letter-spacing:1.6px;text-transform:uppercase;">New application</p>
                            <h1 style="margin:0;color:#0b2545;font-size:26px;line-height:1.2;font-weight:800;">
                                {{ $application->full_name }} applied for {{ $application->jobPosting->title }}.
                            </h1>
                            <p style="margin:16px 0 0;color:#4b6074;font-size:15px;line-height:1.6;">
                                Email: {{ $application->email }}<br>
                                Phone: {{ $application->phone }}<br>
                                @if ($application->expected_salary)Expected salary: {{ $application->expected_salary }}<br>@endif
                                @if ($application->available_from)Available from: {{ $application->available_from->toFormattedDateString() }}<br>@endif
                            </p>
                            <p style="margin:20px 0 0;">
                                <a href="{{ route('admin.applications.show', $application) }}" style="display:inline-block;background:#0b2545;color:#fff;text-decoration:none;padding:12px 22px;border-radius:10px;font-size:14px;font-weight:700;">Review application</a>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
```
> The `admin.applications.show` route is registered in Task 7. Complete Task 7 before sending live mail; the test uses `Mail::fake()` and does not render the view.

- [ ] **Step 8: Run tests to confirm pass**

Run: `php artisan test --compact --filter=CareersApplyTest`
Expected: 4 tests PASS. (Extraction of the fake PDF returns null gracefully — the record still saves.)

- [ ] **Step 9: Pint + commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Http/Requests/StoreJobApplicationRequest.php app/Http/Controllers/Admin/JobApplicationController.php app/Mail/NewJobApplicationMail.php resources/views/mail/job-applications routes/web.php tests/Feature/CareersApplyTest.php
git commit -m "feat: accept public job applications with resume upload"
```

---

## Task 6: Admin posting CRUD (backend, sanitization, banner)

**Files:**
- Modify: `app/Http/Controllers/Admin/CareerController.php`
- Create: `app/Http/Requests/StoreJobPostingRequest.php`, `app/Http/Requests/UpdateJobPostingRequest.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Hr/CareerPostingAdminTest.php`

**Interfaces:**
- Consumes: `Purify::clean()`, `public` disk, `JobPosting`.
- Produces: routes `admin.careers.index/store/update/destroy`. Index prop `postings` (array w/ `applications_count`) + `departments`.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Hr/CareerPostingAdminTest.php`:
```php
<?php

use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('non-admins cannot access posting management', function () {
    $user = User::factory()->create(['is_admin' => false]);

    $this->actingAs($user)->get(route('admin.careers.index'))->assertForbidden();
});

test('admin can create a posting and the body html is sanitized', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)->post(route('admin.careers.store'), [
        'title' => 'Senior Agent',
        'department_id' => null,
        'location' => 'Remote',
        'employment_type' => 'Full-time',
        'description' => '<p>Great role</p><script>alert(1)</script><strong>Apply</strong>',
        'is_published' => true,
        'closes_at' => null,
        'banner' => UploadedFile::fake()->image('banner.jpg'),
    ])->assertRedirect(route('admin.careers.index'));

    $posting = JobPosting::query()->first();
    expect($posting->title)->toBe('Senior Agent')
        ->and($posting->description)->not->toContain('<script>')
        ->and($posting->description)->toContain('<strong>')
        ->and($posting->created_by)->toBe($admin->id)
        ->and($posting->slug)->toBe('senior-agent')
        ->and($posting->banner_path)->toStartWith('/storage/job-banners/');

    Storage::disk('public')->assertExists(str_replace('/storage/', '', $posting->banner_path));
});

test('admin can update and delete a posting', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $posting = JobPosting::factory()->create(['created_by' => $admin->id]);

    $this->actingAs($admin)->put(route('admin.careers.update', $posting), [
        'title' => 'Updated Title',
        'department_id' => null,
        'location' => 'Manila',
        'employment_type' => 'Part-time',
        'description' => '<p>Updated</p>',
        'is_published' => false,
        'closes_at' => null,
    ])->assertRedirect(route('admin.careers.index'));

    expect($posting->fresh()->title)->toBe('Updated Title');

    $this->actingAs($admin)->delete(route('admin.careers.destroy', $posting))
        ->assertRedirect(route('admin.careers.index'));

    expect(JobPosting::query()->count())->toBe(0);
});

test('index exposes postings with application counts', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    JobPosting::factory()->has(\App\Models\JobApplication::factory()->count(2), 'applications')
        ->create(['created_by' => $admin->id, 'title' => 'Counted']);

    $this->actingAs($admin)->get(route('admin.careers.index'))
        ->assertOk()
        ->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
            ->component('admin/careers/Index')
            ->where('postings.0.title', 'Counted')
            ->where('postings.0.applications_count', 2)
        );
});
```

- [ ] **Step 2: Run it to confirm failure**

Run: `php artisan test --compact --filter=CareerPostingAdminTest`
Expected: FAIL — `admin.careers.store` route missing.

- [ ] **Step 3: Create the form requests**

Create `app/Http/Requests/StoreJobPostingRequest.php`:
```php
<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreJobPostingRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'location' => ['nullable', 'string', 'max:255'],
            'employment_type' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:20000'],
            'is_published' => ['boolean'],
            'closes_at' => ['nullable', 'date'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
```

Create `app/Http/Requests/UpdateJobPostingRequest.php` — identical body but class name `UpdateJobPostingRequest`.

- [ ] **Step 4: Replace the CareerController**

Replace `app/Http/Controllers/Admin/CareerController.php` with:
```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobPostingRequest;
use App\Http\Requests\UpdateJobPostingRequest;
use App\Models\Department;
use App\Models\JobPosting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Stevebauman\Purify\Facades\Purify;

class CareerController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/careers/Index', [
            'postings' => JobPosting::query()
                ->with('department:id,name')
                ->withCount('applications')
                ->latest()
                ->get()
                ->map(fn (JobPosting $posting): array => [
                    'id' => $posting->id,
                    'title' => $posting->title,
                    'slug' => $posting->slug,
                    'location' => $posting->location,
                    'employment_type' => $posting->employment_type,
                    'department_id' => $posting->department_id,
                    'department_name' => $posting->department?->name,
                    'description' => $posting->description,
                    'banner_path' => $posting->banner_path,
                    'is_published' => $posting->is_published,
                    'closes_at' => $posting->closes_at?->toDateString(),
                    'applications_count' => $posting->applications_count,
                ]),
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreJobPostingRequest $request): RedirectResponse
    {
        $data = $this->preparedData($request);
        $data['slug'] = $this->uniqueSlug($request->string('title')->value());
        $data['created_by'] = $request->user()->id;

        if ($request->hasFile('banner')) {
            $data['banner_path'] = $this->storeBanner($request);
        }

        JobPosting::create($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Job posting created.')]);

        return to_route('admin.careers.index');
    }

    public function update(UpdateJobPostingRequest $request, JobPosting $jobPosting): RedirectResponse
    {
        $data = $this->preparedData($request);

        if ($request->hasFile('banner')) {
            $this->deleteBanner($jobPosting->banner_path);
            $data['banner_path'] = $this->storeBanner($request);
        }

        $jobPosting->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Job posting updated.')]);

        return to_route('admin.careers.index');
    }

    public function destroy(JobPosting $jobPosting): RedirectResponse
    {
        $this->deleteBanner($jobPosting->banner_path);
        $jobPosting->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Job posting deleted.')]);

        return to_route('admin.careers.index');
    }

    /**
     * Validated fields with the body sanitized and publish timestamp resolved.
     *
     * @return array<string, mixed>
     */
    private function preparedData(StoreJobPostingRequest|UpdateJobPostingRequest $request): array
    {
        $data = $request->safe()->except(['banner', 'description']);
        $data['description'] = Purify::clean($request->string('description')->value());
        $data['is_published'] = $request->boolean('is_published');
        $data['published_at'] = $data['is_published'] ? now() : null;

        return $data;
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $i = 1;

        while (JobPosting::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    private function storeBanner(StoreJobPostingRequest|UpdateJobPostingRequest $request): string
    {
        return '/storage/'.$request->file('banner')->store('job-banners', 'public');
    }

    private function deleteBanner(?string $bannerPath): void
    {
        if ($bannerPath === null || ! str_starts_with($bannerPath, '/storage/')) {
            return;
        }

        Storage::disk('public')->delete(str_replace('/storage/', '', $bannerPath));
    }
}
```

- [ ] **Step 5: Add the admin routes**

In `routes/web.php`, inside the `Route::prefix('admin')->name('admin.')->middleware('admin')` group, replace the single `Route::get('careers', ...)` line with:
```php
Route::get('careers', [CareerController::class, 'index'])->name('careers.index');
Route::post('careers', [CareerController::class, 'store'])->name('careers.store');
Route::put('careers/{jobPosting}', [CareerController::class, 'update'])->name('careers.update');
Route::delete('careers/{jobPosting}', [CareerController::class, 'destroy'])->name('careers.destroy');
```
> Route-model binding here uses the default key (id) because admin edits by id, but `JobPosting::getRouteKeyName()` returns `slug`. Bind explicitly by id for admin routes: use `{jobPosting:id}` in each admin careers route above (e.g. `careers/{jobPosting:id}`).

- [ ] **Step 6: Run tests to confirm pass**

Run: `php artisan test --compact --filter=CareerPostingAdminTest`
Expected: 4 tests PASS.

- [ ] **Step 7: Pint + commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Http/Controllers/Admin/CareerController.php app/Http/Requests/StoreJobPostingRequest.php app/Http/Requests/UpdateJobPostingRequest.php routes/web.php tests/Feature/Hr/CareerPostingAdminTest.php
git commit -m "feat: add admin job posting CRUD with sanitized body and banner"
```

---

## Task 7: Admin application review (backend)

**Files:**
- Modify: `app/Http/Controllers/Admin/JobApplicationController.php` (add `index/show/updateStatus/storeNote/destroy/resume`)
- Create: `app/Http/Requests/UpdateJobApplicationStatusRequest.php`, `app/Http/Requests/StoreJobApplicationNoteRequest.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Hr/JobApplicationAdminTest.php`

**Interfaces:**
- Produces: routes `admin.applications.index/show/update/destroy`, `admin.applications.notes.store`, `admin.applications.resume`.
  - Index props: `applications` (array), `postings` (filter list), `statuses` (enum values), current `filters`.
  - Show props: `application` (full detail incl. `extracted_text`, `notes[]`), `statuses`.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Hr/JobApplicationAdminTest.php`:
```php
<?php

use App\Enums\ApplicationStatus;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('non-admin cannot view applications', function () {
    $user = User::factory()->create(['is_admin' => false]);
    $this->actingAs($user)->get(route('admin.applications.index'))->assertForbidden();
});

test('admin can list and filter applications by status', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    JobApplication::factory()->create(['full_name' => 'New Guy', 'status' => ApplicationStatus::New]);
    JobApplication::factory()->create(['full_name' => 'Shortlisted Gal', 'status' => ApplicationStatus::Shortlisted]);

    $this->actingAs($admin)
        ->get(route('admin.applications.index', ['status' => 'shortlisted']))
        ->assertOk()
        ->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
            ->component('admin/applications/Index')
            ->has('applications', 1)
            ->where('applications.0.full_name', 'Shortlisted Gal')
        );
});

test('admin can update status', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $application = JobApplication::factory()->create(['status' => ApplicationStatus::New]);

    $this->actingAs($admin)
        ->put(route('admin.applications.update', $application), ['status' => 'reviewing'])
        ->assertRedirect();

    expect($application->fresh()->status)->toBe(ApplicationStatus::Reviewing);
});

test('admin can add a note authored by them', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $application = JobApplication::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.applications.notes.store', $application), ['body' => 'Strong candidate'])
        ->assertRedirect();

    $note = $application->notes()->first();
    expect($note->body)->toBe('Strong candidate')
        ->and($note->user_id)->toBe($admin->id);
});

test('admin can download a resume but non-admin cannot', function () {
    Storage::fake('local');
    $admin = User::factory()->create(['is_admin' => true]);
    Storage::disk('local')->put('resumes/test.pdf', '%PDF-1.4 fake');
    $application = JobApplication::factory()->create(['resume_path' => 'resumes/test.pdf']);

    $this->actingAs($admin)
        ->get(route('admin.applications.resume', $application))
        ->assertOk()
        ->assertDownload();

    $user = User::factory()->create(['is_admin' => false]);
    $this->actingAs($user)
        ->get(route('admin.applications.resume', $application))
        ->assertForbidden();
});
```

- [ ] **Step 2: Run it to confirm failure**

Run: `php artisan test --compact --filter=JobApplicationAdminTest`
Expected: FAIL — routes missing.

- [ ] **Step 3: Create the form requests**

`app/Http/Requests/UpdateJobApplicationStatusRequest.php`:
```php
<?php

namespace App\Http\Requests;

use App\Enums\ApplicationStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateJobApplicationStatusRequest extends FormRequest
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
            'status' => ['required', Rule::enum(ApplicationStatus::class)],
        ];
    }
}
```

`app/Http/Requests/StoreJobApplicationNoteRequest.php`:
```php
<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreJobApplicationNoteRequest extends FormRequest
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
            'body' => ['required', 'string', 'max:5000'],
        ];
    }
}
```

- [ ] **Step 4: Add admin methods to JobApplicationController**

Add these imports to `app/Http/Controllers/Admin/JobApplicationController.php`:
```php
use App\Http\Requests\StoreJobApplicationNoteRequest;
use App\Http\Requests\UpdateJobApplicationStatusRequest;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Inertia\Response;
```
Add these methods to the class:
```php
    public function index(Request $request): Response
    {
        $status = $request->string('status')->value() ?: null;
        $postingId = $request->integer('posting') ?: null;

        return Inertia::render('admin/applications/Index', [
            'applications' => JobApplication::query()
                ->with('jobPosting:id,title')
                ->when($status, fn ($q) => $q->where('status', $status))
                ->when($postingId, fn ($q) => $q->where('job_posting_id', $postingId))
                ->latest()
                ->get()
                ->map(fn (JobApplication $a): array => [
                    'id' => $a->id,
                    'full_name' => $a->full_name,
                    'email' => $a->email,
                    'posting_title' => $a->jobPosting?->title,
                    'status' => $a->status->value,
                    'applied_at' => $a->created_at?->diffForHumans(),
                ]),
            'postings' => JobPosting::query()->orderBy('title')->get(['id', 'title']),
            'statuses' => collect(ApplicationStatus::cases())
                ->map(fn (ApplicationStatus $s): array => ['value' => $s->value, 'label' => $s->label()]),
            'filters' => ['status' => $status, 'posting' => $postingId],
        ]);
    }

    public function show(JobApplication $jobApplication): Response
    {
        $jobApplication->load(['jobPosting:id,title', 'notes.author:id,name']);

        return Inertia::render('admin/applications/Show', [
            'application' => [
                'id' => $jobApplication->id,
                'full_name' => $jobApplication->full_name,
                'email' => $jobApplication->email,
                'phone' => $jobApplication->phone,
                'linkedin_url' => $jobApplication->linkedin_url,
                'portfolio_url' => $jobApplication->portfolio_url,
                'expected_salary' => $jobApplication->expected_salary,
                'available_from' => $jobApplication->available_from?->toFormattedDateString(),
                'extracted_text' => $jobApplication->extracted_text,
                'status' => $jobApplication->status->value,
                'posting_title' => $jobApplication->jobPosting?->title,
                'applied_at' => $jobApplication->created_at?->toFormattedDateString(),
                'notes' => $jobApplication->notes->map(fn ($n): array => [
                    'id' => $n->id,
                    'body' => $n->body,
                    'author' => $n->author?->name,
                    'created_at' => $n->created_at?->diffForHumans(),
                ]),
            ],
            'statuses' => collect(ApplicationStatus::cases())
                ->map(fn (ApplicationStatus $s): array => ['value' => $s->value, 'label' => $s->label()]),
        ]);
    }

    public function update(UpdateJobApplicationStatusRequest $request, JobApplication $jobApplication): RedirectResponse
    {
        $jobApplication->update(['status' => $request->validated('status')]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Status updated.')]);

        return back();
    }

    public function storeNote(StoreJobApplicationNoteRequest $request, JobApplication $jobApplication): RedirectResponse
    {
        $jobApplication->notes()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Note added.')]);

        return back();
    }

    public function destroy(JobApplication $jobApplication): RedirectResponse
    {
        Storage::disk('local')->delete($jobApplication->resume_path);
        $jobApplication->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Application deleted.')]);

        return to_route('admin.applications.index');
    }

    public function resume(JobApplication $jobApplication): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($jobApplication->resume_path), 404);

        $filename = Str::slug($jobApplication->full_name).'-resume.pdf';

        return Storage::disk('local')->download($jobApplication->resume_path, $filename);
    }
```
Add `use Illuminate\Support\Str;` to the imports.

- [ ] **Step 5: Register the admin application routes**

In `routes/web.php`, inside the admin group (after the careers routes), add:
```php
Route::get('applications', [JobApplicationController::class, 'index'])->name('applications.index');
Route::get('applications/{jobApplication}', [JobApplicationController::class, 'show'])->name('applications.show');
Route::get('applications/{jobApplication}/resume', [JobApplicationController::class, 'resume'])->name('applications.resume');
Route::put('applications/{jobApplication}', [JobApplicationController::class, 'update'])->name('applications.update');
Route::post('applications/{jobApplication}/notes', [JobApplicationController::class, 'storeNote'])->name('applications.notes.store');
Route::delete('applications/{jobApplication}', [JobApplicationController::class, 'destroy'])->name('applications.destroy');
```
> Order matters: put the `applications/{jobApplication}/resume` GET before the bare `applications/{jobApplication}` is unnecessary here since paths differ, but keep `show` and `resume` both as GET with distinct suffixes.

- [ ] **Step 6: Run tests to confirm pass**

Run: `php artisan test --compact --filter=JobApplicationAdminTest`
Expected: 5 tests PASS.

- [ ] **Step 7: Pint + commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Http/Controllers/Admin/JobApplicationController.php app/Http/Requests/UpdateJobApplicationStatusRequest.php app/Http/Requests/StoreJobApplicationNoteRequest.php routes/web.php tests/Feature/Hr/JobApplicationAdminTest.php
git commit -m "feat: add admin application review, notes, and resume download"
```

---

## Task 8: RichTextEditor component + admin postings UI

**Files:**
- Create: `resources/js/components/RichTextEditor.vue`
- Modify: `resources/js/pages/admin/careers/Index.vue`
- Run: `php artisan wayfinder:generate --with-form` (regenerate typed routes/actions)

**Interfaces:**
- Consumes: generated `@/actions/App/Http/Controllers/Admin/CareerController` (`store`, `update`, `destroy`), `@/routes/admin/careers`.
- Produces: `RichTextEditor` — `v-model` string (HTML), props none required.

- [ ] **Step 1: Regenerate Wayfinder actions/routes**

Run:
```bash
php artisan wayfinder:generate --with-form
```
Expected: `resources/js/actions/App/Http/Controllers/Admin/CareerController.ts` now exports `store`, `update`, `destroy`; `resources/js/routes/admin/applications` created.

- [ ] **Step 2: Create RichTextEditor.vue**

Create `resources/js/components/RichTextEditor.vue`:
```vue
<script setup lang="ts">
import Link from '@tiptap/extension-link';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import { Bold, Heading2, Italic, List, ListOrdered } from 'lucide-vue-next';
import { watch } from 'vue';

const model = defineModel<string>({ default: '' });

const editor = useEditor({
    content: model.value,
    extensions: [StarterKit, Link.configure({ openOnClick: false })],
    editorProps: {
        attributes: {
            class: 'prose prose-sm dark:prose-invert max-w-none min-h-40 rounded-md border border-input bg-transparent px-3 py-2 focus:outline-none',
        },
    },
    onUpdate: ({ editor }) => {
        model.value = editor.getHTML();
    },
});

watch(model, (value) => {
    if (editor.value && editor.value.getHTML() !== value) {
        editor.value.commands.setContent(value, false);
    }
});

const toggle = (fn: () => void) => fn();
</script>

<template>
    <div v-if="editor" class="rounded-md border border-input">
        <div class="flex flex-wrap gap-1 border-b border-input p-1.5">
            <button type="button" class="rounded p-1.5 hover:bg-muted" :class="{ 'bg-muted': editor.isActive('bold') }" @click="toggle(() => editor!.chain().focus().toggleBold().run())"><Bold class="h-4 w-4" /></button>
            <button type="button" class="rounded p-1.5 hover:bg-muted" :class="{ 'bg-muted': editor.isActive('italic') }" @click="toggle(() => editor!.chain().focus().toggleItalic().run())"><Italic class="h-4 w-4" /></button>
            <button type="button" class="rounded p-1.5 hover:bg-muted" :class="{ 'bg-muted': editor.isActive('heading', { level: 2 }) }" @click="toggle(() => editor!.chain().focus().toggleHeading({ level: 2 }).run())"><Heading2 class="h-4 w-4" /></button>
            <button type="button" class="rounded p-1.5 hover:bg-muted" :class="{ 'bg-muted': editor.isActive('bulletList') }" @click="toggle(() => editor!.chain().focus().toggleBulletList().run())"><List class="h-4 w-4" /></button>
            <button type="button" class="rounded p-1.5 hover:bg-muted" :class="{ 'bg-muted': editor.isActive('orderedList') }" @click="toggle(() => editor!.chain().focus().toggleOrderedList().run())"><ListOrdered class="h-4 w-4" /></button>
        </div>
        <EditorContent :editor="editor" />
    </div>
</template>
```

- [ ] **Step 3: Rewrite the admin careers Index page**

Replace `resources/js/pages/admin/careers/Index.vue` with a postings CRUD page modeled on `admin/positions/Index.vue`. Full file:
```vue
<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Briefcase, Pencil, Plus, Trash2, Users } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/CareerController';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import RichTextEditor from '@/components/RichTextEditor.vue';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useConfirm } from '@/composables/useConfirm';
import { dashboard } from '@/routes';
import * as adminApplications from '@/routes/admin/applications';
import * as adminCareers from '@/routes/admin/careers';

const { confirm } = useConfirm();

type Posting = {
    id: number;
    title: string;
    slug: string;
    location: string | null;
    employment_type: string;
    department_id: number | null;
    department_name: string | null;
    description: string;
    banner_path: string | null;
    is_published: boolean;
    closes_at: string | null;
    applications_count: number;
};

defineProps<{
    postings: Posting[];
    departments: { id: number; name: string }[];
}>();

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm<{
    title: string;
    department_id: number | '' | null;
    location: string;
    employment_type: string;
    description: string;
    is_published: boolean;
    closes_at: string;
    banner: File | null;
}>({
    title: '',
    department_id: '',
    location: '',
    employment_type: 'Full-time',
    description: '',
    is_published: false,
    closes_at: '',
    banner: null,
});

const departmentValue = computed({
    get: () =>
        form.department_id === '' || form.department_id === null
            ? 'none'
            : String(form.department_id),
    set: (value: string) => {
        form.department_id = value === 'none' ? '' : Number(value);
    },
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.employment_type = 'Full-time';
    dialogOpen.value = true;
};

const openEdit = (posting: Posting) => {
    editingId.value = posting.id;
    form.title = posting.title;
    form.department_id = posting.department_id ?? '';
    form.location = posting.location ?? '';
    form.employment_type = posting.employment_type;
    form.description = posting.description;
    form.is_published = posting.is_published;
    form.closes_at = posting.closes_at ?? '';
    form.banner = null;
    dialogOpen.value = true;
};

const closeDialog = () => {
    dialogOpen.value = false;
    editingId.value = null;
    form.reset();
    form.employment_type = 'Full-time';
};

const submit = () => {
    const onSuccess = () => closeDialog();

    if (editingId.value !== null) {
        // Method spoofing so the file upload posts as multipart.
        form
            .transform((data) => ({ ...data, _method: 'put' }))
            .post(update.url(editingId.value), {
                preserveScroll: true,
                forceFormData: true,
                onSuccess,
            });

        return;
    }

    form.post(store.url(), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess,
    });
};

const remove = async (posting: Posting) => {
    const ok = await confirm({
        title: 'Delete posting?',
        message: `Delete "${posting.title}"? Its applications will also be removed.`,
        confirmLabel: 'Delete',
    });

    if (!ok) {
        return;
    }

    router.delete(destroy.url(posting.id), { preserveScroll: true });
};

const onBanner = (event: Event) => {
    const target = event.target as HTMLInputElement;
    form.banner = target.files?.[0] ?? null;
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Careers', href: adminCareers.index() },
        ],
    },
});
</script>

<template>
    <Head title="Careers" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Careers"
            description="Create job postings for the public careers page and review applicants."
        >
            <template #actions>
                <Button
                    type="button"
                    variant="outline"
                    as-child
                >
                    <a :href="adminApplications.index().url">
                        <Users class="h-4 w-4" />
                        Applications
                    </a>
                </Button>
                <Button type="button" variant="secondary" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    New Posting
                </Button>
            </template>
        </PageHeader>

        <div
            v-if="postings.length === 0"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary">
                <Briefcase class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">No job postings yet</p>
            <Button type="button" class="mt-2" @click="openCreate">
                <Plus class="h-4 w-4" />
                New Posting
            </Button>
        </div>

        <div
            v-else
            class="overflow-x-auto rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
        >
            <table class="w-full text-sm">
                <thead class="border-b border-sidebar-border/60 bg-muted/30">
                    <tr class="text-xs text-muted-foreground">
                        <th class="px-5 py-3 text-left font-semibold">Title</th>
                        <th class="px-5 py-3 text-left font-semibold">Department</th>
                        <th class="px-5 py-3 text-left font-semibold">Type</th>
                        <th class="px-5 py-3 text-left font-semibold">Applicants</th>
                        <th class="px-5 py-3 text-left font-semibold">Status</th>
                        <th class="px-5 py-3 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sidebar-border/60">
                    <tr v-for="posting in postings" :key="posting.id" class="hover:bg-muted/20">
                        <td class="px-5 py-3">
                            <p class="font-medium">{{ posting.title }}</p>
                            <p class="mt-0.5 text-xs text-muted-foreground">{{ posting.location ?? '—' }}</p>
                        </td>
                        <td class="px-5 py-3 text-muted-foreground">{{ posting.department_name ?? '—' }}</td>
                        <td class="px-5 py-3 text-muted-foreground">{{ posting.employment_type }}</td>
                        <td class="px-5 py-3 tabular-nums">
                            <a :href="adminApplications.index({ query: { posting: posting.id } }).url" class="text-primary hover:underline">
                                {{ posting.applications_count }}
                            </a>
                        </td>
                        <td class="px-5 py-3">
                            <span
                                :class="[
                                    'rounded-full px-2.5 py-1 text-xs font-medium',
                                    posting.is_published
                                        ? 'bg-emerald-500/10 text-emerald-600'
                                        : 'bg-muted text-muted-foreground',
                                ]"
                            >
                                {{ posting.is_published ? 'Published' : 'Draft' }}
                            </span>
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex justify-end gap-2">
                                <Button type="button" variant="outline" size="sm" @click="openEdit(posting)">
                                    <Pencil class="h-4 w-4" />
                                </Button>
                                <Button type="button" variant="destructive" size="sm" @click="remove(posting)">
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Dialog :open="dialogOpen" @update:open="(v) => (v ? (dialogOpen = true) : closeDialog())">
            <DialogContent class="sm:max-w-2xl">
                <form class="space-y-5" @submit.prevent="submit">
                    <DialogHeader>
                        <DialogTitle>{{ editingId === null ? 'New Posting' : 'Edit Posting' }}</DialogTitle>
                        <DialogDescription>Published postings appear on the public careers page.</DialogDescription>
                    </DialogHeader>

                    <div>
                        <label class="text-sm font-medium" for="title">Title</label>
                        <Input id="title" v-model="form.title" class="mt-2" />
                        <InputError class="mt-2" :message="form.errors.title" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium" for="department">Department</label>
                            <Select v-model="departmentValue">
                                <SelectTrigger id="department" class="mt-2 w-full">
                                    <SelectValue placeholder="— No department —" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none">— No department —</SelectItem>
                                    <SelectItem v-for="d in departments" :key="d.id" :value="String(d.id)">{{ d.name }}</SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError class="mt-2" :message="form.errors.department_id" />
                        </div>
                        <div>
                            <label class="text-sm font-medium" for="employment_type">Employment type</label>
                            <Select v-model="form.employment_type">
                                <SelectTrigger id="employment_type" class="mt-2 w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="Full-time">Full-time</SelectItem>
                                    <SelectItem value="Part-time">Part-time</SelectItem>
                                    <SelectItem value="Contract">Contract</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium" for="location">Location</label>
                            <Input id="location" v-model="form.location" class="mt-2" placeholder="Remote / Manila" />
                        </div>
                        <div>
                            <label class="text-sm font-medium" for="closes_at">Closes at (optional)</label>
                            <Input id="closes_at" v-model="form.closes_at" type="date" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <label class="text-sm font-medium">Description</label>
                        <div class="mt-2">
                            <RichTextEditor v-model="form.description" />
                        </div>
                        <InputError class="mt-2" :message="form.errors.description" />
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="banner">Banner image (optional)</label>
                        <input id="banner" type="file" accept="image/*" class="mt-2 block w-full text-sm" @change="onBanner" />
                        <InputError class="mt-2" :message="form.errors.banner" />
                    </div>

                    <label class="flex items-center gap-3 text-sm">
                        <input v-model="form.is_published" type="checkbox" class="size-4 rounded border-input" />
                        Publish (visible on the public careers page)
                    </label>

                    <DialogFooter>
                        <Button type="button" variant="outline" @click="closeDialog">Cancel</Button>
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Saving...' : editingId === null ? 'Create' : 'Save' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
```

- [ ] **Step 4: Build**

Run: `npm run build`
Expected: builds with no errors.

- [ ] **Step 5: Re-run the posting backend test (contract unchanged)**

Run: `php artisan test --compact --filter=CareerPostingAdminTest`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add resources/js/components/RichTextEditor.vue resources/js/pages/admin/careers/Index.vue resources/js/actions resources/js/routes
git commit -m "feat: add rich-text editor and admin postings management UI"
```

---

## Task 9: Admin applications UI (Index + Show)

**Files:**
- Create: `resources/js/pages/admin/applications/Index.vue`, `resources/js/pages/admin/applications/Show.vue`

**Interfaces:**
- Consumes: `@/routes/admin/applications`, `@/actions/App/Http/Controllers/Admin/JobApplicationController` (`update`, `storeNote`, `destroy`, `resume`).

- [ ] **Step 1: Create the applications index page**

Create `resources/js/pages/admin/applications/Index.vue`:
```vue
<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { FileText, Users } from 'lucide-vue-next';
import { ref } from 'vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { dashboard } from '@/routes';
import * as adminApplications from '@/routes/admin/applications';
import * as adminCareers from '@/routes/admin/careers';

type Application = {
    id: number;
    full_name: string;
    email: string;
    posting_title: string | null;
    status: string;
    applied_at: string | null;
};

const props = defineProps<{
    applications: Application[];
    postings: { id: number; title: string }[];
    statuses: { value: string; label: string }[];
    filters: { status: string | null; posting: number | null };
}>();

const statusFilter = ref(props.filters.status ?? 'all');
const postingFilter = ref(
    props.filters.posting ? String(props.filters.posting) : 'all',
);

const applyFilters = () => {
    router.get(
        adminApplications.index().url,
        {
            status: statusFilter.value === 'all' ? undefined : statusFilter.value,
            posting: postingFilter.value === 'all' ? undefined : postingFilter.value,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const statusClasses = (status: string) =>
    ({
        new: 'bg-blue-500/10 text-blue-600',
        reviewing: 'bg-amber-500/10 text-amber-600',
        shortlisted: 'bg-emerald-500/10 text-emerald-600',
        rejected: 'bg-rose-500/10 text-rose-600',
        hired: 'bg-violet-500/10 text-violet-600',
    })[status] ?? 'bg-muted text-muted-foreground';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Careers', href: adminCareers.index() },
            { title: 'Applications', href: adminApplications.index() },
        ],
    },
});
</script>

<template>
    <Head title="Applications" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader title="Applications" description="Review and track job applicants." />

        <div class="flex flex-wrap gap-3">
            <Select v-model="statusFilter" @update:model-value="applyFilters">
                <SelectTrigger class="w-44"><SelectValue placeholder="All statuses" /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All statuses</SelectItem>
                    <SelectItem v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="postingFilter" @update:model-value="applyFilters">
                <SelectTrigger class="w-56"><SelectValue placeholder="All postings" /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All postings</SelectItem>
                    <SelectItem v-for="p in postings" :key="p.id" :value="String(p.id)">{{ p.title }}</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <div
            v-if="applications.length === 0"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary">
                <Users class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">No applications match these filters</p>
        </div>

        <div
            v-else
            class="overflow-x-auto rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
        >
            <table class="w-full text-sm">
                <thead class="border-b border-sidebar-border/60 bg-muted/30">
                    <tr class="text-xs text-muted-foreground">
                        <th class="px-5 py-3 text-left font-semibold">Applicant</th>
                        <th class="px-5 py-3 text-left font-semibold">Posting</th>
                        <th class="px-5 py-3 text-left font-semibold">Status</th>
                        <th class="px-5 py-3 text-left font-semibold">Applied</th>
                        <th class="px-5 py-3 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sidebar-border/60">
                    <tr v-for="a in applications" :key="a.id" class="hover:bg-muted/20">
                        <td class="px-5 py-3">
                            <p class="font-medium">{{ a.full_name }}</p>
                            <p class="mt-0.5 text-xs text-muted-foreground">{{ a.email }}</p>
                        </td>
                        <td class="px-5 py-3 text-muted-foreground">{{ a.posting_title ?? '—' }}</td>
                        <td class="px-5 py-3">
                            <span :class="['rounded-full px-2.5 py-1 text-xs font-medium capitalize', statusClasses(a.status)]">{{ a.status }}</span>
                        </td>
                        <td class="px-5 py-3 text-muted-foreground">{{ a.applied_at ?? '—' }}</td>
                        <td class="px-5 py-3">
                            <div class="flex justify-end">
                                <Button type="button" variant="outline" size="sm" as-child>
                                    <a :href="adminApplications.show(a.id).url">
                                        <FileText class="h-4 w-4" />
                                        View
                                    </a>
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
```

- [ ] **Step 2: Create the applications show page**

Create `resources/js/pages/admin/applications/Show.vue`:
```vue
<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Download } from 'lucide-vue-next';
import { store as storeNote } from '@/actions/App/Http/Controllers/Admin/JobApplicationController';
import { update } from '@/actions/App/Http/Controllers/Admin/JobApplicationController';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { dashboard } from '@/routes';
import * as adminApplications from '@/routes/admin/applications';
import * as adminCareers from '@/routes/admin/careers';

type Note = { id: number; body: string; author: string | null; created_at: string | null };

type Application = {
    id: number;
    full_name: string;
    email: string;
    phone: string;
    linkedin_url: string | null;
    portfolio_url: string | null;
    expected_salary: string | null;
    available_from: string | null;
    extracted_text: string | null;
    status: string;
    posting_title: string | null;
    applied_at: string | null;
    notes: Note[];
};

const props = defineProps<{
    application: Application;
    statuses: { value: string; label: string }[];
}>();

const changeStatus = (value: string) => {
    router.put(
        adminApplications.update(props.application.id).url,
        { status: value },
        { preserveScroll: true },
    );
};

const noteForm = useForm({ body: '' });

const addNote = () => {
    noteForm.post(adminApplications.notesStore(props.application.id).url, {
        preserveScroll: true,
        onSuccess: () => noteForm.reset(),
    });
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Careers', href: adminCareers.index() },
            { title: 'Applications', href: adminApplications.index() },
        ],
    },
});
</script>

<template>
    <Head :title="application.full_name" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader :title="application.full_name" :description="`Applied for ${application.posting_title ?? 'a role'} · ${application.applied_at ?? ''}`">
            <template #actions>
                <Button type="button" variant="secondary" as-child>
                    <a :href="adminApplications.resume(application.id).url">
                        <Download class="h-4 w-4" />
                        Resume PDF
                    </a>
                </Button>
            </template>
        </PageHeader>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <div class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border">
                    <h2 class="text-sm font-semibold">Contact</h2>
                    <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                        <div><dt class="text-muted-foreground">Email</dt><dd>{{ application.email }}</dd></div>
                        <div><dt class="text-muted-foreground">Phone</dt><dd>{{ application.phone }}</dd></div>
                        <div><dt class="text-muted-foreground">LinkedIn</dt><dd><a v-if="application.linkedin_url" :href="application.linkedin_url" class="text-primary hover:underline" target="_blank" rel="noopener">Profile</a><span v-else>—</span></dd></div>
                        <div><dt class="text-muted-foreground">Portfolio</dt><dd><a v-if="application.portfolio_url" :href="application.portfolio_url" class="text-primary hover:underline" target="_blank" rel="noopener">Link</a><span v-else>—</span></dd></div>
                        <div><dt class="text-muted-foreground">Expected salary</dt><dd>{{ application.expected_salary ?? '—' }}</dd></div>
                        <div><dt class="text-muted-foreground">Available from</dt><dd>{{ application.available_from ?? '—' }}</dd></div>
                    </dl>
                </div>

                <div class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border">
                    <h2 class="text-sm font-semibold">Resume text</h2>
                    <p v-if="application.extracted_text" class="mt-3 max-h-96 overflow-y-auto whitespace-pre-wrap text-sm text-muted-foreground">{{ application.extracted_text }}</p>
                    <p v-else class="mt-3 text-sm text-muted-foreground">No text could be extracted. Download the PDF to review.</p>
                </div>
            </div>

            <div class="space-y-6">
                <div class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border">
                    <h2 class="text-sm font-semibold">Status</h2>
                    <Select :model-value="application.status" class="mt-3" @update:model-value="changeStatus">
                        <SelectTrigger class="mt-3 w-full"><SelectValue /></SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border">
                    <h2 class="text-sm font-semibold">Internal notes</h2>
                    <form class="mt-3 space-y-2" @submit.prevent="addNote">
                        <textarea v-model="noteForm.body" rows="3" placeholder="Add a private note…" class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"></textarea>
                        <InputError :message="noteForm.errors.body" />
                        <Button type="submit" size="sm" :disabled="noteForm.processing">Add note</Button>
                    </form>
                    <ul class="mt-4 space-y-3">
                        <li v-for="note in application.notes" :key="note.id" class="rounded-lg bg-muted/40 p-3 text-sm">
                            <p class="whitespace-pre-wrap">{{ note.body }}</p>
                            <p class="mt-1 text-xs text-muted-foreground">{{ note.author ?? 'Someone' }} · {{ note.created_at }}</p>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</template>
```
> NOTE ON WAYFINDER NAMES: the generated action export names depend on controller method names. `update` → `update`, `storeNote` → likely `storeNote`, and the note route `admin.applications.notes.store` → `adminApplications.notes.store()` or `adminApplications.notesStore()`. After `wayfinder:generate`, open `resources/js/routes/admin/applications/index.ts` and `resources/js/actions/App/Http/Controllers/Admin/JobApplicationController.ts` and use the exact exported names. Adjust `notesStore`/`store`/`update`/`resume`/`show` imports in this file to match what was generated. Remove the duplicate/incorrect import lines accordingly.

- [ ] **Step 3: Build**

Run: `npm run build`
Expected: builds. If it fails on Wayfinder import names, correct them per the note above, then rebuild.

- [ ] **Step 4: Commit**

```bash
git add resources/js/pages/admin/applications
git commit -m "feat: add admin applications list and detail UI"
```

---

## Task 10: Public careers UI (Index + Show + apply form)

**Files:**
- Create: `resources/js/pages/public/Careers/Index.vue`, `resources/js/pages/public/Careers/Show.vue`

**Interfaces:**
- Consumes: `@/routes` (`careers` named routes), `MarketingLayout`, generated apply action.

- [ ] **Step 1: Create the public listing page**

Create `resources/js/pages/public/Careers/Index.vue`:
```vue
<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, Briefcase, MapPin } from 'lucide-vue-next';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { careers } from '@/routes';

defineProps<{
    jobs: {
        title: string;
        slug: string;
        location: string | null;
        employment_type: string;
        department_name: string | null;
        banner_path: string | null;
    }[];
}>();
</script>

<template>
    <MarketingLayout>
        <Head title="Careers" />

        <section class="mx-auto max-w-5xl px-4 py-16 sm:py-24">
            <p class="text-sm font-semibold tracking-wider text-primary uppercase">Careers</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">Join the CorePathBPO team</h1>
            <p class="mt-3 max-w-2xl text-muted-foreground">Explore our open roles and apply in minutes.</p>

            <div v-if="jobs.length === 0" class="mt-12 rounded-xl border border-dashed p-12 text-center text-muted-foreground">
                <Briefcase class="mx-auto h-6 w-6" />
                <p class="mt-3 text-sm">No open positions right now. Please check back soon.</p>
            </div>

            <div v-else class="mt-10 grid gap-4">
                <Link
                    v-for="job in jobs"
                    :key="job.slug"
                    :href="careers.show(job.slug).url"
                    class="group flex items-center justify-between gap-4 rounded-xl border bg-card p-5 transition hover:border-primary/50 hover:shadow-sm"
                >
                    <div>
                        <h2 class="font-semibold group-hover:text-primary">{{ job.title }}</h2>
                        <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
                            <span v-if="job.department_name">{{ job.department_name }}</span>
                            <span class="inline-flex items-center gap-1"><MapPin class="h-3 w-3" />{{ job.location ?? 'Flexible' }}</span>
                            <span>{{ job.employment_type }}</span>
                        </div>
                    </div>
                    <ArrowRight class="h-5 w-5 shrink-0 text-muted-foreground transition group-hover:translate-x-1 group-hover:text-primary" />
                </Link>
            </div>
        </section>
    </MarketingLayout>
</template>
```

- [ ] **Step 2: Create the public detail + apply page**

Create `resources/js/pages/public/Careers/Show.vue`:
```vue
<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { MapPin } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { careers } from '@/routes';

const props = defineProps<{
    job: {
        title: string;
        slug: string;
        location: string | null;
        employment_type: string;
        department_name: string | null;
        description: string;
        banner_path: string | null;
    };
}>();

const form = useForm<{
    full_name: string;
    email: string;
    phone: string;
    linkedin_url: string;
    portfolio_url: string;
    expected_salary: string;
    available_from: string;
    resume: File | null;
}>({
    full_name: '',
    email: '',
    phone: '',
    linkedin_url: '',
    portfolio_url: '',
    expected_salary: '',
    available_from: '',
    resume: null,
});

const onResume = (event: Event) => {
    const target = event.target as HTMLInputElement;
    form.resume = target.files?.[0] ?? null;
};

const submit = () => {
    form.post(careers.apply(props.job.slug).url, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <MarketingLayout>
        <Head :title="job.title" />

        <article class="mx-auto max-w-3xl px-4 py-16 sm:py-24">
            <img v-if="job.banner_path" :src="job.banner_path" :alt="job.title" class="mb-8 w-full rounded-xl object-cover" />
            <p class="text-sm font-semibold tracking-wider text-primary uppercase">{{ job.department_name ?? 'Careers' }}</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">{{ job.title }}</h1>
            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground">
                <span class="inline-flex items-center gap-1"><MapPin class="h-4 w-4" />{{ job.location ?? 'Flexible' }}</span>
                <span>{{ job.employment_type }}</span>
            </div>

            <!-- Body HTML is sanitized server-side before storage. -->
            <div class="prose prose-sm dark:prose-invert mt-8 max-w-none" v-html="job.description"></div>

            <div class="mt-12 rounded-xl border bg-card p-6">
                <h2 class="text-lg font-semibold">Apply for this role</h2>
                <form class="mt-5 grid gap-4 sm:grid-cols-2" @submit.prevent="submit">
                    <div>
                        <label class="text-sm font-medium" for="full_name">Full name</label>
                        <Input id="full_name" v-model="form.full_name" class="mt-2" />
                        <InputError class="mt-1" :message="form.errors.full_name" />
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="email">Email</label>
                        <Input id="email" v-model="form.email" type="email" class="mt-2" />
                        <InputError class="mt-1" :message="form.errors.email" />
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="phone">Phone</label>
                        <Input id="phone" v-model="form.phone" class="mt-2" />
                        <InputError class="mt-1" :message="form.errors.phone" />
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="expected_salary">Expected salary</label>
                        <Input id="expected_salary" v-model="form.expected_salary" class="mt-2" />
                        <InputError class="mt-1" :message="form.errors.expected_salary" />
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="linkedin_url">LinkedIn URL</label>
                        <Input id="linkedin_url" v-model="form.linkedin_url" type="url" class="mt-2" placeholder="https://" />
                        <InputError class="mt-1" :message="form.errors.linkedin_url" />
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="portfolio_url">Portfolio URL</label>
                        <Input id="portfolio_url" v-model="form.portfolio_url" type="url" class="mt-2" placeholder="https://" />
                        <InputError class="mt-1" :message="form.errors.portfolio_url" />
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="available_from">Available from</label>
                        <Input id="available_from" v-model="form.available_from" type="date" class="mt-2" />
                        <InputError class="mt-1" :message="form.errors.available_from" />
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="resume">Resume (PDF)</label>
                        <input id="resume" type="file" accept="application/pdf" class="mt-2 block w-full text-sm" @change="onResume" />
                        <InputError class="mt-1" :message="form.errors.resume" />
                    </div>
                    <div class="sm:col-span-2">
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Submitting…' : 'Submit application' }}
                        </Button>
                    </div>
                </form>
            </div>
        </article>
    </MarketingLayout>
</template>
```

- [ ] **Step 3: Build**

Run: `npm run build`
Expected: builds. Fix Wayfinder import names if needed (see Task 9 note).

- [ ] **Step 4: Re-run public tests (contract unchanged)**

Run: `php artisan test --compact --filter="CareersPublicTest|CareersApplyTest"`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add resources/js/pages/public/Careers
git commit -m "feat: add public careers listing, detail, and apply form"
```

---

## Task 11: Navigation wiring

**Files:**
- Modify: `resources/js/components/AppSidebar.vue`
- Modify: `resources/js/layouts/MarketingLayout.vue`
- Test: existing suite must stay green.

- [ ] **Step 1: Move Careers into the HR workspace and add Applications**

In `resources/js/components/AppSidebar.vue`:
- Remove the `Careers` entry from `websiteNavItems`.
- Add to `hrNavItems` (after `Announcements`), importing `adminApplications`:
```ts
import * as adminApplications from '@/routes/admin/applications';
```
```ts
    { title: 'Careers', href: adminCareers.index(), icon: Briefcase },
    { title: 'Applications', href: adminApplications.index(), icon: FileText },
```
Ensure `FileText` is imported from `lucide-vue-next` (add to the existing import list). `adminCareers` is already imported.

- [ ] **Step 2: Add Careers to the marketing nav**

In `resources/js/layouts/MarketingLayout.vue`:
- Add `careers` to the `@/routes` import.
- Add to the `navItems` computed array (e.g. after `services`):
```ts
    { label: 'Careers', href: careers.index().url() },
```
- Add a footer link near the other footer links:
```vue
<Link :href="careers.index().url()">Careers</Link>
```

- [ ] **Step 3: Build + full test run**

Run:
```bash
npm run build
php artisan test --compact
```
Expected: build succeeds; entire suite PASSES (99 existing HR tests + new careers tests).

- [ ] **Step 4: Commit**

```bash
git add resources/js/components/AppSidebar.vue resources/js/layouts/MarketingLayout.vue
git commit -m "feat: surface careers in HR workspace and marketing nav"
```

---

## Task 12: Final verification

- [ ] **Step 1: Regenerate Wayfinder + Pint + full build + full test**

Run:
```bash
php artisan wayfinder:generate --with-form
vendor/bin/pint --dirty --format agent
npm run build
php artisan test --compact
```
Expected: all green.

- [ ] **Step 2: Manual smoke (optional but recommended)**

Use the `run` or `verify` skill / browser to: create a published posting in admin → view `/careers` → open the posting → submit an application with a real PDF → confirm it appears under Applications with extracted text and a downloadable resume.

- [ ] **Step 3: Final commit (if Pint/wayfinder changed anything)**

```bash
git add -A
git commit -m "chore: regenerate wayfinder and apply pint formatting"
```

---

## Self-Review Notes

- **Spec coverage:** postings CRUD (T6, T8) ✓; public listing/detail (T4, T10) ✓; application submit + PDF storage + sync extraction + HR email + throttle (T5) ✓; extractor service failure-safe (T3) ✓; sanitized HTML body + banner (T6, T8) ✓; status pipeline + notes + detail view + resume download authz (T7, T9) ✓; HR-workspace placement + marketing nav (T11) ✓; deps (T1) ✓; tests across all backend behavior ✓.
- **Wayfinder caveat:** exact generated export names for the note route (`applications.notes.store`) must be confirmed after `wayfinder:generate`; Task 9 flags this and Task 8/10 rebuild to catch mismatches.
- **Route-key caveat:** `JobPosting::getRouteKeyName()` is `slug` for public routes; admin routes bind by `{jobPosting:id}` (T6 Step 5) to avoid slug collisions in management.
- **Disks:** resumes → private `local`; banners → `public` (`/storage/...`), requiring `storage:link` (already standard in this app).
