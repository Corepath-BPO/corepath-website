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
        // The month just ended, not the one this run is standing in.
        $period = LeaveAccrual::currentPeriod();
        $year = $period->year;
        $month = $period->month;
        $count = 0;

        Employee::query()
            ->where('employment_status', EmploymentStatus::Active)
            ->chunkById(200, function ($employees) use ($year, $month, &$count): void {
                foreach ($employees as $employee) {
                    if (LeaveAccrual::accrue($employee, $year, $month) !== null) {
                        $count++;
                    }
                }
            });

        $target = LeaveAccrual::targetForMonth($month);
        $this->info(sprintf(
            'Accrued %s leave credits for %d active staff (target %s days year-to-date).',
            $period->format('F Y'),
            $count,
            $target,
        ));

        return self::SUCCESS;
    }
}
