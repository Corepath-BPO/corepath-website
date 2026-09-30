<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LeaveCreditType;
use App\Http\Controllers\Controller;
use App\Http\Requests\AdjustLeaveCreditsRequest;
use App\Models\Employee;
use App\Models\LeaveCredit;
use App\Support\LeaveAccrual;
use App\Support\LeaveCreditPayload;
use App\Support\LeaveLedger;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class LeaveCreditController extends Controller
{
    /**
     * Everyone's balance, plus the most recent movements across the company.
     */
    public function index(): Response
    {
        $employees = Employee::query()
            ->with(['user:id,name,photo_path', 'department:id,name', 'pds:id,employee_id,surname,first_name,middle_name,name_extension'])
            ->get()
            ->sortBy(fn (Employee $employee): string => $employee->displayName(), SORT_NATURAL)
            ->values();

        return Inertia::render('admin/leaves/Credits', [
            'staff' => $employees->map(fn (Employee $employee): array => [
                'id' => $employee->id,
                'name' => $employee->displayName(),
                'photo' => $employee->user?->photo_path,
                'employee_number' => $employee->employee_number,
                'department_name' => $employee->department?->name,
                'employment_status' => $employee->employment_status->value,
                'leave_balance' => (float) $employee->leave_balance,
                'accrued_ytd' => (float) $employee->leave_accrued_ytd,
                'accrual_year' => $employee->leave_accrual_year,
            ])->all(),
            'recentActivity' => LeaveCreditPayload::collection(
                LeaveCredit::query()
                    ->with(['recordedBy:id,name', 'employee.user:id,name', 'employee.pds:id,employee_id,surname,first_name,middle_name,name_extension'])
                    ->latest('id')
                    ->limit(50)
                    ->get()
            ),
            'adjustmentTypes' => $this->adjustmentTypes(),
            'policy' => [
                'annual_entitlement' => (float) config('leave.annual_entitlement', 10),
                'accrual_months' => (int) config('leave.accrual_months', 12),
                'monthly_rate' => LeaveAccrual::monthlyRate(),
                'target_ytd' => LeaveAccrual::targetForMonth(LeaveAccrual::currentPeriod()->month),
            ],
        ]);
    }

    /**
     * Post a manual credit, deduction, or correction to one employee's ledger.
     */
    public function store(AdjustLeaveCreditsRequest $request, Employee $employee): RedirectResponse
    {
        $type = LeaveCreditType::from($request->validated('type'));
        $days = round((float) $request->validated('days'), 2);
        $note = $request->validated('note');
        $admin = $request->user()->id;

        // A deduction or a correction typed in here is HR deciding the
        // employee owes leave -- taken in advance, or reconciled against
        // payroll -- so these are the two paths allowed past the ledger's
        // floor. A grant only ever adds, and needs no such licence.
        $credit = $type === LeaveCreditType::Correction
            ? LeaveLedger::setBalance($employee, $days, $note, $admin, allowNegative: true)
            : LeaveLedger::post(
                $employee,
                $type,
                $type === LeaveCreditType::Deduction ? -$days : $days,
                $note,
                recordedBy: $admin,
                allowNegative: $type === LeaveCreditType::Deduction,
            );

        Inertia::flash('toast', $credit === null
            ? [
                'type' => 'info',
                'message' => __('Nothing to apply — the balance is already :balance days.', [
                    'balance' => number_format((float) $employee->leave_balance, 2),
                ]),
            ]
            : [
                'type' => 'success',
                'message' => __(':label recorded. New balance: :balance days.', [
                    'label' => $type->label(),
                    'balance' => number_format((float) $credit->balance_after, 2),
                ]),
            ]);

        return back();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function adjustmentTypes(): array
    {
        return array_values(array_map(
            fn (LeaveCreditType $type): array => ['value' => $type->value, 'label' => $type->label()],
            array_filter(LeaveCreditType::cases(), fn (LeaveCreditType $type): bool => $type->isManual()),
        ));
    }
}
