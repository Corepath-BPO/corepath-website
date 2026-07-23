# Asset & Account Request Workflow Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Let staff request equipment/account access from their portal; an Inventory admin approves (flowing into a prefilled issuance) or rejects with a reason.

**Architecture:** Two new tables (`asset_requests`, `asset_request_items`) mirroring the existing `issuances`/`issuance_items` pattern. Staff submit/cancel from the My Assets portal; admins triage from a new Requests page in the Inventory workspace. Approval redirects into the existing New Issuance form (prefilled via `?request={id}`), and creating that issuance links back and marks the request Fulfilled. A shared Inertia prop drives a pending-request badge.

**Tech Stack:** Laravel 13, PHP 8.5, Inertia v3 + Vue 3, Pest 4, Tailwind v4, Wayfinder, Pint, ESLint/Prettier.

## Global Constraints

- PHP models use the `#[Fillable([...])]` attribute and a `casts()` method (see `app/Models/Asset.php`).
- Enums are string-backed with TitleCase cases and a `label()` method (see `app/Enums/AssetStatus.php`).
- Controllers flash toasts via `Inertia::flash('toast', ['type' => ..., 'message' => __(...)])` and redirect with `to_route(...)`.
- Form Requests authorize with `$this->user()?->is_admin === true` for admin actions; portal actions authorize `$this->user() !== null` and check ownership in the controller.
- Admin routes live in the `admin` prefix/name group with `['admin', 'module']` middleware in `routes/web.php`; portal routes live in the `onboarded` group.
- After PHP changes run `vendor/bin/pint --dirty --format agent`. After route changes run `php artisan wayfinder:generate`. After Vue changes run `npx prettier --write <files>` and `npx eslint <files>`, then `npm run build`.
- Run tests with `php artisan test --compact --filter=<name>` or a path.
- Current employee = `$request->user()->employee` (User hasOne Employee). Employee display name = `$employee->user->name`.
- Commit messages end with: `Co-Authored-By: Claude Opus 4.8 (1M context) <noreply@anthropic.com>`

---

### Task 1: Data layer — enums, migrations, models, factories

**Files:**
- Create: `app/Enums/RequestStatus.php`, `app/Enums/RequestItemKind.php`
- Create: `database/migrations/2026_07_18_000001_create_asset_requests_table.php`, `database/migrations/2026_07_18_000002_create_asset_request_items_table.php`
- Create: `app/Models/AssetRequest.php`, `app/Models/AssetRequestItem.php`
- Create: `database/factories/AssetRequestFactory.php`, `database/factories/AssetRequestItemFactory.php`
- Test: `tests/Feature/Inventory/AssetRequestModelTest.php`

**Interfaces:**
- Produces: `RequestStatus` (cases `Pending`, `Approved`, `Rejected`, `Cancelled`, `Fulfilled`; `label(): string`). `RequestItemKind` (cases `Asset`, `Account`; `label(): string`).
- Produces: `AssetRequest` model — fillable `employee_id, status, note, reviewed_by_user_id, reviewed_at, decision_reason, issuance_id`; casts `status => RequestStatus, reviewed_at => datetime`; relations `employee()`, `reviewedBy()`, `issuance()`, `items()`; scope `pending()`.
- Produces: `AssetRequestItem` model — fillable `asset_request_id, kind, asset_type, account_system, note`; casts `kind => RequestItemKind, asset_type => AssetType, account_system => AccountSystem`; relation `assetRequest()`.
- Produces: factories `AssetRequestFactory` (default status Pending; states `approved()`, `rejected()`, `cancelled()`, `fulfilled()`) and `AssetRequestItemFactory` (default `kind = Asset`, `asset_type` random; state `account()`).

- [ ] **Step 1: Create the `RequestStatus` enum**

```php
<?php

namespace App\Enums;

enum RequestStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Fulfilled = 'fulfilled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Cancelled => 'Cancelled',
            self::Fulfilled => 'Fulfilled',
        };
    }
}
```

- [ ] **Step 2: Create the `RequestItemKind` enum**

```php
<?php

namespace App\Enums;

enum RequestItemKind: string
{
    case Asset = 'asset';
    case Account = 'account';

    public function label(): string
    {
        return match ($this) {
            self::Asset => 'Equipment',
            self::Account => 'Account',
        };
    }
}
```

- [ ] **Step 3: Create the `asset_requests` migration**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('pending');
            $table->text('note')->nullable();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('decision_reason')->nullable();
            $table->foreignId('issuance_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_requests');
    }
};
```

- [ ] **Step 4: Create the `asset_request_items` migration**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_request_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('asset_request_id')->constrained()->cascadeOnDelete();
            $table->string('kind');
            $table->string('asset_type')->nullable();
            $table->string('account_system')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_request_items');
    }
};
```

- [ ] **Step 5: Create the `AssetRequest` model**

```php
<?php

namespace App\Models;

use App\Enums\RequestStatus;
use Database\Factories\AssetRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'employee_id',
    'status',
    'note',
    'reviewed_by_user_id',
    'reviewed_at',
    'decision_reason',
    'issuance_id',
])]
class AssetRequest extends Model
{
    /** @use HasFactory<AssetRequestFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RequestStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<AssetRequest>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->where('status', RequestStatus::Pending);
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    /**
     * @return BelongsTo<Issuance, $this>
     */
    public function issuance(): BelongsTo
    {
        return $this->belongsTo(Issuance::class);
    }

    /**
     * @return HasMany<AssetRequestItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(AssetRequestItem::class);
    }
}
```

- [ ] **Step 6: Create the `AssetRequestItem` model**

```php
<?php

namespace App\Models;

use App\Enums\AccountSystem;
use App\Enums\AssetType;
use App\Enums\RequestItemKind;
use Database\Factories\AssetRequestItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'asset_request_id',
    'kind',
    'asset_type',
    'account_system',
    'note',
])]
class AssetRequestItem extends Model
{
    /** @use HasFactory<AssetRequestItemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => RequestItemKind::class,
            'asset_type' => AssetType::class,
            'account_system' => AccountSystem::class,
        ];
    }

    /**
     * @return BelongsTo<AssetRequest, $this>
     */
    public function assetRequest(): BelongsTo
    {
        return $this->belongsTo(AssetRequest::class);
    }
}
```

- [ ] **Step 7: Create the `AssetRequestFactory`**

```php
<?php

namespace Database\Factories;

use App\Enums\RequestStatus;
use App\Models\AssetRequest;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetRequest>
 */
class AssetRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'status' => RequestStatus::Pending,
            'note' => fake()->optional()->sentence(),
            'reviewed_by_user_id' => null,
            'reviewed_at' => null,
            'decision_reason' => null,
            'issuance_id' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (): array => [
            'status' => RequestStatus::Approved,
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => [
            'status' => RequestStatus::Rejected,
            'reviewed_at' => now(),
            'decision_reason' => fake()->sentence(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => ['status' => RequestStatus::Cancelled]);
    }

    public function fulfilled(): static
    {
        return $this->state(fn (): array => [
            'status' => RequestStatus::Fulfilled,
            'reviewed_at' => now(),
        ]);
    }
}
```

- [ ] **Step 8: Create the `AssetRequestItemFactory`**

```php
<?php

namespace Database\Factories;

use App\Enums\AccountSystem;
use App\Enums\AssetType;
use App\Enums\RequestItemKind;
use App\Models\AssetRequest;
use App\Models\AssetRequestItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetRequestItem>
 */
class AssetRequestItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'asset_request_id' => AssetRequest::factory(),
            'kind' => RequestItemKind::Asset,
            'asset_type' => fake()->randomElement(AssetType::cases()),
            'account_system' => null,
            'note' => null,
        ];
    }

    public function account(): static
    {
        return $this->state(fn (): array => [
            'kind' => RequestItemKind::Account,
            'asset_type' => null,
            'account_system' => fake()->randomElement(AccountSystem::cases()),
        ]);
    }
}
```

- [ ] **Step 9: Write the model test**

Create `tests/Feature/Inventory/AssetRequestModelTest.php`:

```php
<?php

use App\Enums\RequestItemKind;
use App\Enums\RequestStatus;
use App\Models\AssetRequest;
use App\Models\AssetRequestItem;
use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('casts status and wires items and employee', function () {
    $employee = Employee::factory()->create();
    $request = AssetRequest::factory()->create(['employee_id' => $employee->id]);
    AssetRequestItem::factory()->create(['asset_request_id' => $request->id]);
    AssetRequestItem::factory()->account()->create(['asset_request_id' => $request->id]);

    expect($request->status)->toBe(RequestStatus::Pending)
        ->and($request->items)->toHaveCount(2)
        ->and($request->employee->is($employee))->toBeTrue()
        ->and($request->items->first()->kind)->toBe(RequestItemKind::Asset)
        ->and($request->items->last()->kind)->toBe(RequestItemKind::Account);
});

it('scopes to pending requests', function () {
    AssetRequest::factory()->count(2)->create();
    AssetRequest::factory()->approved()->create();
    AssetRequest::factory()->rejected()->create();

    expect(AssetRequest::pending()->count())->toBe(2);
});
```

- [ ] **Step 10: Run the migrations and the test**

Run: `php artisan migrate --no-interaction && php artisan test tests/Feature/Inventory/AssetRequestModelTest.php --compact`
Expected: migrations DONE; 2 tests pass.

- [ ] **Step 11: Pint and commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Enums/RequestStatus.php app/Enums/RequestItemKind.php app/Models/AssetRequest.php app/Models/AssetRequestItem.php database/migrations/2026_07_18_000001_create_asset_requests_table.php database/migrations/2026_07_18_000002_create_asset_request_items_table.php database/factories/AssetRequestFactory.php database/factories/AssetRequestItemFactory.php tests/Feature/Inventory/AssetRequestModelTest.php
git commit -m "feat: asset request data layer

Co-Authored-By: Claude Opus 4.8 (1M context) <noreply@anthropic.com>"
```

---

### Task 2: Staff request submission, cancel, and portal display

**Files:**
- Create: `app/Http/Requests/StoreAssetRequestRequest.php`
- Create: `app/Http/Controllers/AssetRequestController.php`
- Modify: `app/Http/Controllers/MyAssetsController.php` (add `requests` to the `MyAssets` render payload)
- Modify: `routes/web.php` (portal routes + import)
- Modify: `resources/js/pages/MyAssets.vue` (request button/dialog + My Requests section)
- Test: `tests/Feature/Inventory/AssetRequestPortalTest.php`

**Interfaces:**
- Consumes: `AssetRequest`, `AssetRequestItem`, `RequestStatus`, `RequestItemKind`, `AssetType`, `AccountSystem` (Task 1).
- Produces: routes `assets-requests.store` (POST `asset-requests`) and `asset-requests.cancel` (POST `asset-requests/{assetRequest}/cancel`).
- Produces: the `MyAssets` page now receives a `requests` prop: array of `{ id, status, status_label, note, decision_reason, submitted_at, can_cancel, items: [{ label }] }`, plus `assetTypes` and `accountSystems` option arrays `{ value, label }`.

- [ ] **Step 1: Write the portal test**

Create `tests/Feature/Inventory/AssetRequestPortalTest.php`:

```php
<?php

use App\Enums\AccountSystem;
use App\Enums\AssetType;
use App\Enums\RequestItemKind;
use App\Enums\RequestStatus;
use App\Models\AssetRequest;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function requesterUser(): User
{
    $user = User::factory()->create();
    Employee::factory()->create(['user_id' => $user->id]);

    return $user->fresh();
}

test('staff can submit a request with asset and account lines', function () {
    $user = requesterUser();

    $this->actingAs($user)
        ->post(route('asset-requests.store'), [
            'note' => 'Setting up my WFH desk',
            'items' => [
                ['kind' => RequestItemKind::Asset->value, 'asset_type' => AssetType::Laptop->value],
                ['kind' => RequestItemKind::Account->value, 'account_system' => AccountSystem::Vpn->value],
            ],
        ])
        ->assertRedirect(route('my-assets'));

    $request = AssetRequest::firstWhere('employee_id', $user->employee->id);
    expect($request)->not->toBeNull()
        ->and($request->status)->toBe(RequestStatus::Pending)
        ->and($request->items)->toHaveCount(2);
});

test('a request requires at least one item', function () {
    $user = requesterUser();

    $this->actingAs($user)
        ->post(route('asset-requests.store'), ['items' => []])
        ->assertSessionHasErrors('items');
});

test('an asset line requires an asset type', function () {
    $user = requesterUser();

    $this->actingAs($user)
        ->post(route('asset-requests.store'), [
            'items' => [['kind' => RequestItemKind::Asset->value]],
        ])
        ->assertSessionHasErrors('items.0.asset_type');
});

test('staff can cancel their own pending request', function () {
    $user = requesterUser();
    $request = AssetRequest::factory()->create(['employee_id' => $user->employee->id]);

    $this->actingAs($user)
        ->post(route('asset-requests.cancel', $request))
        ->assertRedirect(route('my-assets'));

    expect($request->fresh()->status)->toBe(RequestStatus::Cancelled);
});

test('staff cannot cancel someone elses request', function () {
    $user = requesterUser();
    $other = AssetRequest::factory()->create();

    $this->actingAs($user)
        ->post(route('asset-requests.cancel', $other))
        ->assertForbidden();
});

test('a non-pending request cannot be cancelled', function () {
    $user = requesterUser();
    $request = AssetRequest::factory()->approved()->create(['employee_id' => $user->employee->id]);

    $this->actingAs($user)
        ->post(route('asset-requests.cancel', $request))
        ->assertForbidden();
});

test('the my assets page lists the employee requests', function () {
    $user = requesterUser();
    AssetRequest::factory()->create(['employee_id' => $user->employee->id]);

    $this->actingAs($user)
        ->get(route('my-assets'))
        ->assertInertia(fn (Assert $page) => $page->has('requests', 1));
});
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `php artisan test tests/Feature/Inventory/AssetRequestPortalTest.php --compact`
Expected: FAIL (route `asset-requests.store` not defined).

- [ ] **Step 3: Create the `StoreAssetRequestRequest`**

```php
<?php

namespace App\Http\Requests;

use App\Enums\AccountSystem;
use App\Enums\AssetType;
use App\Enums\RequestItemKind;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreAssetRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->employee !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.kind' => ['required', new Enum(RequestItemKind::class)],
            'items.*.asset_type' => ['nullable', 'required_if:items.*.kind,asset', new Enum(AssetType::class)],
            'items.*.account_system' => ['nullable', 'required_if:items.*.kind,account', new Enum(AccountSystem::class)],
            'items.*.note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
```

- [ ] **Step 4: Create the `AssetRequestController`**

```php
<?php

namespace App\Http\Controllers;

use App\Enums\RequestStatus;
use App\Http\Requests\StoreAssetRequestRequest;
use App\Models\AssetRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class AssetRequestController extends Controller
{
    public function store(StoreAssetRequestRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $employeeId = $request->user()->employee->id;

        DB::transaction(function () use ($data, $employeeId): void {
            $assetRequest = AssetRequest::create([
                'employee_id' => $employeeId,
                'status' => RequestStatus::Pending,
                'note' => $data['note'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                $assetRequest->items()->create([
                    'kind' => $item['kind'],
                    'asset_type' => $item['asset_type'] ?? null,
                    'account_system' => $item['account_system'] ?? null,
                    'note' => $item['note'] ?? null,
                ]);
            }
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Request submitted.'),
        ]);

        return to_route('my-assets');
    }

    public function cancel(AssetRequest $assetRequest): RedirectResponse
    {
        abort_unless($assetRequest->employee_id === request()->user()->employee?->id, 403);
        abort_unless($assetRequest->status === RequestStatus::Pending, 403);

        $assetRequest->update(['status' => RequestStatus::Cancelled]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Request cancelled.'),
        ]);

        return to_route('my-assets');
    }
}
```

- [ ] **Step 5: Add the portal routes**

In `routes/web.php`, add the import near the other `App\Http\Controllers\` imports:

```php
use App\Http\Controllers\AssetRequestController;
```

Inside the `Route::middleware('onboarded')->group(...)`, directly after the existing `my-assets` routes, add:

```php
        Route::post('asset-requests', [AssetRequestController::class, 'store'])->name('asset-requests.store');
        Route::post('asset-requests/{assetRequest}/cancel', [AssetRequestController::class, 'cancel'])->name('asset-requests.cancel');
```

- [ ] **Step 6: Add the `requests` payload to `MyAssetsController::index`**

In `app/Http/Controllers/MyAssetsController.php`, add these imports:

```php
use App\Enums\AccountSystem;
use App\Enums\AssetType;
use App\Enums\RequestStatus;
use App\Models\AssetRequest;
use App\Models\AssetRequestItem;
```

In `index()`, build the requests collection after `$issuances` is resolved, and add three keys to the `Inertia::render('MyAssets', [...])` array:

```php
        $requests = $employee === null
            ? collect()
            : $employee->assetRequests()
                ->with('items')
                ->latest('id')
                ->get();
```

Add to the render array:

```php
            'requests' => $requests->map(fn (AssetRequest $req): array => [
                'id' => $req->id,
                'status' => $req->status->value,
                'status_label' => $req->status->label(),
                'note' => $req->note,
                'decision_reason' => $req->decision_reason,
                'submitted_at' => $req->created_at->toDateString(),
                'can_cancel' => $req->status === RequestStatus::Pending,
                'items' => $req->items->map(fn (AssetRequestItem $item): array => [
                    'label' => $item->kind === \App\Enums\RequestItemKind::Asset
                        ? $item->asset_type?->label()
                        : $item->account_system?->label(),
                ])->values(),
            ])->values(),
            'assetTypes' => array_map(
                fn (AssetType $t): array => ['value' => $t->value, 'label' => $t->label()],
                AssetType::cases(),
            ),
            'accountSystems' => array_map(
                fn (AccountSystem $s): array => ['value' => $s->value, 'label' => $s->label()],
                AccountSystem::cases(),
            ),
```

- [ ] **Step 7: Add the `assetRequests` relation to `Employee`**

In `app/Models/Employee.php`, add (mirroring the existing `issuances()` relation):

```php
    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\App\Models\AssetRequest, $this>
     */
    public function assetRequests(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AssetRequest::class);
    }
```

- [ ] **Step 8: Regenerate Wayfinder and run the backend test**

Run: `php artisan wayfinder:generate && php artisan test tests/Feature/Inventory/AssetRequestPortalTest.php --compact`
Expected: PASS (7 tests). The "my assets page lists" test passes because the controller returns the prop even though the Vue is not updated yet.

- [ ] **Step 9: Add the request UI to `MyAssets.vue`**

In `resources/js/pages/MyAssets.vue`, extend the props and add a request dialog plus a "My Requests" section. Add to the `<script setup>`:

```ts
import { store as storeRequest, cancel as cancelRequest } from '@/actions/App/Http/Controllers/AssetRequestController';
```

Add prop types and the dialog form (place alongside the existing `defineProps`):

```ts
type Option = { value: string; label: string };
type RequestLine = { kind: 'asset' | 'account'; asset_type: string; account_system: string };
type AssetRequestRow = {
    id: number;
    status: string;
    status_label: string;
    note: string | null;
    decision_reason: string | null;
    submitted_at: string;
    can_cancel: boolean;
    items: { label: string | null }[];
};
```

Extend `defineProps` to also declare:

```ts
    requests: AssetRequestRow[];
    assetTypes: Option[];
    accountSystems: Option[];
```

Add the request form state and handlers:

```ts
const requestDialogOpen = ref(false);
const requestForm = useForm<{ note: string; items: RequestLine[] }>({
    note: '',
    items: [{ kind: 'asset', asset_type: '', account_system: '' }],
});

const addLine = () =>
    requestForm.items.push({ kind: 'asset', asset_type: '', account_system: '' });
const removeLine = (i: number) => requestForm.items.splice(i, 1);

const submitRequest = () => {
    requestForm
        .transform((data) => ({
            note: data.note,
            items: data.items.map((line) => ({
                kind: line.kind,
                asset_type: line.kind === 'asset' ? line.asset_type : null,
                account_system: line.kind === 'account' ? line.account_system : null,
            })),
        }))
        .post(storeRequest.url(), {
            preserveScroll: true,
            onSuccess: () => {
                requestDialogOpen.value = false;
                requestForm.reset();
            },
        });
};

const cancelRow = (row: AssetRequestRow) => {
    router.post(cancelRequest.url(row.id), {}, { preserveScroll: true });
};

const requestStatusClasses: Record<string, string> = {
    pending: 'bg-amber-500/10 text-amber-600',
    approved: 'bg-sky-500/10 text-sky-600',
    rejected: 'bg-rose-500/10 text-rose-600',
    cancelled: 'bg-muted text-muted-foreground',
    fulfilled: 'bg-emerald-500/10 text-emerald-600',
};
```

Ensure `router` and `useForm` are imported from `@inertiajs/vue3` and `Dialog*`, `Button`, `Input`, `Select*`, `InputError` are imported (mirror `resources/js/pages/admin/issuances/Create.vue` for the Select and Dialog imports).

In the `<template>`, add a "Request equipment or access" button in the `PageHeader` actions slot, a **My Requests** card listing `requests` (status badge via `requestStatusClasses`, item labels, `decision_reason` for rejected rows, and a Cancel button when `row.can_cancel`), and a `Dialog` bound to `requestDialogOpen` containing the line editor (per line: a Select for `kind` [Equipment/Account], then a Select of `assetTypes` when `kind==='asset'` or `accountSystems` when `kind==='account'`, plus add/remove line buttons), an overall note textarea, and a submit button calling `submitRequest`. Use the same markup idioms as `admin/issuances/Create.vue` (accounts line editor) and `admin/assets/Index.vue` (dialog).

- [ ] **Step 10: Format, lint, typecheck, build**

Run:
```bash
npx prettier --write resources/js/pages/MyAssets.vue
npx eslint resources/js/pages/MyAssets.vue
npx vue-tsc --noEmit -p tsconfig.json 2>&1 | grep -i "MyAssets"
npm run build
```
Expected: eslint clean, no `MyAssets` type errors, build succeeds.

- [ ] **Step 11: Pint and commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Http/Requests/StoreAssetRequestRequest.php app/Http/Controllers/AssetRequestController.php app/Http/Controllers/MyAssetsController.php app/Models/Employee.php routes/web.php resources/js/pages/MyAssets.vue tests/Feature/Inventory/AssetRequestPortalTest.php
git commit -m "feat: staff can request and cancel asset/account requests

Co-Authored-By: Claude Opus 4.8 (1M context) <noreply@anthropic.com>"
```

---

### Task 3: Admin request queue — index, reject, approve

**Files:**
- Create: `app/Http/Requests/RejectAssetRequestRequest.php`
- Create: `app/Http/Controllers/Admin/AssetRequestController.php`
- Modify: `routes/web.php` (admin routes + import)
- Create: `resources/js/pages/admin/requests/Index.vue`
- Test: `tests/Feature/Inventory/AdminAssetRequestTest.php`

**Interfaces:**
- Consumes: `AssetRequest`, `RequestStatus` (Task 1).
- Produces: routes `admin.requests.index` (GET), `admin.requests.reject` (POST `admin/requests/{assetRequest}/reject`), `admin.requests.approve` (POST `admin/requests/{assetRequest}/approve`).
- Produces: approve redirects to `route('admin.issuances.create', ['request' => $assetRequest->id])` and sets status `Approved`. Reject sets status `Rejected` with `decision_reason`.
- Produces: `admin/requests/Index` page receives `requests`: array of `{ id, employee_name, summary, submitted_at, status, status_label, note }`.

- [ ] **Step 1: Write the admin test**

Create `tests/Feature/Inventory/AdminAssetRequestTest.php`:

```php
<?php

use App\Enums\RequestStatus;
use App\Models\AssetRequest;
use App\Models\AssetRequestItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('admin can view the requests queue', function () {
    $admin = User::factory()->admin()->create();
    $request = AssetRequest::factory()->create();
    AssetRequestItem::factory()->create(['asset_request_id' => $request->id]);

    $this->actingAs($admin)
        ->get(route('admin.requests.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/requests/Index')
            ->has('requests', 1),
        );
});

test('admin can reject a request with a reason', function () {
    $admin = User::factory()->admin()->create();
    $request = AssetRequest::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.requests.reject', $request), ['decision_reason' => 'Use the shared unit'])
        ->assertRedirect(route('admin.requests.index'));

    $request->refresh();
    expect($request->status)->toBe(RequestStatus::Rejected)
        ->and($request->decision_reason)->toBe('Use the shared unit')
        ->and($request->reviewed_by_user_id)->toBe($admin->id);
});

test('rejection requires a reason', function () {
    $admin = User::factory()->admin()->create();
    $request = AssetRequest::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.requests.reject', $request), [])
        ->assertSessionHasErrors('decision_reason');
});

test('admin can approve a request and is redirected to the prefilled issuance form', function () {
    $admin = User::factory()->admin()->create();
    $request = AssetRequest::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.requests.approve', $request))
        ->assertRedirect(route('admin.issuances.create', ['request' => $request->id]));

    expect($request->fresh()->status)->toBe(RequestStatus::Approved);
});

test('only pending requests can be acted on', function () {
    $admin = User::factory()->admin()->create();
    $request = AssetRequest::factory()->fulfilled()->create();

    $this->actingAs($admin)
        ->post(route('admin.requests.approve', $request))
        ->assertForbidden();
});

test('staff cannot access the requests queue', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->get(route('admin.requests.index'))
        ->assertForbidden();
});
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `php artisan test tests/Feature/Inventory/AdminAssetRequestTest.php --compact`
Expected: FAIL (route `admin.requests.index` not defined).

- [ ] **Step 3: Create the `RejectAssetRequestRequest`**

```php
<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RejectAssetRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'decision_reason' => ['required', 'string', 'max:2000'],
        ];
    }
}
```

- [ ] **Step 4: Create the admin `AssetRequestController`**

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RejectAssetRequestRequest;
use App\Models\AssetRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AssetRequestController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/requests/Index', [
            'requests' => AssetRequest::query()
                ->with(['employee.user:id,name', 'items'])
                ->latest('id')
                ->get()
                ->map(fn (AssetRequest $request): array => [
                    'id' => $request->id,
                    'employee_name' => $request->employee?->user?->name,
                    'summary' => $request->items
                        ->map(fn ($item): string => $item->kind === \App\Enums\RequestItemKind::Asset
                            ? ($item->asset_type?->label() ?? '')
                            : ($item->account_system?->label() ?? ''))
                        ->filter()
                        ->implode(', '),
                    'note' => $request->note,
                    'submitted_at' => $request->created_at->toDateString(),
                    'status' => $request->status->value,
                    'status_label' => $request->status->label(),
                ]),
        ]);
    }

    public function approve(AssetRequest $assetRequest): RedirectResponse
    {
        abort_unless($assetRequest->status === RequestStatus::Pending, 403);

        $assetRequest->update([
            'status' => RequestStatus::Approved,
            'reviewed_by_user_id' => request()->user()->id,
            'reviewed_at' => now(),
        ]);

        return to_route('admin.issuances.create', ['request' => $assetRequest->id]);
    }

    public function reject(RejectAssetRequestRequest $request, AssetRequest $assetRequest): RedirectResponse
    {
        abort_unless($assetRequest->status === RequestStatus::Pending, 403);

        $assetRequest->update([
            'status' => RequestStatus::Rejected,
            'reviewed_by_user_id' => $request->user()->id,
            'reviewed_at' => now(),
            'decision_reason' => $request->validated()['decision_reason'],
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Request rejected.'),
        ]);

        return to_route('admin.requests.index');
    }
}
```

- [ ] **Step 5: Add the admin routes**

In `routes/web.php`, add the import (alias to avoid clashing with the portal `AssetRequestController`):

```php
use App\Http\Controllers\Admin\AssetRequestController as AdminAssetRequestController;
```

Inside the `admin` group, in the Inventory section (after the `issuances` routes), add:

```php
            Route::get('requests', [AdminAssetRequestController::class, 'index'])->name('requests.index');
            Route::post('requests/{assetRequest}/approve', [AdminAssetRequestController::class, 'approve'])->name('requests.approve');
            Route::post('requests/{assetRequest}/reject', [AdminAssetRequestController::class, 'reject'])->name('requests.reject');
```

- [ ] **Step 6: Regenerate Wayfinder and run the backend test (Vue page still missing)**

Run: `php artisan wayfinder:generate && php artisan test tests/Feature/Inventory/AdminAssetRequestTest.php --compact`
Expected: the reject/approve/validation/authorization tests PASS; the `view the requests queue` test FAILS with "component file [admin/requests/Index] does not exist".

- [ ] **Step 7: Create `admin/requests/Index.vue`**

Create `resources/js/pages/admin/requests/Index.vue` mirroring `resources/js/pages/admin/issuances/Index.vue` (table + status filter). Props:

```ts
type AssetRequestRow = {
    id: number;
    employee_name: string | null;
    summary: string;
    note: string | null;
    submitted_at: string;
    status: string;
    status_label: string;
};
defineProps<{ requests: AssetRequestRow[] }>();
```

Table columns: Employee, Requested (`summary`), Submitted, Status badge, Actions. For `status === 'pending'` rows show an **Approve** button (`router.post(approve.url(row.id))`) and a **Reject** button that opens a dialog with a required reason textarea (`useForm({ decision_reason: '' }).post(reject.url(row.id), ...)`). Import the actions:

```ts
import { approve, reject } from '@/actions/App/Http/Controllers/Admin/AssetRequestController';
```

Breadcrumbs: Dashboard → Requests (`import * as adminRequests from '@/routes/admin/requests'`). Use the same status badge palette as `MyAssets.vue` (`requestStatusClasses`).

- [ ] **Step 8: Format, lint, typecheck, build**

Run:
```bash
npx prettier --write resources/js/pages/admin/requests/Index.vue
npx eslint resources/js/pages/admin/requests/Index.vue
npx vue-tsc --noEmit -p tsconfig.json 2>&1 | grep -i "requests/Index"
npm run build
```
Expected: eslint clean, no type errors, build succeeds.

- [ ] **Step 9: Run the full admin test and Pint**

Run: `php artisan test tests/Feature/Inventory/AdminAssetRequestTest.php --compact && vendor/bin/pint --dirty --format agent`
Expected: 6 tests pass; Pint clean.

- [ ] **Step 10: Commit**

```bash
git add app/Http/Requests/RejectAssetRequestRequest.php app/Http/Controllers/Admin/AssetRequestController.php routes/web.php resources/js/pages/admin/requests/Index.vue tests/Feature/Inventory/AdminAssetRequestTest.php
git commit -m "feat: admin asset request queue with approve and reject

Co-Authored-By: Claude Opus 4.8 (1M context) <noreply@anthropic.com>"
```

---

### Task 4: Issuance-create integration — prefill from request, link on store, fulfill

**Files:**
- Modify: `app/Http/Controllers/Admin/IssuanceController.php` (`create()` accepts `?request`, `store()` links + fulfills)
- Modify: `app/Http/Requests/StoreIssuanceRequest.php` (allow optional `request_id`)
- Modify: `resources/js/pages/admin/issuances/Create.vue` (consume `fromRequest` prop: prefill employee, show hints, carry `request_id`)
- Test: `tests/Feature/Inventory/IssuanceFromRequestTest.php`

**Interfaces:**
- Consumes: `AssetRequest`, `RequestStatus` (Task 1); `admin.requests.approve` redirect target (Task 3).
- Produces: `create()` passes a `fromRequest` prop (`null` or `{ id, employee_id, hints: string[] }`). `store()` accepts optional `request_id`; when present and the request is `Approved`, links `asset_requests.issuance_id` and sets status `Fulfilled` inside the existing transaction.

- [ ] **Step 1: Write the integration test**

Create `tests/Feature/Inventory/IssuanceFromRequestTest.php`:

```php
<?php

use App\Enums\AssetStatus;
use App\Enums\RequestStatus;
use App\Models\Asset;
use App\Models\AssetRequest;
use App\Models\Employee;
use App\Models\Issuance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('the create form prefills from an approved request', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();
    $request = AssetRequest::factory()->approved()->create(['employee_id' => $employee->id]);
    $request->items()->create(['kind' => 'asset', 'asset_type' => 'laptop']);

    $this->actingAs($admin)
        ->get(route('admin.issuances.create', ['request' => $request->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('fromRequest.id', $request->id)
            ->where('fromRequest.employee_id', $employee->id)
            ->has('fromRequest.hints', 1),
        );
});

test('creating an issuance from a request links it and marks it fulfilled', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();
    $asset = Asset::factory()->create();
    $request = AssetRequest::factory()->approved()->create(['employee_id' => $employee->id]);

    $this->actingAs($admin)
        ->post(route('admin.issuances.store'), [
            'employee_id' => $employee->id,
            'issued_date' => '2026-07-18',
            'asset_ids' => [$asset->id],
            'request_id' => $request->id,
            'finalize' => true,
        ])
        ->assertRedirect();

    $request->refresh();
    expect($request->status)->toBe(RequestStatus::Fulfilled)
        ->and($request->issuance_id)->not->toBeNull()
        ->and($asset->fresh()->status)->toBe(AssetStatus::Assigned)
        ->and(Issuance::find($request->issuance_id))->not->toBeNull();
});

test('creating a normal issuance without a request still works', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.issuances.store'), [
            'employee_id' => $employee->id,
            'issued_date' => '2026-07-18',
            'finalize' => true,
        ])
        ->assertRedirect();

    expect(Issuance::firstWhere('employee_id', $employee->id))->not->toBeNull();
});
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `php artisan test tests/Feature/Inventory/IssuanceFromRequestTest.php --compact`
Expected: FAIL (`fromRequest` prop missing).

- [ ] **Step 3: Allow `request_id` in `StoreIssuanceRequest`**

In `app/Http/Requests/StoreIssuanceRequest.php`, add to the `rules()` array:

```php
            'request_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('asset_requests', 'id')],
```

- [ ] **Step 4: Prefill in `IssuanceController::create`**

In `app/Http/Controllers/Admin/IssuanceController.php`, change the `create()` signature to accept the request and add a `fromRequest` prop. Add `use App\Models\AssetRequest;` and `use App\Enums\RequestStatus;` and `use Illuminate\Http\Request;` imports if missing. Replace the `create()` method signature and add the prop:

```php
    public function create(Request $request): Response
    {
        $fromRequest = null;
        $requestId = $request->integer('request');

        if ($requestId > 0) {
            $assetRequest = AssetRequest::with('items')->find($requestId);

            if ($assetRequest !== null) {
                $fromRequest = [
                    'id' => $assetRequest->id,
                    'employee_id' => $assetRequest->employee_id,
                    'hints' => $assetRequest->items
                        ->map(fn ($item): string => $item->kind === \App\Enums\RequestItemKind::Asset
                            ? ($item->asset_type?->label() ?? '')
                            : ($item->account_system?->label() ?? ''))
                        ->filter()
                        ->values()
                        ->all(),
                ];
            }
        }

        return Inertia::render('admin/issuances/Create', [
            'employees' => $this->employeeOptions(),
            'availableAssets' => Asset::available()
                // ... existing mapping unchanged ...
                ->get()
                ->map(fn (Asset $asset): array => [
                    'id' => $asset->id,
                    'name' => $asset->name,
                    'type_label' => $asset->type->label(),
                    'asset_tag' => $asset->asset_tag,
                    'serial_number' => $asset->serial_number,
                    'condition_label' => $asset->condition->label(),
                ]),
            'accountSystems' => $this->options(AccountSystem::cases()),
            'fromRequest' => $fromRequest,
        ]);
    }
```

(Keep the existing `availableAssets` query exactly as it was; only the method signature, the `$fromRequest` block, and the new `'fromRequest' => $fromRequest` key are added.)

- [ ] **Step 5: Link and fulfill in `IssuanceController::store`**

In the same file, inside `store()`, within the existing `DB::transaction(...)` closure, after the issuance and its items/accounts are created, add request linkage. First ensure the closure captures `$data` (it already does). At the end of the closure add:

```php
            $requestId = $data['request_id'] ?? null;

            if ($requestId !== null) {
                $assetRequest = \App\Models\AssetRequest::find($requestId);

                if ($assetRequest !== null && $assetRequest->status === \App\Enums\RequestStatus::Approved) {
                    $assetRequest->update([
                        'status' => \App\Enums\RequestStatus::Fulfilled,
                        'issuance_id' => $issuance->id,
                    ]);
                }
            }
```

Ensure `$issuance` is accessible at that point (it is created at the top of the closure).

- [ ] **Step 6: Run the backend test**

Run: `php artisan test tests/Feature/Inventory/IssuanceFromRequestTest.php --compact`
Expected: 3 tests pass.

- [ ] **Step 7: Consume `fromRequest` in `Create.vue`**

In `resources/js/pages/admin/issuances/Create.vue`:

Add to `defineProps`:

```ts
    fromRequest: {
        id: number;
        employee_id: number;
        hints: string[];
    } | null;
```

After the `form` is defined, prefill and carry the id:

```ts
if (props.fromRequest) {
    form.employee_id = String(props.fromRequest.employee_id);
}
```

Add `request_id` to the `useForm` initial object:

```ts
    request_id: props.fromRequest?.id ?? null,
```

(Since the form is submitted via `form.transform(...)`, add `request_id: data.request_id` to the transformed payload if the transform omits unknown keys; otherwise it is included automatically. Verify by keeping the spread `...data` in the existing transform.)

In the template, when `fromRequest` is set, render a hints banner above the Assets section:

```html
<div
    v-if="fromRequest"
    class="rounded-lg border border-sky-500/30 bg-sky-500/10 px-4 py-3 text-sm"
>
    <span class="font-medium">Requested:</span>
    {{ fromRequest.hints.join(' · ') }}
</div>
```

Note: `props` must be captured — change `defineProps<...>()` to `const props = defineProps<...>()` (it was previously destructured without capture; if ESLint flags an unused `props`, it is now used by the prefill logic).

- [ ] **Step 8: Format, lint, typecheck, build**

Run:
```bash
npx prettier --write resources/js/pages/admin/issuances/Create.vue
npx eslint resources/js/pages/admin/issuances/Create.vue
npx vue-tsc --noEmit -p tsconfig.json 2>&1 | grep -i "issuances/Create"
npm run build
```
Expected: eslint clean, no type errors, build succeeds.

- [ ] **Step 9: Pint, full inventory suite, commit**

Run: `vendor/bin/pint --dirty --format agent && php artisan test tests/Feature/Inventory/ --compact`
Expected: Pint clean; all inventory tests pass.

```bash
git add app/Http/Controllers/Admin/IssuanceController.php app/Http/Requests/StoreIssuanceRequest.php resources/js/pages/admin/issuances/Create.vue tests/Feature/Inventory/IssuanceFromRequestTest.php
git commit -m "feat: fulfill asset requests through the issuance form

Co-Authored-By: Claude Opus 4.8 (1M context) <noreply@anthropic.com>"
```

---

### Task 5: Notifications badge + module wiring

**Files:**
- Modify: `app/Http/Middleware/HandleInertiaRequests.php` (add `pendingAssetRequests` shared prop)
- Modify: `app/Enums/Module.php` (add `requests` to Inventory route group)
- Modify: `resources/js/components/AppSidebar.vue` (Requests nav item + pending badge)
- Test: `tests/Feature/Inventory/AdminAssetRequestTest.php` (append badge + module-access tests), `tests/Feature/ModuleAccessTest.php` (append route-group assertion)

**Interfaces:**
- Consumes: `AssetRequest::pending()` (Task 1); the `admin.requests.index` route (Task 3); the `Module::Inventory` case and `pendingAgreements` sharing pattern (existing).
- Produces: shared prop `pendingAssetRequests` (int, 0 for non-inventory-admins); Inventory module `routeGroups` includes `requests`; sidebar Inventory workspace gains a `Requests` item with a numeric badge.

- [ ] **Step 1: Write the badge + gating tests**

Append to `tests/Feature/Inventory/AdminAssetRequestTest.php`:

```php
test('the pending request count is shared to inventory admins', function () {
    $admin = User::factory()->withModules(['inventory'])->create();
    AssetRequest::factory()->count(2)->create();
    AssetRequest::factory()->approved()->create();

    $this->actingAs($admin)
        ->get(route('admin.requests.index'))
        ->assertInertia(fn (Assert $page) => $page->where('pendingAssetRequests', 2));
});

test('a non-inventory admin sees a zero pending request count', function () {
    $hr = User::factory()->withModules(['hr'])->create();
    AssetRequest::factory()->count(2)->create();

    $this->actingAs($hr)
        ->get(route('admin.staff.index'))
        ->assertInertia(fn (Assert $page) => $page->where('pendingAssetRequests', 0));
});

test('an hr-only admin is blocked from the requests queue', function () {
    $hr = User::factory()->withModules(['hr'])->create();

    $this->actingAs($hr)
        ->get(route('admin.requests.index'))
        ->assertForbidden();
});
```

- [ ] **Step 2: Run to verify failure**

Run: `php artisan test tests/Feature/Inventory/AdminAssetRequestTest.php --compact`
Expected: the three new tests FAIL (prop missing / route not gated).

- [ ] **Step 3: Add `requests` to the Inventory module route group**

In `app/Enums/Module.php`, change the Inventory `routeGroups` entry:

```php
            self::Inventory => ['assets', 'accounts', 'issuances', 'requests'],
```

- [ ] **Step 4: Add the `pendingAssetRequests` shared prop**

In `app/Http/Middleware/HandleInertiaRequests.php`, add the import:

```php
use App\Enums\Module;
use App\Enums\RequestStatus;
use App\Models\AssetRequest;
```

Add to the `share()` return array (next to `pendingAgreements`):

```php
            'pendingAssetRequests' => fn () => $this->pendingAssetRequests($request),
```

Add the helper method:

```php
    /**
     * Number of pending asset requests awaiting review, for admins with Inventory access.
     */
    private function pendingAssetRequests(Request $request): int
    {
        $user = $request->user();

        if ($user === null || $user->canAccessModule(Module::Inventory) !== true) {
            return 0;
        }

        return AssetRequest::pending()->count();
    }
```

Note: `canAccessModule` returns true for the module only if the user is an admin with that module granted (see `app/Models/User.php`); a staff user returns false, yielding 0.

- [ ] **Step 5: Run the backend tests**

Run: `php artisan test tests/Feature/Inventory/AdminAssetRequestTest.php --compact`
Expected: all tests pass (9 total).

- [ ] **Step 6: Append the module route-group assertion**

In `tests/Feature/ModuleAccessTest.php`, in the `module resolves owning module from route name` test, add:

```php
    expect(Module::fromRouteName('admin.requests.index'))->toBe(Module::Inventory);
```

Run: `php artisan test tests/Feature/ModuleAccessTest.php --compact`
Expected: PASS.

- [ ] **Step 7: Add the Requests nav item + badge in `AppSidebar.vue`**

In `resources/js/components/AppSidebar.vue`:

Add the route import (alphabetical among the `admin/*` imports):

```ts
import * as adminRequests from '@/routes/admin/requests';
```

Add a computed for the shared count (next to `pendingAgreements`):

```ts
const pendingAssetRequests = computed<number>(
    () => (page.props.pendingAssetRequests as number | undefined) ?? 0,
);
```

Change `inventoryNavItems` from a `const` array to a `computed` so the badge is reactive:

```ts
const inventoryNavItems = computed<NavItem[]>(() => [
    { title: 'Assets', href: adminAssets.index(), icon: Boxes },
    { title: 'Issuances', href: adminIssuances.index(), icon: ClipboardList },
    {
        title: 'Requests',
        href: adminRequests.index(),
        icon: Inbox,
        badge: pendingAssetRequests.value || undefined,
    },
    { title: 'Accounts', href: adminAccounts.index(), icon: KeyRound },
]);
```

Add `Inbox` to the `lucide-vue-next` import. In the `adminNavItems` computed, the `case 'inventory'` branch must now unwrap the computed:

```ts
        case 'inventory':
            return [dashboardItem, ...inventoryNavItems.value];
```

- [ ] **Step 8: Format, lint, typecheck, build**

Run:
```bash
php artisan wayfinder:generate
npx prettier --write resources/js/components/AppSidebar.vue
npx eslint resources/js/components/AppSidebar.vue
npx vue-tsc --noEmit -p tsconfig.json 2>&1 | grep -i "AppSidebar"
npm run build
```
Expected: eslint clean, no type errors, build succeeds.

- [ ] **Step 9: Pint, full suite, commit**

Run: `vendor/bin/pint --dirty --format agent && php artisan test --compact`
Expected: Pint clean; full suite passes.

```bash
git add app/Http/Middleware/HandleInertiaRequests.php app/Enums/Module.php resources/js/components/AppSidebar.vue tests/Feature/Inventory/AdminAssetRequestTest.php tests/Feature/ModuleAccessTest.php
git commit -m "feat: pending asset request badge and module wiring

Co-Authored-By: Claude Opus 4.8 (1M context) <noreply@anthropic.com>"
```

---

## Notes for the implementer

- The portal `AssetRequestController` (`App\Http\Controllers\AssetRequestController`) and the admin one (`App\Http\Controllers\Admin\AssetRequestController`) share a class name; always import the admin one with the `AdminAssetRequestController` alias in `routes/web.php`.
- Wayfinder generates `resources/js/actions/App/Http/Controllers/AssetRequestController.ts` and `.../Admin/AssetRequestController.ts` — import from the correct path per surface (portal vs admin).
- The `Employee` model already has an `issuances()` relation to copy the `assetRequests()` shape from.
- Vue pages should reuse existing idioms: dialogs/selects from `admin/issuances/Create.vue` and `admin/assets/Index.vue`, status badges from `MyAssets.vue`.
- Do not stage or touch the many pre-existing unrelated working-tree changes (AGENTS.md, CLAUDE.md, ProfileController, etc.); stage only the files each task lists.
