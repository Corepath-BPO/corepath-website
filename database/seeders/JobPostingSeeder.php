<?php

namespace Database\Seeders;

use App\Enums\ApplicationStatus;
use App\Models\Department;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class JobPostingSeeder extends Seeder
{
    /**
     * Seed sample job postings and applications for the Careers feature.
     */
    public function run(): void
    {
        $admin = User::where('is_admin', true)->first() ?? User::first();

        /** @var Collection<string, int> $departments */
        $departments = Department::pluck('id', 'name');
        $fallbackDepartmentId = $departments->first();

        $postings = [
            [
                'title' => 'Customer Support Representative',
                'department' => 'Operations',
                'location' => 'Manila',
                'employment_type' => 'Full-time',
                'is_published' => true,
                'closes_at' => null,
                'description' => $this->description(
                    intro: 'We are looking for a friendly, detail-oriented Customer Support Representative to join our growing operations team. You will be the first point of contact for our U.S.-based clients, handling inbound calls, emails, and chats with professionalism and care.',
                    duties: [
                        'Respond to customer inquiries via phone, email, and live chat within SLA targets',
                        'Troubleshoot account and billing issues, escalating complex cases when needed',
                        'Log every interaction accurately in our CRM',
                        'Collaborate with U.S. team leads during daily huddles',
                        'Identify recurring issues and suggest process improvements',
                    ],
                    requirements: [
                        'At least 1 year of customer service or call center experience',
                        'Excellent written and verbal English communication skills',
                        'Comfortable working U.S. business-hours shifts',
                        'Reliable internet connection and a quiet home or office workspace',
                        'Strong attention to detail and a positive, can-do attitude',
                    ],
                ),
            ],
            [
                'title' => 'Virtual Assistant',
                'department' => 'Operations',
                'location' => 'Remote',
                'employment_type' => 'Full-time',
                'is_published' => true,
                'closes_at' => null,
                'description' => $this->description(
                    intro: 'CorePathBPO is hiring a proactive Virtual Assistant to support busy property managers and small business owners with day-to-day administrative work. This is a great fit for someone who is organized, tech-savvy, and enjoys keeping other people\'s schedules running smoothly.',
                    duties: [
                        'Manage calendars, schedule appointments, and coordinate meetings',
                        'Draft and respond to routine emails on behalf of clients',
                        'Maintain organized digital filing systems and spreadsheets',
                        'Conduct research and prepare summary reports as requested',
                        'Assist with light bookkeeping and data entry tasks',
                    ],
                    requirements: [
                        '2+ years of administrative or virtual assistant experience',
                        'Proficiency with Google Workspace and Microsoft Office',
                        'Excellent time management and multitasking skills',
                        'Strong written English with great attention to detail',
                        'Prior experience supporting U.S.-based clients is a plus',
                    ],
                ),
            ],
            [
                'title' => 'Accounting Specialist',
                'department' => 'Finance',
                'location' => 'Cebu',
                'employment_type' => 'Full-time',
                'is_published' => true,
                'closes_at' => null,
                'description' => $this->description(
                    intro: 'We are seeking a meticulous Accounting Specialist to support bookkeeping, accounts payable/receivable, and financial reporting for our U.S. client portfolio. You will work closely with our Finance team to keep client books accurate and audit-ready.',
                    duties: [
                        'Process accounts payable and accounts receivable transactions',
                        'Reconcile bank statements and general ledger accounts monthly',
                        'Prepare financial reports and summaries for client review',
                        'Maintain accurate records in QuickBooks and other accounting platforms',
                        'Support month-end and year-end close processes',
                    ],
                    requirements: [
                        'Bachelor\'s degree in Accounting, Finance, or related field',
                        '2+ years of bookkeeping or accounting experience',
                        'Working knowledge of QuickBooks Online or Xero',
                        'Strong analytical skills and high attention to detail',
                        'Ability to handle sensitive financial data with discretion',
                    ],
                ),
            ],
            [
                'title' => 'IT Support Specialist',
                'department' => 'Information Technology',
                'location' => 'Manila',
                'employment_type' => 'Contract',
                'is_published' => true,
                'closes_at' => now()->addMonths(2)->toDateString(),
                'description' => $this->description(
                    intro: 'Join our IT team as a Support Specialist providing helpdesk and remote troubleshooting support to internal staff and client-facing systems. You will keep our people productive by resolving hardware, software, and connectivity issues quickly.',
                    duties: [
                        'Provide first- and second-line technical support via ticketing system, chat, and phone',
                        'Troubleshoot hardware, software, and network connectivity issues',
                        'Set up and maintain user accounts, workstations, and VPN access',
                        'Document recurring issues and maintain the internal knowledge base',
                        'Escalate unresolved incidents to senior IT staff',
                    ],
                    requirements: [
                        '1-2 years of IT helpdesk or technical support experience',
                        'Familiarity with Windows, macOS, and common SaaS tools',
                        'Basic understanding of networking concepts (VPN, DNS, DHCP)',
                        'Strong problem-solving skills and clear communication',
                        'Relevant certification (CompTIA A+, Network+) is a plus',
                    ],
                ),
            ],
            [
                'title' => 'Team Lead - Operations',
                'department' => 'Operations',
                'location' => 'Manila',
                'employment_type' => 'Full-time',
                'is_published' => true,
                'closes_at' => null,
                'description' => $this->description(
                    intro: 'CorePathBPO is looking for an experienced Operations Team Lead to coach and manage a team of customer support and back-office staff. You will own team performance, quality, and day-to-day floor management for one of our client accounts.',
                    duties: [
                        'Lead and mentor a team of 8-12 customer support agents',
                        'Monitor KPIs such as SLA adherence, quality scores, and attendance',
                        'Conduct coaching sessions and performance reviews',
                        'Partner with clients on process improvements and reporting',
                        'Handle escalations and act as a point of contact for the client',
                    ],
                    requirements: [
                        '2+ years of team lead or supervisory experience in a BPO setting',
                        'Proven track record of meeting performance targets',
                        'Strong coaching, conflict-resolution, and leadership skills',
                        'Comfortable presenting metrics and reports to clients',
                        'Flexibility to work shifting schedules aligned with U.S. time zones',
                    ],
                ),
            ],
            [
                'title' => 'Data Entry Specialist',
                'department' => 'Operations',
                'location' => 'Remote',
                'employment_type' => 'Part-time',
                'is_published' => false,
                'closes_at' => null,
                'description' => $this->description(
                    intro: 'We are building a pipeline of Data Entry Specialists to support upcoming client projects. This role focuses on accurately entering, verifying, and maintaining large volumes of client data across internal systems.',
                    duties: [
                        'Enter and update records accurately in client databases and spreadsheets',
                        'Verify data for completeness and correctness before submission',
                        'Flag discrepancies or missing information to the team lead',
                        'Maintain confidentiality of sensitive client data',
                        'Meet daily and weekly productivity targets',
                    ],
                    requirements: [
                        'High school diploma or equivalent; college coursework a plus',
                        'Fast and accurate typing skills (50+ WPM)',
                        'Proficiency with spreadsheets (Excel or Google Sheets)',
                        'Strong attention to detail and ability to work independently',
                        'Available for flexible part-time hours',
                    ],
                ),
            ],
        ];

        /** @var array<string, JobPosting> $created */
        $created = [];

        foreach ($postings as $posting) {
            $departmentId = $departments->get($posting['department'], $fallbackDepartmentId);

            $model = JobPosting::firstOrCreate(
                ['slug' => Str::slug($posting['title'])],
                [
                    'title' => $posting['title'],
                    'department_id' => $departmentId,
                    'location' => $posting['location'],
                    'employment_type' => $posting['employment_type'],
                    'description' => $posting['description'],
                    'banner_path' => null,
                    'is_published' => $posting['is_published'],
                    'published_at' => $posting['is_published'] ? now() : null,
                    'closes_at' => $posting['closes_at'],
                    'created_by' => $admin->id,
                ],
            );

            $created[$posting['title']] = $model;
        }

        $this->seedApplications($created);
    }

    /**
     * @param  array<string, JobPosting>  $postings
     */
    private function seedApplications(array $postings): void
    {
        $applications = [
            [
                'posting' => $postings['Customer Support Representative'],
                'full_name' => 'Maria Santos',
                'email' => 'maria.santos@example.com',
                'phone' => '+63 917 123 4567',
                'linkedin_url' => 'https://www.linkedin.com/in/mariasantos',
                'portfolio_url' => null,
                'expected_salary' => 'PHP 28,000/month',
                'available_from' => now()->addWeeks(2)->toDateString(),
                'status' => ApplicationStatus::New,
                'summary' => 'Experienced BPO professional. Skills: customer service, CRM, MS Office. 5 years experience.',
            ],
            [
                'posting' => $postings['Customer Support Representative'],
                'full_name' => 'Jonas Reyes',
                'email' => 'jonas.reyes@example.com',
                'phone' => '+63 918 234 5678',
                'linkedin_url' => 'https://www.linkedin.com/in/jonasreyes',
                'portfolio_url' => null,
                'expected_salary' => 'PHP 30,000/month',
                'available_from' => now()->addWeek()->toDateString(),
                'status' => ApplicationStatus::Reviewing,
                'summary' => 'Customer support specialist with call center background. Skills: technical support, ticketing systems, Zendesk. 4 years experience.',
            ],
            [
                'posting' => $postings['IT Support Specialist'],
                'full_name' => 'Angela Cruz',
                'email' => 'angela.cruz@example.com',
                'phone' => '+63 919 345 6789',
                'linkedin_url' => 'https://www.linkedin.com/in/angelacruz',
                'portfolio_url' => 'https://angelacruz.dev',
                'expected_salary' => 'PHP 35,000/month',
                'available_from' => now()->addDays(10)->toDateString(),
                'status' => ApplicationStatus::Shortlisted,
                'summary' => 'IT support professional. Skills: helpdesk support, networking, Windows/macOS administration, CompTIA A+. 3 years experience.',
            ],
        ];

        foreach ($applications as $application) {
            $resumePath = $this->generateResume($application['full_name'], $application['summary']);

            JobApplication::firstOrCreate(
                [
                    'email' => $application['email'],
                    'job_posting_id' => $application['posting']->id,
                ],
                [
                    'full_name' => $application['full_name'],
                    'phone' => $application['phone'],
                    'linkedin_url' => $application['linkedin_url'],
                    'portfolio_url' => $application['portfolio_url'],
                    'expected_salary' => $application['expected_salary'],
                    'available_from' => $application['available_from'],
                    'resume_path' => $resumePath,
                    'extracted_text' => $application['summary'],
                    'status' => $application['status'],
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'Mozilla/5.0 (Seeder)',
                ],
            );
        }
    }

    /**
     * Generate a small sample resume PDF and store it on the local disk.
     */
    private function generateResume(string $name, string $summary): string
    {
        $path = 'resumes/sample-'.Str::slug($name).'.pdf';

        if (! Storage::disk('local')->exists($path)) {
            $pdf = Pdf::loadHTML('<h1>'.$name.'</h1><p>'.$summary.'</p>')->output();

            Storage::disk('local')->put($path, $pdf);
        }

        return $path;
    }

    /**
     * Build a clean, well-formed HTML description for a job posting.
     *
     * @param  list<string>  $duties
     * @param  list<string>  $requirements
     */
    private function description(string $intro, array $duties, array $requirements): string
    {
        $dutiesList = collect($duties)->map(fn (string $item): string => "<li>{$item}</li>")->implode('');
        $requirementsList = collect($requirements)->map(fn (string $item): string => "<li>{$item}</li>")->implode('');

        return <<<HTML
            <p>{$intro}</p>
            <h2>What you'll do</h2>
            <ul>{$dutiesList}</ul>
            <h2>Requirements</h2>
            <ul>{$requirementsList}</ul>
            HTML;
    }
}
