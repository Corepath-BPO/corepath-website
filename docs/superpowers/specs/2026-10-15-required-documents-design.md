# Required Documents — Design

**Date:** 2026-10-15
**Status:** Draft for review

## Purpose

HR tracks which pre-employment documents each employee has handed in on a spreadsheet: one row per employee, one checkbox column per document (Job Application, TOR, Resume, Employment Agreement, NDA, NSA, Drug Test, Prof'l License, Nat'l Police Clearance, plus PSA and Marriage Contract on the personal sheet). This moves that sheet into the app so the ticks come from the files actually uploaded to the 201 file, and so a later "action required" alert can tell each employee what they still owe.

**Success:** HR opens one page and sees, for every employee, which required documents are in, which are missing, and which do not apply — without maintaining a spreadsheet. Staff see on their own 201 file what they still have to submit.

**Out of scope here:** the staff-facing "action required" alert (dashboard panel / badge) and the other things it will eventually list (supervisor evaluations, replies to disciplinary actions). That is the next sub-project; it reads the "still owed" list this one produces.

## Decisions already made

| Question | Decision |
| --- | --- |
| Who decides what is required | One company-wide list. HR switches each document type's **Required** flag. |
| What counts as submitted | An upload of that document type on the employee's 201 file, **or** HR ticking it **Received** (e.g. a paper original in the folder). |
| Documents that do not apply to everyone | HR can mark a required document **N/A** for one employee. |
| Where HR reads it | A new **Documents** page laid out like the spreadsheet. |
| How document types are stored | A database table HR manages (approach A), replacing the `DocumentCategory` enum. |

## Data

### `document_types` (new)

| Column | Notes |
| --- | --- |
| `id` | |
| `name` | Unique, e.g. "PSA Birth Certificate". |
| `is_required` | Boolean, default false. |
| `sort_order` | Unsigned int. Column order on the grid and option order in the upload picker. |
| timestamps | |

Seeded (in the migration, so production gets them) with:

- **Required:** Job Application, TOR, Resume, Employment Agreement, NDA, NSA, Drug Test, Professional License, National Police Clearance, PSA Birth Certificate, Marriage Contract.
- **Not required** (today's enum values, so existing uploads keep their label): Diploma, Certificate, Photo, Eligibility, Other.

Final names and order are confirmed against HR's spreadsheet before the migration is written.

### `employee_documents` (changed)

- Add `document_type_id` (FK → `document_types`, `restrictOnDelete`).
- Backfill from `category`: `diploma` → Diploma, `certificate` → Certificate, and so on.
- Drop `category`. `DocumentCategory` enum is deleted along with its uses (`StoreEmployeeDocumentRequest`, `EmployeeFilePayload`, the factory, `PdsEnumsTest`).
- `down()` restores `category` from the type's slug-equivalent so the migration is reversible.

⚠️ This migration rewrites existing rows in the live database. It is written reversible, tested against the testing schema, and run in production only when the user says so.

### `employee_document_marks` (new)

What HR has said about one document for one employee, without a file.

| Column | Notes |
| --- | --- |
| `employee_id` | FK, cascade on delete. |
| `document_type_id` | FK, cascade on delete. |
| `kind` | `DocumentMark` enum: `received` (HR has it, e.g. the paper original) or `not_applicable`. |
| `marked_by` | FK → users, null on delete. Who marked it. |
| timestamps | `updated_at` is when. |

Unique on (`employee_id`, `document_type_id`): a document is either received or N/A for someone, never both. Changing one to the other updates the row; undo deletes it.

## Status of one document for one employee

Exactly one of, checked in this order:

1. **Uploaded** — at least one `employee_documents` row of that type exists. An upload wins over any mark: if they hand it in anyway, it is in.
2. **Received** — HR marked it received. Counts as submitted.
3. **N/A** — HR marked it not applicable. Leaves the count's denominator.
4. **Missing** — the type is required and none of the above.

"Submitted" in counts means uploaded or received.

Non-required types are never "missing"; they only appear as submitted uploads.

This lives in one place — `App\Support\DocumentChecklist` — returning, per employee, each required type's status and the counts (`submitted`, `applicable`). The grid, the Employees count, the employee page and the staff 201 file all read it, and the alert sub-project will too. It loads every active employee's uploads and marks in two queries (grouped by employee and type), not per row.

## Screens

### HR → Documents (new page, `admin.documents.index`)

- Sidebar: under **People**, after Employees.
- Rows: active employees, printed and sorted with `Employee::displayName()` / `displayNameQuery()` like every other HR list.
- Columns: one per **required** type, in `sort_order`, then a **Complete** column ("9 / 10").
- Cell: ✔ uploaded, ✔ in a muted outline with a "by HR" tooltip for received, empty box missing, "N/A" exempt. Clicking a cell opens a small menu:
  - Uploaded → view/download the file(s) of that type.
  - Missing → **Upload** (the existing admin upload, type preselected), **Mark received**, or **Mark N/A**.
  - Received → **Upload** (to put the file on record), **Undo**. Tooltip names who marked it and when.
  - N/A → **Undo**.
- Filter: "Missing anything" toggle, so HR can narrow to the people who still owe something.
- Header link **Manage types** → the screen below.

### HR → Documents → Manage types (`admin.document-types.index`)

A list with add, rename, reorder and a **Required** switch. Deleting a type that has uploads is refused with a message; HR can switch Required off instead.

### Employees page

The row gains a **Documents** count ("7 / 11", amber while anything is missing), linking to the Documents page.

### Information Sheet (admin's employee tab and staff's own)

The checklist lives in the Information Sheet's existing Documents section (`DocumentsSection.vue` inside `Employee201Form.vue`), which both the admin's "Information Sheet" tab on the employee page and the staff "Employee Information Sheet" page render.

- The Documents section lists required types first with their status, then other uploads.
- Admin view: the same actions as the grid cell (Upload, Mark received, Mark N/A, Undo).
- Staff view: a **Still to submit** list of their missing types, each with an upload button preselecting the type. Staff cannot set or clear marks; a received document shows to them as "Received by HR".

### Printed Information Sheet (`reports/pds.blade.php`)

A **Documents Submitted** block after the existing sections: each required type in `sort_order` with ✔ (uploaded or received), blank (missing) or "N/A", read from `DocumentChecklist` like the screens. No file names or links — it is for the paper 201 folder.

### Upload picker

The type dropdown reads `document_types` in `sort_order` instead of the enum. Validation becomes `exists:document_types,id`.

## Access

- Documents and Manage types are HR-module screens: add `documents` and `document-types` to `Module::Hr->routeGroups()`.
- Marking (received / N/A) and undo are admin-only, through the existing `update` policy on `Employee` plus the HR module gate.
- Staff upload only to their own file, as today. Once their Information Sheet is declared it is locked (`EmployeePolicy::update`), but they may still upload a document of a **required** type — handing in a missing document adds to the file without changing what was declared, and is the only way off the "still to submit" list. Non-required uploads and deletes stay locked.

## Testing

Feature tests (Pest, `corepath_testing` MySQL schema):

- Status rules: an upload makes a type uploaded; a received mark counts as submitted; N/A makes it exempt; an upload beats either mark; switching a mark from received to N/A replaces it; a non-required type never shows missing; turning Required off drops the column and the count.
- Counts on the Documents page and the Employees list match.
- Migration backfill: each old `category` lands on the matching type, and `down()` restores it.
- Mark received / N/A and undo: admin can, staff cannot, records who marked it.
- Upload rejects an unknown type id; a type with uploads cannot be deleted.
- Staff 201 file lists exactly their missing required types.
- The printed Information Sheet shows each required type's status.
- Separated employees are not on the Documents page.

## Open until the spreadsheet arrives

- Exact document names and column order.
- Whether any other sheet adds document columns.
