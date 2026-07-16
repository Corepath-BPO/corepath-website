<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Module;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/users/Index', [
            'users' => User::orderBy('name')
                ->get(['id', 'name', 'email', 'is_admin', 'module_access', 'email_verified_at', 'created_at']),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $isAdmin = $request->boolean('is_admin');

        User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => Hash::make($request->validated('password')),
            'is_admin' => $isAdmin,
            'module_access' => $isAdmin ? $request->validated('module_access') : null,
            'role' => $isAdmin ? UserRole::Admin->value : UserRole::Staff->value,
            'must_change_password' => false,
            'onboarded_at' => now(),
            'email_verified_at' => now(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User created.')]);

        return to_route('admin.users.index');
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $isAdmin = $request->boolean('is_admin');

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

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->validated('password'));
        }

        $user->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User updated.')]);

        return to_route('admin.users.index');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($user->id === $request->user()->id, 403, 'You cannot delete your own account.');

        $user->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User deleted.')]);

        return to_route('admin.users.index');
    }
}
