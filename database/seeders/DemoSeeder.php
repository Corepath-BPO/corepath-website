<?php

namespace Database\Seeders;

use App\Enums\EmploymentStatus;
use App\Enums\LeavePayStatus;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\Module;
use App\Models\Announcement;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Position;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    /**
     * Populate the app with realistic demo data for previewing the HR dashboard.
     */
    public function run(): void
    {
        $this->call(HrSeeder::class);

        $departments = Department::all();
        $positions = Position::all();

        $admin = User::updateOrCreate(
            ['email' => 'admin@corepathbpo.test'],
            [
                'name' => 'Olivia Reyes',
                'password' => Hash::make('password'),
                'is_admin' => true,
                'role' => 'admin',
                'module_access' => Module::values(),
                'must_change_password' => false,
                'onboarded_at' => now(),
                'email_verified_at' => now(),
            ],
        );

        $names = [
            'Marcus Tan', 'Bianca Cruz', 'Diego Santos', 'Hannah Lim',
            'Joel Mendoza', 'Priya Nair', 'Kevin Park', 'Sofia Ramos',
            'Aaron Dela Peña', 'Maria Villanueva',
        ];

        $staff = collect($names)->map(function (string $name, int $i) use ($departments, $positions): User {
            $email = 'staff'.($i + 1).'@corepathbpo.test';

            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'is_admin' => false,
                    'role' => 'staff',
                    'must_change_password' => false,
                    'onboarded_at' => now(),
                    'email_verified_at' => now(),
                ],
            );

            $department = $departments->isNotEmpty() ? $departments->random() : null;
            $deptPositions = $positions->where('department_id', $department?->id);

            Employee::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'employee_number' => 'EMP-'.str_pad((string) ($i + 1001), 4, '0', STR_PAD_LEFT),
                    'department_id' => $department?->id,
                    'position_id' => $deptPositions->isNotEmpty() ? $deptPositions->random()->id : null,
                    'hire_date' => now()->subMonths(($i + 1) * 3),
                    'phone' => '0917-'.str_pad((string) (1000000 + $i), 7, '0', STR_PAD_LEFT),
                    'employment_status' => EmploymentStatus::Active->value,
                ],
            );

            return $user;
        });

        $this->seedTodaysAttendance($staff);
        $this->seedLeaves($staff, $admin);
        // After the leave requests, so seeded deductions can point at a real
        // approved application rather than dangling.
        $this->call(LeaveCreditSeeder::class);
        $this->seedAnnouncements($admin);
    }

    /**
     * @param  Collection<int, User>  $staff
     */
    private function seedTodaysAttendance($staff): void
    {
        $today = Carbon::today();

        $staff->values()->each(function (User $user, int $i) use ($today): void {
            $base = [
                'clock_in_at' => null,
                'meal_break_start_at' => null,
                'meal_break_end_at' => null,
                'clock_out_at' => null,
                'worked_minutes' => null,
            ];

            // Vary the states so the dashboard shows a realistic mix.
            $state = $i % 4;
            if ($state === 0) {
                // Completed shift.
                $base['clock_in_at'] = $today->copy()->setTime(9, 0);
                $base['meal_break_start_at'] = $today->copy()->setTime(12, 0);
                $base['meal_break_end_at'] = $today->copy()->setTime(13, 0);
                $base['clock_out_at'] = $today->copy()->setTime(18, 0);
                $base['worked_minutes'] = 480;
            } elseif ($state === 1) {
                // Currently working.
                $base['clock_in_at'] = $today->copy()->setTime(9, 15);
            } elseif ($state === 2) {
                // On meal break.
                $base['clock_in_at'] = $today->copy()->setTime(8, 45);
                $base['meal_break_start_at'] = $today->copy()->setTime(12, 30);
            }
            // state 3 => not started (no entry needed), but create one for completeness only when clocked in.

            if ($base['clock_in_at'] !== null) {
                TimeEntry::updateOrCreate(
                    ['user_id' => $user->id, 'work_date' => $today],
                    $base,
                );
            }
        });
    }

    /**
     * @param  Collection<int, User>  $staff
     */
    private function seedLeaves($staff, User $admin): void
    {
        if (LeaveRequest::exists()) {
            return;
        }

        $today = Carbon::today();

        // Pending requests awaiting approval.
        foreach ($staff->take(3) as $i => $user) {
            $start = $today->copy()->addDays(5 + $i * 2);
            $end = $start->copy()->addDays($i);
            LeaveRequest::create([
                'user_id' => $user->id,
                'leave_type' => collect([LeaveType::Vacation, LeaveType::Sick, LeaveType::Emergency])->random()->value,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'days' => (int) $start->diffInDays($end) + 1,
                'reason' => 'Personal time off.',
                'work_covered_by' => $staff->last()->name,
                'status' => LeaveStatus::Pending,
            ]);
        }

        // Approved upcoming leaves.
        foreach ($staff->slice(3, 4) as $i => $user) {
            $start = $today->copy()->addDays(2 + $i);
            $end = $start->copy()->addDays(($i % 3));
            LeaveRequest::create([
                'user_id' => $user->id,
                'leave_type' => collect([LeaveType::Vacation, LeaveType::Maternity, LeaveType::Bereavement])->random()->value,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'days' => (int) $start->diffInDays($end) + 1,
                'reason' => 'Approved leave.',
                'work_covered_by' => $staff->first()->name,
                'status' => LeaveStatus::Approved,
                'pay_status' => LeavePayStatus::WithPay->value,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);
        }
    }

    private function seedAnnouncements(User $admin): void
    {
        if (Announcement::exists()) {
            return;
        }

        Announcement::create([
            'user_id' => $admin->id,
            'title' => 'Quarterly Town Hall — Friday 3 PM',
            'body' => 'Join us for the Q2 town hall this Friday at 3 PM in the main conference room. We will cover company updates, recognition, and the roadmap ahead.',
            'is_pinned' => true,
            'is_published' => true,
        ]);

        Announcement::create([
            'user_id' => $admin->id,
            'title' => 'New Health Insurance Provider',
            'body' => 'Starting next month we are switching to a new HMO provider with expanded coverage. Details and enrollment forms will be shared via email.',
            'is_pinned' => false,
            'is_published' => true,
        ]);

        Announcement::create([
            'user_id' => $admin->id,
            'title' => 'Reminder: Update Your Government IDs',
            'body' => 'Please ensure your SSS, PhilHealth, Pag-IBIG, and TIN details are complete in your profile before the end of the month.',
            'is_pinned' => false,
            'is_published' => true,
        ]);
    }
}
