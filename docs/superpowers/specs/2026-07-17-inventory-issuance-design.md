# Inventory & Company Issuance Module — Design Spec

**Goal:** An Inventory module for tracking company-owned assets (computer equipment, etc.) and digital accounts, issuing them to employees via a signed **Employee Asset, Equipment, and Account Assignment Agreement**, and tracking their return.

**Source document:** `Employee Asset and Equipment Agreement.docx` — an 8-section agreement covering assigned property (II), assigned accounts (III), responsibilities and legal clauses (IV–VI), a return checklist (VII), and acknowledgment + signatures (VIII).

**Tech stack:** Laravel 13, PHP 8.5, Inertia v3 + Vue 3, Pest 4, Tailwind v4, Wayfinder, `barryvdh/laravel-dompdf` (already installed).

---

## Key Decisions

1. **Persistent asset catalog** — each physical item is its own tracked record; issuances assign catalog items and returns free them back to the pool for reassignment.
2. **Per-employee account records** — digital accounts are provisions belonging to an employee (not a shared pool), each granted once by an issuance.
3. **Issuance = a dated agreement event** — bundles selected assets + accounts for one employee, produces one agreement snapshot; an employee may have multiple issuances over time; returns are tracked per item.
4. **Digital signatures via a drawn signature pad** — native HTML canvas, saved as PNG. Employee signs in their portal; the issuing admin signs when creating the issuance. Witness is optional/printed.
5. **Agreement rendered as a PDF** via the existing `barryvdh/laravel-dompdf`, embedding the drawn signature images.
6. **New `Inventory` module** in the per-admin module-access system (grantable independently, e.g. for IT staff).

---

## Data Model

Four tables and five enums, following existing model/migration conventions (`#[Fillable]` attribute, `casts()`, enum-backed columns).

### `assets` — catalog (one row per physical item)

| Column | Type | Notes |
|---|---|---|
| `id` | id | |
| `asset_tag` | string, nullable, unique | Company asset tag |
| `type` | string (enum `AssetType`) | |
| `name` | string | Description, e.g. "Laptop/Desktop Computer" or custom |
| `brand_model` | string, nullable | |
| `serial_number` | string, nullable | |
| `condition` | string (enum `AssetCondition`) | Current condition |
| `status` | string (enum `AssetStatus`) | `available` / `assigned` / `retired` |
| `notes` | text, nullable | |
| timestamps | | |

The **current holder** is derived (the asset's `issuance_item` with `returned_at IS NULL`), never stored, so there is no denormalized field to keep in sync.

### `accounts` — per-employee digital access

| Column | Type | Notes |
|---|---|---|
| `id` | id | |
| `employee_id` | FK → employees | |
| `issuance_id` | FK → issuances, nullable | The granting event (null if created standalone) |
| `system` | string (enum `AccountSystem`) | |
| `label` | string, nullable | Free text when `system` = Other |
| `username_or_email` | string | |
| `date_granted` | date | |
| `date_revoked` | date, nullable | null = active |
| `notes` | text, nullable | |
| timestamps | | |

An account is granted once within one issuance (direct `issuance_id`, not a pivot). Re-granting after revocation creates a new row.

### `issuances` — the agreement event

| Column | Type | Notes |
|---|---|---|
| `id` | id | |
| `employee_id` | FK → employees | |
| `issued_date` | date | |
| `supervisor_id` | FK → employees, nullable | Immediate supervisor |
| `issued_by_user_id` | FK → users | The admin who issued |
| `status` | string (enum `IssuanceStatus`) | `draft` / `pending` / `acknowledged` / `returned` |
| `employee_signature_path` | string, nullable | Stored PNG |
| `employee_signed_at` | datetime, nullable | |
| `issuer_signature_path` | string, nullable | Stored PNG |
| `issuer_signed_at` | datetime, nullable | |
| `agreement_pdf_path` | string, nullable | Generated PDF |
| `notes` | text, nullable | |
| timestamps | | |

### `issuance_items` — issuance ↔ asset lines with return tracking

| Column | Type | Notes |
|---|---|---|
| `id` | id | |
| `issuance_id` | FK → issuances | |
| `asset_id` | FK → assets | |
| `condition_on_issuance` | string (enum `AssetCondition`) | Snapshot at issuance |
| `returned_at` | datetime, nullable | |
| `condition_on_return` | string (enum `AssetCondition`), nullable | |
| `return_notes` | text, nullable | |
| timestamps | | |

### Enums

- **`AssetType`**: `Laptop`, `Monitor`, `Keyboard`, `Mouse`, `Headset`, `MobilePhone`, `Charger`, `DockingStation`, `AccessCard`, `Other` (with `label()` for display).
- **`AssetStatus`**: `Available`, `Assigned`, `Retired`.
- **`AssetCondition`**: `New`, `Good`, `Fair`, `Poor`.
- **`AccountSystem`**: `CompanyEmail`, `GoogleWorkspace`, `Microsoft365`, `SlackTeams`, `HrisPayroll`, `Crm`, `Timekeeping`, `Vpn`, `CloudStorage`, `Other`.
- **`IssuanceStatus`**: `Draft` (saved before the issuer signs/finalizes), `Pending` (issued, awaiting employee acknowledgment), `Acknowledged` (employee signed), `Returned` (all items returned). The Create flow finalizes to `Pending` in one step; `Draft` supports save-and-finish-later.

### Relationships

- `Asset` hasMany `IssuanceItem`; current assignment = `issuanceItems()->whereNull('returned_at')->first()`.
- `Employee` hasMany `Issuance`, hasMany `Account`.
- `Issuance` belongsTo `Employee`, belongsTo supervisor (`Employee`), belongsTo `issuedBy` (`User`); hasMany `IssuanceItem`; hasMany `Account`.
- `IssuanceItem` belongsTo `Issuance`, belongsTo `Asset`.
- `Account` belongsTo `Employee`, belongsTo `Issuance` (nullable).

---

## Flows & Pages

### Admin (Inventory workspace — 3 nav items)

**Assets** (`admin/assets`) — catalog CRUD in the departments/positions Index pattern: table with search + filters (type, status), add/edit dialog, status badge, derived current holder. Assets with issuance history are **retired**, not deleted.

**Accounts** (`admin/accounts`) — all account provisions, filterable by employee, with a **revoke** action (sets `date_revoked`). Accounts are primarily created inside the issuance flow; this page is IT's single view to see and revoke everything.

**Issuances** (`admin/issuances`):
- **Index** — table (employee, issued date, status badge, item count), search/filter by status + employee.
- **Create** — pick employee → set issued date + supervisor → multi-select **available** assets from the catalog → add account lines inline (system + username) → issuing admin draws signature → save. Selected assets flip to `assigned`; status → `pending`.
- **Show** — detail with assigned items each having a **Return** action (date + condition → asset back to `available`), accounts with revoke, acknowledgment status, and **Download Agreement PDF**. When all items are returned, status → `returned`.

### Employee (portal)

- A **pending-agreement notice** surfaces in the portal (Dashboard card and/or a "My Assets" item under Platform nav). The employee reviews the full agreement, draws their signature, submits → `employee_signed_at` stamped, status → `acknowledged`.
- The employee can view acknowledged agreements and current holdings any time.

### Signature capture

A reusable **`SignaturePad.vue`** component: native HTML canvas with pointer/touch events, clear/redo, produces a PNG data URL. No npm dependency. The PNG is uploaded and stored on disk like resume uploads.

### Edge case — employee without a User account

An `Employee` with no linked `User` cannot sign in-app. The issuance is still allowed; the UI surfaces this state and the admin prints the agreement for a wet signature instead of blocking.

---

## Agreement PDF

Generated via `barryvdh/laravel-dompdf` from a dedicated Blade view rendering all 8 sections:

- **Header** — employee name, position, department, date issued, supervisor (from the `Employee` record).
- **II.** Assigned property table — from `issuance_items` → assets (description, brand/model, serial/tag, condition).
- **III.** Assigned accounts table — from this issuance's `accounts` (system, username/email, date granted).
- **IV–VI.** Boilerplate legal clauses, verbatim from the source document, stored in the Blade template.
- **VII.** Return checklist.
- **VIII.** Acknowledgment + signature blocks with **embedded drawn signature images** (employee + issuer), names, and dates auto-filled.

Generated on demand from the Show page and downloadable; optionally persisted to `agreement_pdf_path`.

---

## Module Wiring (extends per-admin module access)

- Add `Inventory = 'inventory'` to the `Module` enum with `routeGroups: ['assets', 'accounts', 'issuances']`, a `label()` ("Inventory"), and a workspace switcher entry + icon in `AppSidebar.vue` and the `Workspace` type in `useWorkspace.ts`.
- Backfill existing full-access admins with `inventory`: a migration updating `module_access`, the factory `admin()` state, and the `afterMaking` hook default all include the new value.
- Routes live under the existing `admin` route group and inherit the `module` middleware automatically (no middleware change).

---

## Testing (Pest feature tests)

- **Asset lifecycle:** create → issue (status → `assigned`) → return (status → `available`) → retire.
- **Issuance creation:** assigns selected assets, rejects assets that are already `assigned`.
- **Employee acknowledgment:** signing stores the signature, stamps `employee_signed_at`, flips status to `acknowledged`; only the issuance's own employee may sign.
- **Accounts:** grant during issuance, revoke sets `date_revoked`.
- **Agreement PDF:** the endpoint returns a PDF for an issuance.
- **Module access:** an inventory-only admin reaches `/admin/assets` but not `/admin/staff`; an HR-only admin is blocked from `/admin/assets`.
- **Validation:** required fields on asset/issuance; a signature is required to acknowledge.

---

## Scope & Decomposition

Sizable but cohesive: 4 tables, 5 enums, ~3 admin pages + 1 portal flow, a signature component, PDF generation, and module wiring. The implementation plan will order it into independently-testable tasks:

1. Data layer — enums, migrations, models, factories.
2. Assets — catalog CRUD (admin).
3. Issuances — create/index/show, asset assignment, return tracking (admin); accounts inline + Accounts page.
4. Agreement — Blade template + dompdf generation + download.
5. Portal signing — `SignaturePad.vue`, employee acknowledgment flow.
6. Module wiring — `Inventory` enum case, sidebar/workspace, backfill, tests.

## Out of Scope (possible follow-ups)

- Witness in-app signing (optional/printed for now).
- Asset maintenance/repair status and depreciation.
- Bulk import of assets.
- Automated de-provisioning integrations (email/SaaS).
- Notifications/reminders for pending acknowledgments or overdue returns.
