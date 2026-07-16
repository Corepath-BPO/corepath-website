# Per-Admin Module Access — Design

**Date:** 2026-07-17
**Status:** Approved (pending spec review)

## Problem

Admin access is currently all-or-nothing: `is_admin` gates every `/admin/*`
route via the `EnsureAdmin` middleware, and the three sidebar "workspaces"
(HR, Recruitment, Company Settings) are UI-only — driven by `localStorage`,
with every admin seeing all three.

We want to restrict individual admins to specific modules. A restricted admin
(e.g. a recruiter) should see and reach only the modules they are granted; a
full admin keeps all three. Non-admin (staff) users are unaffected — they have
no admin access at all.

## Scope decisions

- **Applies to admins only.** `is_admin` remains the gate to `/admin`. Module
  access is a sub-permission that decides *which* workspaces an admin can use.
- **User management lives in the Company module.** An admin without the Company
  module cannot reach the Users page. A self-lockout guard prevents an admin
  from removing their own Company access.

## Modules — single source of truth

New enum `App\Enums\Module`:

| Case          | Value          | Label            | Owns `admin.*` route groups |
|---------------|----------------|------------------|-----------------------------|
| `Hr`          | `hr`           | Human Resources  | `staff`, `leave-requests`, `leave-monetizations`, `attendance`, `announcements`, `departments`, `positions` |
| `Recruitment` | `recruitment`  | Recruitment      | `careers`, `applications` |
| `Company`     | `company`      | Company Settings | `contact-requests`, `testimonials`, `partner-logos`, `users` |

The value strings match the existing `Workspace` type in
`resources/js/composables/useWorkspace.ts` (`hr` | `recruitment` | `company`).

Enum API:

- `label(): string`
- `routeGroups(): array<string>` — the `admin.<group>` segments it owns.
- `static fromRouteName(string $routeName): ?self` — resolves the owning module
  for a route name such as `admin.staff.index`; returns `null` if unmapped.
- `static values(): array<string>` — for validation `in:` rules.

## Data model

- Migration: add nullable `json` column `module_access` to `users`.
- `User` cast: `'module_access' => 'array'`. Add `module_access` to `#[Fillable]`.
- Stored as a list of module values, e.g. `["hr","recruitment"]`.
- **Backfill:** in the migration, set `module_access` to all three module values
  for every existing `is_admin = true` user. Staff rows stay `null`.
- Helper: `User::canAccessModule(Module|string $module): bool` — returns `true`
  when `is_admin` and the module value is present in `module_access`.
- `module_access` serializes automatically through the already-shared
  `auth.user` prop (`HandleInertiaRequests::share` shares `$request->user()`).

## Enforcement (server-side)

- New alias middleware `module` → `App\Http\Middleware\EnsureModuleAccess`,
  registered in `bootstrap/app.php` alongside `admin`.
- Applied to the existing `admin` route group **after** `EnsureAdmin`
  (`->middleware(['admin', 'module'])`). No restructuring of `web.php`.
- Logic: resolve `Module::fromRouteName($request->route()->getName())`.
  - If a module is resolved and `! $user->canAccessModule($module)` → `abort(403)`.
  - If no module is resolved (unmapped admin route) → **fail open** (allow),
    documented in the middleware. New admin sections must be added to the enum's
    route-group map to be gated. This avoids silently breaking future routes.

This closes the direct-URL hole: hiding a workspace in the sidebar is not
enough; the middleware blocks the routes themselves.

## Users admin page (UI)

`resources/js/pages/admin/users/Index.vue`:

- Add `module_access: string[]` to the `users` prop type and to the `useForm`
  state (default all three on create).
- In the create/edit dialog, below "Administrator access", render a **Module
  Access** fieldset with three checkboxes (HR, Recruitment, Company Settings).
  Shown only when `form.is_admin` is checked. Toggling `is_admin` off clears/
  ignores module selection.
- Users table: add a "Modules" cell rendering badges for the granted modules
  (or a single "All" badge when all three).
- Controller `index()` selects `module_access` in addition to existing columns.

Server:

- `StoreUserRequest` / `UpdateUserRequest` rules:
  - `module_access` → `['array']`
  - `module_access.*` → `['string', Rule::in(Module::values())]`
  - **Require ≥1 module when `is_admin` is true** (e.g. `required_if:is_admin,true`
    on `module_access` plus a `min:1` on the array). Prevents an "admin who can
    access nothing" state.
- `UserController::store` / `update`: persist `module_access`. When `is_admin`
  is false, store `null` (staff have no modules; `canAccessModule` returns false).
- **Self-lockout guard** in `update()`: if editing self and the submitted
  `module_access` does not include `company`, `abort(403, 'You cannot remove
  your own access to user management.')`. Mirrors the existing "cannot remove
  own administrator access" guard.

## Sidebar / dashboard (client-side)

`resources/js/components/AppSidebar.vue`:

- Read the current user's modules from `page.props.auth.user.module_access`.
- Filter the `workspaces` switcher list and the resolved admin nav to only
  accessible modules.
- On mount / when workspace changes: if the active workspace is not in the
  accessible set, fall back to the first accessible module (guards a stale
  `localStorage` value).

`useWorkspace.ts`: unchanged type (`hr | recruitment | company`). The fallback
lives in the sidebar since the composable has no access to the user.

Dashboard: no change needed — it already keys its view off the workspace, so it
inherits the restriction.

## Edge cases

- **Admin with the Company module only** can still manage users and grant
  modules to others.
- **Backfilled admins** are unchanged (all three modules).
- **Stale localStorage** workspace no longer accessible → sidebar falls back.
- **New admin route added later** but not mapped to a module → allowed (fail
  open) until assigned; noted in the middleware.

## Testing (Pest feature tests)

- `EnsureModuleAccess`: admin without module X gets 403 on an X route; admin
  with module X gets 200. Cover one representative route per module.
- Unmapped admin route (if any) is allowed. (May be N/A — all current groups map.)
- `UserController@store`: persists `module_access`; defaults sensibly.
- `UserController@update`: persists changes; self-lockout guard 403s when the
  acting admin removes their own Company module.
- Validation: `is_admin = true` with empty `module_access` fails.
- `User::canAccessModule` unit-style assertions.
- Backfill migration leaves existing admins with all three modules (covered
  indirectly via a seeded-admin route test).

## Out of scope (YAGNI)

- Per-route or per-action (CRUD-level) permissions — module granularity only.
- Granting modules to non-admin/staff users.
- A dedicated roles/permissions package (Spatie, etc.).
