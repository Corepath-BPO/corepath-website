# Learning & Development Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** HR publishes learning materials (rich text, uploaded files, links, or any mix) that every staff member can browse from a new "Learning & Development" sidebar item.

**Architecture:** Three tables (`learning_materials`, `learning_material_attachments`, `learning_material_links`) modelled on Company Policies. Admin CRUD lives under `admin/learning` in the HR module; staff read under `my/learning`. Files sit on the private `local` disk and are streamed through routes. Only PDFs and images are ever served inline; everything else is always a download.

**Tech Stack:** Laravel 13 / PHP 8.5, Inertia v3 + Vue 3 + TypeScript, shadcn-vue, tiptap (`RichTextEditor.vue`), Wayfinder, Pest, MySQL (`corepath_testing` for tests).

**Spec:** `docs/superpowers/specs/2026-10-01-learning-development-design.md`

## Global Constraints

- Files: `mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg,webp,mp4`, `max:20480` (20 MB). Production PHP `upload_max_filesize = 24M`, so never raise this without changing `docker/php/php.ini` and nginx.
- Oversize message, verbatim: "This file is over 20 MB. Save it to OneDrive or Google Drive and add the share link under Links instead."
- Upload help text, verbatim: "Up to 20 MB per file. For larger files such as long videos or big decks, save them to OneDrive or Google Drive, set sharing to your organisation, and add the link under Links."
- Links help text, verbatim: "Use this for videos, big files on OneDrive/Google Drive, or any web page."
- Empty-material message, verbatim: "Add some text, a file, or a link."
- Link URLs: `http`/`https` only.
- Bodies are cleaned with `App\Support\RichText::clean()`.
- Admin access = `Module::Hr` (add `'learning'` to `Module::Hr->routeGroups()`).
- Staff can download files. No print-withholding (unlike Company Policies).
- Files are only served inline when `previewKind()` is `pdf` or `image`, always with `X-Content-Type-Options: nosniff`. Anything else is always a download.
- Follow `.ai/rules` (read `.ai/rules/index.md`); run `vendor/bin/pint --dirty --format agent` after PHP edits; never touch real databases.
- Commits go straight to `main` (no branch), no push unless asked. End each commit message with `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.

## Review Focus

1. **Removing the last file from a material with no text and no links** leaves staff an empty page. Expect the removal to be refused with the empty-material message. (Task 2 test.)
2. **Categories typed with different case or spacing** ("Excel" vs "excel ") split one category into two. Expect a new entry to adopt the existing spelling. (Task 1 + Task 2 tests.)
3. **An HTML or SVG upload served inline** would run as the signed-in user. Expect a non-PDF, non-image file to always arrive as a download, even without `?download=1`. It also isn't an allowed type anyway. (Task 3 test.)
4. **Blank link rows** (the admin clicked "Add link" and left it empty) block saving with a confusing "label required" error. Expect fully-blank rows to be dropped silently; half-filled rows still error. (Task 2 test.)
5. **A file ID from another material, or a draft's file,** fetched through a published material's URL. Expect 404 for staff. (Task 3 test.)

---

### Task 1: Schema, models and factories

**Files:**
- Create: migrations via `php artisan make:model LearningMaterial -mf --no-interaction`, `php artisan make:model LearningMaterialAttachment -mf --no-interaction`, `php artisan make:model LearningMaterialLink -mf --no-interaction`
- Create: `app/Models/LearningMaterial.php`, `app/Models/LearningMaterialAttachment.php`, `app/Models/LearningMaterialLink.php`
- Create: `database/factories/LearningMaterialFactory.php`, `LearningMaterialAttachmentFactory.php`, `LearningMaterialLinkFactory.php`
- Test: `tests/Feature/Learning/LearningMaterialModelTest.php`

**Interfaces:**
- Produces:
  - `LearningMaterial` with the relations `author(): BelongsTo`, `attachments(): HasMany` (ordered `sort_order`, `id`) and `links(): HasMany` (ordered `sort_order`, `id`). Scopes: `published()`, `inLibraryOrder()`.
  - Methods: `teaser(int $limit = 160): string`, `hasWrittenBody(): bool`, `attachUpload(UploadedFile $file): LearningMaterialAttachment`.
  - Static methods: `uniqueSlug(string $source, ?int $ignoreId = null): string`, `categories(): list<string>`, `canonicalCategory(string $category): string`. Route key: `slug`.
  - `LearningMaterialAttachment`: `previewKind(): 'pdf'|'image'|'none'`, `material(): BelongsTo`. Its `deleting` hook deletes the stored file.
  - `LearningMaterialLink`: `domain(): string`, `material(): BelongsTo`.
  - Factory states: `LearningMaterialFactory::draft()` and `published()`.

- [ ] **Step 1: Generate the models**

```bash
php artisan make:model LearningMaterial -mf --no-interaction
php artisan make:model LearningMaterialAttachment -mf --no-interaction
php artisan make:model LearningMaterialLink -mf --no-interaction
```

Rename nothing. The three migrations must run in this order (materials, then attachments, then links), which the generated timestamps already guarantee.

- [ ] **Step 2: Write the failing model test**

`tests/Feature/Learning/LearningMaterialModelTest.php`:

```php
<?php

use App\Models\LearningMaterial;
use App\Models\LearningMaterialAttachment;
use App\Models\LearningMaterialLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('categories are the distinct ones in use, A to Z', function () {
    LearningMaterial::factory()->create(['category' => 'Onboarding']);
    LearningMaterial::factory()->create(['category' => 'Excel']);
    LearningMaterial::factory()->create(['category' => 'Excel']);

    expect(LearningMaterial::categories())->toBe(['Excel', 'Onboarding']);
});

test('a category typed in another case adopts the existing spelling', function () {
    LearningMaterial::factory()->create(['category' => 'Customer Service']);

    expect(LearningMaterial::canonicalCategory('customer service'))->toBe('Customer Service')
        ->and(LearningMaterial::canonicalCategory('  Excel  '))->toBe('Excel');
});

test('the library orders by category, then position, then title', function () {
    LearningMaterial::factory()->create(['category' => 'Excel', 'sort_order' => 2, 'title' => 'Pivot tables']);
    LearningMaterial::factory()->create(['category' => 'Excel', 'sort_order' => 1, 'title' => 'Formulas']);
    LearningMaterial::factory()->create(['category' => 'Culture', 'sort_order' => 9, 'title' => 'Our story']);

    expect(LearningMaterial::query()->inLibraryOrder()->pluck('title')->all())
        ->toBe(['Our story', 'Formulas', 'Pivot tables']);
});

test('slugs stay unique', function () {
    LearningMaterial::factory()->create(['slug' => 'excel-basics']);

    expect(LearningMaterial::uniqueSlug('Excel Basics'))->toBe('excel-basics-1');
});

test('an upload is stored privately and its file leaves with it', function () {
    Storage::fake('local');
    $material = LearningMaterial::factory()->create();

    $attachment = $material->attachUpload(UploadedFile::fake()->create('deck.pptx', 100));

    Storage::disk('local')->assertExists($attachment->file_path);
    expect($attachment->original_name)->toBe('deck.pptx')
        ->and($attachment->file_path)->toStartWith('learning-materials/');

    $material->delete();

    Storage::disk('local')->assertMissing($attachment->file_path);
    expect(LearningMaterialAttachment::count())->toBe(0);
});

test('only pdfs and images have an inline preview', function (string $mime, string $kind) {
    $attachment = LearningMaterialAttachment::factory()->make(['mime_type' => $mime]);

    expect($attachment->previewKind())->toBe($kind);
})->with([
    ['application/pdf', 'pdf'],
    ['image/png', 'image'],
    ['video/mp4', 'none'],
    ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'none'],
]);

test('a link names the site it goes to', function () {
    $link = LearningMaterialLink::factory()->make(['url' => 'https://www.youtube.com/watch?v=abc']);

    expect($link->domain())->toBe('youtube.com');
});
```

- [ ] **Step 3: Run it to verify it fails**

Run: `php artisan test --compact tests/Feature/Learning/LearningMaterialModelTest.php`
Expected: FAIL (missing columns and methods).

- [ ] **Step 4: Write the migrations**

`..._create_learning_materials_table.php` `up()`:

```php
Schema::create('learning_materials', function (Blueprint $table) {
    $table->id();
    $table->string('title', 160);
    $table->string('slug')->unique();
    // Free text rather than an enum: HR invents categories as the library
    // grows, and a code change per category would stall it.
    $table->string('category', 80);
    $table->string('summary', 300)->nullable();
    $table->longText('body')->nullable();
    $table->boolean('is_published')->default(false);
    $table->unsignedInteger('sort_order')->default(0);
    $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamps();

    $table->index(['is_published', 'category', 'sort_order']);
});
```

`down()`: `Schema::dropIfExists('learning_materials');`

`..._create_learning_material_attachments_table.php` `up()`:

```php
Schema::create('learning_material_attachments', function (Blueprint $table) {
    $table->id();
    $table->foreignId('learning_material_id')->constrained()->cascadeOnDelete();
    $table->string('file_path');
    $table->string('original_name');
    $table->string('mime_type')->nullable();
    $table->unsignedBigInteger('size')->default(0);
    $table->unsignedInteger('sort_order')->default(0);
    $table->timestamps();
});
```

`..._create_learning_material_links_table.php` `up()`:

```php
Schema::create('learning_material_links', function (Blueprint $table) {
    $table->id();
    $table->foreignId('learning_material_id')->constrained()->cascadeOnDelete();
    $table->string('label', 160);
    $table->string('url', 2048);
    $table->unsignedInteger('sort_order')->default(0);
    $table->timestamps();
});
```

Each `down()` drops its own table. Keep a short class docblock on each migration, in the style of `create_company_policies_table.php`.

- [ ] **Step 5: Write the models**

`app/Models/LearningMaterial.php`:

```php
<?php

namespace App\Models;

use Database\Factories\LearningMaterialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

#[Fillable([
    'user_id',
    'title',
    'slug',
    'category',
    'summary',
    'body',
    'is_published',
    'sort_order',
])]
class LearningMaterial extends Model
{
    /** @use HasFactory<LearningMaterialFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        // One at a time rather than by the database's cascade, so each
        // attachment's deleting hook takes its file with it.
        static::deleting(function (LearningMaterial $material): void {
            $material->attachments->each->delete();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @param  Builder<LearningMaterial>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * Category A to Z, then the position HR arranged, then title so two
     * untouched materials never swap places between page loads.
     *
     * @param  Builder<LearningMaterial>  $query
     */
    public function scopeInLibraryOrder(Builder $query): void
    {
        $query->orderBy('category')->orderBy('sort_order')->orderBy('title');
    }

    public function teaser(int $limit = 160): string
    {
        $summary = trim((string) $this->summary);

        if ($summary !== '') {
            return Str::limit($summary, $limit);
        }

        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($this->body ?? '')) ?? ''), $limit);
    }

    public function hasWrittenBody(): bool
    {
        return trim(strip_tags((string) $this->body)) !== '';
    }

    /**
     * Files land on the private disk and are streamed through a route, so a
     * training deck is not handed to anyone holding a guessed URL.
     */
    public function attachUpload(UploadedFile $file): LearningMaterialAttachment
    {
        return $this->attachments()->create([
            'file_path' => $file->store('learning-materials', 'local'),
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize(),
            'sort_order' => (int) $this->attachments()->max('sort_order') + 1,
        ]);
    }

    public static function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source);

        if ($base === '') {
            $base = 'material';
        }

        $slug = $base;
        $suffix = 1;

        while (self::query()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists()
        ) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /**
     * Every category in use, A to Z, for the editor's suggestions.
     *
     * @return list<string>
     */
    public static function categories(): array
    {
        return self::query()->distinct()->orderBy('category')->pluck('category')->values()->all();
    }

    /**
     * The spelling already in use when one matches ignoring case, so "excel"
     * joins "Excel" rather than starting a second group.
     */
    public static function canonicalCategory(string $category): string
    {
        $category = Str::squish($category);

        return collect(self::categories())
            ->first(fn (string $existing): bool => Str::lower($existing) === Str::lower($category)) ?? $category;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return HasMany<LearningMaterialAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(LearningMaterialAttachment::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<LearningMaterialLink, $this>
     */
    public function links(): HasMany
    {
        return $this->hasMany(LearningMaterialLink::class)->orderBy('sort_order')->orderBy('id');
    }
}
```

`app/Models/LearningMaterialAttachment.php`:

```php
<?php

namespace App\Models;

use Database\Factories\LearningMaterialAttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'learning_material_id',
    'file_path',
    'original_name',
    'mime_type',
    'size',
    'sort_order',
])]
class LearningMaterialAttachment extends Model
{
    /** @use HasFactory<LearningMaterialAttachmentFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::deleting(function (LearningMaterialAttachment $attachment): void {
            Storage::disk('local')->delete($attachment->file_path);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * What may be shown in the browser rather than downloaded. Only formats
     * that cannot carry script: serving anything else inline from the app's
     * own origin would let an upload run as the signed-in reader.
     */
    public function previewKind(): string
    {
        return match (true) {
            $this->mime_type === 'application/pdf' => 'pdf',
            str_starts_with((string) $this->mime_type, 'image/') && $this->mime_type !== 'image/svg+xml' => 'image',
            default => 'none',
        };
    }

    /**
     * @return BelongsTo<LearningMaterial, $this>
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(LearningMaterial::class, 'learning_material_id');
    }
}
```

`app/Models/LearningMaterialLink.php`:

```php
<?php

namespace App\Models;

use Database\Factories\LearningMaterialLinkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'learning_material_id',
    'label',
    'url',
    'sort_order',
])]
class LearningMaterialLink extends Model
{
    /** @use HasFactory<LearningMaterialLinkFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * The site the link opens, shown beside it so staff know where a click
     * will take them before they make it.
     */
    public function domain(): string
    {
        return Str::after((string) parse_url($this->url, PHP_URL_HOST), 'www.');
    }

    /**
     * @return BelongsTo<LearningMaterial, $this>
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(LearningMaterial::class, 'learning_material_id');
    }
}
```

Note: `Str::after('youtube.com', 'www.')` returns the subject unchanged when the search string is absent, so hosts without `www.` are safe.

- [ ] **Step 6: Write the factories**

`LearningMaterialFactory::definition()`:

```php
$title = Str::title(fake()->unique()->words(3, true));

return [
    'user_id' => User::factory(),
    'title' => $title,
    'slug' => Str::slug($title),
    'category' => fake()->randomElement(['Onboarding', 'Excel', 'Customer Service']),
    'summary' => fake()->sentence(),
    'body' => '<p>'.fake()->paragraph().'</p>',
    'is_published' => true,
    'sort_order' => 0,
];
```

Add `draft()` (`is_published => false`) and `published()` (`is_published => true`) states, following `CompanyPolicyFactory`.

`LearningMaterialAttachmentFactory::definition()`:

```php
$name = fake()->unique()->slug(3).'.pdf';

return [
    'learning_material_id' => LearningMaterial::factory(),
    'file_path' => 'learning-materials/'.$name,
    'original_name' => $name,
    'mime_type' => 'application/pdf',
    'size' => fake()->numberBetween(1000, 500000),
    'sort_order' => 0,
];
```

`LearningMaterialLinkFactory::definition()`:

```php
return [
    'learning_material_id' => LearningMaterial::factory(),
    'label' => fake()->sentence(3),
    'url' => 'https://'.fake()->domainName().'/'.fake()->slug(2),
    'sort_order' => 0,
];
```

- [ ] **Step 7: Run the tests to verify they pass**

Run: `php artisan test --compact tests/Feature/Learning/LearningMaterialModelTest.php`
Expected: PASS (10 including dataset rows).

- [ ] **Step 8: Format and commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Models/LearningMaterial*.php database/migrations/*learning_material* database/factories/LearningMaterial*.php tests/Feature/Learning/LearningMaterialModelTest.php
git commit -m "feat: learning materials, their files and links

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 2: Admin management (backend)

**Files:**
- Create: `app/Support/LearningFileRules.php`
- Create: `app/Http/Requests/StoreLearningMaterialRequest.php`, `app/Http/Requests/StoreLearningMaterialFileRequest.php`
- Create: `app/Http/Controllers/Admin/LearningMaterialController.php`, `app/Http/Controllers/Admin/LearningMaterialAttachmentController.php`
- Modify: `app/Enums/Module.php` (the `self::Hr` line in `routeGroups()`)
- Modify: `routes/web.php` (inside the `admin` group, after the company-policies block)
- Test: `tests/Feature/Learning/AdminLearningMaterialTest.php`

**Interfaces:**
- Consumes: Task 1 models.
- Produces the routes below; Wayfinder then generates `@/actions/App/Http/Controllers/Admin/LearningMaterialController`, `@/actions/App/Http/Controllers/Admin/LearningMaterialAttachmentController` and `@/routes/admin/learning`:

  | Route | Name | Action |
  | --- | --- | --- |
  | GET `admin/learning` | `admin.learning.index` | `index` |
  | POST `admin/learning/reorder` | `admin.learning.reorder` | `reorder` (body `ids: int[]`) |
  | GET `admin/learning/create` | `admin.learning.create` | `create` |
  | POST `admin/learning` | `admin.learning.store` | `store` |
  | GET `admin/learning/{learningMaterial}/edit` | `admin.learning.edit` | `edit` |
  | PUT `admin/learning/{learningMaterial}` | `admin.learning.update` | `update` |
  | POST `admin/learning/{learningMaterial}/toggle` | `admin.learning.toggle` | `toggle` |
  | DELETE `admin/learning/{learningMaterial}` | `admin.learning.destroy` | `destroy` |
  | POST `admin/learning/{learningMaterial}/files` | `admin.learning.files.store` | attachment `store` (body `files[]`) |
  | GET `admin/learning/{learningMaterial}/files/{attachment}` | `admin.learning.files.show` | attachment `show` (download) |
  | DELETE `admin/learning/{learningMaterial}/files/{attachment}` | `admin.learning.files.destroy` | attachment `destroy` |

- Inertia props:
  - `admin/learning/Index` receives `materials: {id, title, slug, category, summary, has_body, is_published, attachments_count, links_count, author_name, updated_at}[]`.
  - `admin/learning/Create` receives `categories: string[]`.
  - `admin/learning/Edit` receives `categories: string[]` and `material: {id, title, slug, category, summary, body, is_published, updated_at, attachments: {id, name, size, preview}[], links: {label, url}[]}`.

- [ ] **Step 1: Write the failing tests**

`tests/Feature/Learning/AdminLearningMaterialTest.php`:

```php
<?php

use App\Models\LearningMaterial;
use App\Models\LearningMaterialAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function learningAdmin(): User
{
    return User::factory()->withModules(['hr'])->create();
}

test('hr admins see every material, drafts included', function () {
    LearningMaterial::factory()->create(['title' => 'Excel basics', 'category' => 'Excel']);
    LearningMaterial::factory()->draft()->create(['title' => 'Unfinished', 'category' => 'Excel']);

    $this->actingAs(learningAdmin())
        ->get(route('admin.learning.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/learning/Index')
            ->has('materials', 2));
});

test('an admin without the hr module and staff are kept out', function () {
    $this->actingAs(User::factory()->withModules(['company'])->create())
        ->get(route('admin.learning.index'))
        ->assertForbidden();

    $this->actingAs(User::factory()->staff()->create())
        ->get(route('admin.learning.index'))
        ->assertForbidden();
});

test('an admin can create a material with text, files and links', function () {
    Storage::fake('local');
    $admin = learningAdmin();

    $this->actingAs($admin)
        ->post(route('admin.learning.store'), [
            'title' => 'Excel basics',
            'category' => 'Excel',
            'summary' => 'Start here.',
            'body' => '<p>Read this first.</p><script>alert(1)</script>',
            'is_published' => true,
            'files' => [UploadedFile::fake()->create('workbook.xlsx', 200)],
            'links' => [['label' => 'Video walkthrough', 'url' => 'https://www.youtube.com/watch?v=abc']],
        ])
        ->assertRedirect();

    $material = LearningMaterial::sole();

    expect($material->body)->toBe('<p>Read this first.</p>')
        ->and($material->user_id)->toBe($admin->id)
        ->and($material->slug)->toBe('excel-basics')
        ->and($material->attachments)->toHaveCount(1)
        ->and($material->links->sole()->label)->toBe('Video walkthrough');
    Storage::disk('local')->assertExists($material->attachments->sole()->file_path);
});

test('a link alone or a file alone is enough', function () {
    Storage::fake('local');

    $this->actingAs(learningAdmin())
        ->post(route('admin.learning.store'), [
            'title' => 'Only a link',
            'category' => 'Culture',
            'links' => [['label' => 'Handbook', 'url' => 'https://example.com/handbook']],
        ])
        ->assertSessionHasNoErrors();

    $this->post(route('admin.learning.store'), [
        'title' => 'Only a file',
        'category' => 'Culture',
        'files' => [UploadedFile::fake()->create('guide.pdf', 50, 'application/pdf')],
    ])->assertSessionHasNoErrors();

    expect(LearningMaterial::count())->toBe(2);
});

test('a material with nothing in it is refused', function () {
    $this->actingAs(learningAdmin())
        ->post(route('admin.learning.store'), [
            'title' => 'Empty',
            'category' => 'Culture',
            'body' => '<p></p>',
        ])
        ->assertSessionHasErrors(['body' => 'Add some text, a file, or a link.']);
});

test('only http and https links are accepted', function (string $url) {
    $this->actingAs(learningAdmin())
        ->post(route('admin.learning.store'), [
            'title' => 'Sneaky',
            'category' => 'Culture',
            'links' => [['label' => 'Click me', 'url' => $url]],
        ])
        ->assertSessionHasErrors('links.0.url');
})->with(['javascript:alert(1)', 'ftp://example.com/file', 'data:text/html,hi']);

test('blank link rows are dropped, half-filled ones are not', function () {
    $this->actingAs(learningAdmin())
        ->post(route('admin.learning.store'), [
            'title' => 'Tidy',
            'category' => 'Culture',
            'body' => '<p>Text.</p>',
            'links' => [['label' => '', 'url' => ''], ['label' => 'No url', 'url' => '']],
        ])
        ->assertSessionHasErrors('links.0.url')
        ->assertSessionDoesntHaveErrors('links.1.url');
});

test('a file over 20 MB is sent to OneDrive or Google Drive', function () {
    Storage::fake('local');

    $this->actingAs(learningAdmin())
        ->post(route('admin.learning.store'), [
            'title' => 'Big',
            'category' => 'Culture',
            'files' => [UploadedFile::fake()->create('long.mp4', 20481, 'video/mp4')],
        ])
        ->assertSessionHasErrors(['files.0' => 'This file is over 20 MB. Save it to OneDrive or Google Drive and add the share link under Links instead.']);
});

test('a new category spelling joins the existing one', function () {
    LearningMaterial::factory()->create(['category' => 'Customer Service']);

    $this->actingAs(learningAdmin())
        ->post(route('admin.learning.store'), [
            'title' => 'Calls',
            'category' => 'customer service',
            'body' => '<p>Text.</p>',
        ]);

    expect(LearningMaterial::where('title', 'Calls')->value('category'))->toBe('Customer Service');
});

test('the editor offers the categories already in use', function () {
    LearningMaterial::factory()->create(['category' => 'Excel']);

    $this->actingAs(learningAdmin())
        ->get(route('admin.learning.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/learning/Create')
            ->where('categories', ['Excel']));
});

test('updating replaces the links', function () {
    $material = LearningMaterial::factory()->create();
    $material->links()->create(['label' => 'Old', 'url' => 'https://old.example.com']);

    $this->actingAs(learningAdmin())
        ->put(route('admin.learning.update', $material), [
            'title' => $material->title,
            'category' => $material->category,
            'body' => '<p>Still here.</p>',
            'links' => [['label' => 'New', 'url' => 'https://new.example.com']],
        ])
        ->assertRedirect(route('admin.learning.edit', $material));

    expect($material->links()->pluck('label')->all())->toBe(['New']);
});

test('files are added and removed from the edit page', function () {
    Storage::fake('local');
    $material = LearningMaterial::factory()->create();

    $this->actingAs(learningAdmin())
        ->post(route('admin.learning.files.store', $material), [
            'files' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')],
        ])
        ->assertSessionHasNoErrors();

    $attachment = $material->attachments()->sole();

    $this->delete(route('admin.learning.files.destroy', [$material, $attachment]));

    expect($material->attachments()->count())->toBe(0);
    Storage::disk('local')->assertMissing($attachment->file_path);
});

test('the last file cannot be removed from a material with nothing else in it', function () {
    Storage::fake('local');
    $material = LearningMaterial::factory()->create(['body' => null]);
    $attachment = $material->attachUpload(UploadedFile::fake()->create('only.pdf', 10, 'application/pdf'));

    $this->actingAs(learningAdmin())
        ->delete(route('admin.learning.files.destroy', [$material, $attachment]))
        ->assertSessionHasErrors(['file' => 'Add some text, a file, or a link.']);

    expect($material->attachments()->count())->toBe(1);
});

test('a file cannot be removed through another material', function () {
    $material = LearningMaterial::factory()->create();
    $other = LearningMaterialAttachment::factory()->create();

    $this->actingAs(learningAdmin())
        ->delete(route('admin.learning.files.destroy', [$material, $other]))
        ->assertNotFound();
});

test('publishing flips from the list and reorder saves positions', function () {
    $first = LearningMaterial::factory()->draft()->create(['category' => 'Excel']);
    $second = LearningMaterial::factory()->create(['category' => 'Excel']);

    $this->actingAs(learningAdmin())->post(route('admin.learning.toggle', $first));
    expect($first->fresh()->is_published)->toBeTrue();

    $this->post(route('admin.learning.reorder'), ['ids' => [$second->id, $first->id]]);
    expect($second->fresh()->sort_order)->toBe(1)
        ->and($first->fresh()->sort_order)->toBe(2);
});

test('deleting a material deletes its files', function () {
    Storage::fake('local');
    $material = LearningMaterial::factory()->create();
    $attachment = $material->attachUpload(UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'));

    $this->actingAs(learningAdmin())
        ->delete(route('admin.learning.destroy', $material))
        ->assertRedirect(route('admin.learning.index'));

    expect(LearningMaterial::count())->toBe(0);
    Storage::disk('local')->assertMissing($attachment->file_path);
});
```

- [ ] **Step 2: Run it to verify it fails**

Run: `php artisan test --compact tests/Feature/Learning/AdminLearningMaterialTest.php`
Expected: FAIL ("Route [admin.learning.index] not defined").

- [ ] **Step 3: Give the module the routes**

In `app/Enums/Module.php`, append `'learning'` to the `self::Hr` array in `routeGroups()`:

```php
self::Hr => ['hr', 'staff', 'job-descriptions', 'change-requests', 'leave-requests', 'leave-monetizations', 'attendance', 'attendance-requests', 'overtime-requests', 'announcements', 'awards', 'departments', 'positions', 'shifts', 'kpi-reviews', 'competencies', 'performance-evaluations', 'learning'],
```

- [ ] **Step 4: Shared file rules**

`app/Support/LearningFileRules.php`:

```php
<?php

namespace App\Support;

/**
 * What a learning material's upload may be, shared by the create form and
 * the edit page's file picker.
 *
 * 20 MB sits under the server's 24 MB upload_max_filesize, so an oversized
 * file fails here with advice rather than as a blank server error.
 */
final class LearningFileRules
{
    /** @var list<string> */
    public const FILE = ['file', 'max:20480', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg,webp,mp4'];

    /**
     * @return array<string, string>
     */
    public static function messages(string $attribute): array
    {
        return [
            "{$attribute}.max" => __('This file is over 20 MB. Save it to OneDrive or Google Drive and add the share link under Links instead.'),
            "{$attribute}.mimes" => __('This type of file cannot be uploaded. Use PDF, Word, Excel, PowerPoint, an image or MP4, or add it as a link.'),
        ];
    }
}
```

- [ ] **Step 5: The form requests**

`app/Http/Requests/StoreLearningMaterialRequest.php` is used by both store and update:

```php
<?php

namespace App\Http\Requests;

use App\Enums\Module;
use App\Models\LearningMaterial;
use App\Support\LearningFileRules;
use App\Support\PolicyBodyRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreLearningMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessModule(Module::Hr) === true;
    }

    /**
     * An untouched editor posts empty markup, and an "Add link" row left
     * blank posts two empty strings. Both mean nothing.
     */
    protected function prepareForValidation(): void
    {
        $links = collect((array) $this->input('links', []))
            ->filter(fn (mixed $link): bool => is_array($link)
                && (trim((string) ($link['label'] ?? '')) !== '' || trim((string) ($link['url'] ?? '')) !== ''))
            ->values()
            ->all();

        $this->merge([
            'body' => PolicyBodyRules::normalize($this->input('body')),
            'links' => $links,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', 'string', 'max:80'],
            'summary' => ['nullable', 'string', 'max:300'],
            'body' => ['nullable', 'string', 'max:200000'],
            'is_published' => ['boolean'],
            'files' => ['array', 'max:10'],
            'files.*' => LearningFileRules::FILE,
            'links' => ['array', 'max:20'],
            'links.*.label' => ['required', 'string', 'max:160'],
            'links.*.url' => ['required', 'string', 'max:2048', 'url:http,https'],
        ];
    }

    /**
     * A material staff can open must hold something: text, a file (new or
     * already attached), or a link.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $material = $this->route('learningMaterial');
                $hasFiles = $this->file('files', []) !== []
                    || ($material instanceof LearningMaterial && $material->attachments()->exists());

                if ($this->input('body') === null && ! $hasFiles && $this->input('links') === []) {
                    $validator->errors()->add('body', __('Add some text, a file, or a link.'));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...LearningFileRules::messages('files.*'),
            'links.*.url.url' => __('Links must start with http:// or https://.'),
            'links.*.url.required' => __('Add the address this link goes to.'),
            'links.*.label.required' => __('Give this link a name staff will recognise.'),
        ];
    }
}
```

`app/Http/Requests/StoreLearningMaterialFileRequest.php`:

```php
<?php

namespace App\Http\Requests;

use App\Enums\Module;
use App\Support\LearningFileRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreLearningMaterialFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessModule(Module::Hr) === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'files' => ['required', 'array', 'max:10'],
            'files.*' => LearningFileRules::FILE,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return LearningFileRules::messages('files.*');
    }
}
```

- [ ] **Step 6: The admin controllers**

`app/Http/Controllers/Admin/LearningMaterialController.php`:

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLearningMaterialRequest;
use App\Models\LearningMaterial;
use App\Models\LearningMaterialAttachment;
use App\Models\LearningMaterialLink;
use App\Support\RichText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Learning & Development library, as HR manages it. Writing is a full
 * page rather than a dialog: a material is put together over several visits.
 */
class LearningMaterialController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/learning/Index', [
            'materials' => LearningMaterial::query()
                ->with('author:id,name')
                ->withCount(['attachments', 'links'])
                ->inLibraryOrder()
                ->get()
                ->map(fn (LearningMaterial $material): array => [
                    'id' => $material->id,
                    'title' => $material->title,
                    'slug' => $material->slug,
                    'category' => $material->category,
                    'summary' => $material->teaser(),
                    'has_body' => $material->hasWrittenBody(),
                    'is_published' => $material->is_published,
                    'attachments_count' => $material->attachments_count,
                    'links_count' => $material->links_count,
                    'author_name' => $material->author?->name,
                    'updated_at' => $material->updated_at?->diffForHumans(),
                ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/learning/Create', [
            'categories' => LearningMaterial::categories(),
        ]);
    }

    public function store(StoreLearningMaterialRequest $request): RedirectResponse
    {
        $material = DB::transaction(function () use ($request): LearningMaterial {
            $data = $this->preparedData($request);

            $material = LearningMaterial::create([
                ...$data,
                'user_id' => $request->user()->id,
                'slug' => LearningMaterial::uniqueSlug($data['title']),
                'sort_order' => $this->nextPosition($data['category']),
            ]);

            foreach ($request->file('files', []) as $file) {
                $material->attachUpload($file);
            }

            $this->syncLinks($material, $request->validated('links', []));

            return $material;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Material created.')]);

        return to_route('admin.learning.edit', $material);
    }

    public function edit(LearningMaterial $learningMaterial): Response
    {
        $learningMaterial->load(['attachments', 'links']);

        return Inertia::render('admin/learning/Edit', [
            'categories' => LearningMaterial::categories(),
            'material' => [
                'id' => $learningMaterial->id,
                'title' => $learningMaterial->title,
                'slug' => $learningMaterial->slug,
                'category' => $learningMaterial->category,
                'summary' => $learningMaterial->summary,
                'body' => $learningMaterial->body ?? '',
                'is_published' => $learningMaterial->is_published,
                'updated_at' => $learningMaterial->updated_at?->diffForHumans(),
                'attachments' => $learningMaterial->attachments
                    ->map(fn (LearningMaterialAttachment $attachment): array => [
                        'id' => $attachment->id,
                        'name' => $attachment->original_name,
                        'size' => $attachment->size,
                        'preview' => $attachment->previewKind(),
                    ])
                    ->all(),
                'links' => $learningMaterial->links
                    ->map(fn (LearningMaterialLink $link): array => ['label' => $link->label, 'url' => $link->url])
                    ->all(),
            ],
        ]);
    }

    public function update(StoreLearningMaterialRequest $request, LearningMaterial $learningMaterial): RedirectResponse
    {
        DB::transaction(function () use ($request, $learningMaterial): void {
            $data = $this->preparedData($request);

            // Moved to another category, it joins the end of that one.
            if ($data['category'] !== $learningMaterial->category) {
                $data['sort_order'] = $this->nextPosition($data['category']);
            }

            $learningMaterial->update($data);
            $this->syncLinks($learningMaterial, $request->validated('links', []));
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Material updated.')]);

        return to_route('admin.learning.edit', $learningMaterial);
    }

    public function toggle(LearningMaterial $learningMaterial): RedirectResponse
    {
        $learningMaterial->update(['is_published' => ! $learningMaterial->is_published]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $learningMaterial->is_published
                ? __('Published. Staff can open it now.')
                : __('Hidden from staff.'),
        ]);

        return back();
    }

    /**
     * The whole order arrives at once: a move shifts everything it passed.
     */
    public function reorder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ]);

        $known = LearningMaterial::query()->pluck('id')->all();
        $ordered = array_values(array_intersect($validated['ids'], $known));

        DB::transaction(function () use ($ordered): void {
            foreach ($ordered as $position => $id) {
                LearningMaterial::whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });

        return back();
    }

    public function destroy(LearningMaterial $learningMaterial): RedirectResponse
    {
        $learningMaterial->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Material deleted.')]);

        return to_route('admin.learning.index');
    }

    /**
     * @return array{title: string, category: string, summary: ?string, body: ?string, is_published: bool}
     */
    private function preparedData(StoreLearningMaterialRequest $request): array
    {
        return [
            'title' => $request->string('title')->trim()->value(),
            'category' => LearningMaterial::canonicalCategory($request->string('category')->value()),
            'summary' => $request->validated('summary'),
            'body' => RichText::clean($request->validated('body')),
            'is_published' => $request->boolean('is_published'),
        ];
    }

    /**
     * Links are saved as the list the form holds, so a removed row is gone
     * and the order on screen is the order staff see.
     *
     * @param  list<array{label: string, url: string}>  $links
     */
    private function syncLinks(LearningMaterial $material, array $links): void
    {
        $material->links()->delete();

        foreach (array_values($links) as $position => $link) {
            $material->links()->create([
                'label' => $link['label'],
                'url' => $link['url'],
                'sort_order' => $position + 1,
            ]);
        }
    }

    private function nextPosition(string $category): int
    {
        return (int) LearningMaterial::query()->where('category', $category)->max('sort_order') + 1;
    }
}
```

`app/Http/Controllers/Admin/LearningMaterialAttachmentController.php`:

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLearningMaterialFileRequest;
use App\Models\LearningMaterial;
use App\Models\LearningMaterialAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Files on a saved material. Uploaded straight from the edit page, one
 * picker at a time, rather than resubmitted with the whole form.
 */
class LearningMaterialAttachmentController extends Controller
{
    public function store(StoreLearningMaterialFileRequest $request, LearningMaterial $learningMaterial): RedirectResponse
    {
        foreach ($request->file('files') as $file) {
            $learningMaterial->attachUpload($file);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Files added.')]);

        return back();
    }

    public function show(LearningMaterial $learningMaterial, LearningMaterialAttachment $attachment): StreamedResponse
    {
        abort_unless($attachment->learning_material_id === $learningMaterial->id, 404);
        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }

    public function destroy(LearningMaterial $learningMaterial, LearningMaterialAttachment $attachment): RedirectResponse
    {
        abort_unless($attachment->learning_material_id === $learningMaterial->id, 404);

        // The last thing in a material with no text or links would leave staff
        // a title and an empty page.
        $isLastContent = ! $learningMaterial->hasWrittenBody()
            && $learningMaterial->links()->doesntExist()
            && $learningMaterial->attachments()->count() === 1;

        if ($isLastContent) {
            throw ValidationException::withMessages(['file' => __('Add some text, a file, or a link.')]);
        }

        $attachment->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('File removed.')]);

        return back();
    }
}
```

- [ ] **Step 7: Register the routes**

In `routes/web.php`, add the imports next to the Company Policy ones:

```php
use App\Http\Controllers\Admin\LearningMaterialAttachmentController as AdminLearningMaterialAttachmentController;
use App\Http\Controllers\Admin\LearningMaterialController as AdminLearningMaterialController;
```

Then, inside the `admin` group, directly after the last `company-policies` route:

```php
            // Learning & Development. HR's library of training material --
            // text, files and links -- that every staff member can browse.
            Route::get('learning', [AdminLearningMaterialController::class, 'index'])->name('learning.index');
            Route::post('learning/reorder', [AdminLearningMaterialController::class, 'reorder'])->name('learning.reorder');
            Route::get('learning/create', [AdminLearningMaterialController::class, 'create'])->name('learning.create');
            Route::post('learning', [AdminLearningMaterialController::class, 'store'])->name('learning.store');
            Route::get('learning/{learningMaterial}/edit', [AdminLearningMaterialController::class, 'edit'])->name('learning.edit');
            Route::put('learning/{learningMaterial}', [AdminLearningMaterialController::class, 'update'])->name('learning.update');
            Route::post('learning/{learningMaterial}/toggle', [AdminLearningMaterialController::class, 'toggle'])->name('learning.toggle');
            Route::delete('learning/{learningMaterial}', [AdminLearningMaterialController::class, 'destroy'])->name('learning.destroy');
            Route::post('learning/{learningMaterial}/files', [AdminLearningMaterialAttachmentController::class, 'store'])->name('learning.files.store');
            Route::get('learning/{learningMaterial}/files/{attachment}', [AdminLearningMaterialAttachmentController::class, 'show'])->name('learning.files.show');
            Route::delete('learning/{learningMaterial}/files/{attachment}', [AdminLearningMaterialAttachmentController::class, 'destroy'])->name('learning.files.destroy');
```

- [ ] **Step 8: Run the tests to verify they pass**

Run: `php artisan test --compact tests/Feature/Learning/AdminLearningMaterialTest.php`
Expected: PASS. Two likely failures, and their fixes:
- If `blank link rows…` fails because `links.0` is the half-filled row after filtering, that is correct behaviour: the dropped blank row shifts the index. The test already asserts `links.0.url` errors and `links.1.url` does not.
- If Inertia `/` component-existence checks fail for `admin/learning/Index`, `Create` or `Edit`, create placeholder SFCs now (Task 4 replaces them), for example `<template><div /></template>`.

- [ ] **Step 9: Format and commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Enums/Module.php app/Support/LearningFileRules.php app/Http/Requests/StoreLearningMaterial*.php app/Http/Controllers/Admin/LearningMaterial*.php routes/web.php tests/Feature/Learning/AdminLearningMaterialTest.php resources/js/pages/admin/learning
git commit -m "feat: HR can write learning materials with files and links

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 3: Staff library (backend)

**Files:**
- Create: `app/Http/Controllers/LearningMaterialController.php`
- Modify: `routes/web.php` (staff group, after the `company-policies` routes near line 317)
- Test: `tests/Feature/Learning/StaffLearningMaterialTest.php`

**Interfaces:**
- Consumes: Task 1 models.
- Produces:

  | Route | Name | Action |
  | --- | --- | --- |
  | GET `my/learning` | `learning.index` | `index` |
  | GET `my/learning/{learningMaterial}` | `learning.show` | `show` |
  | GET `my/learning/{learningMaterial}/files/{attachment}` | `learning.files.show` | `file` (`?download=1` forces a download) |

- Inertia props:
  - `learning/Index` receives `groups: {category: string, materials: {title, slug, summary, has_body, attachments_count, links_count}[]}[]`.
  - `learning/Show` receives `material: {title, slug, category, summary, body, updated_at, attachments: {id, name, size, preview}[], links: {label, url, domain}[]}`.

- [ ] **Step 1: Write the failing tests**

`tests/Feature/Learning/StaffLearningMaterialTest.php`:

```php
<?php

use App\Models\LearningMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('staff see published materials grouped by category', function () {
    LearningMaterial::factory()->create(['title' => 'Formulas', 'category' => 'Excel']);
    LearningMaterial::factory()->create(['title' => 'Our story', 'category' => 'Culture']);
    LearningMaterial::factory()->draft()->create(['title' => 'Unfinished', 'category' => 'Excel']);

    $this->actingAs(User::factory()->staff()->create())
        ->get(route('learning.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('learning/Index')
            ->has('groups', 2)
            ->where('groups.0.category', 'Culture')
            ->where('groups.1.category', 'Excel')
            ->has('groups.1.materials', 1)
            ->where('groups.1.materials.0.title', 'Formulas'));
});

test('staff open a published material with its files and links, not a draft', function () {
    $material = LearningMaterial::factory()->create(['slug' => 'excel-basics']);
    $material->links()->create(['label' => 'Video', 'url' => 'https://www.youtube.com/watch?v=abc', 'sort_order' => 1]);
    $draft = LearningMaterial::factory()->draft()->create();
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->get(route('learning.show', $material))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('learning/Show')
            ->where('material.slug', 'excel-basics')
            ->where('material.links.0.domain', 'youtube.com'));

    $this->get(route('learning.show', $draft))->assertNotFound();
});

test('guests are sent to log in', function () {
    $material = LearningMaterial::factory()->create();

    $this->get(route('learning.show', $material))->assertRedirect(route('login'));
});

test('staff can open a pdf in place and download it', function () {
    Storage::fake('local');
    $material = LearningMaterial::factory()->create();
    $attachment = $material->attachUpload(UploadedFile::fake()->create('guide.pdf', 10, 'application/pdf'));
    $this->actingAs(User::factory()->staff()->create());

    $inline = $this->get(route('learning.files.show', [$material, $attachment]))->assertOk();
    expect($inline->headers->get('content-disposition'))->toStartWith('inline')
        ->and($inline->headers->get('x-content-type-options'))->toBe('nosniff');

    $download = $this->get(route('learning.files.show', [$material, $attachment, 'download' => 1]))->assertOk();
    expect($download->headers->get('content-disposition'))->toStartWith('attachment');
});

test('a file the browser should not render is always a download', function () {
    Storage::fake('local');
    $material = LearningMaterial::factory()->create();
    $attachment = $material->attachUpload(UploadedFile::fake()->create('deck.pptx', 10));

    $response = $this->actingAs(User::factory()->staff()->create())
        ->get(route('learning.files.show', [$material, $attachment]))
        ->assertOk();

    expect($response->headers->get('content-disposition'))->toStartWith('attachment');
});

test('a draft file, or a file asked for through another material, is not found', function () {
    Storage::fake('local');
    $published = LearningMaterial::factory()->create();
    $draft = LearningMaterial::factory()->draft()->create();
    $draftFile = $draft->attachUpload(UploadedFile::fake()->create('secret.pdf', 10, 'application/pdf'));
    $this->actingAs(User::factory()->staff()->create());

    $this->get(route('learning.files.show', [$draft, $draftFile]))->assertNotFound();
    $this->get(route('learning.files.show', [$published, $draftFile]))->assertNotFound();
});
```

- [ ] **Step 2: Run it to verify it fails**

Run: `php artisan test --compact tests/Feature/Learning/StaffLearningMaterialTest.php`
Expected: FAIL ("Route [learning.index] not defined").

- [ ] **Step 3: The staff controller**

`app/Http/Controllers/LearningMaterialController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\LearningMaterial;
use App\Models\LearningMaterialAttachment;
use App\Models\LearningMaterialLink;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The Learning & Development library as staff browse it. Everyone signed in
 * sees the same published materials; drafts stay with HR.
 *
 * Unlike the handbook, these are meant to be taken away and used -- a
 * workbook to fill in, a deck to revise from -- so files download.
 */
class LearningMaterialController extends Controller
{
    public function index(): Response
    {
        /** @var Collection<string, Collection<int, LearningMaterial>> $byCategory */
        $byCategory = LearningMaterial::query()
            ->published()
            ->withCount(['attachments', 'links'])
            ->inLibraryOrder()
            ->get()
            ->groupBy('category');

        return Inertia::render('learning/Index', [
            'groups' => $byCategory
                ->map(fn (Collection $materials, string $category): array => [
                    'category' => $category,
                    'materials' => $materials
                        ->map(fn (LearningMaterial $material): array => [
                            'title' => $material->title,
                            'slug' => $material->slug,
                            'summary' => $material->teaser(),
                            'has_body' => $material->hasWrittenBody(),
                            'attachments_count' => $material->attachments_count,
                            'links_count' => $material->links_count,
                        ])
                        ->values()
                        ->all(),
                ])
                ->values()
                ->all(),
        ]);
    }

    public function show(LearningMaterial $learningMaterial): Response
    {
        abort_unless($learningMaterial->is_published, 404);

        $learningMaterial->load(['attachments', 'links']);

        return Inertia::render('learning/Show', [
            'material' => [
                'title' => $learningMaterial->title,
                'slug' => $learningMaterial->slug,
                'category' => $learningMaterial->category,
                'summary' => $learningMaterial->summary,
                'body' => $learningMaterial->body ?? '',
                'updated_at' => $learningMaterial->updated_at?->toFormattedDateString(),
                'attachments' => $learningMaterial->attachments
                    ->map(fn (LearningMaterialAttachment $attachment): array => [
                        'id' => $attachment->id,
                        'name' => $attachment->original_name,
                        'size' => $attachment->size,
                        'preview' => $attachment->previewKind(),
                    ])
                    ->all(),
                'links' => $learningMaterial->links
                    ->map(fn (LearningMaterialLink $link): array => [
                        'label' => $link->label,
                        'url' => $link->url,
                        'domain' => $link->domain(),
                    ])
                    ->all(),
            ],
        ]);
    }

    /**
     * Open in the browser only what cannot carry script (a PDF or an image);
     * everything else, or anything asked for with ?download=1, arrives as a
     * download. nosniff holds the browser to the declared type.
     */
    public function file(Request $request, LearningMaterial $learningMaterial, LearningMaterialAttachment $attachment): StreamedResponse
    {
        abort_unless($learningMaterial->is_published, 404);
        abort_unless($attachment->learning_material_id === $learningMaterial->id, 404);
        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        $headers = ['X-Content-Type-Options' => 'nosniff'];

        if ($request->boolean('download') || $attachment->previewKind() === 'none') {
            return Storage::disk('local')->download($attachment->file_path, $attachment->original_name, $headers);
        }

        return Storage::disk('local')->response(
            $attachment->file_path,
            $attachment->original_name,
            ['Content-Type' => $attachment->mime_type, ...$headers],
        );
    }
}
```

- [ ] **Step 4: Register the staff routes**

Import at the top of `routes/web.php`:

```php
use App\Http\Controllers\LearningMaterialController;
```

After the `company-policies.attachments.preview` route in the signed-in staff group:

```php
        // Learning & Development. Read by everyone signed in; unlike the
        // handbook, files here are meant to be downloaded and used.
        Route::get('my/learning', [LearningMaterialController::class, 'index'])->name('learning.index');
        Route::get('my/learning/{learningMaterial}', [LearningMaterialController::class, 'show'])->name('learning.show');
        Route::get('my/learning/{learningMaterial}/files/{attachment}', [LearningMaterialController::class, 'file'])->name('learning.files.show');
```

- [ ] **Step 5: Run the tests to verify they pass**

Run: `php artisan test --compact tests/Feature/Learning`
Expected: PASS (all Task 1–3 tests). If the component assertions fail because `learning/Index` or `learning/Show` doesn't exist yet, add placeholder SFCs (`<template><div /></template>`); Task 5 replaces them.

- [ ] **Step 6: Format and commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Http/Controllers/LearningMaterialController.php routes/web.php tests/Feature/Learning/StaffLearningMaterialTest.php resources/js/pages/learning
git commit -m "feat: staff can browse the learning library and download its files

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 4: Admin screens (frontend)

**Files:**
- Create: `resources/js/types/learning.ts`
- Create: `resources/js/lib/files.ts`
- Create: `resources/js/components/learning/LearningMaterialForm.vue`
- Create/replace: `resources/js/pages/admin/learning/Index.vue`, `Create.vue`, `Edit.vue`
- Modify: `resources/js/components/AppSidebar.vue` (HR "Organization" group + import)

**Interfaces:**
- Consumes: Task 2 routes (via Wayfinder) and props.
- Produces (used by Task 5):
  - `formatSize(bytes: number): string` from `@/lib/files`.
  - Types `LearningFile`, `LearningLink` and `LearningMaterialFormData` from `@/types/learning`.

Activate the `inertia-vue-development`, `shadcn-vue-development` and `wayfinder-development` skills before writing this task.

- [ ] **Step 1: Shared types and helper**

`resources/js/types/learning.ts`:

```ts
/** A file on a learning material, as the screens receive it. */
export type LearningFile = {
    id: number;
    name: string;
    size: number;
    /** What the browser can show in place. Decided server-side. */
    preview: 'pdf' | 'image' | 'none';
};

export type LearningLink = {
    label: string;
    url: string;
    /** The site it opens; only on the staff side. */
    domain?: string;
};

export type LearningMaterialFormData = {
    id: number;
    title: string;
    slug: string;
    category: string;
    summary: string | null;
    body: string;
    is_published: boolean;
    updated_at: string | null;
    attachments: LearningFile[];
    links: LearningLink[];
};
```

`resources/js/lib/files.ts`:

```ts
/** A byte count as people read it: 512 B, 38 KB, 4.2 MB. */
export function formatSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    if (bytes < 1024 * 1024) {
        return `${Math.round(bytes / 1024)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}
```

- [ ] **Step 2: The form component**

`resources/js/components/learning/LearningMaterialForm.vue`:

```vue
<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    Download,
    Eye,
    FileText,
    Link2,
    Paperclip,
    Plus,
    Save,
    Trash2,
    Upload,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    destroy as destroyFile,
    show as showFile,
    store as storeFiles,
} from '@/actions/App/Http/Controllers/Admin/LearningMaterialAttachmentController';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/LearningMaterialController';
import InputError from '@/components/InputError.vue';
import RichTextEditor from '@/components/RichTextEditor.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { useConfirm } from '@/composables/useConfirm';
import { formatSize } from '@/lib/files';
import * as learning from '@/routes/learning';
import type { LearningLink, LearningMaterialFormData } from '@/types/learning';

const UPLOAD_HELP =
    'Up to 20 MB per file. For larger files such as long videos or big decks, save them to OneDrive or Google Drive, set sharing to your organisation, and add the link under Links.';
const LINKS_HELP =
    'Use this for videos, big files on OneDrive/Google Drive, or any web page.';
const ACCEPT =
    '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.png,.jpg,.jpeg,.webp,.mp4';
const MAX_BYTES = 20 * 1024 * 1024;

const props = defineProps<{
    /** The material being edited, or null when writing a new one. */
    material?: LearningMaterialFormData | null;
    categories: string[];
}>();

const { confirm } = useConfirm();

const isEdit = computed(() => props.material != null);

const form = useForm<{
    title: string;
    category: string;
    summary: string;
    body: string;
    is_published: boolean;
    files: File[];
    links: LearningLink[];
}>({
    title: props.material?.title ?? '',
    category: props.material?.category ?? '',
    summary: props.material?.summary ?? '',
    body: props.material?.body ?? '',
    is_published: props.material?.is_published ?? false,
    files: [],
    links: props.material?.links.map((link) => ({ ...link })) ?? [],
});

const filesForm = useForm<{ files: File[] }>({ files: [] });

const fileInput = ref<HTMLInputElement | null>(null);

/** Files picked in the browser that are over the limit, named so the admin
 * knows which ones to move to OneDrive/Google Drive before uploading. */
const tooBig = ref<string[]>([]);

function submit(publish?: boolean): void {
    if (publish !== undefined) {
        form.is_published = publish;
    }

    if (props.material) {
        form.put(update.url(props.material.slug), { preserveScroll: true });

        return;
    }

    form.post(store.url(), { forceFormData: true });
}

function pickFiles(): void {
    fileInput.value?.click();
}

function onFilesPicked(event: Event): void {
    const picked = Array.from(
        (event.target as HTMLInputElement).files ?? [],
    );
    tooBig.value = picked
        .filter((file) => file.size > MAX_BYTES)
        .map((file) => file.name);
    const accepted = picked.filter((file) => file.size <= MAX_BYTES);

    if (fileInput.value) {
        fileInput.value.value = '';
    }

    if (accepted.length === 0) {
        return;
    }

    if (!props.material) {
        form.files = [...form.files, ...accepted];

        return;
    }

    filesForm.files = accepted;
    filesForm.post(storeFiles.url(props.material.slug), {
        preserveScroll: true,
        forceFormData: true,
        onFinish: () => filesForm.reset(),
    });
}

function dropPendingFile(index: number): void {
    form.files = form.files.filter((_, at) => at !== index);
}

async function removeFile(id: number, name: string): Promise<void> {
    if (!props.material) {
        return;
    }

    const ok = await confirm({
        title: 'Remove file?',
        message: `Remove "${name}" from this material?`,
        confirmLabel: 'Remove',
    });

    if (ok) {
        router.delete(destroyFile.url([props.material.slug, id]), {
            preserveScroll: true,
        });
    }
}

function addLink(): void {
    form.links = [...form.links, { label: '', url: '' }];
}

function removeLink(index: number): void {
    form.links = form.links.filter((_, at) => at !== index);
}

function moveLink(index: number, direction: -1 | 1): void {
    const target = index + direction;

    if (target < 0 || target >= form.links.length) {
        return;
    }

    const links = [...form.links];
    [links[index], links[target]] = [links[target], links[index]];
    form.links = links;
}

/** Errors for the files, whichever request they came back on. */
const fileErrors = computed(() =>
    Object.entries({ ...form.errors, ...filesForm.errors })
        .filter(([key]) => key.startsWith('files') || key === 'file')
        .map(([, message]) => message),
);

async function remove(): Promise<void> {
    if (!props.material) {
        return;
    }

    const ok = await confirm({
        title: 'Delete material?',
        message: `Delete "${props.material.title}"? Staff will no longer see it, and its files are deleted with it.`,
        confirmLabel: 'Delete',
    });

    if (ok) {
        router.delete(destroy.url(props.material.slug));
    }
}
</script>

<template>
    <form
        class="grid gap-6 lg:grid-cols-3 lg:items-start"
        @submit.prevent="submit()"
    >
        <!-- WRITING COLUMN -->
        <div class="space-y-6 lg:col-span-2">
            <Card>
                <CardContent class="space-y-4 pt-6">
                    <div class="space-y-2">
                        <Label for="title" class="sr-only">Title</Label>
                        <Input
                            id="title"
                            v-model="form.title"
                            placeholder="Title — e.g. Excel basics for reports"
                            class="h-auto border-0 px-0 text-2xl font-bold shadow-none focus-visible:ring-0 md:text-3xl"
                        />
                        <InputError :message="form.errors.title" />
                    </div>

                    <Separator />

                    <div class="space-y-2">
                        <Label
                            for="summary"
                            class="text-xs tracking-wide text-muted-foreground uppercase"
                        >
                            Summary
                        </Label>
                        <Textarea
                            id="summary"
                            v-model="form.summary"
                            rows="2"
                            placeholder="One or two lines shown on the library card."
                        />
                        <InputError :message="form.errors.summary" />
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardContent class="space-y-2 pt-6">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <Label
                            class="text-xs tracking-wide text-muted-foreground uppercase"
                        >
                            Content
                        </Label>
                        <span class="text-xs text-muted-foreground">
                            Optional when the material is files or links.
                        </span>
                    </div>
                    <RichTextEditor
                        v-model="form.body"
                        placeholder="Write the lesson, instructions, or notes."
                        min-height="min-h-[20rem]"
                    />
                    <InputError :message="form.errors.body" />
                </CardContent>
            </Card>

            <!-- LINKS -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Link2 class="h-4 w-4" />
                        Links
                    </CardTitle>
                    <p class="text-sm text-muted-foreground">
                        {{ LINKS_HELP }}
                    </p>
                </CardHeader>
                <CardContent class="space-y-3">
                    <div
                        v-for="(link, index) in form.links"
                        :key="index"
                        class="flex flex-wrap items-start gap-2 rounded-md border p-2"
                    >
                        <div class="grid min-w-0 flex-1 gap-2 sm:grid-cols-2">
                            <div class="space-y-1">
                                <Input
                                    v-model="link.label"
                                    placeholder="Name — e.g. Video walkthrough"
                                />
                                <InputError
                                    :message="
                                        form.errors[`links.${index}.label`]
                                    "
                                />
                            </div>
                            <div class="space-y-1">
                                <Input
                                    v-model="link.url"
                                    type="url"
                                    placeholder="https://"
                                />
                                <InputError
                                    :message="form.errors[`links.${index}.url`]"
                                />
                            </div>
                        </div>
                        <div class="flex items-center">
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8"
                                title="Move up"
                                :disabled="index === 0"
                                @click="moveLink(index, -1)"
                            >
                                <ArrowUp class="h-3.5 w-3.5" />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8"
                                title="Move down"
                                :disabled="index === form.links.length - 1"
                                @click="moveLink(index, 1)"
                            >
                                <ArrowDown class="h-3.5 w-3.5" />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8 text-destructive"
                                title="Remove link"
                                @click="removeLink(index)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </div>
                    </div>

                    <Button type="button" variant="outline" @click="addLink">
                        <Plus class="h-4 w-4" />
                        Add link
                    </Button>
                    <p
                        v-if="isEdit"
                        class="text-xs text-muted-foreground"
                    >
                        Links are saved when you press Save.
                    </p>
                </CardContent>
            </Card>
        </div>

        <!-- SETTINGS COLUMN -->
        <div class="space-y-6">
            <Card>
                <CardContent class="space-y-4 pt-6">
                    <div
                        class="flex items-center justify-between gap-3 rounded-lg border p-3"
                    >
                        <div class="space-y-0.5">
                            <Label for="is_published">Visible to staff</Label>
                            <p class="text-xs text-muted-foreground">
                                {{
                                    form.is_published
                                        ? 'Everyone signed in can open this.'
                                        : 'Draft — only HR can see it.'
                                }}
                            </p>
                        </div>
                        <Switch id="is_published" v-model="form.is_published" />
                    </div>

                    <div class="space-y-2">
                        <Label for="category">Category</Label>
                        <Input
                            id="category"
                            v-model="form.category"
                            list="learning-categories"
                            placeholder="e.g. Onboarding, Excel, Customer Service"
                            autocomplete="off"
                        />
                        <datalist id="learning-categories">
                            <option
                                v-for="category in categories"
                                :key="category"
                                :value="category"
                            />
                        </datalist>
                        <p class="text-xs text-muted-foreground">
                            Pick one in use or type a new one. Groups the
                            library staff browse.
                        </p>
                        <InputError :message="form.errors.category" />
                    </div>

                    <Separator />

                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            :disabled="form.processing"
                            @click="submit(isEdit ? undefined : true)"
                        >
                            <Save class="h-4 w-4" />
                            {{ isEdit ? 'Save' : 'Publish' }}
                        </Button>
                        <Button
                            v-if="!isEdit"
                            type="button"
                            variant="outline"
                            :disabled="form.processing"
                            @click="submit(false)"
                        >
                            Save as draft
                        </Button>
                        <Button
                            v-if="material && material.is_published"
                            type="button"
                            variant="ghost"
                            as-child
                        >
                            <Link :href="learning.show(material.slug)">
                                <Eye class="h-4 w-4" />
                                View as staff
                            </Link>
                        </Button>
                    </div>

                    <p
                        v-if="material?.updated_at"
                        class="text-xs text-muted-foreground"
                    >
                        Last saved {{ material.updated_at }}.
                    </p>
                </CardContent>
            </Card>

            <!-- FILES -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Paperclip class="h-4 w-4" />
                        Files
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-3">
                    <ul
                        v-if="material?.attachments.length || form.files.length"
                        class="space-y-2"
                    >
                        <li
                            v-for="file in material?.attachments ?? []"
                            :key="file.id"
                            class="flex items-center gap-2 rounded-md border p-2"
                        >
                            <FileText
                                class="h-4 w-4 shrink-0 text-muted-foreground"
                            />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">
                                    {{ file.name }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ formatSize(file.size) }}
                                </p>
                            </div>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8"
                                title="Download"
                                as-child
                            >
                                <a
                                    :href="
                                        showFile.url([material!.slug, file.id])
                                    "
                                >
                                    <Download class="h-4 w-4" />
                                </a>
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8 text-destructive"
                                title="Remove"
                                @click="removeFile(file.id, file.name)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </li>
                        <li
                            v-for="(file, index) in form.files"
                            :key="`pending-${index}`"
                            class="flex items-center gap-2 rounded-md border border-dashed p-2"
                        >
                            <FileText
                                class="h-4 w-4 shrink-0 text-muted-foreground"
                            />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">
                                    {{ file.name }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ formatSize(file.size) }} · uploads on
                                    save
                                </p>
                            </div>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8 text-destructive"
                                title="Remove"
                                @click="dropPendingFile(index)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-muted-foreground">
                        No files yet.
                    </p>

                    <input
                        ref="fileInput"
                        type="file"
                        multiple
                        class="hidden"
                        :accept="ACCEPT"
                        @change="onFilesPicked"
                    />
                    <Button
                        type="button"
                        variant="outline"
                        class="w-full"
                        :disabled="filesForm.processing"
                        @click="pickFiles"
                    >
                        <Upload class="h-4 w-4" />
                        {{
                            filesForm.processing ? 'Uploading…' : 'Add files'
                        }}
                    </Button>

                    <p
                        v-if="tooBig.length"
                        class="rounded-md bg-amber-50 p-2 text-xs text-amber-900 dark:bg-amber-950 dark:text-amber-200"
                    >
                        Too big to upload: {{ tooBig.join(', ') }}. Save
                        {{ tooBig.length === 1 ? 'it' : 'them' }} to OneDrive
                        or Google Drive and add the share link under Links.
                    </p>
                    <InputError
                        v-for="message in fileErrors"
                        :key="message"
                        :message="message"
                    />
                    <p class="text-xs text-muted-foreground">
                        {{ UPLOAD_HELP }}
                    </p>
                </CardContent>
            </Card>

            <div
                v-if="material"
                class="flex items-center justify-between gap-2"
            >
                <Badge :variant="material.is_published ? 'default' : 'secondary'">
                    {{ material.is_published ? 'Published' : 'Draft' }}
                </Badge>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    class="text-destructive"
                    @click="remove"
                >
                    <Trash2 class="h-4 w-4" />
                    Delete material
                </Button>
            </div>
        </div>
    </form>
</template>
```

- [ ] **Step 3: Create and Edit pages**

`resources/js/pages/admin/learning/Create.vue`:

```vue
<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import LearningMaterialForm from '@/components/learning/LearningMaterialForm.vue';
import { dashboard } from '@/routes';
import * as adminLearning from '@/routes/admin/learning';

defineProps<{ categories: string[] }>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Learning & Development', href: adminLearning.index() },
            { title: 'New material', href: adminLearning.create() },
        ],
    },
});
</script>

<template>
    <Head title="New material" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <LearningMaterialForm :categories="categories" />
    </div>
</template>
```

`resources/js/pages/admin/learning/Edit.vue`:

```vue
<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import LearningMaterialForm from '@/components/learning/LearningMaterialForm.vue';
import { dashboard } from '@/routes';
import * as adminLearning from '@/routes/admin/learning';
import type { LearningMaterialFormData } from '@/types/learning';

const props = defineProps<{
    material: LearningMaterialFormData;
    categories: string[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Learning & Development', href: adminLearning.index() },
        ],
    },
});
</script>

<template>
    <Head :title="props.material.title" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <LearningMaterialForm
            :key="props.material.updated_at ?? props.material.id"
            :material="props.material"
            :categories="categories"
        />
    </div>
</template>
```

(The `:key` remounts the form after a save, so its links reflect what the server stored.)

- [ ] **Step 4: Admin list page**

`resources/js/pages/admin/learning/Index.vue`:

```vue
<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    Eye,
    EyeOff,
    FileText,
    GraduationCap,
    Link2,
    Paperclip,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-vue-next';
import { computed } from 'vue';
import {
    create,
    destroy,
    edit,
    reorder,
    toggle,
} from '@/actions/App/Http/Controllers/Admin/LearningMaterialController';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useConfirm } from '@/composables/useConfirm';
import { dashboard } from '@/routes';
import * as adminLearning from '@/routes/admin/learning';
import * as learning from '@/routes/learning';

type Material = {
    id: number;
    title: string;
    slug: string;
    category: string;
    summary: string;
    has_body: boolean;
    is_published: boolean;
    attachments_count: number;
    links_count: number;
    author_name: string | null;
    updated_at: string | null;
};

const props = defineProps<{ materials: Material[] }>();

const { confirm } = useConfirm();

/** Materials in library order, split by category (already A to Z). */
const groups = computed(() => {
    const byCategory = new Map<string, Material[]>();

    for (const material of props.materials) {
        byCategory.set(material.category, [
            ...(byCategory.get(material.category) ?? []),
            material,
        ]);
    }

    return [...byCategory.entries()].map(([category, materials]) => ({
        category,
        materials,
    }));
});

const publishedCount = computed(
    () => props.materials.filter((material) => material.is_published).length,
);

/** Swap a material with its neighbour in the same category and send the
 * whole order: a move changes the position of the one it passed too. */
function move(material: Material, direction: -1 | 1): void {
    const siblings = props.materials.filter(
        (candidate) => candidate.category === material.category,
    );
    const at = siblings.findIndex((candidate) => candidate.id === material.id);
    const swapWith = siblings[at + direction];

    if (!swapWith) {
        return;
    }

    const ids = props.materials.map((candidate) => {
        if (candidate.id === material.id) {
            return swapWith.id;
        }

        if (candidate.id === swapWith.id) {
            return material.id;
        }

        return candidate.id;
    });

    router.post(reorder.url(), { ids }, { preserveScroll: true });
}

async function remove(material: Material): Promise<void> {
    const ok = await confirm({
        title: 'Delete material?',
        message: `Delete "${material.title}"? Staff will no longer see it, and its files are deleted with it.`,
        confirmLabel: 'Delete',
    });

    if (ok) {
        router.delete(destroy.url(material.slug), { preserveScroll: true });
    }
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Learning & Development', href: adminLearning.index() },
        ],
    },
});
</script>

<template>
    <Head title="Learning & Development" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Learning & Development"
            description="Training material for every staff member: write it, attach files, or link to videos and shared drives. Published materials appear under Learning & Development in their workspace."
        >
            <template #actions>
                <Button variant="secondary" as-child>
                    <Link :href="learning.index()">
                        <Eye class="h-4 w-4" />
                        View as staff
                    </Link>
                </Button>
                <Button as-child>
                    <Link :href="create()">
                        <Plus class="h-4 w-4" />
                        New material
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <div v-if="materials.length" class="space-y-6">
            <p class="text-sm text-muted-foreground">
                {{ materials.length }}
                {{ materials.length === 1 ? 'material' : 'materials' }} ·
                {{ publishedCount }} visible to staff
            </p>

            <div
                v-for="group in groups"
                :key="group.category"
                class="space-y-2"
            >
                <h2
                    class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                >
                    {{ group.category }}
                </h2>

                <Card
                    v-for="(material, index) in group.materials"
                    :key="material.id"
                    class="p-4"
                >
                    <div class="flex flex-wrap items-start gap-3">
                        <div class="flex flex-col gap-0.5">
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-6 w-6"
                                title="Move up"
                                :disabled="index === 0"
                                @click="move(material, -1)"
                            >
                                <ArrowUp class="h-3.5 w-3.5" />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-6 w-6"
                                title="Move down"
                                :disabled="index === group.materials.length - 1"
                                @click="move(material, 1)"
                            >
                                <ArrowDown class="h-3.5 w-3.5" />
                            </Button>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <Link
                                    :href="edit(material.slug)"
                                    class="font-semibold hover:underline"
                                >
                                    {{ material.title }}
                                </Link>
                                <Badge
                                    v-if="!material.is_published"
                                    variant="secondary"
                                >
                                    Draft
                                </Badge>
                                <Badge
                                    v-if="material.has_body"
                                    variant="outline"
                                    class="gap-1"
                                >
                                    <FileText class="h-3 w-3" />
                                    Text
                                </Badge>
                                <Badge
                                    v-if="material.attachments_count"
                                    variant="outline"
                                    class="gap-1"
                                >
                                    <Paperclip class="h-3 w-3" />
                                    {{ material.attachments_count }}
                                </Badge>
                                <Badge
                                    v-if="material.links_count"
                                    variant="outline"
                                    class="gap-1"
                                >
                                    <Link2 class="h-3 w-3" />
                                    {{ material.links_count }}
                                </Badge>
                            </div>
                            <p
                                v-if="material.summary"
                                class="mt-1 text-sm text-muted-foreground"
                            >
                                {{ material.summary }}
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                Updated {{ material.updated_at }}
                                <template v-if="material.author_name">
                                    · {{ material.author_name }}
                                </template>
                            </p>
                        </div>

                        <div class="flex items-center gap-1">
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8"
                                :title="
                                    material.is_published
                                        ? 'Hide from staff'
                                        : 'Publish to staff'
                                "
                                @click="
                                    router.post(
                                        toggle.url(material.slug),
                                        {},
                                        { preserveScroll: true },
                                    )
                                "
                            >
                                <EyeOff
                                    v-if="material.is_published"
                                    class="h-4 w-4"
                                />
                                <Eye v-else class="h-4 w-4" />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8"
                                title="Edit"
                                as-child
                            >
                                <Link :href="edit(material.slug)">
                                    <Pencil class="h-4 w-4" />
                                </Link>
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8 text-destructive"
                                title="Delete"
                                @click="remove(material)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </div>
                    </div>
                </Card>
            </div>
        </div>

        <EmptyState
            v-else
            :icon="GraduationCap"
            title="No learning materials yet"
            description="Add the first one — an onboarding guide or a how-to video link is a good start."
        />
    </div>
</template>
```

Before relying on it, check `EmptyState.vue` for an actions slot. If it has one, put a "New material" button in it; if not, the header button is enough.

- [ ] **Step 5: Admin sidebar entry**

In `resources/js/components/AppSidebar.vue`:
- Add `GraduationCap` to the `lucide-vue-next` import (alphabetical order).
- Add `import * as adminLearning from '@/routes/admin/learning';` between the `adminKpiReviews` and `adminLeaveCredits` imports.
- In the HR `Organization` group, after the Announcements item:

```ts
            {
                title: 'Learning & Development',
                href: adminLearning.index(),
                icon: GraduationCap,
            },
```

- [ ] **Step 6: Generate routes, lint, type-check and build**

```bash
php artisan wayfinder:generate --no-interaction
npx eslint --fix resources/js/components/learning resources/js/pages/admin/learning resources/js/types/learning.ts resources/js/lib/files.ts resources/js/components/AppSidebar.vue
npx prettier --write resources/js/components/learning resources/js/pages/admin/learning resources/js/types/learning.ts resources/js/lib/files.ts resources/js/components/AppSidebar.vue
npx vue-tsc --noEmit
npm run build
```

Expected: no errors. If `vue-tsc` rejects `showFile.url([material!.slug, file.id])`, compute the URL in a script function `downloadUrl(id: number): string` that returns `''` when `props.material` is null.

- [ ] **Step 7: Re-run the admin tests and commit**

Run: `php artisan test --compact tests/Feature/Learning`
Expected: PASS.

```bash
git add resources/js/types/learning.ts resources/js/lib/files.ts resources/js/components/learning resources/js/pages/admin/learning resources/js/components/AppSidebar.vue
git commit -m "feat: HR screens for the learning library

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 5: Staff screens (frontend)

**Files:**
- Create/replace: `resources/js/pages/learning/Index.vue`, `resources/js/pages/learning/Show.vue`
- Create: `resources/js/components/learning/MaterialFileList.vue`, `resources/js/components/learning/MaterialLinkList.vue`
- Modify: `resources/js/components/AppSidebar.vue` (staff "Company" group + import)

**Interfaces:**
- Consumes: Task 3 routes and props, plus `formatSize` and the types from Task 4.

- [ ] **Step 1: File list component**

`resources/js/components/learning/MaterialFileList.vue`:

```vue
<script setup lang="ts">
import { Download, ExternalLink, FileText } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { formatSize } from '@/lib/files';
import * as learningFiles from '@/routes/learning/files';
import type { LearningFile } from '@/types/learning';

const props = defineProps<{
    files: LearningFile[];
    materialSlug: string;
}>();

function url(file: LearningFile, download = false): string {
    return learningFiles.show.url([props.materialSlug, file.id], {
        query: download ? { download: 1 } : {},
    });
}
</script>

<template>
    <section class="space-y-2">
        <h2 class="text-sm font-semibold">Files</h2>
        <ul class="space-y-2">
            <li
                v-for="file in files"
                :key="file.id"
                class="flex items-center gap-3 rounded-md border p-3"
            >
                <FileText class="h-5 w-5 shrink-0 text-muted-foreground" />
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium">{{ file.name }}</p>
                    <p class="text-xs text-muted-foreground">
                        {{ formatSize(file.size) }}
                    </p>
                </div>
                <Button
                    v-if="file.preview !== 'none'"
                    variant="ghost"
                    size="sm"
                    as-child
                >
                    <a :href="url(file)" target="_blank" rel="noopener">
                        <ExternalLink class="h-4 w-4" />
                        Open
                    </a>
                </Button>
                <Button variant="outline" size="sm" as-child>
                    <a :href="url(file, true)">
                        <Download class="h-4 w-4" />
                        Download
                    </a>
                </Button>
            </li>
        </ul>
    </section>
</template>
```

Check the Wayfinder query option shape with the `wayfinder-development` skill. If `.url(args, { query })` differs in this version, use `` `${learningFiles.show.url([slug, id])}?download=1` ``.

- [ ] **Step 2: Link list component**

`resources/js/components/learning/MaterialLinkList.vue`:

```vue
<script setup lang="ts">
import { ExternalLink } from 'lucide-vue-next';
import type { LearningLink } from '@/types/learning';

defineProps<{ links: LearningLink[] }>();
</script>

<template>
    <section class="space-y-2">
        <h2 class="text-sm font-semibold">Links</h2>
        <ul class="space-y-2">
            <li v-for="link in links" :key="link.url">
                <a
                    :href="link.url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="flex items-center gap-3 rounded-md border p-3 transition-colors hover:bg-muted/50"
                >
                    <ExternalLink
                        class="h-5 w-5 shrink-0 text-muted-foreground"
                    />
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-medium">
                            {{ link.label }}
                        </span>
                        <span class="block text-xs text-muted-foreground">
                            {{ link.domain }}
                        </span>
                    </span>
                </a>
            </li>
        </ul>
    </section>
</template>
```

- [ ] **Step 3: Staff library page**

`resources/js/pages/learning/Index.vue`:

```vue
<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    FileText,
    GraduationCap,
    Link2,
    Paperclip,
    Search,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { dashboard } from '@/routes';
import * as learning from '@/routes/learning';

type MaterialCard = {
    title: string;
    slug: string;
    summary: string;
    has_body: boolean;
    attachments_count: number;
    links_count: number;
};

const props = defineProps<{
    groups: { category: string; materials: MaterialCard[] }[];
}>();

const search = ref('');

/** Groups narrowed to the materials whose title or summary match. */
const visible = computed(() => {
    const term = search.value.trim().toLowerCase();

    if (term === '') {
        return props.groups;
    }

    return props.groups
        .map((group) => ({
            ...group,
            materials: group.materials.filter((material) =>
                `${material.title} ${material.summary}`
                    .toLowerCase()
                    .includes(term),
            ),
        }))
        .filter((group) => group.materials.length > 0);
});

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Learning & Development', href: learning.index() },
        ],
    },
});
</script>

<template>
    <Head title="Learning & Development" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Learning & Development"
            description="Guides, training files, and links to help you grow in your role."
        />

        <template v-if="groups.length">
            <div class="relative max-w-sm">
                <Search
                    class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    placeholder="Search materials"
                    class="pl-9"
                />
            </div>

            <div
                v-for="group in visible"
                :key="group.category"
                class="space-y-3"
            >
                <h2
                    class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                >
                    {{ group.category }}
                </h2>
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <Link
                        v-for="material in group.materials"
                        :key="material.slug"
                        :href="learning.show(material.slug)"
                        class="group"
                    >
                        <Card
                            class="h-full transition-colors group-hover:border-primary/50"
                        >
                            <CardContent class="space-y-2 pt-6">
                                <p class="font-semibold group-hover:underline">
                                    {{ material.title }}
                                </p>
                                <p
                                    v-if="material.summary"
                                    class="line-clamp-3 text-sm text-muted-foreground"
                                >
                                    {{ material.summary }}
                                </p>
                                <div class="flex flex-wrap gap-1.5">
                                    <Badge
                                        v-if="material.has_body"
                                        variant="outline"
                                        class="gap-1"
                                    >
                                        <FileText class="h-3 w-3" />
                                        Read
                                    </Badge>
                                    <Badge
                                        v-if="material.attachments_count"
                                        variant="outline"
                                        class="gap-1"
                                    >
                                        <Paperclip class="h-3 w-3" />
                                        {{ material.attachments_count }}
                                        {{
                                            material.attachments_count === 1
                                                ? 'file'
                                                : 'files'
                                        }}
                                    </Badge>
                                    <Badge
                                        v-if="material.links_count"
                                        variant="outline"
                                        class="gap-1"
                                    >
                                        <Link2 class="h-3 w-3" />
                                        {{ material.links_count }}
                                        {{
                                            material.links_count === 1
                                                ? 'link'
                                                : 'links'
                                        }}
                                    </Badge>
                                </div>
                            </CardContent>
                        </Card>
                    </Link>
                </div>
            </div>

            <p
                v-if="visible.length === 0"
                class="text-sm text-muted-foreground"
            >
                Nothing matches "{{ search }}".
            </p>
        </template>

        <EmptyState
            v-else
            :icon="GraduationCap"
            title="Nothing here yet"
            description="HR hasn't published any learning materials yet. Check back soon."
        />
    </div>
</template>
```

- [ ] **Step 4: Staff material page**

`resources/js/pages/learning/Show.vue`:

```vue
<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import MaterialFileList from '@/components/learning/MaterialFileList.vue';
import MaterialLinkList from '@/components/learning/MaterialLinkList.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { dashboard } from '@/routes';
import * as learning from '@/routes/learning';
import type { LearningFile, LearningLink } from '@/types/learning';

const props = defineProps<{
    material: {
        title: string;
        slug: string;
        category: string;
        summary: string | null;
        body: string;
        updated_at: string | null;
        attachments: LearningFile[];
        links: LearningLink[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Learning & Development', href: learning.index() },
        ],
    },
});
</script>

<template>
    <Head :title="props.material.title" />

    <div class="flex flex-1 flex-col gap-4 p-4">
        <div>
            <Button variant="ghost" size="sm" as-child>
                <Link :href="learning.index()">
                    <ArrowLeft class="h-4 w-4" />
                    All materials
                </Link>
            </Button>
        </div>

        <Card class="mx-auto w-full max-w-3xl">
            <CardContent class="space-y-6 pt-6">
                <header class="space-y-2">
                    <Badge variant="secondary">
                        {{ props.material.category }}
                    </Badge>
                    <h1 class="text-2xl font-bold tracking-tight md:text-3xl">
                        {{ props.material.title }}
                    </h1>
                    <p
                        v-if="props.material.summary"
                        class="text-muted-foreground"
                    >
                        {{ props.material.summary }}
                    </p>
                    <p
                        v-if="props.material.updated_at"
                        class="text-xs text-muted-foreground"
                    >
                        Last updated {{ props.material.updated_at }}
                    </p>
                </header>

                <div
                    v-if="props.material.body"
                    class="rich-text max-w-none"
                    v-html="props.material.body"
                />

                <MaterialFileList
                    v-if="props.material.attachments.length"
                    :files="props.material.attachments"
                    :material-slug="props.material.slug"
                    :class="{ 'border-t pt-4': props.material.body }"
                />

                <MaterialLinkList
                    v-if="props.material.links.length"
                    :links="props.material.links"
                    :class="{
                        'border-t pt-4':
                            props.material.body ||
                            props.material.attachments.length,
                    }"
                />
            </CardContent>
        </Card>
    </div>
</template>
```

`v-html` is safe here because the body was cleaned by `RichText::clean()` on save, the same as Company Policies.

- [ ] **Step 5: Staff sidebar entry**

In `resources/js/components/AppSidebar.vue`:
- Add `import * as learning from '@/routes/learning';` after the `kpiReviews` import (alphabetical: `kpi-reviews`, `learning`, `leave-approvals`).
- In the staff `Company` group, after the Company Policies item:

```ts
                    {
                        title: 'Learning & Development',
                        href: learning.index(),
                        icon: GraduationCap,
                    },
```

- [ ] **Step 6: Generate routes, lint, type-check and build**

```bash
php artisan wayfinder:generate --no-interaction
npx eslint --fix resources/js/components/learning resources/js/pages/learning resources/js/components/AppSidebar.vue
npx prettier --write resources/js/components/learning resources/js/pages/learning resources/js/components/AppSidebar.vue
npx vue-tsc --noEmit
npm run build
```

Expected: no errors.

- [ ] **Step 7: Re-run tests and commit**

Run: `php artisan test --compact tests/Feature/Learning`
Expected: PASS.

```bash
git add resources/js/components/learning resources/js/pages/learning resources/js/components/AppSidebar.vue
git commit -m "feat: Learning & Development in every staff sidebar

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 6: Verify end to end and record the rules

**Files:**
- Modify: `.ai/rules/*` (through the `record-rule` tool)

- [ ] **Step 1: Full suite**

Run: `php artisan test --compact --parallel`
Expected: all pass, apart from the 3 tests that were already skipped.

- [ ] **Step 2: See it in the browser**

Use the `run` skill or ask the user to run `composer run dev`. Then:
1. As an HR admin, open HR → Organization → Learning & Development and create a material with text, one PDF and one YouTube link. Confirm the upload note is visible and that a file over 20 MB shows the "Too big to upload…" notice.
2. Publish it. As a staff user, open Company → Learning & Development, then open the material. The PDF should open in a new tab, Download should save it, and the link should open in a new tab.
3. Check phone width: the cards stack, the admin form collapses to one column, and nothing scrolls sideways.

- [ ] **Step 3: Record the rules**

Call `record-rule` twice:
- glob `app/Http/Controllers/**/LearningMaterial*.php`, title "Learning files: inline only for PDF/images, downloads allowed", note: "Unlike Company Policies, learning files are meant to be downloaded. `file()` serves inline only when `previewKind()` is pdf or image (SVG excluded), always with nosniff; everything else is forced to download. Uploads are capped at 20 MB (`LearningFileRules`) because production `upload_max_filesize` is 24M; larger content goes on a OneDrive/Google Drive link."
- glob `app/Models/LearningMaterial.php`, title "A learning material always has content", note: "Text, a file, or a link. Enforced on save (`StoreLearningMaterialRequest::after`) and when removing a file (`LearningMaterialAttachmentController::destroy` refuses the last one). Categories are free text; `canonicalCategory()` folds case so 'excel' joins 'Excel'."

- [ ] **Step 4: Refresh the graph and commit**

```bash
graphify update .
git add .ai/rules
git commit -m "docs: rules for the learning library

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```
