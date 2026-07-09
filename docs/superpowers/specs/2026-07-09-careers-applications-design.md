# Careers & Applications — Design

**Date:** 2026-07-09
**Status:** Approved (design), pending spec review

## Goal

Let the public apply to job openings on the marketing site by submitting a resume
PDF plus a few reliable typed fields. HR manages job postings and reviews
applicants inside the existing admin area, with the resume's text extracted so it
is readable and searchable without downloading the file.

## Decisions (from brainstorming)

- **Scope:** Full job postings — HR creates openings; the public browses and applies to a specific one.
- **Extraction:** Free PHP library (`smalot/pdfparser`), run **synchronously** during submit, wrapped so failure never breaks the form.
- **Applicant-typed fields:** core contact (name, email, phone), LinkedIn/portfolio URL, expected salary + availability. (No cover letter.)
- **Job description body:** WYSIWYG (TipTap) in admin, stored as **server-side-sanitized HTML**, rendered on the public page. Plus one optional **banner image** per posting. Inline body images deferred (YAGNI).
- **HR needs:** status pipeline, internal notes, email notification, applicant detail view.
- **Placement:** whole Careers feature (postings + applications) lives in the **Human Resources** sidebar workspace. There is no separate HR permission — `/admin/*` is gated by the single `is_admin` boolean, so this is a UI-grouping change only.

## Dependencies to add (approved)

- **Composer:** `smalot/pdfparser` (resume text extraction) and an HTML sanitizer — `stevebauman/purify` (actively maintained HTMLPurifier wrapper, modern-Laravel compatible) to sanitize TipTap output server-side before storage.
- **npm:** `@tiptap/vue-3`, `@tiptap/starter-kit`, `@tiptap/pm` for the admin rich-text editor.

## Data model

Three new tables. Follow existing model/migration conventions (see `Department`, `Position`, `ContactRequest`).

### `job_postings`
| column | type | notes |
|---|---|---|
| id | bigint pk | |
| title | string | |
| slug | string, unique | route key (`{jobPosting:slug}`) |
| department_id | fk nullable → departments | `nullOnDelete` |
| location | string nullable | e.g. "Remote", "Manila" |
| employment_type | string | Full-time / Part-time / Contract |
| description | longText | job description body — **sanitized HTML** (from TipTap) |
| banner_path | string nullable | optional hero image, stored on **public** disk |
| is_published | boolean, default false | |
| published_at | timestamp nullable | |
| closes_at | date nullable | hide from public after this date |
| created_by | fk → users | |
| timestamps | | |

Relations: `belongsTo Department`, `belongsTo User (creator)`, `hasMany JobApplication`.
Scope: `scopeOpen` → published, and (`closes_at` null or `>= today`).

### `job_applications`
| column | type | notes |
|---|---|---|
| id | bigint pk | |
| job_posting_id | fk → job_postings | cascade on delete |
| full_name | string | |
| email | string | |
| phone | string | |
| linkedin_url | string nullable | |
| portfolio_url | string nullable | |
| expected_salary | string nullable | free text (currency/format varies) |
| available_from | date nullable | earliest start date |
| resume_path | string | path on **private** disk |
| extracted_text | longText nullable | null until/unless extraction succeeds |
| status | string (enum-backed) | default `new` |
| ip_address | string nullable | like ContactRequest |
| user_agent | string nullable | like ContactRequest |
| timestamps | | |

Relations: `belongsTo JobPosting`, `hasMany JobApplicationNote`.
Cast `status` to `App\Enums\ApplicationStatus`, `available_from` to date.

### `job_application_notes`
| column | type | notes |
|---|---|---|
| id | bigint pk | |
| job_application_id | fk → job_applications | cascade on delete |
| user_id | fk → users | note author |
| body | text | |
| timestamps | | |

Relations: `belongsTo JobApplication`, `belongsTo User`.

### `App\Enums\ApplicationStatus` (string-backed enum)
`New = 'new'`, `Reviewing = 'reviewing'`, `Shortlisted = 'shortlisted'`, `Rejected = 'rejected'`, `Hired = 'hired'`.
`label()` method mirrors `UserRole` convention.

## Public side (marketing site)

Controller: `App\Http\Controllers\CareerController` (public). Pages use `MarketingLayout`.

- `GET /careers` → `public/Careers/Index.vue`. Lists open postings (title, department, location, type, banner thumbnail if set). Add **Careers** to `MarketingLayout` nav (`navItems`) + footer.
- `GET /careers/{jobPosting:slug}` → `public/Careers/Show.vue`. Job detail + application `<Form>`. 404 if the posting is not open. Renders the banner image (if any) and the description via `v-html` (safe — sanitized at write time). Fields: full name, email, phone, LinkedIn URL, portfolio URL, expected salary, available-from date, **resume PDF (required)**.
- `POST /careers/{jobPosting:slug}/apply` → `store`. Middleware `throttle:3,10` (matches `/contact`).

### `StoreJobApplicationRequest`
- `full_name` required string max 255
- `email` required email max 255
- `phone` required string max 50
- `linkedin_url` nullable url max 255
- `portfolio_url` nullable url max 255
- `expected_salary` nullable string max 100
- `available_from` nullable date, after_or_equal today
- `resume` required file, mimes:pdf, max:5120 (5 MB)

### store() flow
1. Reject if posting not open (404 via route scope + explicit guard).
2. Store the uploaded PDF to the **private** disk under `resumes/` (`$request->file('resume')->store('resumes', 'local')`). Never web-public.
3. Run extraction synchronously (see below); result or null → `extracted_text`.
4. Create the `JobApplication` (validated fields + resume_path + extracted_text + status `new` + ip/user_agent).
5. Email HR via `NewJobApplicationMail` (recipient rule mirrors `ContactRequestController`: local → `it@texasrenters.com`, else `john@corepathbpo.com`).
6. `Inertia::flash('toast', success)` and `return back()`.

## Resume extraction

Service `App\Services\ResumeTextExtractor`:

```php
public function extract(string $absolutePath): ?string
```

- Wraps `\Smalot\PdfParser\Parser`.
- Returns trimmed text, or `null` on any exception (scanned/image-only or corrupt PDFs yield empty/failed parse — never bubbles up).
- Called from `store()` with the just-stored file's absolute path (`Storage::disk('local')->path($resumePath)`).

**Dependency:** add `smalot/pdfparser` via Composer (approved). Bind/resolve the service normally (no interface needed — single implementation).

HR sees `extracted_text` as a readable, scrollable block. Typed fields remain the source of truth; extraction is a convenience.

## Admin / HR side

Repurpose the placeholder `App\Http\Controllers\Admin\CareerController` for **job postings**; add `App\Http\Controllers\Admin\JobApplicationController` for **applications**. All under the existing `admin` middleware group + `admin.` name prefix.

### Routes (add to the admin group in `routes/web.php`)
```
GET    admin/careers                         careers.index      (postings list, w/ application_count)
POST   admin/careers                         careers.store
PUT    admin/careers/{jobPosting}            careers.update
DELETE admin/careers/{jobPosting}            careers.destroy

GET    admin/applications                    applications.index (filter by posting + status)
GET    admin/applications/{jobApplication}   applications.show
PUT    admin/applications/{jobApplication}   applications.update       (status change)
POST   admin/applications/{jobApplication}/notes  applications.notes.store
DELETE admin/applications/{jobApplication}   applications.destroy
GET    admin/applications/{jobApplication}/resume  applications.resume  (stream private PDF)
```

### Rich text + sanitization
- New reusable component `resources/js/components/RichTextEditor.vue` wrapping TipTap (`StarterKit`: bold, italic, headings, bullet/ordered lists, links). Used in the posting create/edit form; emits HTML via `v-model`.
- On `store`/`update`, `Admin\CareerController` runs the incoming `description` HTML through the purifier (`Purify::clean()`) before saving. Never trust the client — the editor's client-side HTML is treated as untrusted input.
- Banner upload: validated image (`mimes:jpg,jpeg,png,webp`, `max:2048`), stored on the **public** disk under `job-banners/`; replaces/deletes the old file on update.

### Pages
- `admin/careers/Index.vue` — postings table with create/edit/delete modals + publish toggle + application count per row. Reuse Departments/Positions Index patterns (modal-driven CRUD). Edit/create form uses `RichTextEditor` for the body and a file input for the banner.
- `admin/applications/Index.vue` — applications table, filterable by job posting and by status (the pipeline). Columns: applicant, posting, status, applied date.
- `admin/applications/Show.vue` — detail: typed fields, extracted resume text block, **status pipeline control** (select → PUT), **internal notes** thread (list + add form), **Download resume** button (hits the resume route).

### Resume streaming
`applications.resume` returns `Storage::disk('local')->download($resumePath)` — inside the admin middleware group, so non-admins get 403. File is never on a public disk.

### Sidebar
Move the existing `Careers` nav item from `websiteNavItems` to `hrNavItems` in `AppSidebar.vue`, and add an `Applications` item to `hrNavItems`.

### Email
`App\Mail\NewJobApplicationMail` + Blade markdown view, mirroring `NewContactRequestMail` (applicant name, posting title, link to `applications.show`).

## Testing (Pest feature tests)

- **Public listing** — `/careers` shows open postings, hides unpublished and past-`closes_at`.
- **Application store** — with `Storage::fake('local')` + `Mail::fake()`: validates required fields + PDF mime + size; persists application; stores file; sets `extracted_text`; sends `NewJobApplicationMail`; throttle boundary. Invalid (non-PDF, oversized, missing fields) → validation errors, no record.
- **Extractor** — unit test on a small fixture PDF returns expected text; a non-PDF/garbage input returns `null` (no throw).
- **Admin postings** — CRUD + publish toggle; non-admin blocked (403). Banner upload with `Storage::fake('public')`. **Sanitization** — a posting stored with `<script>`/`onclick`/`<iframe>` in the body has them stripped; safe tags (`<strong>`, `<ul>`, `<a>`, `<h2>`) survive.
- **Admin applications** — status update persists; note creation attaches author; resume download authorized for admin and 403 for non-admin; index status/posting filters.

## Out of scope (YAGNI)

- Structured field extraction (parsing name/skills out of text) — extraction stores raw text only.
- Applicant accounts / status-tracking portal — applicants get a success toast, nothing more.
- Queued/async extraction — synchronous per decision; revisit if volume grows.
- Converting a hired applicant into an Employee record — manual for now.

## Files touched (summary)

**New:** migrations (3), `JobPosting`/`JobApplication`/`JobApplicationNote` models + factories, `ApplicationStatus` enum, `ResumeTextExtractor` service, public `CareerController`, `StoreJobApplicationRequest`, admin `JobApplicationController`, `StoreJobPostingRequest`, `NewJobApplicationMail` + view, `RichTextEditor.vue`, public `Careers/Index.vue` + `Careers/Show.vue`, admin `applications/Index.vue` + `Show.vue`, Pest tests.
**Modified:** `routes/web.php`, admin `CareerController` (placeholder → postings CRUD, w/ sanitization), `admin/careers/Index.vue`, `AppSidebar.vue`, `MarketingLayout.vue`, `composer.json`, `package.json`.
**Config:** purifier config published (`config/purifier.php`), `job-banners` served from the public disk (ensure `storage:link`).
