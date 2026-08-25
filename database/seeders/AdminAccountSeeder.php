<?php

namespace Database\Seeders;

use App\Enums\Module;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * The standing administrator accounts, kept apart from the demo data so this
 * can be run on its own:
 *
 *     php artisan db:seed --class=AdminAccountSeeder
 *
 * Safe to run anywhere, including a live install -- it creates what is missing
 * and touches nothing that already exists.
 */
class AdminAccountSeeder extends Seeder
{
    public function run(): void
    {
        // firstOrCreate rather than updateOrCreate on purpose: reseeding must
        // never reset a password that has since been changed.
        $admin = User::firstOrCreate(
            ['email' => 'it@texasrenters.com'],
            [
                'name' => 'IT Administrator',
                'password' => 'password',
                'is_admin' => true,
                'role' => UserRole::Admin,
                'module_access' => Module::values(),
                'must_change_password' => false,
                'onboarded_at' => now(),
            ],
        );

        // Verification is not in the model's fillable list, so it has to be
        // written rather than passed in -- otherwise it is dropped in silence.
        if ($admin->email_verified_at === null) {
            $admin->forceFill(['email_verified_at' => now()])->save();
        }
    }
}
