<?php

namespace Database\Seeders;

use App\Enums\DisciplinaryAction;
use App\Enums\DisciplinaryOffense;
use App\Enums\OffenseLevel;
use App\Enums\SuspensionLength;
use App\Models\DisciplinaryRecord;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Sample disciplinary records, so both screens have something on them.
 *
 * Spread across the ladder on purpose -- a verbal warning through to a
 * suspension, acknowledged and not -- because the screens read completely
 * differently depending on which, and one seeded warning would show neither the
 * severity colours nor the acknowledgement prompt.
 *
 * Kept on the first two seeded employees rather than scattered: a real file has
 * a run of records on one person, and that is what the HR tab has to cope with.
 */
class DisciplinaryRecordSeeder extends Seeder
{
    public function run(): void
    {
        if (DisciplinaryRecord::exists()) {
            $this->command?->info('Discipline: records already exist, leaving them alone.');

            return;
        }

        $employees = Employee::query()->whereHas('user')->take(2)->get();

        if ($employees->isEmpty()) {
            $this->command?->warn('Discipline: no employees to file against, skipped.');

            return;
        }

        $issuer = User::query()
            ->where('is_admin', true)
            ->whereJsonContains('module_access', 'hr')
            ->first()
            ?? User::query()->where('is_admin', true)->first();

        foreach ($this->records() as $index => $record) {
            $employee = $employees->get($record['employee']) ?? $employees->first();

            DisciplinaryRecord::create([
                ...collect($record)->except(['employee', 'weeks_ago', 'acknowledged'])->all(),
                'employee_id' => $employee->id,
                'issued_by' => $issuer?->id,
                'incident_date' => Carbon::now()->subWeeks($record['weeks_ago'])->toDateString(),
                // Warnings take effect the Monday after they are issued.
                'effective_on' => Carbon::now()->subWeeks($record['weeks_ago'])->addDays(4)->toDateString(),
                // The newest one on each employee is left unacknowledged, so
                // the prompt and the sidebar badge are both visible the first
                // time the page is opened.
                'acknowledged_at' => $record['acknowledged']
                    ? Carbon::now()->subWeeks($record['weeks_ago'])->addDays(2)
                    : null,
            ]);
        }

        $this->command?->info('Discipline: '.count($this->records()).' records seeded across '.$employees->count().' employees.');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function records(): array
    {
        return [
            [
                'employee' => 0,
                'weeks_ago' => 26,
                'offense' => DisciplinaryOffense::Attendance,
                'offense_level' => OffenseLevel::First,
                'action' => DisciplinaryAction::VerbalWarning,
                'description' => "Late for shift on four occasions between 3 and 21 February, between 12 and 40 minutes each time. No advance notice was given on three of the four days.\n\nDiscussed on 24 February. The employee cited a change in their commute and has since moved to an earlier bus.",
                'corrective_action' => 'Be at your desk and clocked in by the start of shift. Where a delay is unavoidable, message your team lead before the shift starts, not after.',
                'acknowledged' => true,
            ],
            [
                'employee' => 0,
                'weeks_ago' => 14,
                'offense' => DisciplinaryOffense::Attendance,
                'offense_level' => OffenseLevel::Second,
                'action' => DisciplinaryAction::WrittenWarning,
                'description' => "Six late arrivals in May, following the verbal warning issued in February for the same thing. Two of the six were more than an hour.\n\nA Notice to Explain was issued on 2 June and answered on 5 June. The explanation was considered and does not account for the pattern.",
                'corrective_action' => 'Attendance will be reviewed weekly for the next three months. A further offense of this kind moves to a final warning.',
                'acknowledged' => true,
            ],
            [
                'employee' => 0,
                'weeks_ago' => 3,
                'offense' => DisciplinaryOffense::Performance,
                'offense_level' => OffenseLevel::Third,
                'action' => DisciplinaryAction::FinalWarning,
                'description' => "Three client reports submitted after the agreed deadline in July, one of them four days late, with no interim update to the client or to the account manager.\n\nThe employee was heard on 28 July. Workload was raised as a factor and has been reviewed with the team lead; the volume assigned was within the normal range for the role.",
                'corrective_action' => 'Deadlines are to be met, or renegotiated with the account manager before the due date rather than after it. Weekly check-ins with your team lead start Monday.',
                'acknowledged' => false,
            ],
            [
                'employee' => 1,
                'weeks_ago' => 8,
                'offense' => DisciplinaryOffense::PolicyViolation,
                'offense_level' => OffenseLevel::First,
                'action' => DisciplinaryAction::WrittenWarning,
                'description' => "Client records were emailed to a personal address on 14 June, in breach of the data handling policy. The employee states this was to continue work from home during a network outage at the office.\n\nNo further disclosure occurred and the messages were recalled. The intent is accepted; the breach stands.",
                'corrective_action' => 'Company data stays on company systems. Where remote access is needed, request VPN credentials from IT rather than routing work through personal accounts.',
                'acknowledged' => true,
            ],
            [
                'employee' => 1,
                'weeks_ago' => 1,
                'offense' => DisciplinaryOffense::Conduct,
                'offense_level' => OffenseLevel::Second,
                'action' => DisciplinaryAction::Suspension,
                'suspension_length' => SuspensionLength::OneToThreeDays,
                'description' => "Raised voice and used abusive language toward a colleague on the operations floor on 5 August, witnessed by four members of staff.\n\nA Notice to Explain was issued the same day and answered on 8 August. An administrative hearing was held on 11 August. The account given does not excuse the conduct, though the provocation described is accepted as a mitigating factor and has been reflected in the length of the suspension.",
                'corrective_action' => 'Disagreements go to your team lead, not across the floor. Return to work on the fourth day; a further incident of this kind will be treated as a final offense.',
                'acknowledged' => false,
            ],
        ];
    }
}
