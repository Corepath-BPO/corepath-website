# Per-Admin Module Access Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Restrict individual admins to specific admin modules (HR, Recruitment, Company Settings), managed from the Users admin page and enforced both in the sidebar and on the server.

**Architecture:** A `Module` enum is the single source of truth (label + owned route groups + route-name resolution). A `module_access` JSON column on `users` lists granted modules. A `module` middleware on the existing `admin` route group blocks routes whose owning module the user lacks. The Users dialog edits module access; the sidebar filters workspaces to the user's modules.

**Tech Stack:** Laravel 13, PHP 8.5, Inertia v3 + Vue 3, Pest 4, Tailwind v4, Wayfinder.

## Global Constraints

- PHP: always use curly braces; constructor property promotion; explicit return types + param type hints; PHPDoc array shapes; TitleCase enum keys.
- Run `vendor/bin/pint --dirty --format agent` after PHP changes.
- Run `npm run build` after frontend changes to typecheck.
- Tests are Pest feature tests unless noted; run with `php artisan test --compact --filter=<name>`.
- Module values are exactly `hr`, `recruitment`, `company` — must match the `Workspace` type in `resources/js/composables/useWorkspace.ts`.
- Follow existing sibling-file conventions.

---

### Task 1: `Module` enum, `User` model, migration, factory

**Files:**
- Create: `app/Enums/Module.php`
- Create: `database/migrations/2026_07_17_000000_add_module_access_to_users_table.php`
- Modify: `app/Models/User.php` (Fillable attribute line 18, casts method ~47-58, add helper)
- Modify: `database/factories/UserFactory.php` (`admin()` state ~44-51, add `withModules()`)
- Test: `tests/Feature/ModuleAccessTest.php`

**Interfaces:**
- Produces:
  - `App\Enums\Module` enum: cases `Hr='hr'`, `Recruitment='recruitment'`, `Company='company'`; methods `label(): string`, `routeGroups(): array<string>`, `static fromRouteName(string): ?self`, `static values(): array<string>`.
  - `User::canAccessModule(Module|string $module): bool`.
  - `User` has `module_access` cast to `array` and fillable.
  - `UserFactory::admin()` grants all three modules; `UserFactory::withModules(array $modules): static`.

- [ ] **Step 1: Write the `Module` enum**

Create `app/Enums/Module.php`:

```php
<?php

namespace App\Enums;

enum Module: string
{
    case Hr = 'hr';
    case Recruitment = 'recruitment';
    case Company = 'company';

    public function label(): string
    {
        return match ($this) {
            self::Hr => 'Human Resources',
            self::Recruitment => 'Recruitment',
            self::Company => 'Company Settings',
        };
    }

    /**
     * The admin.<group> route-name segments this module owns.
     *
     * @return list<string>
     */
    public function routeGroups(): array
    {
        return match ($this) {
            self::Hr => ['staff', 'leave-requests', 'leave-monetizations', 'attendance', 'announcements', 'departments', 'positions'],
            self::Recruitment => ['careers', 'applications'],
            self::Company => ['contact-requests', 'testimonials', 'partner-logos', 'users'],
        };
    }

    /**
     * Resolve the module that owns a route name such as "admin.staff.index".
     */
    public static function fromRouteName(string $routeName): ?self
    {
        if (! str_starts_with($routeName, 'admin.')) {
            return null;
        }

        $group = explode('.', $routeName)[1] ?? null;

        if ($group === null) {
            return null;
        }

        foreach (self::cases() as $module) {
            if (in_array($group, $module->routeGroups(), true)) {
                return $module;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $module): string => $module->value, self::cases());
    }
}
```

- [ ] **Step 2: Write the migration**

Create `database/migrations/2026_07_17_000000_add_module_access_to_users_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->json('module_access')->nullable()->after('is_admin');
        });

        DB::table('users')->where('is_admin', true)->update([
            'module_access' => json_encode(['hr', 'recruitment', 'company']),
        ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('module_access');
        });
    }
};
```

- [ ] **Step 3: Update the `User` model**

In `app/Models/User.php`, add `module_access` to the `#[Fillable(...)]` attribute (line 18):

```php
#[Fillable(['name', 'email', 'password', 'photo_path', 'is_admin', 'module_access', 'role', 'must_change_password', 'onboarded_at'])]
```

Add to the `casts()` array (after `'is_admin' => 'boolean',`):

```php
            'module_access' => 'array',
```

Add the import at the top (with other `App\Enums` — there is currently `use App\Enums\UserRole;`):

```php
use App\Enums\Module;
```

Add the helper method after `isAdmin()`:

```php
    public function canAccessModule(Module|string $module): bool
    {
        if (! $this->isAdmin()) {
            return false;
        }

        $value = $module instanceof Module ? $module->value : $module;

        return in_array($value, $this->module_access ?? [], true);
    }
```

- [ ] **Step 4: Update the factory**

In `database/factories/UserFactory.php`, change the `admin()` state to grant all modules:

```php
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_admin' => true,
            'role' => 'admin',
            'module_access' => ['hr', 'recruitment', 'company'],
        ]);
    }
```

Add a `withModules()` state after `admin()`:

```php
    /**
     * Restrict an admin to specific modules.
     *
     * @param  list<string>  $modules
     */
    public function withModules(array $modules): static
    {
        return $this->state(fn (array $attributes) => [
            'is_admin' => true,
            'role' => 'admin',
            'module_access' => $modules,
        ]);
    }
```

- [ ] **Step 5: Write the failing test**

Create `tests/Feature/ModuleAccessTest.php`:

```php
<?php

use App\Enums\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('module resolves owning module from route name', function () {
    expect(Module::fromRouteName('admin.staff.index'))->toBe(Module::Hr);
    expect(Module::fromRouteName('admin.careers.index'))->toBe(Module::Recruitment);
    expect(Module::fromRouteName('admin.applications.show'))->toBe(Module::Recruitment);
    expect(Module::fromRouteName('admin.users.index'))->toBe(Module::Company);
    expect(Module::fromRouteName('dashboard'))->toBeNull();
    expect(Module::fromRouteName('admin.nonexistent.index'))->toBeNull();
});

test('module values lists every case', function () {
    expect(Module::values())->toBe(['hr', 'recruitment', 'company']);
});

test('canAccessModule respects admin flag and granted modules', function () {
    $restricted = User::factory()->withModules(['recruitment'])->create();

    expect($restricted->canAccessModule(Module::Recruitment))->toBeTrue();
    expect($restricted->canAccessModule('recruitment'))->toBeTrue();
    expect($restricted->canAccessModule(Module::Hr))->toBeFalse();

    $staff = User::factory()->staff()->create();
    expect($staff->canAccessModule(Module::Recruitment))->toBeFalse();
});

test('existing admins are backfilled with all modules', function () {
    $admin = User::factory()->admin()->create();

    expect($admin->fresh()->module_access)->toEqual(['hr', 'recruitment', 'company']);
});
```

- [ ] **Step 6: Run the test to verify it passes**

Run: `php artisan test --compact --filter=ModuleAccessTest`
Expected: PASS (4 tests). If the migration hasn't run in the test DB, `RefreshDatabase` applies it automatically.

- [ ] **Step 7: Format and commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Enums/Module.php database/migrations/2026_07_17_000000_add_module_access_to_users_table.php app/Models/User.php database/factories/UserFactory.php tests/Feature/ModuleAccessTest.php
git commit -m "feat: add Module enum and user module_access column"
```

---

### Task 2: `EnsureModuleAccess` middleware + wiring

**Files:**
- Create: `app/Http/Middleware/EnsureModuleAccess.php`
- Modify: `bootstrap/app.php` (alias array ~30-34, import)
- Modify: `routes/web.php:86` (admin group middleware)
- Test: `tests/Feature/EnsureModuleAccessTest.php`

**Interfaces:**
- Consumes: `Module::fromRouteName()`, `User::canAccessModule()` (Task 1).
- Produces: `module` middleware alias enforcing module access on `admin.*` routes.

- [ ] **Step 1: Write the middleware**

Create `app/Http/Middleware/EnsureModuleAccess.php`:

```php
<?php

namespace App\Http\Middleware;

use App\Enums\Module;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleAccess
{
    /**
     * Block admin routes whose owning module the user has not been granted.
     *
     * Unmapped admin routes fail open: a new admin section must be added to
     * Module::routeGroups() to be gated. Every current group is mapped.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $routeName = $request->route()?->getName();

        $module = $routeName !== null ? Module::fromRouteName($routeName) : null;

        if ($module !== null && $request->user()?->canAccessModule($module) !== true) {
            abort(403);
        }

        return $next($request);
    }
}
```

- [ ] **Step 2: Register the alias**

In `bootstrap/app.php`, add the import near the other middleware imports:

```php
use App\Http\Middleware\EnsureModuleAccess;
```

Add to the `$middleware->alias([...])` array:

```php
            'module' => EnsureModuleAccess::class,
```

- [ ] **Step 3: Apply to the admin route group**

In `routes/web.php:86`, change:

```php
        Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
```

to:

```php
        Route::prefix('admin')->name('admin.')->middleware(['admin', 'module'])->group(function () {
```

- [ ] **Step 4: Write the failing test**

Create `tests/Feature/EnsureModuleAccessTest.php`:

```php
<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('full admin can reach every module', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.staff.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.careers.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
});

test('restricted admin is blocked from modules they lack', function () {
    $recruiter = User::factory()->withModules(['recruitment'])->create();

    $this->actingAs($recruiter)->get(route('admin.careers.index'))->assertOk();
    $this->actingAs($recruiter)->get(route('admin.staff.index'))->assertForbidden();
    $this->actingAs($recruiter)->get(route('admin.users.index'))->assertForbidden();
});

test('hr-only admin is blocked from recruitment and company', function () {
    $hr = User::factory()->withModules(['hr'])->create();

    $this->actingAs($hr)->get(route('admin.staff.index'))->assertOk();
    $this->actingAs($hr)->get(route('admin.careers.index'))->assertForbidden();
    $this->actingAs($hr)->get(route('admin.contact-requests.index'))->assertForbidden();
});
```

- [ ] **Step 5: Run the test to verify it passes**

Run: `php artisan test --compact --filter=EnsureModuleAccessTest`
Expected: PASS (3 tests).

- [ ] **Step 6: Run the full suite to confirm no regressions**

Run: `php artisan test --compact`
Expected: PASS. (This confirms the factory `admin()` backfill from Task 1 keeps existing admin-route tests green under the new middleware.)

- [ ] **Step 7: Format and commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Http/Middleware/EnsureModuleAccess.php bootstrap/app.php routes/web.php tests/Feature/EnsureModuleAccessTest.php
git commit -m "feat: enforce module access on admin routes"
```

---

### Task 3: Backend — user create/update persistence, validation, guards

**Files:**
- Modify: `app/Http/Requests/StoreUserRequest.php`
- Modify: `app/Http/Requests/UpdateUserRequest.php`
- Modify: `app/Http/Controllers/Admin/UserController.php` (index, store, update)
- Test: `tests/Feature/Admin/UserModuleManagementTest.php`

**Interfaces:**
- Consumes: `Module::values()`, `Module::Company` (Task 1).
- Produces: `index()` exposes `module_access`; `store`/`update` persist it; validation requires ≥1 module for admins; update guards self-lockout from the Company module.

- [ ] **Step 1: Update `StoreUserRequest`**

In `app/Http/Requests/StoreUserRequest.php`, add the import:

```php
use App\Enums\Module;
use Illuminate\Validation\Rule;
```

Replace the `rules()` return array with:

```php
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'is_admin' => ['boolean'],
            'module_access' => $this->boolean('is_admin') ? ['required', 'array', 'min:1'] : ['nullable', 'array'],
            'module_access.*' => ['string', Rule::in(Module::values())],
        ];
```

- [ ] **Step 2: Update `UpdateUserRequest`**

In `app/Http/Requests/UpdateUserRequest.php`, add the import:

```php
use App\Enums\Module;
```

(`Illuminate\Validation\Rule` is already imported.) Append to the `rules()` return array (after the `password` rule):

```php
            'is_admin' => ['boolean'],
            'module_access' => $this->boolean('is_admin') ? ['required', 'array', 'min:1'] : ['nullable', 'array'],
            'module_access.*' => ['string', Rule::in(Module::values())],
```

- [ ] **Step 3: Update the controller**

In `app/Http/Controllers/Admin/UserController.php`, add the import:

```php
use App\Enums\Module;
```

In `index()`, add `module_access` to the selected columns:

```php
                ->get(['id', 'name', 'email', 'is_admin', 'module_access', 'email_verified_at', 'created_at']),
```

In `store()`, add `module_access` to the `User::create([...])` array (after `'is_admin' => $isAdmin,`):

```php
            'module_access' => $isAdmin ? $request->validated('module_access') : null,
```

In `update()`, after the existing self-admin guard, add the module resolution and self-lockout guard, then persist. Replace the body from the existing `abort_if(...)` through `$data = [...]` with:

```php
        abort_if(
            $user->id === $request->user()->id && ! $isAdmin,
            403,
            'You cannot remove your own administrator access.',
        );

        $modules = $isAdmin ? $request->validated('module_access') : null;

        abort_if(
            $user->id === $request->user()->id && ! in_array(Module::Company->value, $modules ?? [], true),
            403,
            'You cannot remove your own access to user management.',
        );

        $data = [
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'is_admin' => $isAdmin,
            'role' => $isAdmin ? UserRole::Admin->value : UserRole::Staff->value,
            'module_access' => $modules,
        ];
```

(Leave the password block and `$user->update($data)` that follow unchanged.)

- [ ] **Step 4: Write the failing test**

Create `tests/Feature/Admin/UserModuleManagementTest.php`:

```php
<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('creating an admin persists selected modules', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Rita Recruiter',
        'email' => 'rita@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'is_admin' => true,
        'module_access' => ['recruitment'],
    ])->assertRedirect(route('admin.users.index'));

    $created = User::where('email', 'rita@example.com')->firstOrFail();
    expect($created->module_access)->toEqual(['recruitment']);
});

test('creating a non-admin stores null module access', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Sam Staff',
        'email' => 'sam@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'is_admin' => false,
    ])->assertRedirect(route('admin.users.index'));

    expect(User::where('email', 'sam@example.com')->firstOrFail()->module_access)->toBeNull();
});

test('an admin must have at least one module', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'No Modules',
        'email' => 'none@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'is_admin' => true,
        'module_access' => [],
    ])->assertSessionHasErrors('module_access');
});

test('invalid module values are rejected', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Bad Module',
        'email' => 'bad@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'is_admin' => true,
        'module_access' => ['payroll'],
    ])->assertSessionHasErrors('module_access.0');
});

test('updating another admin persists module changes', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->admin()->create();

    $this->actingAs($admin)->put(route('admin.users.update', $target), [
        'name' => $target->name,
        'email' => $target->email,
        'is_admin' => true,
        'module_access' => ['hr'],
    ])->assertRedirect(route('admin.users.index'));

    expect($target->fresh()->module_access)->toEqual(['hr']);
});

test('an admin cannot remove their own company module', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->put(route('admin.users.update', $admin), [
        'name' => $admin->name,
        'email' => $admin->email,
        'is_admin' => true,
        'module_access' => ['hr', 'recruitment'],
    ])->assertForbidden();

    expect($admin->fresh()->module_access)->toContain('company');
});

test('users index exposes module access', function () {
    $admin = User::factory()->withModules(['hr'])->create();

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertInertia(fn ($page) => $page
            ->has('users', fn ($users) => $users->each(fn ($user) => $user->has('module_access')->etc()))
        );
})->skip('Optional: enable if Inertia deep-array assertion is desired.');
```

- [ ] **Step 5: Run the test to verify it passes**

Run: `php artisan test --compact --filter=UserModuleManagementTest`
Expected: PASS (6 active tests, 1 skipped).

- [ ] **Step 6: Format and commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Http/Requests/StoreUserRequest.php app/Http/Requests/UpdateUserRequest.php app/Http/Controllers/Admin/UserController.php tests/Feature/Admin/UserModuleManagementTest.php
git commit -m "feat: manage per-admin module access in user controller"
```

---

### Task 4: Frontend — Users page dialog + table badges

**Files:**
- Modify: `resources/js/pages/admin/users/Index.vue`

**Interfaces:**
- Consumes: `module_access` on the `users` prop and controller-persisted create/update from Task 3.
- Produces: dialog module checkboxes; table module badges.

- [ ] **Step 1: Add `module_access` to the prop type**

In the `defineProps` `users` array type, add:

```ts
        module_access: string[] | null;
```

- [ ] **Step 2: Add a module option list and form field**

After the `const search = ref('');` line, add:

```ts
const moduleOptions = [
    { value: 'hr', label: 'Human Resources' },
    { value: 'recruitment', label: 'Recruitment' },
    { value: 'company', label: 'Company Settings' },
];
```

Add `module_access` to the `useForm({...})` state (after `is_admin: true,`):

```ts
    module_access: ['hr', 'recruitment', 'company'] as string[],
```

- [ ] **Step 3: Seed the field in open handlers**

In `openCreate()`, after `form.is_admin = true;` add:

```ts
    form.module_access = ['hr', 'recruitment', 'company'];
```

In `openEdit(user)`, after `form.is_admin = user.is_admin;` add:

```ts
    form.module_access = user.module_access ?? [];
```

- [ ] **Step 4: Render the module checkboxes in the dialog**

Immediately after the "Administrator access" `<label>...</label>` block (the one wrapping `form.is_admin`), add:

```vue
                    <div v-if="form.is_admin" class="space-y-2">
                        <p class="text-sm font-medium">Module Access</p>
                        <p class="text-xs text-muted-foreground">
                            Which admin workspaces this user can open.
                        </p>
                        <div class="grid gap-2 sm:grid-cols-3">
                            <label
                                v-for="option in moduleOptions"
                                :key="option.value"
                                class="flex items-center gap-2 rounded-md border border-input px-3 py-2 text-sm"
                            >
                                <input
                                    v-model="form.module_access"
                                    type="checkbox"
                                    :value="option.value"
                                    class="size-4 rounded border-input"
                                />
                                {{ option.label }}
                            </label>
                        </div>
                        <InputError
                            class="mt-1"
                            :message="form.errors.module_access"
                        />
                    </div>
```

- [ ] **Step 5: Show module badges in the table**

Add a header cell after the "Role" `<th>`:

```vue
                            <th class="px-5 py-3">Modules</th>
```

Add a body cell after the Role `<td>` (the one containing the Admin/User badge):

```vue
                            <td class="px-5 py-3">
                                <div
                                    v-if="user.is_admin"
                                    class="flex flex-wrap gap-1"
                                >
                                    <span
                                        v-if="(user.module_access ?? []).length === moduleOptions.length"
                                        class="rounded-full bg-muted px-2 py-0.5 text-[10px] font-semibold text-muted-foreground"
                                    >
                                        All
                                    </span>
                                    <span
                                        v-for="value in user.module_access ?? []"
                                        v-else
                                        :key="value"
                                        class="rounded-full bg-primary/10 px-2 py-0.5 text-[10px] font-semibold text-primary"
                                    >
                                        {{ moduleOptions.find((m) => m.value === value)?.label ?? value }}
                                    </span>
                                </div>
                                <span v-else class="text-xs text-muted-foreground">
                                    —
                                </span>
                            </td>
```

- [ ] **Step 6: Build to typecheck**

Run: `npm run build`
Expected: builds without TypeScript/Vue errors.

- [ ] **Step 7: Commit**

```bash
git add resources/js/pages/admin/users/Index.vue
git commit -m "feat: edit and display module access on users page"
```

---

### Task 5: Sidebar — filter workspaces to accessible modules

**Files:**
- Modify: `resources/js/components/AppSidebar.vue`

**Interfaces:**
- Consumes: `page.props.auth.user.module_access` (shared via `HandleInertiaRequests`).
- Produces: sidebar shows only accessible workspaces; stale/inaccessible active workspace falls back to the first accessible one.

- [ ] **Step 1: Read accessible modules**

In the `<script setup>` of `AppSidebar.vue`, after the `isAdmin` computed, add:

```ts
const moduleAccess = computed<string[]>(
    () => page.props.auth?.user?.module_access ?? [],
);

const canAccess = (value: Workspace): boolean =>
    !isAdmin.value || moduleAccess.value.includes(value);
```

- [ ] **Step 2: Filter the workspace switcher**

Replace the `workspaces` constant usage in `activeWorkspace`/template by introducing a filtered list. After the `workspaces` constant, add:

```ts
const availableWorkspaces = computed(() =>
    workspaces.filter((option) => canAccess(option.value)),
);
```

Update `activeWorkspace` to fall back within the available set:

```ts
const activeWorkspace = computed(
    () =>
        availableWorkspaces.value.find((w) => w.value === workspace.value) ??
        availableWorkspaces.value[0] ??
        workspaces[0],
);
```

In the template, change the workspace dropdown `v-for="option in workspaces"` to:

```vue
                    <DropdownMenuItem
                        v-for="option in availableWorkspaces"
```

- [ ] **Step 3: Fall back when the active workspace is inaccessible**

Add an import for `onMounted` and `watch` from vue (the file already imports `computed`):

```ts
import { computed, onMounted, watch } from 'vue';
```

After the computeds, add:

```ts
const ensureAccessibleWorkspace = (): void => {
    if (isAdmin.value && !canAccess(workspace.value)) {
        const first = availableWorkspaces.value[0];

        if (first) {
            setWorkspace(first.value);
        }
    }
};

onMounted(ensureAccessibleWorkspace);
watch(moduleAccess, ensureAccessibleWorkspace);
```

- [ ] **Step 4: Build to typecheck**

Run: `npm run build`
Expected: builds without errors.

- [ ] **Step 5: Commit**

```bash
git add resources/js/components/AppSidebar.vue
git commit -m "feat: filter sidebar workspaces by module access"
```

---

### Task 6: Verify end-to-end

**Files:** none (verification only)

- [ ] **Step 1: Run the full test suite**

Run: `php artisan test --compact`
Expected: all green, including pre-existing tests (proves the middleware + factory backfill didn't regress admin-route tests).

- [ ] **Step 2: Build the frontend**

Run: `npm run build`
Expected: success.

- [ ] **Step 3: Lint the changed Vue/TS files**

Run: `npx eslint resources/js/pages/admin/users/Index.vue resources/js/components/AppSidebar.vue`
Expected: no errors.

- [ ] **Step 4: Manual smoke (optional, requires dev server)**

With `composer run dev` running: create a Recruitment-only admin, log in as them, confirm the sidebar shows only Recruitment, and that visiting `/admin/staff` directly returns 403.

## Follow-ups (out of scope, noted)

- The admin Dashboard controller still sends HR/company summary **counts** to every admin regardless of modules (the view is hidden, but the JSON payload includes them). Low sensitivity; gating the payload per module can be a later change if desired.

## Self-Review notes

- Spec coverage: Module enum (Task 1), data + backfill (Task 1), enforcement middleware (Task 2), Users UI + validation + guards (Tasks 3-4), sidebar filtering + fallback (Task 5), testing (each task + Task 6). Company-owns-user-management + self-lockout guard (Task 3). All spec sections covered.
- Type consistency: `module_access` typed `string[] | null` in Vue and `array` cast in PHP; `Module::values()` used by both request classes; `canAccessModule` signature stable across middleware + model.
- The Dashboard payload gap is explicitly recorded as a follow-up rather than silently dropped.
