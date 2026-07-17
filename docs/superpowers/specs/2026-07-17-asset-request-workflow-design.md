# Asset & Account Request Workflow — Design Spec

**Goal:** Let staff request equipment or account access from their portal; an admin (with Inventory access) reviews the request and either **approves** it — flowing directly into a prefilled issuance — or **rejects** it with a reason. This offloads data entry from the admin while preserving the issuing/custody chain the Inventory module is built around: the company still issues property and the employee still acknowledges receipt with a signature.

**Builds on:** the Inventory & Company Issuance module (`assets`, `accounts`, `issuances`, `issuance_items`) and the per-admin module-access system.

**Tech stack:** Laravel 13, PHP 8.5, Inertia v3 + Vue 3, Pest 4, Tailwind v4, Wayfinder.

---

## Key Decisions

1. **Staff describe a need, not a catalog item.** A request references an asset **type** (e.g. Laptop) and/or an account **system** (e.g. VPN), never a specific serial-numbered asset. The admin maps the request to real available inventory at approval time, keeping the catalog clean and staff away from serial numbers.
2. **Approval flows into a prefilled issuance.** Approving redirects the admin to the existing New Issuance form, prefilled with the employee and the requested items shown as hints. The admin picks the actual available assets, signs as issuer, and issues — one continuous flow. The created issuance links back to the request, which becomes `Fulfilled`.
3. **Approved is distinct from Fulfilled.** Clicking Approve marks the request `Approved` and leaves the pending queue immediately; the request only becomes `Fulfilled` once an issuance is actually created from it. If the admin abandons the issuance form, the request stays `Approved` and remains visible for follow-up.
4. **Rejection is transparent.** Rejecting requires a short reason, which the requesting staff member sees on their portal.
5. **Symmetric notifications.** Admins get a pending-request count badge on the Requests nav item, mirroring the pending-agreement badge staff already have. No email — consistent with the module's current scope.

---

## Data Model

Two tables plus two enums, following the existing `issuances` / `issuance_items` conventions (`#[Fillable]` attribute, `casts()`, enum-backed columns).

### `asset_requests` — the request header

| Column | Type | Notes |
|---|---|---|
| `id` | id | |
| `employee_id` | FK → employees | The requester |
| `status` | string (enum `RequestStatus`) | `pending` / `approved` / `rejected` / `cancelled` / `fulfilled` |
| `note` | text, nullable | Staff justification / context |
| `reviewed_by_user_id` | FK → users, nullable | The admin who approved/rejected |
| `reviewed_at` | datetime, nullable | |
| `decision_reason` | text, nullable | Required when rejecting; shown to staff |
| `issuance_id` | FK → issuances, nullable | The fulfilling issuance (set on fulfillment) |
| timestamps | | |

### `asset_request_items` — the requested lines

| Column | Type | Notes |
|---|---|---|
| `id` | id | |
| `asset_request_id` | FK → asset_requests | |
| `kind` | string (enum `RequestItemKind`) | `asset` / `account` |
| `asset_type` | string (enum `AssetType`), nullable | Set when `kind = asset` |
| `account_system` | string (enum `AccountSystem`), nullable | Set when `kind = account` |
| `note` | string, nullable | Optional per-line detail |
| timestamps | | |

### Enums

- **`RequestStatus`**: `Pending`, `Approved`, `Rejected`, `Cancelled`, `Fulfilled` — with `label()`.
- **`RequestItemKind`**: `Asset`, `Account` — with `label()`.

### Relationships

- `AssetRequest` belongsTo `Employee`, belongsTo `reviewedBy` (`User`), belongsTo `Issuance` (nullable); hasMany `AssetRequestItem`.
- `AssetRequestItem` belongsTo `AssetRequest`.
- `Employee` hasMany `AssetRequest`.
- `Issuance` hasOne `AssetRequest` (the request it fulfilled), optional.

A `pending()` scope on `AssetRequest` supports the admin badge count.

---

## Flows & Pages

### Staff (My Assets portal)

- A **"Request equipment or access"** button opens a form: add one or more lines, each choosing an asset **type** or an account **system**, plus an optional per-line note and an overall request note. Submit → creates an `asset_request` with status `Pending` and its items.
- A **"My Requests"** section lists the staff member's requests with status badges. `Pending` requests have a **Cancel** action; `Rejected` requests show the admin's `decision_reason`; `Fulfilled` requests reference the resulting agreement.

### Admin (Inventory workspace → Requests)

- **Index** (`admin/requests`): queue table (employee, requested summary, submitted date, status badge), filterable by status. A **pending-count badge** appears on the Requests nav item.
- **Pending row actions:**
  - **Reject** — a dialog requiring a reason; sets status `Rejected`, stamps `reviewed_by_user_id` / `reviewed_at` / `decision_reason`.
  - **Approve** — sets status `Approved`, stamps reviewer fields, and redirects to `admin/issuances/create?request={id}`.

### Issuance Create (extended)

- Accepts an optional `?request={id}` query parameter.
- When present, loads the request, **prefills the employee**, and renders the requested items as read-only **hints** ("Requested: Laptop · VPN access") above the asset picker to guide selection. A hidden `request_id` is carried in the form.
- On store, if `request_id` is present and valid, the created issuance is linked (`asset_requests.issuance_id`) and the request flips to `Fulfilled`. Normal issuance behavior (assets → `assigned`, accounts granted, issuer signature) is unchanged.

---

## Notifications

- **Admin:** a `pendingAssetRequests` count is added to the shared Inertia props (alongside the existing `pendingAgreements`), computed only for admins with Inventory module access. Surfaced as a badge on the Requests nav item.
- **Staff:** status and rejection reason are visible on My Assets. No email.

---

## Authorization & Validation

- **Submit:** requester must have an `Employee` record; at least one line; each line has a valid `asset_type` (for `asset`) or `account_system` (for `account`); notes are length-capped.
- **Cancel:** only the owning employee, only while `Pending`.
- **Approve / Reject:** admin with Inventory module access (inherits the `admin` + `module` middleware). Reject requires a non-empty `decision_reason`.
- Admin request routes live under the existing `admin` group and join the Inventory module.

---

## Module Wiring

- Add `requests` to the Inventory module's `routeGroups` in the `Module` enum (gates `admin.requests.*`).
- Add a **"Requests"** item to the inventory sidebar nav, with the pending badge.

---

## Testing (Pest feature tests)

- **Submit:** staff can submit a request with asset and account lines → `Pending` with items persisted.
- **Cancel:** owner can cancel their own `Pending` request; cannot cancel a non-pending one or another employee's request.
- **Reject:** admin rejects with a reason → `Rejected`, reason stored; a missing reason fails validation.
- **Approve → fulfill:** approve sets `Approved` and the prefilled create page loads with the request's employee and hints; creating the issuance with `request_id` links it and flips the request to `Fulfilled`, assigning the selected assets.
- **Badge:** the `pendingAssetRequests` count is shared to Inventory admins.
- **Module access:** an inventory-only admin reaches `admin/requests`; an HR-only admin is blocked; staff cannot reach the admin requests page.

---

## Scope & Decomposition

Cohesive and moderate: 2 tables, 2 enums, 1 admin page + 1 portal surface, an extension to the issuance create flow, and module wiring. The implementation plan will order it as:

1. Data layer — enums, migrations, models, factories.
2. Staff requests — submit + cancel + My Requests section (portal).
3. Admin queue — Requests index, reject-with-reason, approve.
4. Issuance-create integration — prefill from request, link on store, fulfill.
5. Notifications + module wiring — pending badge, `requests` route group, sidebar item.

## Out of Scope (possible follow-ups)

- Email notifications for new requests or decisions.
- Requesting a specific catalog asset by serial/tag.
- Multi-step approval chains (e.g. supervisor → IT).
- Request templates or common bundles.
