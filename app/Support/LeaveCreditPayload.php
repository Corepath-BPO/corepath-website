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

        return self::collection(
            $employee->leaveCredits()
                ->with('recordedBy:id,name')
                // Newest first, and explicitly: without an ORDER BY the rows
                // arrive in whatever order the storage engine hands back, so
                // the history read as a shuffled list and the limit dropped an
                // arbitrary hundred rather than the oldest ones. Tie-broken on
                // id because several movements can share an effective date --
                // an accrual and the correction that reverses it, for one.
                ->orderByDesc('effective_date')
                ->orderByDesc('id')
                ->limit($limit)
                ->get()
        );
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
                ? $credit->employee?->user?->name
                : null,
            // The moment it was posted, which is not the period it belongs to.
            'created_at' => $credit->created_at?->toDayDateTimeString(),
        ];
    }
}
