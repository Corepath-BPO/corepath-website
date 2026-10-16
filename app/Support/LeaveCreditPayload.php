<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\LeaveCredit;
use Illuminate\Support\Collection;

/**
 * Ledger rows shaped for the screens that show them.
 *
 * Three places render the same history -- the HR credits page, an employee's
 * record, and the employee's own leave page -- and a row that reads
 * differently in one of them is a support ticket.
 */
class LeaveCreditPayload
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function forEmployee(?Employee $employee, int $limit = 100): array
    {
        if ($employee === null) {
            return [];
        }

        // Newest date first, as people read a history. The relation already
        // sorts by effective date with id as the tie-break.
        $rows = self::collection(
            $employee->leaveCredits()
                ->with('recordedBy:id,name')
                ->limit($limit)
                ->get()
        );

        return self::chainFrom((float) $employee->leave_balance, $rows);
    }

    /**
     * Restates each row's balance so the history chains in the order shown.
     *
     * The stored balance_before and balance_after are snapshots taken as each
     * movement was posted, so they only chain in posting order. The moment
     * anything is backdated -- a sick day recorded today for 31 August -- a
     * history sorted by date stops adding up, and the top row reports a
     * balance the employee does not have.
     *
     * So the figures are walked back from the balance as it stands: the top
     * row ends on today's balance, and every row's "before" is the "after" of
     * the row below it. Display only; the stored snapshots are never touched.
     *
     * @param  list<array<string, mixed>>  $rows  newest first
     * @return list<array<string, mixed>>
     */
    private static function chainFrom(float $currentBalance, array $rows): array
    {
        $after = round($currentBalance, 2);

        foreach ($rows as $index => $row) {
            $before = round($after - $row['days'], 2);

            $rows[$index]['balance_after'] = $after;
            $rows[$index]['balance_before'] = $before;

            $after = $before;
        }

        return $rows;
    }

    /**
     * @param  Collection<int, LeaveCredit>  $credits
     * @return list<array<string, mixed>>
     */
    public static function collection(Collection $credits): array
    {
        return $credits->map(fn (LeaveCredit $credit): array => self::present($credit))->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    public static function present(LeaveCredit $credit): array
    {
        return [
            'id' => $credit->id,
            'type' => $credit->type->value,
            'type_label' => $credit->type->label(),
            'days' => (float) $credit->days,
            'balance_before' => (float) $credit->balance_before,
            'balance_after' => (float) $credit->balance_after,
            'effective_date' => $credit->effective_date->toDateString(),
            'note' => $credit->note,
            'recorded_by' => $credit->recordedBy?->name,
            // Only on the company-wide feed, where rows from different people
            // sit together. Guarded so a per-employee list does not lazy-load
            // the name it already knows.
            'employee_name' => $credit->relationLoaded('employee')
                ? $credit->employee?->displayName()
                : null,
            // The moment it was posted, which is not the period it belongs to.
            'created_at' => $credit->created_at?->toDayDateTimeString(),
        ];
    }
}
