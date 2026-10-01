# Employee Profile — design

A designed, five-part summary of one employee, shown on screen and downloadable
as a five-page A4 PDF. Modeled on the "201 Employee Profile" sample HR shared
(navy sidebar, circular photo, section cards).

## Goal

HR and the employee can open a polished profile built from the 201 File, plus a
few personal-branding fields the 201 File never asked for. The same data feeds
the screen and the PDF so the two never disagree.

## Audience and access

| Who | Where | Can download | Can edit profile fields |
| --- | --- | --- | --- |
| HR (admin) | `admin/staff/Show` → new first tab "Profile" | yes | yes, any employee |
| Employee | `employee-201/Show` → new first tab "Profile" | yes, own only | yes, own only — **even after the 201 File is locked** |

Viewing uses the existing `EmployeePolicy::view`. Editing the profile fields
uses a new `EmployeePolicy::updateProfile` (admin, or the owner) that
deliberately ignores `ownerCanEditFile()`: these fields are self-description,
not a declared record, so the certification lock does not apply to them.

## The five pages

Every page/section shares a header band: photo, name, position, and (on the
screen) the Download PDF / Edit profile buttons.

1. **Personal** — employee number, hire date, department, position, reports to
   (supervisor), contact (email, phone, address), birthdate, civil status;
   **About Me**; **personal quote**; **skills with 1–5 level dots**;
   **interests**; **company core values**.
2. **Educational Background** — every `employee_educations` row: level,
   school, course, period, year graduated, honors.
3. **Work Experience** — timeline: current role at the company first (from
   position + hire date), then `employee_work_experiences` newest first.
4. **Trainings & Certificates** — `employee_trainings` (title, dates, hours,
   L&D type, conducted by) and `employee_eligibilities` (title, rating,
   license number, validity).
5. **Achievements & Accomplishments** — awards, plus academic honors pulled
   from the education rows.

Empty sections show a short empty state ("No trainings recorded yet."), never a
blank page.

### Awards visibility

- HR sees every award; unpublished ones carry an "Unpublished" badge (same rule
  as the existing awards list on the staff page).
- The employee's screen and PDF show **published awards only**.

## New data

| Field | Storage | Notes |
| --- | --- | --- |
| About Me | `employees.about_me` text, nullable | plain text, max 2,000 chars |
| Personal quote | `employees.personal_quote` string, nullable | max 255 chars |
| Interests | `employees.interests` json, nullable | list of short strings, max 10 × 40 chars |
| Skill level | `employee_skills.level` tinyint unsigned, nullable | 1–5; null renders the skill without dots |

Core values are **not** new data: they come from the existing
`CompanyProfile::current()->core_values` (sanitized rich text), the same for
everyone. Hidden when HR has not filled them in.

Profile-field edits are not written to the 201 File history — they are not
part of the declared record.

## Editing

An **Edit profile** dialog on the Profile tab (shadcn Dialog): About Me
textarea, quote input, interests as an add/remove chip list, and a 1–5 picker
beside each existing skill. Skill *names* stay governed by the 201 lock; only
their level is editable here.

One endpoint per side, mirroring the existing my/staff route pairs:

- `PUT my/201-file/profile` → `my.profile.update`
- `PUT admin/staff/{employee}/profile` → `admin.staff.profile.update`

Both go through one `EmployeeProfileController::update` with an
`UpdateEmployeeProfileRequest` (validates the fields above and that every
`skills.*.id` belongs to the employee).

## Building the data

`App\Support\EmployeeProfile::for(Employee $employee, bool $includeUnpublishedAwards): array`
returns the whole profile payload (all five sections). Used by:

- `My201FileController::show` and `StaffController::show` (Inertia prop `profile`)
- the PDF

## PDF

- New `resources/views/reports/profile.blade.php`, DomPDF, A4, one section per
  page with `page-break-after`. Navy sidebar on every page (photo, name,
  position, contact) so the five pages read as one set. Tables for layout —
  DomPDF has no flexbox/grid.
- `admin.staff.pdf` (currently the unused plain `reports/staff.blade.php`) is
  repointed to the new profile; the old template is deleted.
- New `my/201-file/profile-pdf` → `my.profile.pdf` for the employee.
- File name: `Employee-Profile-<name-slug>.pdf`.

## Screen

Shared `resources/js/components/employee-profile/EmployeeProfile.vue` used by
both pages. Brand navy sidebar card + white content cards, laid out with
Tailwind, collapsing to a single column on mobile. Uses existing shadcn
primitives (Card, Badge, Button, Dialog) and `StaffAvatar` for the photo.

## Out of scope

- Per-employee core values, "work highlights", banner quotes from the sample.
- Interests as icons (rendered as chips/labels).

## Testing (Pest feature tests)

- Employee sees `profile` prop on My 201 File; HR sees it on the staff page.
- Employee downloads own profile PDF; cannot reach another employee's (403/404).
- HR downloads any employee's profile PDF.
- Employee with a **locked** 201 File can still update About Me, quote,
  interests, and skill levels; cannot set a level on someone else's skill.
- Validation: level outside 1–5, too many interests, oversize About Me.
- Employee payload excludes unpublished awards; HR payload includes them.

## Revision (2026-10-02, after implementation)

HR narrowed the scope: **no new data, HR only.**

- Removed: About Me, personal quote, interests, skill levels, the Edit profile dialog, both update routes, `EmployeePolicy::updateProfile`, the two migrations, and the employee's Profile tab and `my.profile.pdf`.
- The Profile tab exists only on the admin staff page. It shows every detail as a summary, with Download PDF. Education sits in the navy sidebar below Contact, as in the reference design.
- Page 1 of the PDF is personal details / demographics: employment facts, personal information (HR record first, then the PDS), emergency contact, and government IDs. Pages 2–5 are unchanged.
- Awards: always all, with unpublished ones flagged.
