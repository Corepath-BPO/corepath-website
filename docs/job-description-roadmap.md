# Job Description & KPI Roadmap

Handoff notes for the Position → Job Description → Staff → KPI-scoring feature set.

## Concept

One source of truth for a role, flowing downstream:

```
Job Posting ──► Position (JD template) ──► Staff copy ──► KPI scoring
 (recruitment)    (shared, per role)        (per employee)   (future)
```

- A **Position** holds a **Job Description template** with a **fixed set of sections**.
- When a **Job Posting** is created, its title = the Position and its description seeds the JD's **Overview** section.
- When a staff member is tagged with a Position, the template is **copied** into that
  employee's own record (snapshot). The admin then edits the staff copy independently.
- **KPIs** are one of the fixed sections; they become **structured, scoreable items** in the KPI-scoring phase.

### Fixed JD sections (order)

Defined in `resources/js/components/JobDescriptionEditor.vue` (`SECTION_TITLES`):

1. Overview  *(seeded from the Job Posting description)*
2. Position Information
3. Duties & Responsibilities
4. Key Performance Indicators  *(rich text now → structured later)*
5. Minimum Qualifications

## Phase 1 — DONE

Per-position template, per-staff copy, and the shared editor.

**Backend**
- `positions.job_description` (json) + `employees.job_description` (json), both cast to `array`.
- `App\Http\Requests\UpdateJobDescriptionRequest` — validates `[{title, body}]`, sanitises each body's HTML (allowlist; strips `<script>`, `on*`/`style`).
- `PositionController@editJobDescription` / `@updateJobDescription` — routes `admin.positions.job-description.{edit,update}`.
- `StaffController@updateJobDescription` + `@copyJobDescriptionFromPosition` — routes `admin.staff.job-description` and `admin.staff.job-description.copy`. Show payload exposes `staff.job_description` and `staff.position_has_job_description`.

**Frontend**
- `resources/js/components/JobDescriptionEditor.vue` — fixed sections, sticky side-nav + scroll-spy, per-section pencil → inline Save/Cancel (`SectionEditToggle`), rich text via `RichTextEditor`.
- `resources/js/pages/admin/positions/JobDescription.vue` — the Position template page (linked from a 📄 action on the Positions list).
- Staff **Employment tab** (`admin/staff/Show.vue`) renders the editor for the employee copy + a **Copy from position** button.

**Tests:** `tests/Feature/Hr/PositionJobDescriptionTest.php`, `StaffJobDescriptionTest.php`.

> Wayfinder gotcha: nested route groups (e.g. `.../job-description`) are **not** re-exported
> as named exports on the package index. Import them from the subpath, e.g.
> `import * as positionJobDescription from '@/routes/admin/positions/job-description'`.

## Phase 2 — IN PROGRESS (Job Posting ↔ Position)

Goal: creating a Job Posting sets up / links a Position and seeds the JD **Overview**.

**Done**
- `job_postings.position_id` (nullable FK, `nullOnDelete`) — migrated.
- `JobPosting::position()` belongsTo + `position_id` fillable.
- `position_id` rule added to `Store/UpdateJobPostingRequest`.
- `CareerController@index` payload includes `positions` (`id, title, department_id, is_vacant`) and `posting.position_id`.

**Remaining**
1. **Posting form** (`resources/js/pages/admin/careers/Index.vue`): add a **Position field**
   - Select an existing position (show a "vacant" hint where `is_vacant`), **or**
   - create a new one from the title. When an existing position is picked, sync the title.
2. **`CareerController` store/update**: resolve the position —
   - if `position_id` given → use it; else create `Position { title, department_id, is_active: true }`.
   - set `$data['position_id']`, then **seed the position's "Overview" section** from the
     Purified description (create/prepend an `Overview` section, or update the existing one).
   - Suggested helpers: `resolvePosition()` and `seedPositionOverview(Position, string $html)`.
3. Tests: posting create/update links or creates the position and writes the Overview body.

## Phase 3 — NEXT (KPI scoring)

Turn the **Key Performance Indicators** section from rich text into structured items so they can be scored.

**Sketch**
- Section becomes a typed block: a list of `{ kpi, target, frequency, weight }` items
  (KPIs from the sample JD: e.g. "Application Uptime ≥ 99.5% / Monthly").
- Consider a real table (`npx shadcn-vue@latest add tabs table`) or a repeating editor for KPI rows.
- Scoring: per-staff periodic evaluation against the copied KPI list → a score record per period.
  New tables likely: `kpi_scores` (employee_id, period, kpi ref, rating, note).
- Copy-on-assign already snapshots KPIs onto the employee, so scoring reads from the staff copy.

## Other notes

- `RichTextEditor.vue` (Tiptap StarterKit) is the shared rich-text control; `.rich-text` CSS
  in `resources/css/app.css` styles rendered HTML.
- All destructive confirms use `useConfirm()` → global `<ConfirmDialog>` (no `window.confirm`).
- HTML sanitisation: the JD request uses a strip_tags allowlist; the careers description uses
  `Stevebauman\Purify` (`Purify::clean`). Consider standardising the JD on Purify too.
