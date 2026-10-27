<?php

namespace App\Http\Controllers;

use App\Enums\DisciplinaryAction;
use App\Enums\DisciplinaryOffense;
use App\Enums\EvidenceSource;
use App\Enums\ProbablePenalty;
use App\Enums\ProbableViolation;
use App\Enums\ReplyOutcome;
use App\Enums\SuspensionLength;
use App\Enums\ViolationType;
use App\Models\DisciplinaryRecord;
use App\Models\Employee;
use App\Models\User;
use App\Notifications\DisciplinaryReplyReceived;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A supervisor's direct reports, each with their disciplinary history open on
 * one page -- nobody has to be picked first.
 *
 * Only the viewer's own staff, whoever they are. HR reaches everyone else from
 * the staff record. Filing and editing post to
 * Admin\DisciplinaryRecordController, mounted under /team, so there is one
 * implementation and one policy behind both screens.
 */
class TeamDisciplinaryRecordController extends Controller
{
    public function index(Request $request): Response
    {
        $viewer = $request->user();

        $this->authorize('viewAny', DisciplinaryRecord::class);

        // The replies are on this screen, so opening it is reading them: it
        // clears the bell item that pointed here.
        $viewer->unreadNotifications()
            ->where('type', DisciplinaryReplyReceived::class)
            ->update(['read_at' => now()]);

        $team = $this->reportsOf($viewer)
            ->with([
                'user:id,name',
                'pds:id,employee_id,surname,first_name,middle_name,name_extension',
                'disciplinaryRecords' => fn ($records) => $records->with(['issuer:id,name', 'reviewer:id,name', 'attachments']),
            ])
            ->get()
            ->map(fn (Employee $employee): array => [
                'id' => $employee->id,
                'name' => $employee->displayName(),
                'can_file' => $viewer->can('fileAgainst', [DisciplinaryRecord::class, $employee]),
                'records' => DisciplinaryRecordController::forViewer($employee->disciplinaryRecords, $employee, $viewer),
            ])
            ->sortBy('name')
            ->values()
            ->all();

        return Inertia::render('disciplinary-records/Team', [
            'team' => $team,
            'options' => self::formOptions(),
        ]);
    }

    /**
     * The choices the filing and review forms offer, shared with HR's review
     * queue.
     *
     * @return array<string, mixed>
     */
    public static function formOptions(): array
    {
        return [
            'offenses' => self::options(DisciplinaryOffense::cases()),
            'actions' => self::options(DisciplinaryAction::cases()),
            'suspension_lengths' => self::options(SuspensionLength::cases()),
            'evidence_sources' => self::options(EvidenceSource::cases()),
            'probable_violations' => self::options(ProbableViolation::cases()),
            'violation_types' => self::options(ViolationType::cases()),
            'probable_penalties' => self::options(ProbablePenalty::cases()),
            'next_control_number' => DisciplinaryRecord::nextControlNumber(now()),
            'cc_emails' => config('discipline.cc_emails'),
            'expectations' => DisciplinaryAction::defaultExpectations(),
            'outcomes' => array_map(
                fn (ReplyOutcome $outcome): array => ['value' => $outcome->value, 'label' => $outcome->label()],
                ReplyOutcome::cases(),
            ),
        ];
    }

    /**
     * The viewer's direct reports, and nobody else -- HR included. HR files
     * against anyone else from the staff record.
     *
     * @return Builder<Employee>
     */
    private function reportsOf(User $viewer): Builder
    {
        return Employee::query()
            ->currentlyEmployed()
            ->where('supervisor_id', $viewer->id)
            ->where('user_id', '!=', $viewer->id);
    }

    /**
     * @param  list<DisciplinaryOffense|DisciplinaryAction|SuspensionLength|EvidenceSource|ProbableViolation|ProbablePenalty|ViolationType>  $cases
     * @return list<array{value: string, label: string}>
     */
    private static function options(array $cases): array
    {
        return array_map(
            fn (DisciplinaryOffense|DisciplinaryAction|SuspensionLength|EvidenceSource|ProbableViolation|ProbablePenalty|ViolationType $case): array => [
                'value' => $case->value,
                'label' => $case->label(),
            ],
            $cases,
        );
    }
}
