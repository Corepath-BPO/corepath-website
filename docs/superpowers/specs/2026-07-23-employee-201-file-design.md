# Employee 201 File (CSC PDS 2026) — Design Spec

**Date:** 2026-07-23
**Branch:** feature/careers-applications (or a new `feature/employee-201-file`)
**Status:** Approved for planning

## Context

The app is expanding into a full HR platform. This spec is the **first** of several
sub-projects decomposed from a larger request. It covers the **201 File** — the
per-employee records file modeled on the **CSC Personal Data Sheet (PDS) 2026**.

The larger request also includes (each a separate future spec, NOT this one):

- **Group A (private records):** Job Description per Employee, KPI (Monthly),
  Performance Evaluation (Semi-Annual), Disciplinary Records.
- **Group B (employee self-service):** Company Policies (Attendance & Announcements
  already exist).
- **Group C (public):** Wall of Fame (Star of the Month / awards), CSR / Community Services.
- **Group D (analytics):** HR Monthly Reports / data analytics.

This spec is **Spec 1: the 201 File PDS core** — full CSC PDS 2026 fidelity.

## Decisions (locked during brainstorming)

- **Access model:** No new roles. "HR and COS" both map to **admin**. The 201 File is
  visible to the **concerned employee (their own file) and any admin**. A staff member
  must NOT see another staff member's file.
- **Edit model:** The employee edits their own file (self-service), and admins can edit
  any employee's file. **No approval workflow.**
- **Fidelity:** Mirror the **full CSC PDS 2026** form (all sections + page-4 declarations
  & references).
- **Add-ons in scope:** PDF export as an official-format PDS, and file attachments
  (diplomas, certificates, photo).
- **Name fields:** Store structured `surname` / `first_name` / `middle_name` /
  `name_extension` on the 201 File. `User.name` remains the app-wide display name and is
  NOT refactored. First open best-effort prefills from `User.name`; no auto-sync.
- **Data modeling:** **Fully normalized** (Approach A) — matches existing conventions
  (issuances/accounts/asset-requests are all normalized `hasMany`) and keeps PDS data
  queryable for the later HR analytics group.

## Data Model

### 1:1 — `employee_pds` (one row per employee)

Holds all flat/single-value PDS data.

**Name & Personal Info extras** (Employee already has: `birthdate`, `gender`,
`civil_status`, `address`, `phone`, `sss_number`, `philhealth_number`, `pagibig_number`,
`tin`, emergency contact fields):

- `surname`, `first_name`, `middle_name`, `name_extension` (nullable)
- `place_of_birth`, `height_m`, `weight_kg`, `blood_type`
- `gsis_number`, `agency_employee_number`
- `citizenship`, `dual_citizenship_type` (byBirth/byNaturalization, nullable),
  `dual_citizenship_country` (nullable)
- `telephone`, `mobile`, `personal_email`
- **Residential address:** `res_house_lot`, `res_street`, `res_subdivision`,
  `res_barangay`, `res_city`, `res_province`, `res_zip`
- **Permanent address:** `perm_same_as_residential` (bool) + `perm_house_lot`,
  `perm_street`, `perm_subdivision`, `perm_barangay`, `perm_city`, `perm_province`,
  `perm_zip`

**Family Background** (single-value):

- Spouse: `spouse_surname`, `spouse_first_name`, `spouse_middle_name`,
  `spouse_name_extension`, `spouse_occupation`, `spouse_employer`,
  `spouse_business_address`, `spouse_telephone`
- Father: `father_surname`, `father_first_name`, `father_middle_name`,
  `father_name_extension`
- Mother (maiden name): `mother_surname`, `mother_first_name`, `mother_middle_name`

**Page-4 Declarations** (each a boolean + a `*_details` text column):

- `related_to_appointing_authority` (+ details)
- `guilty_admin_offense` (+ details)
- `criminally_charged` (+ details: date filed, status)
- `convicted` (+ details)
- `separated_from_service` (+ details)
- `candidate_resigned` (+ details)
- `immigrant_or_resident_abroad` (+ details: country)
- `is_indigenous` (+ details), `is_pwd` (+ id no.), `is_solo_parent` (+ id no.)

### `hasMany` child tables (repeating sections)

| Table | Key columns |
|---|---|
| `employee_children` | `name`, `date_of_birth` |
| `employee_educations` | `level` (enum), `school_name`, `degree_course`, `period_from`, `period_to`, `highest_level_units`, `year_graduated`, `honors` |
| `employee_eligibilities` | `title`, `rating`, `exam_date`, `exam_place`, `license_number`, `validity_date` |
| `employee_work_experiences` | `date_from`, `date_to`, `is_current`, `position_title`, `organization`, `monthly_salary`, `salary_grade_step`, `appointment_status` (enum), `is_government_service` |
| `employee_voluntary_works` | `organization_name_address`, `date_from`, `date_to`, `hours`, `position_nature` |
| `employee_trainings` | `title`, `date_from`, `date_to`, `hours`, `ld_type` (enum), `conducted_by` |
| `employee_skills` | `value` (skill/hobby) |
| `employee_recognitions` | `value` (non-academic distinction) |
| `employee_memberships` | `value` (organization) |
| `employee_references` | `name`, `address`, `telephone` |

All child models: `belongsTo(Employee)` + matching `hasMany` on `Employee`, a factory,
and enum casts where noted.

### Attachments — `employee_documents`

`employee_id`, `category` (enum: Diploma/Certificate/Photo/Eligibility/Other), `label`,
`path`, `original_filename`, `mime`, `size`, `uploaded_by` (user id). Nullable link
columns `employee_education_id`, `employee_training_id` so a certificate can attach to a
specific row. Stored via `->store('employee-documents', 'public')`.

### New enums

`EducationLevel` (Elementary/Secondary/Vocational/College/Graduate),
`LdType` (Managerial/Supervisory/Technical/Foundation),
`AppointmentStatus`,
`DocumentCategory` (Diploma/Certificate/Photo/Eligibility/Other).
TitleCase enum keys per project convention.

## Access / Policy

`EmployeePolicy` (or `EmployeePdsPolicy`) with a single reused rule:

> `view` / `update` pass if the acting user **is** the employee's own user, **or** the
> user is an admin. Otherwise deny (403).

- Child-row writes authorize against the **parent employee**.
- Self-service routes resolve the target employee from `auth()->user()->employee`.
- Admin routes use route-model-bound `{employee}`.
- Admin routes already sit behind `EnsureModuleAccess`; the 201 File belongs to the HR
  module `staff` route group, so **no middleware changes**.

## Routes & Controllers

Two entry points sharing one set of section controllers (no duplicated logic):

- **Self-service:** `GET /my/201-file` → `My201FileController@show`; section writes under
  `/my/201-file/*`.
- **Admin:** nested under staff → `GET /admin/staff/{employee}/201-file` →
  `Admin\Employee201FileController@show`.
- **Repeating sections:** resourceful sub-controllers taking an `Employee`
  (`EmployeeEducationController`, `EmployeeEligibilityController`,
  `EmployeeWorkExperienceController`, `EmployeeVoluntaryWorkController`,
  `EmployeeTrainingController`, `EmployeeChildController`, `EmployeeReferenceController`,
  simple-list controllers for skills/recognitions/memberships) with `store`/`update`/
  `destroy`, each `authorize()`-ing via the policy. Both front-ends POST to the same
  endpoints; self = current user's employee.
- **1:1 sections** (personal/family/declarations): `update` on the PDS record.
- **Attachments:** `EmployeeDocumentController` (`store`/`destroy`, + download).
- **PDF:** `GET .../201-file/pdf` → `Pdf::loadView('reports/pds', …)->stream()`, Blade
  view `resources/views/reports/pds.blade.php` matching the CSC form layout.
- Wayfinder generates typed calls for all routes.
- A **Form Request per writable section** (`StoreEmployeeEducationRequest`, etc.)
  following existing request conventions and validation.

## UI

One reusable **tabbed 201 File**, rendered by both a self page and an admin tab on
`admin/staff/Show`.

- Location: `resources/js/pages/employee-201/` + shared
  `resources/js/components/employee-201/` section components.
- Tabs mirror the PDS: **Personal · Family · Education · Eligibility · Work · Voluntary ·
  Trainings · Other Info · Declarations · Documents**.
- Repeating sections: add/edit/remove rows using existing `Dialog` components.
- A single `canEdit` prop drives read-only vs editable — same components for both
  audiences.
- Section data via deferred props; empty states use the pulsing skeleton (Inertia v3
  convention).
- Vue components have a single root element; activate `inertia-vue-development` patterns.

## PDF & Attachments

- **PDF:** server-rendered Blade mirroring the CSC PDS page layout, fed the eager-loaded
  employee + all relations. Photo pulled from the `Photo`-category document if present.
  Oath/thumbmark areas rendered as blank print fields (not captured as data).
- **Attachments:** `public` disk, `EmployeeDocument` rows, download/delete authorized by
  policy, optional link to a specific education/training row.

## Testing (Pest — required for every change)

Feature tests:

- Employee can view & edit **own** file (show + each section write + document up/download +
  PDF).
- Admin can view & edit **any** employee's file.
- **Privacy guarantee:** a different staff member gets **403** on another employee's file —
  for show, every section write, document up/download, and PDF.
- Per-section **validation** tests.
- Factory coverage for every new model.

Run affected tests with `php artisan test --compact --filter=...`. Run
`vendor/bin/pint --dirty --format agent` before finalizing PHP changes.

## Out of Scope (this spec)

- Job Description, KPI, Performance Evaluation, Disciplinary Records (Group A — later specs).
- Any refactor of `User.name` into structured parts app-wide.
- Auto-sync between `User.name` and PDS name fields.
- Approval/review workflow for edits.
