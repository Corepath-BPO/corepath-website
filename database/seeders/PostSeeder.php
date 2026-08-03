<?php

namespace Database\Seeders;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PostTag;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Sample blog content, so the admin screens and the public blog can be judged
 * with something real in them.
 *
 * Between them these posts cover every state the UI has to render: featured,
 * plainly published, draft, and scheduled-for-later. Covers reuse the marketing
 * photos already in public/ rather than seeding uploads -- ImageStorage only
 * deletes paths under /storage/, so deleting a seeded post cannot take a site
 * photo with it.
 *
 * A seeder rather than a data migration: migrations run under RefreshDatabase,
 * so seeding there would hand every test a baseline of posts it never asked for.
 */
class PostSeeder extends Seeder
{
    /**
     * @var list<array{name: string, description: string}>
     */
    private const CATEGORIES = [
        [
            'name' => 'Offshore Staffing',
            'description' => 'How dedicated offshore teams are built, managed, and scaled.',
        ],
        [
            'name' => 'Operations',
            'description' => 'Running day-to-day work across time zones without losing control.',
        ],
        [
            'name' => 'Accounting & Finance',
            'description' => 'Bookkeeping, AP/AR, and financial reporting handled offshore.',
        ],
        [
            'name' => 'Construction Support',
            'description' => 'Back-office support for contractors, from takeoffs to compliance.',
        ],
    ];

    public function run(): void
    {
        $author = User::query()->where('is_admin', true)->oldest('id')->first()
            ?? User::query()->oldest('id')->first();

        if ($author === null) {
            $this->command?->warn('No user to attribute posts to — skipping PostSeeder.');

            return;
        }

        $categories = collect(self::CATEGORIES)->mapWithKeys(
            fn (array $category): array => [
                $category['name'] => PostCategory::firstOrCreate(
                    ['slug' => PostCategory::uniqueSlug($category['name'])],
                    ['name' => $category['name'], 'description' => $category['description']],
                ),
            ]
        );

        foreach ($this->posts() as $data) {
            $post = Post::firstOrCreate(
                ['slug' => $data['slug']],
                [
                    // A sample may name a guest writer instead, to show what a
                    // byline with no user account behind it looks like.
                    'user_id' => ($data['author_name'] ?? null) === null ? $author->id : null,
                    'author_name' => $data['author_name'] ?? null,
                    'title' => $data['title'],
                    'excerpt' => $data['excerpt'],
                    'body' => $data['body'],
                    'cover_path' => $data['cover_path'],
                    'cover_alt' => $data['cover_alt'],
                    'status' => $data['status'],
                    'published_at' => $data['published_at'],
                    'is_featured' => $data['is_featured'],
                    'meta_description' => $data['excerpt'],
                    'views' => $data['views'],
                ],
            );

            // Only wire up taxonomy on a post this seeder just created, so an
            // editor who reclassified a sample post keeps their change.
            if ($post->wasRecentlyCreated) {
                $post->categories()->sync(
                    collect($data['categories'])->map(fn (string $name): int => $categories[$name]->id)->all()
                );
                $post->tags()->sync(PostTag::idsForNames($data['tags']));
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function posts(): array
    {
        return [
            [
                'title' => 'What a dedicated offshore team actually costs',
                'slug' => 'what-a-dedicated-offshore-team-actually-costs',
                'excerpt' => 'The $8–$15 hourly rate covers more than salary. Here is everything folded into it, and what a comparable U.S. hire runs once you add it all up.',
                'cover_path' => '/services.jpg',
                'cover_alt' => 'A support specialist working at a desk',
                'categories' => ['Offshore Staffing'],
                'tags' => ['Pricing', 'Cost Savings', 'Hiring'],
                'status' => PostStatus::Published,
                'published_at' => now()->subDays(3),
                'is_featured' => true,
                'views' => 412,
                'body' => <<<'HTML'
                    <p>The first question almost every client asks is the simplest one: what does this cost? The honest answer is that the hourly rate is easy to quote and easy to misread, because it bundles in things a U.S. hire bills separately.</p>
                    <h2>What the hourly rate includes</h2>
                    <p>A dedicated team member at CorePathBPO runs between $8 and $15 an hour depending on the role and the experience level. That single number covers:</p>
                    <ul>
                        <li>Employee compensation and all government-mandated benefits</li>
                        <li>HMO healthcare coverage</li>
                        <li>Office space, desk, and utilities</li>
                        <li>Computer equipment and dual monitors</li>
                        <li>Fiber internet with Starlink backup and a power generator</li>
                        <li>HR, payroll, and administrative support</li>
                    </ul>
                    <p>There is no separate recruiting fee, no equipment invoice, and no annual benefits true-up.</p>
                    <h2>The comparison that matters</h2>
                    <p>Comparing $12 an hour against a $22 an hour U.S. wage understates the gap. The wage is only part of what a domestic hire costs you.</p>
                    <h3>A worked example</h3>
                    <p>Take an administrative coordinator at $45,000 a year. Add payroll taxes, health insurance, paid time off, workers' compensation, software licenses, and the square footage they occupy, and the fully loaded figure lands somewhere between $62,000 and $70,000. The same role staffed offshore, at every hour you actually need covered, comes in near $25,000.</p>
                    <blockquote>We replaced three U.S. positions with a dedicated offshore team and cut $130,000 in annual cost without sacrificing quality, response time, or control.</blockquote>
                    <h2>Where the model does not save you money</h2>
                    <p>It is worth being clear about the limits. Offshore staffing is a poor fit for work that requires physical presence, for roles that need a state license your team cannot hold, and for positions where the volume is genuinely five hours a week. Below roughly half a full-time role, the coordination overhead eats the savings.</p>
                    <hr>
                    <p>If you want a figure for a specific role rather than a range, <a href="/contact">tell us what you need covered</a> and we will put numbers against it.</p>
                    HTML,
            ],
            [
                'title' => 'Managing a team eight time zones away',
                'slug' => 'managing-a-team-eight-time-zones-away',
                'excerpt' => 'Distributed teams fail on communication long before they fail on skill. What actually works when your team starts their day as you end yours.',
                'cover_path' => '/how-it-works.jpg',
                'cover_alt' => 'A team collaborating in an office',
                'categories' => ['Operations', 'Offshore Staffing'],
                'tags' => ['Remote Work', 'Management', 'Communication'],
                'status' => PostStatus::Published,
                'published_at' => now()->subDays(9),
                'is_featured' => false,
                'views' => 268,
                'body' => <<<'HTML'
                    <p>Our teams work U.S. business hours, which removes most of the time-zone problem before it starts. But "most" is not "all", and the habits that make a distributed team work are worth naming.</p>
                    <h2>Write things down</h2>
                    <p>The single highest-return habit is writing decisions down where the team can find them. A decision made verbally in a call at 9am your time is a decision your team cannot act on, question, or remember accurately.</p>
                    <ol>
                        <li>Decide in the meeting</li>
                        <li>Write the decision in the shared doc before the call ends</li>
                        <li>Link to it when the question comes up again</li>
                    </ol>
                    <h2>Over-communicate context, not instructions</h2>
                    <p>A team that understands why a task matters will make sensible calls when the instructions run out. A team that only has instructions will stop and wait. Waiting costs a full day when you are asleep.</p>
                    <h3>The daily handoff</h3>
                    <p>A short written handoff at the end of each shift — what moved, what is blocked, what needs your input — is worth more than any status meeting. It takes ten minutes and it means you start your day knowing exactly where things stand.</p>
                    <blockquote>The team became part of our daily workflow quickly. We got reliable office-based support with the structure we could not get from freelance hiring.</blockquote>
                    <h2>Treat them as your team</h2>
                    <p>The single biggest predictor of whether an offshore team works out is whether the client treats them as employees or as a vendor. Invite them to the company meeting. Tell them when a deal closes. Give feedback directly. The teams that get included are the teams that stay.</p>
                    HTML,
            ],
            [
                'title' => 'Five back-office roles contractors should hand off first',
                'slug' => 'five-back-office-roles-contractors-should-hand-off-first',
                'author_name' => 'Marco Villanueva',
                'excerpt' => 'Construction firms tend to outsource the wrong things first. These five roles free up the most owner time for the least disruption.',
                'cover_path' => '/about-us.jpg',
                'cover_alt' => 'Construction plans on a desk',
                'categories' => ['Construction Support'],
                'tags' => ['Construction', 'Back Office', 'Delegation'],
                'status' => PostStatus::Published,
                'published_at' => now()->subDays(16),
                'is_featured' => false,
                'views' => 197,
                'body' => <<<'HTML'
                    <p>Most contracting firms we work with are owner-operated, and the owner is doing four jobs. The instinct is to hand off the most annoying work first. The better move is to hand off the work that is high-volume, rule-based, and does not require standing on a job site.</p>
                    <h2>1. Estimating support and takeoffs</h2>
                    <p>Quantity takeoffs from plans are precise, repetitive, and entirely remote-capable. A trained estimator can turn a set of drawings into a materials list overnight, so your bid is ready when you sit down in the morning.</p>
                    <h2>2. Accounts payable</h2>
                    <p>Subcontractor invoices, supplier statements, and lien waivers arrive constantly and follow the same rules every time. This is the clearest win in the list.</p>
                    <h2>3. Compliance and document chasing</h2>
                    <p>Certificates of insurance, W-9s, safety documentation, licence renewals. Nobody enjoys chasing these and everybody needs them current.</p>
                    <h2>4. Scheduling and dispatch coordination</h2>
                    <p>Confirming crews, rescheduling around weather, and keeping the calendar honest is a phone-and-keyboard job that runs well from anywhere.</p>
                    <h2>5. Customer follow-up</h2>
                    <p>Post-job check-ins, warranty scheduling, and review requests are the first things to slip when the day gets busy — and the things that most affect whether the next job comes in.</p>
                    <hr>
                    <p>Start with one. Get it working properly. Then add the next.</p>
                    HTML,
            ],
            [
                'title' => 'Closing the books faster with an offshore finance team',
                'slug' => 'closing-the-books-faster-with-an-offshore-finance-team',
                'excerpt' => 'A month-end close that drags into the third week is a staffing problem, not an accounting one. How to restructure the work so the numbers land on time.',
                'cover_path' => '/faq.jpg',
                'cover_alt' => 'Financial reports and a calculator',
                'categories' => ['Accounting & Finance'],
                'tags' => ['Bookkeeping', 'Month-End Close', 'Finance'],
                'status' => PostStatus::Published,
                'published_at' => now()->subDays(24),
                'is_featured' => false,
                'views' => 143,
                'body' => <<<'HTML'
                    <p>When a close takes three weeks, the reports arrive too late to act on. By the time you see that margin slipped, the quarter is half over.</p>
                    <h2>The close is usually late for one reason</h2>
                    <p>Not complexity — capacity. The same person doing daily AP and AR is the person reconciling accounts at month end, and the daily work does not stop just because the calendar rolled over.</p>
                    <h3>Splitting the work</h3>
                    <p>Give the recurring transactional work to a dedicated bookkeeper who does it every day, on schedule, with no competing priorities. Reconciliations then start from books that are already current instead of three weeks behind.</p>
                    <ul>
                        <li>Daily: invoice entry, bill coding, payment application</li>
                        <li>Weekly: bank and credit card reconciliation, AR follow-up</li>
                        <li>Monthly: accruals, schedules, and the reporting pack</li>
                    </ul>
                    <h2>What stays with you</h2>
                    <p>Judgment calls, approvals, and anything with signature authority stay in-house. Offshore finance support works because it removes the volume, not because it removes the oversight.</p>
                    <blockquote>The goal is not a cheaper close. It is a close that finishes early enough for the numbers to change a decision.</blockquote>
                    HTML,
            ],
            [
                'title' => 'Hiring in the Philippines: what actually predicts a good fit',
                'slug' => 'hiring-in-the-philippines-what-predicts-a-good-fit',
                'excerpt' => 'Résumés tell you less than you think. After several hundred placements, these are the signals that hold up.',
                'cover_path' => '/hero-bg.jpg',
                'cover_alt' => 'A candidate in an interview',
                'categories' => ['Offshore Staffing', 'Operations'],
                'tags' => ['Hiring', 'Recruiting', 'Philippines'],
                'status' => PostStatus::Published,
                'published_at' => now()->subDays(38),
                'is_featured' => false,
                'views' => 321,
                'body' => <<<'HTML'
                    <p>The Philippines has a deep talent pool for English-language back-office work, which is a blessing and a problem: there are plenty of qualified candidates, so filtering matters more than sourcing.</p>
                    <h2>Signals that hold up</h2>
                    <h3>Written communication under mild pressure</h3>
                    <p>Ask a candidate to explain something they know well in five sentences, in writing, without preparation. This predicts day-to-day performance better than any credential on the page.</p>
                    <h3>Tenure over titles</h3>
                    <p>Three years in one seat says more than three impressive titles in three years. Offshore roles reward people who go deep on one client's business.</p>
                    <h3>Home setup and commute</h3>
                    <p>Practical, and frequently skipped. Our staff work from the office, so a two-hour commute each way is a retention risk regardless of how strong the interview was.</p>
                    <h2>Signals that do not</h2>
                    <ul>
                        <li>Typing speed, beyond a sane floor</li>
                        <li>Familiarity with your exact software — teachable in a week</li>
                        <li>Degree prestige</li>
                    </ul>
                    <hr>
                    <p>We handle sourcing and first-round screening, then you interview the shortlist. You make the hire — it is your team.</p>
                    HTML,
            ],
            [
                'title' => 'Building a support desk that customers do not dread',
                'slug' => 'building-a-support-desk-customers-do-not-dread',
                'excerpt' => 'Draft — notes on response-time targets, escalation paths, and the metrics that quietly make service worse.',
                'cover_path' => '/contact-us.jpg',
                'cover_alt' => 'A customer support specialist on a call',
                'categories' => ['Operations'],
                'tags' => ['Customer Support', 'Metrics'],
                'status' => PostStatus::Draft,
                'published_at' => null,
                'is_featured' => false,
                'views' => 0,
                'body' => <<<'HTML'
                    <p>Still drafting this one.</p>
                    <h2>Outline</h2>
                    <ul>
                        <li>Why average handle time makes service worse</li>
                        <li>First-contact resolution as the metric that matters</li>
                        <li>Designing an escalation path people actually use</li>
                        <li>Staffing to peak versus staffing to average</li>
                    </ul>
                    <p>Need to add the worked example from the Q3 numbers before this is publishable.</p>
                    HTML,
            ],
            [
                'title' => 'Your 2027 offshore staffing checklist',
                'slug' => 'your-2027-offshore-staffing-checklist',
                'excerpt' => 'Scheduled for the new year — a practical checklist for firms planning to add offshore capacity in the coming year.',
                'cover_path' => null,
                'cover_alt' => null,
                'categories' => ['Offshore Staffing'],
                'tags' => ['Planning', 'Checklist'],
                'status' => PostStatus::Published,
                'published_at' => now()->addDays(12),
                'is_featured' => false,
                'views' => 0,
                'body' => <<<'HTML'
                    <p>This post is scheduled and will appear on the public blog automatically once its publish date arrives.</p>
                    <h2>Before you hire</h2>
                    <ol>
                        <li>Write down the ten tasks that eat the most owner time</li>
                        <li>Mark which of them need physical presence — those stay</li>
                        <li>Group the rest into one coherent role, not a grab bag</li>
                        <li>Decide who on your side will answer that person's questions</li>
                    </ol>
                    <h2>In the first month</h2>
                    <p>Expect to spend real time training. The firms that get the most out of an offshore hire are the ones that treated month one as onboarding rather than as production.</p>
                    HTML,
            ],
        ];
    }
}
