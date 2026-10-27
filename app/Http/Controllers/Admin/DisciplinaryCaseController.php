<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DueProcessStatus;
use App\Enums\ProbableViolation;
use App\Enums\ViolationType;
use App\Http\Controllers\Controller;
use App\Models\DisciplinaryRecord;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Every disciplinary case in one table, with where each stands in due
 * process -- the tracker HR used to keep by hand in a spreadsheet. Stage,
 * status, deadline and days open are worked out from the records, so the
 * counts always agree with the rows.
 */
class DisciplinaryCaseController extends Controller
{
    public function index(): Response
    {
        $this->authorize('manage', DisciplinaryRecord::class);

        $cases = DisciplinaryRecord::query()
            ->with([
                'employee:id,user_id',
                'employee.user:id,name',
                'employee.pds:id,employee_id,surname,first_name,middle_name,name_extension',
            ])
            ->latest('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (DisciplinaryRecord $record): array => $this->row($record));

        return Inertia::render('admin/disciplinary-cases/Index', [
            'as_of' => today()->toFormattedDateString(),
            'counts' => $this->counts($cases),
            'cases' => $cases->all(),
        ]);
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $cases
     * @return array{total: int, open: int, overdue: int, for_decision: int, closed: int}
     */
    private function counts(Collection $cases): array
    {
        $byStatus = $cases->countBy('status');

        return [
            'total' => $cases->count(),
            'open' => $cases->count() - ($byStatus[DueProcessStatus::Closed->value] ?? 0),
            'overdue' => $byStatus[DueProcessStatus::Overdue->value] ?? 0,
            'for_decision' => $byStatus[DueProcessStatus::ForDecision->value] ?? 0,
            'closed' => $byStatus[DueProcessStatus::Closed->value] ?? 0,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function row(DisciplinaryRecord $record): array
    {
        $status = $record->dueProcessStatus();

        return [
            'id' => $record->id,
            'employee_id' => $record->employee_id,
            'employee' => $record->employee->displayName(),
            'control_number' => $record->control_number,
            'incident_date' => $record->incidentPeriod(),
            'reported_on' => $record->reported_on?->toFormattedDateString(),
            'issued_on' => $record->created_at->toFormattedDateString(),
            'offense' => $record->offense->label(),
            'description' => $record->description,
            'policy_violated' => collect($record->probable_violations ?? [])
                ->map(fn (string $value): ?string => ProbableViolation::tryFrom($value)?->label())
                ->push($record->violation_other)
                ->filter()
                ->values()
                ->all(),
            'violation_types' => collect($record->violation_types ?? [])
                ->map(fn (string $value): ?string => ViolationType::tryFrom($value)?->label())
                ->filter()
                ->values()
                ->all(),
            'action' => $record->actionLabel(),
            'tone' => $record->action->tone(),
            'stage' => $record->dueProcessStage()->label(),
            'status' => $status->value,
            'status_label' => $status->label(),
            'explanation_due' => $record->explanationDueOn()?->toFormattedDateString(),
            'explained_on' => $record->replied_at?->toFormattedDateString(),
            'hearing_on' => $record->hearing_on?->toFormattedDateString(),
            'decided_on' => $record->reviewed_at?->toFormattedDateString(),
            'decision_acknowledged_on' => $record->decision_acknowledged_at?->toFormattedDateString(),
            'outcome' => $record->review_outcome?->label(),
            'procedurally_compliant' => $record->procedurally_compliant,
            'days_open' => $record->daysOpen(),
            'closed_on' => $record->closedAt()?->toFormattedDateString(),
        ];
    }
}
