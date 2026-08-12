<?php

namespace Database\Seeders;

use App\Enums\PolicyCategory;
use App\Models\CompanyPolicy;
use App\Models\CompanyProfile;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * A starter handbook: mission, vision, values, and the policies most companies
 * write first.
 *
 * The wording is deliberately generic. It is here so the pages have something
 * real to render and so HR has a draft to edit rather than a blank editor --
 * not as legal advice, and not as CorePath's actual policy.
 */
class CompanyPolicySeeder extends Seeder
{
    public function run(): void
    {
        if (CompanyPolicy::exists()) {
            $this->command?->info('Company policies: already written, leaving them alone.');

            return;
        }

        $author = User::query()->where('is_admin', true)->first();

        $this->seedProfile($author);

        foreach ($this->policies() as $position => $policy) {
            CompanyPolicy::create([
                ...$policy,
                'slug' => CompanyPolicy::uniqueSlug($policy['title']),
                'sort_order' => $position + 1,
                'is_published' => true,
                'user_id' => $author?->id,
            ]);
        }

        $this->command?->info('Company policies: '.count($this->policies()).' published.');
    }

    private function seedProfile(?User $author): void
    {
        $profile = CompanyProfile::current();

        if ($profile->hasContent()) {
            return;
        }

        $profile->update([
            'mission' => '<p>To help growing businesses build dependable offshore teams — and to give the people on those teams work worth staying for.</p>',
            'vision' => '<p>To be the partner our clients name first and the employer our people recommend to their friends.</p>',
            'core_values' => '<ul>'
                .'<li><strong>Ownership.</strong> We finish what we start and say so when we cannot.</li>'
                .'<li><strong>Candour.</strong> Bad news travels fast here, and nobody is punished for carrying it.</li>'
                .'<li><strong>Craft.</strong> The work goes out the way we would want it delivered to us.</li>'
                .'<li><strong>Respect.</strong> Every role in this company makes another role possible.</li>'
                .'</ul>',
            'updated_by' => $author?->id,
        ]);
    }

    /**
     * @return list<array{title: string, category: PolicyCategory, summary: string, body: string, effective_date: string}>
     */
    private function policies(): array
    {
        return [
            [
                'title' => 'Code of Conduct',
                'category' => PolicyCategory::Conduct,
                'summary' => 'How we treat each other, our clients, and the company\'s name.',
                'effective_date' => '2026-01-01',
                'body' => '<h2>What we expect</h2>'
                    .'<p>Everyone here is trusted to act honestly, treat colleagues and clients with respect, and protect the company\'s reputation in and out of the office.</p>'
                    .'<h2>In practice</h2>'
                    .'<ul>'
                    .'<li>Speak to colleagues the way you would want to be spoken to, in person and in writing.</li>'
                    .'<li>Declare anything that could look like a conflict of interest before it becomes one.</li>'
                    .'<li>Never share client information with anyone who does not need it to do their job.</li>'
                    .'<li>Do not accept gifts or favours from a client or supplier that could influence your work.</li>'
                    .'</ul>'
                    .'<h2>If something goes wrong</h2>'
                    .'<p>Raise it with your team lead or with HR. Reports made in good faith are taken seriously and are never held against the person who made them.</p>',
            ],
            [
                'title' => 'Anti-Harassment and Equal Opportunity',
                'category' => PolicyCategory::Conduct,
                'summary' => 'Harassment and discrimination have no place here, and every report is investigated.',
                'effective_date' => '2026-01-01',
                'body' => '<p>We hire, promote, and pay on the basis of the work. Age, sex, gender identity, religion, civil status, disability, and ethnicity play no part in any of those decisions.</p>'
                    .'<h2>Harassment</h2>'
                    .'<p>Unwelcome conduct that humiliates, intimidates, or offends a colleague is harassment, whether it happens in the office, on a call, or in a group chat. So is any suggestion that someone\'s job depends on tolerating it.</p>'
                    .'<h2>Reporting</h2>'
                    .'<p>Report it to HR directly. Reports are handled confidentially and investigated promptly, and retaliation against anyone who reports or takes part in an investigation is itself a dismissable offence.</p>',
            ],
            [
                'title' => 'Attendance and Punctuality',
                'category' => PolicyCategory::Attendance,
                'summary' => 'Shift times, clocking in and out, and what to do when you are running late.',
                'effective_date' => '2026-01-01',
                'body' => '<h2>Your shift</h2>'
                    .'<p>Your schedule is agreed with your team lead and is aligned with the client you support. Clock in through the portal at the start of your shift and clock out at the end of it — including your meal break.</p>'
                    .'<h2>Running late or absent</h2>'
                    .'<ul>'
                    .'<li>Tell your team lead as early as you can, and before your shift starts wherever possible.</li>'
                    .'<li>An absence of two consecutive days or more needs a medical certificate.</li>'
                    .'<li>Three days of absence without notice is treated as abandonment of post.</li>'
                    .'</ul>'
                    .'<h2>Corrections</h2>'
                    .'<p>If the clock shows something that did not happen — a missed punch, a shift you covered for someone else — raise it with HR the same week, while it is still easy to verify.</p>',
            ],
            [
                'title' => 'Leave and Time Off',
                'category' => PolicyCategory::LeaveAndBenefits,
                'summary' => 'How leave credits accrue, how to file, and how far ahead to ask.',
                'effective_date' => '2026-01-01',
                'body' => '<h2>Credits</h2>'
                    .'<p>Leave credits accrue monthly once you are regularised and are shown on your dashboard. Unused credits carry over unless you choose to cash them out.</p>'
                    .'<h2>Filing</h2>'
                    .'<ul>'
                    .'<li>File planned leave through the portal at least three working days ahead.</li>'
                    .'<li>Sick leave can be filed on the day, with a medical certificate for two days or more.</li>'
                    .'<li>Your team lead approves; HR records it against your credits.</li>'
                    .'</ul>'
                    .'<p>Statutory leave — maternity, paternity, solo parent, and bereavement — is granted on top of your credits under Philippine law.</p>',
            ],
            [
                'title' => 'Remote and Hybrid Work',
                'category' => PolicyCategory::Attendance,
                'summary' => 'When work from home is available, and what is expected while you are on it.',
                'effective_date' => '2026-03-01',
                'body' => '<p>Some roles can be performed away from the office. Whether yours is one of them is decided by your team lead together with the client you support.</p>'
                    .'<h2>While working remotely</h2>'
                    .'<ul>'
                    .'<li>Keep the same hours and the same responsiveness as you would in the office.</li>'
                    .'<li>You need a stable connection and a quiet place to take calls.</li>'
                    .'<li>Company equipment stays for company work, and client data stays off personal devices.</li>'
                    .'</ul>'
                    .'<p>Remote work can be paused at short notice when a client or a project needs the team on site.</p>',
            ],
            [
                'title' => 'Equipment and Asset Use',
                'category' => PolicyCategory::ItAndSecurity,
                'summary' => 'The laptops, headsets, and accounts issued to you, and what happens when you return them.',
                'effective_date' => '2026-01-01',
                'body' => '<p>Everything issued to you is recorded against your name and stays company property. You acknowledge each issuance in the portal when you receive it.</p>'
                    .'<ul>'
                    .'<li>Report damage, loss, or theft to IT the same day.</li>'
                    .'<li>Do not install software on a company machine without IT\'s go-ahead.</li>'
                    .'<li>Return every item on your last working day; anything outstanding is settled with your final pay.</li>'
                    .'</ul>'
                    .'<p>Reasonable personal use of a company laptop is fine. Anything illegal, or anything that puts client data at risk, is not.</p>',
            ],
            [
                'title' => 'Data Privacy and Information Security',
                'category' => PolicyCategory::ItAndSecurity,
                'summary' => 'How we handle client and employee data, and the habits that keep it safe.',
                'effective_date' => '2026-01-01',
                'body' => '<p>We hold personal data about employees and confidential information belonging to our clients. Both are handled under the Data Privacy Act of 2012 and under whatever the client contract requires, whichever is stricter.</p>'
                    .'<h2>Everyday rules</h2>'
                    .'<ul>'
                    .'<li>Use your own account. Never share a password, and turn on two-factor authentication where it is offered.</li>'
                    .'<li>Lock your screen when you step away.</li>'
                    .'<li>Do not copy client data to personal drives, personal email, or messaging apps.</li>'
                    .'<li>Report a suspected breach or a phishing attempt to IT immediately — speed matters more than certainty.</li>'
                    .'</ul>',
            ],
            [
                'title' => 'Health and Safety',
                'category' => PolicyCategory::HealthAndSafety,
                'summary' => 'Keeping the office safe, and what to do in an emergency.',
                'effective_date' => '2026-01-01',
                'body' => '<p>The office is maintained to be a safe place to work. Keep walkways clear, report anything broken or hazardous, and take your breaks — screen fatigue is a safety issue too.</p>'
                    .'<h2>In an emergency</h2>'
                    .'<ul>'
                    .'<li>Follow the evacuation route posted on your floor and assemble at the marked point.</li>'
                    .'<li>Report every accident or near miss to HR, however minor it looks.</li>'
                    .'<li>First aid kits and fire extinguishers are located at the pantry and near the main stairwell.</li>'
                    .'</ul>'
                    .'<p>Stay home if you are ill and could pass it on. Nobody is expected to come in sick.</p>',
            ],
            [
                'title' => 'Social Media and Public Communication',
                'category' => PolicyCategory::General,
                'summary' => 'Speaking about your work in public, and who speaks for the company.',
                'effective_date' => '2026-02-01',
                'body' => '<p>We are glad when people are proud of where they work. A few limits keep that from causing problems.</p>'
                    .'<ul>'
                    .'<li>Never post client names, client work, or anything from a client system.</li>'
                    .'<li>Photos taken inside the office should not show screens or whiteboards.</li>'
                    .'<li>Make it clear you are speaking for yourself, not for the company.</li>'
                    .'<li>Press and analyst enquiries go to management — nobody else speaks for CorePath.</li>'
                    .'</ul>',
            ],
            [
                'title' => 'Payroll, Overtime, and Reimbursements',
                'category' => PolicyCategory::Compensation,
                'summary' => 'Pay dates, how overtime is approved, and how to claim an expense back.',
                'effective_date' => '2026-01-01',
                'body' => '<h2>Pay</h2>'
                    .'<p>Salaries are released twice a month. Payslips are issued each pay period and show every deduction and government contribution.</p>'
                    .'<h2>Overtime</h2>'
                    .'<p>Overtime is approved in advance by your team lead. Hours worked without prior approval cannot be guaranteed for payment.</p>'
                    .'<h2>Reimbursements</h2>'
                    .'<p>Send receipts to HR within thirty days of the expense. Anything over ₱1,000 needs approval before you spend it.</p>',
            ],
        ];
    }
}
