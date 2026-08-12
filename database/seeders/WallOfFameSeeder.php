<?php

namespace Database\Seeders;

use App\Enums\AwardType;
use App\Models\Award;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Sample awards, so the Wall of Fame has something to show.
 *
 * Recipients are drawn from seeded staff where there are any, which is what
 * makes the staff-photo fallback and the dashboard card visible. Consent is
 * marked confirmed because these are invented people.
 */
class WallOfFameSeeder extends Seeder
{
    public function run(): void
    {
        if (Award::exists()) {
            $this->command?->info('Wall of Fame: awards already exist, leaving them alone.');

            return;
        }

        $author = User::query()->where('is_admin', true)->first();

        $employees = Employee::query()
            ->with(['user:id,name', 'position:id,title'])
            ->whereHas('user')
            ->take(6)
            ->get();

        $month = Carbon::now()->startOfMonth();

        foreach ($this->citations() as $index => $citation) {
            $employee = $employees->get($index);

            // Every award is a month older than the one before it, so the wall
            // reads as a run of Employees of the Month rather than a pile.
            $awardedOn = $month->copy()->subMonths($index);

            Award::create([
                'employee_id' => $employee?->id,
                'recipient_name' => $employee?->user?->name ?? $this->fallbackNames()[$index],
                'recipient_title' => $employee?->position?->title ?? $this->fallbackTitles()[$index],
                'type' => $index === 3 ? AwardType::TeamOfTheMonth : AwardType::EmployeeOfTheMonth,
                'awarded_on' => $awardedOn->toDateString(),
                'citation' => $citation,
                'consent_confirmed' => true,
                // The most recent one is left internal, so both states are
                // visible the first time either page is opened.
                'is_published' => $index !== 0,
                'published_at' => $index === 0 ? null : $awardedOn,
                'created_by' => $author?->id,
            ]);
        }

        $this->command?->info('Wall of Fame: 6 awards seeded, 5 public and 1 internal.');
    }

    /**
     * @return list<string>
     */
    private function citations(): array
    {
        return [
            'Carried the month-end close on her own while the team was short-handed, and still had every reconciliation in before the deadline.',
            'Rebuilt the intake tracker nobody else wanted to touch. Turnaround on new requests dropped from two days to four hours.',
            'Answered 412 tickets with a 4.9 satisfaction score, and wrote the macros the rest of the team now uses.',
            'Took over a client handover in the middle of a busy quarter and made it look routine.',
            'Spotted a billing error that had been running for three months and traced it back to the source before anyone was invoiced.',
            'Trained four new hires while carrying a full workload, and every one of them passed probation.',
        ];
    }

    /**
     * @return list<string>
     */
    private function fallbackNames(): array
    {
        return [
            'Maria Santos',
            'Joel Ramirez',
            'Kristine Abad',
            'The Accounting Team',
            'Paolo Villanueva',
            'Angela Reyes',
        ];
    }

    /**
     * @return list<string>
     */
    private function fallbackTitles(): array
    {
        return [
            'Accounting Associate',
            'Operations Associate',
            'Customer Support Specialist',
            'Accounting & Finance',
            'Accounts Payable Analyst',
            'Team Lead, Customer Support',
        ];
    }
}
