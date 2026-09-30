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
                // Posting order, newest first -- not effective date.
                //
                // balance_before and balance_after are read and written as
                // each movement is posted, so they only chain in the order
                // they were posted. Sorting by effective date breaks that the
                // moment anything is backdated: a sick day recorded today for
                // 31 August sorts below an accrual posted last week, and the
                // topmost row then reports a balance the employee does not
                // have. Chrisbel Albinda's history opened on 0.90 against a
                // real balance of 0.00.
                //
                // In posting order every row's "before" is the row below's
                // "after", the top row is the balance as it stands, and each
                // row still shows the date it belongs to.
                //
                // reorder() because the relation itself sorts by effective
                // date, and adding to that only makes id the tie-break.
                ->reorder()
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
                ? $credit->employee?->displayName()
                : null,
            // The moment it was posted, which is not the period it belongs to.
            'created_at' => $credit->created_at?->toDayDateTimeString(),
        ];
    }
}
