<?php

namespace Database\Seeders;

use App\Enums\EmploymentStatus;
use App\Enums\LeaveCreditType;
use App\Enums\LeaveStatus;
use App\Models\Employee;
use App\Models\LeaveCredit;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Support\LeaveAccrual;
use App\Support\LeaveLedger;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * A year of believable leave credit history.
 *
 * Everything is posted through LeaveLedger rather than inserted, so the
 * running balance on each employee agrees with the rows explaining it. Rows
 * written straight into the table would look right on screen and reconcile to
 * nothing, which is the exact failure the ledger exists to prevent.
 */
class LeaveCreditSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('is_admin', true)->first();
        // History runs to the last month that ended, the same months the real
        // accrual command would have paid for by now.
        $period = LeaveAccrual::currentPeriod();
        $year = $period->year;
        $month = $period->month;

        $employees = Employee::query()
            ->where('employment_status', EmploymentStatus::Active)
            ->with('user:id,name')
            ->get()
            // Anyone already carrying this year's accrual is left alone, so
            // running this twice does not stack a second year on top.
            ->reject(fn (Employee $employee): bool => $this->hasAccrualThisYear($employee, $year));

        if ($employees->isEmpty()) {
            $this->command?->info('Leave credits: every active staff member already has history this year.');

            return;
        }

        foreach ($employees->values() as $index => $employee) {
            $this->post($employee, $this->plan($employee, $index, $year, $month, $admin), $admin);

            // Match the accrual clock to the credits just posted. Without
            // this the next leave:accrue-credits run would grant the whole
            // year again on top of what was seeded.
            $employee->forceFill([
                'leave_accrual_year' => $year,
                'leave_accrued_ytd' => LeaveAccrual::targetForMonth($month),
            ])->save();
        }

        $this->command?->info("Leave credits: seeded history for {$employees->count()} staff member(s).");
    }

    private function hasAccrualThisYear(Employee $employee, int $year): bool
    {
        return LeaveCredit::query()
            ->where('employee_id', $employee->id)
            ->where('type', LeaveCreditType::Accrual)
            ->whereYear('effective_date', $year)
            ->exists();
    }

    /**
     * Post a planned history oldest first.
     *
     * Order matters because each row records the balance either side of it.
     * Posting the accruals and then back-dating a leave onto June leaves the
     * ledger reconciling but reading like nonsense -- the June leave shows a
     * balance the June accrual above it has not reached yet.
     *
     * @param  list<array<string, mixed>>  $planned
     */
    private function post(Employee $employee, array $planned, ?User $admin): void
    {
        usort($planned, fn (array $a, array $b): int => $a['on'] <=> $b['on']);

        foreach ($planned as $movement) {
            LeaveLedger::post(
                $employee,
                $movement['type'],
                $movement['days'],
                note: $movement['note'],
                source: $movement['source'] ?? null,
                // Accrual is the system's own posting and carries no author,
                // the way the real command posts it.
                recordedBy: $movement['type'] === LeaveCreditType::Accrual ? null : $admin?->id,
                effectiveDate: $movement['on'],
            );
        }
    }

    /**
     * The year this employee is going to have had.
     *
     * Spread by position in the list rather than at random so a reseed gives
     * the same shape, and so the credits page has a bit of everything to show:
     * leave drawn down, credits granted by hand, credits taken back, and a
     * cash-out.
     *
     * @return list<array<string, mixed>>
     */
    private function plan(Employee $employee, int $index, int $year, int $month, ?User $admin): array
    {
        $planned = $this->accruals($year, $month);

        if ($month >= 3 && $index % 3 === 0) {
            $planned[] = $this->leaveTaken($employee, $year, $month);
        }

        if ($index % 4 === 1) {
            $planned[] = [
                'type' => LeaveCreditType::Grant,
                'days' => 1.5,
                'note' => 'Perfect attendance incentive',
                'on' => Carbon::create($year, max(1, $month - 1), 15)->toDateString(),
            ];
        }

        if ($index % 5 === 2 && $month >= 2) {
            $planned[] = [
                'type' => LeaveCreditType::Deduction,
                'days' => -0.5,
                'note' => 'Undertime not covered by a filed leave',
                'on' => Carbon::create($year, max(1, $month - 1), 20)->toDateString(),
            ];
        }

        if ($index % 7 === 3 && $month >= 4) {
            $planned[] = [
                'type' => LeaveCreditType::Monetization,
                'days' => -1.0,
                'note' => 'Cash-out of 1 day',
                'on' => Carbon::create($year, max(1, $month - 2), 28)->toDateString(),
            ];
        }

        return $planned;
    }

    /**
     * One accrual per month elapsed, taken from the real schedule.
     *
     * Read off targetForMonth rather than hardcoded, so the seeded months show
     * the same flat 0.83 staff will see in production -- including December's
     * true-up -- and add up to the same year-to-date figure.
     *
     * @return list<array<string, mixed>>
     */
    private function accruals(int $year, int $month): array
    {
        $planned = [];

        foreach (range(1, $month) as $m) {
            $delta = round(LeaveAccrual::targetForMonth($m) - LeaveAccrual::targetForMonth($m - 1), 2);

            if ($delta <= 0) {
                continue;
            }

            $period = Carbon::create($year, $m, 1);

            $planned[] = [
                'type' => LeaveCreditType::Accrual,
                'days' => $delta,
                'note' => 'Monthly accrual for '.$period->format('F Y'),
                // The end of the month earned, matching the row the real
                // command writes.
                'on' => $period->copy()->endOfMonth()->toDateString(),
            ];
        }

        return $planned;
    }

    /**
     * A leave drawn against the balance, tied to the application that caused it.
     *
     * Reuses one of the employee's own approved requests when there is one, so
     * the source link on the row leads somewhere real rather than dangling.
     *
     * @return array<string, mixed>
     */
    private function leaveTaken(Employee $employee, int $year, int $month): array
    {
        $leave = LeaveRequest::query()
            ->where('user_id', $employee->user_id)
            ->where('status', LeaveStatus::Approved)
            ->first();

        $effective = Carbon::create($year, max(1, $month - 2), 10);

        return [
            'type' => LeaveCreditType::LeaveTaken,
            'days' => -2.0,
            'note' => $leave !== null
                ? $leave->leave_type->label().', '.$leave->start_date->toFormattedDateString().' to '.$leave->end_date->toFormattedDateString()
                : 'Vacation Leave, '.$effective->toFormattedDateString(),
            'source' => $leave,
            'on' => $effective->toDateString(),
        ];
    }
}
