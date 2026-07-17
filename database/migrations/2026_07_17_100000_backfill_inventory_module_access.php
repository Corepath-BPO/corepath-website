<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Grant the new Inventory module to every admin who currently holds the
     * full original module set, mirroring the original backfill.
     */
    public function up(): void
    {
        DB::table('users')
            ->where('is_admin', true)
            ->whereNotNull('module_access')
            ->get(['id', 'module_access'])
            ->each(function (object $user): void {
                $modules = json_decode((string) $user->module_access, true);

                if (! is_array($modules) || in_array('inventory', $modules, true)) {
                    return;
                }

                $hasFullOriginalAccess = ! array_diff(['hr', 'recruitment', 'company'], $modules);

                if (! $hasFullOriginalAccess) {
                    return;
                }

                $modules[] = 'inventory';

                DB::table('users')->where('id', $user->id)->update([
                    'module_access' => json_encode(array_values($modules)),
                ]);
            });
    }

    public function down(): void
    {
        DB::table('users')
            ->where('is_admin', true)
            ->whereNotNull('module_access')
            ->get(['id', 'module_access'])
            ->each(function (object $user): void {
                $modules = json_decode((string) $user->module_access, true);

                if (! is_array($modules)) {
                    return;
                }

                $modules = array_values(array_filter($modules, fn ($module): bool => $module !== 'inventory'));

                DB::table('users')->where('id', $user->id)->update([
                    'module_access' => json_encode($modules),
                ]);
            });
    }
};
