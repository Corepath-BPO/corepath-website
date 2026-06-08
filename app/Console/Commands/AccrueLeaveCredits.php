<?php

namespace App\Console\Commands;

use App\Enums\EmploymentStatus;
use App\Models\Employee;
use App\Support\LeaveAccrual;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('leave:accrue-credits')]
#[Description('Accrue monthly leave credits for active staff toward the annual entitlement.')]
class AccrueLeaveCredits extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $now = now();
        $year = $now->year;
        $month = $now->month;
        $count = 0;

        Employee::query()
            ->where('employment_status', EmploymentStatus::Active)
            ->chunkById(200, function ($employees) use ($year, $month, &$count): void {
                foreach ($employees as $employee) {
                    if (LeaveAccrual::accrue($employee, $year, $month)) {
                        $employee->save();
                        $count++;
                    }
                }
            });

        $target = LeaveAccrual::targetForMonth($month);
        $this->info("Accrued leave credits for {$count} active staff (target {$target} days year-to-date).");

        return self::SUCCESS;
    }
}
