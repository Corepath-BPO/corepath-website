<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Backfill full module access for any admin whose modules were not set
     * explicitly, mirroring the migration's backfill of existing admins.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (User $user): void {
            if ($user->is_admin && $user->module_access === null) {
                $user->module_access = ['hr', 'recruitment', 'company', 'inventory'];
            }
        });
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => 'staff',
            'must_change_password' => false,
            'onboarded_at' => now(),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    /**
     * Indicate that the user is an administrator (HR).
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_admin' => true,
            'role' => 'admin',
            'module_access' => ['hr', 'recruitment', 'company', 'inventory'],
        ]);
    }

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

    /**
     * Indicate that the user is a staff member.
     */
    public function staff(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_admin' => false,
            'role' => 'staff',
        ]);
    }

    /**
     * Indicate that the staff member was just invited and has not onboarded.
     */
    public function notOnboarded(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_admin' => false,
            'role' => 'staff',
            'must_change_password' => true,
            'onboarded_at' => null,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
}
