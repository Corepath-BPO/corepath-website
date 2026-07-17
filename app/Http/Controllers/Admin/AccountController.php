<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountSystem;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAccountRequest;
use App\Models\Account;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/accounts/Index', [
            'accounts' => Account::query()
                ->with(['employee.user:id,name'])
                ->latest('date_granted')
                ->latest('id')
                ->get()
                ->map(fn (Account $account): array => [
                    'id' => $account->id,
                    'employee_name' => $account->employee?->user?->name,
                    'system_label' => $account->system->label(),
                    'label' => $account->label,
                    'username_or_email' => $account->username_or_email,
                    'date_granted' => $account->date_granted->toDateString(),
                    'date_revoked' => $account->date_revoked?->toDateString(),
                ]),
            'employees' => Employee::query()
                ->with('user:id,name')
                ->get()
                ->map(fn (Employee $employee): array => [
                    'id' => $employee->id,
                    'name' => $employee->user?->name ?? 'Employee #'.$employee->id,
                ])
                ->sortBy('name')
                ->values(),
            'accountSystems' => array_map(fn (AccountSystem $system): array => [
                'value' => $system->value,
                'label' => $system->label(),
            ], AccountSystem::cases()),
        ]);
    }

    public function store(StoreAccountRequest $request): RedirectResponse
    {
        Account::create($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Account added.'),
        ]);

        return to_route('admin.accounts.index');
    }

    public function revoke(Account $account): RedirectResponse
    {
        if ($account->date_revoked === null) {
            $account->update(['date_revoked' => now()]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Account revoked.'),
        ]);

        return to_route('admin.accounts.index');
    }
}
