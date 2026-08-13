<?php

namespace Database\Seeders;

use App\Models\Kpi;
use App\Models\Position;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * A scorecard for every seeded position.
 *
 * Every position rather than a representative few: DemoSeeder drops each
 * employee into a random position within their department, so a partial set
 * would leave most of the demo staff with nothing to be reviewed against and
 * the review queue mostly empty.
 *
 * Each set totals 100%. The application deliberately does not enforce that --
 * a scorecard is built one KPI at a time and cannot be refused for being
 * incomplete -- so the seeded data is where the intended shape is shown.
 */
class KpiSeeder extends Seeder
{
    public function run(): void
    {
        if (Kpi::exists()) {
            $this->command?->info('KPIs: already defined, leaving them alone.');

            return;
        }

        $author = User::query()
            ->where('is_admin', true)
            ->whereJsonContains('module_access', 'hr')
            ->first()
            ?? User::query()->where('is_admin', true)->first();

        $seeded = 0;

        foreach ($this->scorecards() as $title => $kpis) {
            $position = Position::query()->where('title', $title)->first();

            if ($position === null) {
                continue;
            }

            foreach ($kpis as [$name, $target, $weight, $description]) {
                $position->kpis()->create([
                    'name' => $name,
                    'target' => $target,
                    'weight' => $weight,
                    'description' => $description,
                    'created_by' => $author?->id,
                ]);

                $seeded++;
            }
        }

        $this->command?->info("KPIs: {$seeded} seeded across ".count($this->scorecards()).' positions.');
    }

    /**
     * Position title => list of [name, target, weight, description].
     *
     * @return array<string, list<array{0: string, 1: string, 2: int, 3: string}>>
     */
    private function scorecards(): array
    {
        return [
            'Customer Support Specialist' => [
                ['Customer Satisfaction', '90% or higher', 30, 'Average CSAT across surveys returned for tickets you closed this month.'],
                ['Quality Assurance Score', '95% or higher', 25, 'Monthly average of the QA team\'s scored call and ticket audits.'],
                ['Average Handle Time', '8 minutes or less', 20, 'Mean time from opening a contact to closing it, excluding escalations.'],
                ['Schedule Adherence', '95% or higher', 15, 'Time logged on shift against time scheduled, including break windows.'],
                ['First Contact Resolution', '80% or higher', 10, 'Share of tickets closed without a follow-up contact from the client.'],
            ],
            'Team Leader' => [
                ['Team CSAT', '90% or higher', 25, 'Average customer satisfaction across everyone reporting to you.'],
                ['Team Quality Score', '95% or higher', 25, 'Average QA result across your team\'s audited contacts.'],
                ['Coaching Sessions Completed', '2 per agent per month', 20, 'Documented one-to-one coaching, logged with notes and an agreed action.'],
                ['Attrition', '5% or lower', 15, 'Voluntary departures from your team over the rolling quarter.'],
                ['Escalation Turnaround', 'Within 4 hours', 15, 'Time from an escalation reaching you to a decision being given.'],
            ],
            'Operations Manager' => [
                ['Service Level Agreement', '95% within target', 30, 'Contacts answered inside the contracted window across all queues.'],
                ['Client Retention', 'No account losses', 25, 'Accounts retained across the period, and renewals secured on time.'],
                ['Operating Cost per Contact', 'Within budget', 20, 'Cost to serve, measured against the approved operating plan.'],
                ['Staffing Coverage', '98% of shifts filled', 15, 'Rostered shifts actually covered, including approved backfills.'],
                ['Incident Reporting', 'Same-day for all majors', 10, 'Major incidents reported to the client on the day they occur.'],
            ],
            'QA Analyst' => [
                ['Audit Volume', '120 evaluations a month', 30, 'Completed and scored evaluations, spread across the agents assigned to you.'],
                ['Calibration Variance', 'Within 5 points', 25, 'Difference between your scores and the calibration session consensus.'],
                ['Feedback Turnaround', 'Within 48 hours', 25, 'Time from an audit being scored to the agent receiving the feedback.'],
                ['Dispute Rate', '5% or lower', 20, 'Share of your evaluations formally disputed and overturned.'],
            ],
            'QA Manager' => [
                ['Programme Coverage', 'Every agent monthly', 30, 'Agents receiving at least one scored evaluation each month.'],
                ['Calibration Cadence', 'Weekly, all analysts', 25, 'Calibration sessions held and minuted with the full analyst group.'],
                ['Quality Trend', 'Improving month on month', 25, 'Direction of the account-wide quality score across the quarter.'],
                ['Client Quality Reporting', 'Delivered by the 5th', 20, 'Monthly quality pack delivered to the client on schedule.'],
            ],
            'HR Officer' => [
                ['201 File Completeness', '98% complete', 30, 'Employee files with every required document present and current.'],
                ['Case Resolution Time', 'Within 5 working days', 25, 'Time from an employee raising a case to it being closed.'],
                ['Payroll Data Accuracy', 'Zero errors', 25, 'Attendance and adjustment data submitted to payroll without correction.'],
                ['Engagement Activities', '1 per month', 20, 'Employee engagement activities planned, run, and written up.'],
            ],
            'HR Manager' => [
                ['Attrition', '4% or lower monthly', 30, 'Voluntary departures across the company for the month.'],
                ['Time to Fill', '30 days or less', 25, 'Median days from an approved requisition to an accepted offer.'],
                ['Compliance Findings', 'Zero', 25, 'Findings raised in labour or statutory audits during the period.'],
                ['Employee Engagement Score', '80% or higher', 20, 'Result of the quarterly engagement survey.'],
            ],
            'Recruiter' => [
                ['Hires Closed', '6 a month', 30, 'Offers accepted for roles assigned to you.'],
                ['Time to Fill', '30 days or less', 25, 'Median days from requisition to accepted offer on your roles.'],
                ['Offer Acceptance Rate', '85% or higher', 25, 'Offers extended that were accepted.'],
                ['New Hire Retention', '90% past 90 days', 20, 'Your hires still employed at the end of their probationary period.'],
            ],
            'Accountant' => [
                ['Month-End Close', 'By the 5th working day', 30, 'Books closed and the trial balance issued within the close calendar.'],
                ['Reconciliation Accuracy', 'Zero unexplained variances', 30, 'Bank and ledger reconciliations completed with every variance explained.'],
                ['Statutory Filing', 'On or before the deadline', 25, 'BIR and other statutory returns filed on time.'],
                ['Audit Adjustments', '2 or fewer', 15, 'Adjusting entries raised by the external auditor.'],
            ],
            'Finance Manager' => [
                ['Budget Variance', 'Within 5%', 30, 'Actual spend against the approved budget for the period.'],
                ['Cash Flow Forecast Accuracy', 'Within 10%', 25, 'Forecast position against the actual close for the month.'],
                ['Reporting Timeliness', 'By the 7th working day', 25, 'Management accounts issued to the leadership team on schedule.'],
                ['Audit Findings', 'Zero material findings', 20, 'Material findings raised in internal or external audit.'],
            ],
            'Payroll Specialist' => [
                ['Payroll Accuracy', '99.5% or higher', 40, 'Payslips issued without a correction being needed afterwards.'],
                ['Payroll Timeliness', 'Every cut-off met', 30, 'Payroll released on or before every scheduled cut-off.'],
                ['Statutory Remittance', 'On time, every period', 20, 'SSS, PhilHealth, Pag-IBIG and withholding remitted by the deadline.'],
                ['Query Turnaround', 'Within 2 working days', 10, 'Time from a payroll query being raised to it being answered.'],
            ],
            'Technical Support' => [
                ['Ticket Resolution Rate', '90% or higher', 30, 'Tickets resolved without escalation to a second line.'],
                ['First Response Time', 'Within 30 minutes', 25, 'Time from a ticket arriving to the first substantive reply.'],
                ['Customer Satisfaction', '90% or higher', 25, 'Average CSAT across the tickets you closed.'],
                ['Knowledge Base Contributions', '2 articles a month', 20, 'New or materially revised articles published to the knowledge base.'],
            ],
            'Systems Administrator' => [
                ['System Uptime', '99.9% or higher', 35, 'Availability of the production systems in your care.'],
                ['Patch Compliance', '100% within 30 days', 25, 'Servers and endpoints patched inside the agreed window.'],
                ['Backup Verification', 'Weekly restore test', 20, 'Restores actually tested, not merely backups reported as successful.'],
                ['Incident Response Time', 'Within 1 hour', 20, 'Time from a major alert to an engineer actively working it.'],
            ],
            'IT Manager' => [
                ['Infrastructure Uptime', '99.9% or higher', 30, 'Availability across all production infrastructure.'],
                ['Security Incidents', 'Zero breaches', 30, 'Confirmed security breaches during the period.'],
                ['Project Delivery', 'On schedule', 20, 'Approved IT projects delivered against their agreed dates.'],
                ['IT Spend', 'Within budget', 20, 'Departmental spend against the approved budget.'],
            ],
        ];
    }
}
