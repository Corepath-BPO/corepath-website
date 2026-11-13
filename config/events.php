<?php

/*
|--------------------------------------------------------------------------
| Trade Show
|--------------------------------------------------------------------------
|
| The show CorePathBPO is exhibiting at, its page at /ibs2027, and the banner
| the public site carries around it. One show at a time: when the next one is
| booked, rewrite this entry rather than adding a second.
|
| Dates drive everything. From 'banner_from' the site-wide banner invites
| visitors to meet us; during the show it says we are there now; after
| 'ends_on' it turns into a "missed us?" follow-up, and after
| 'follow_up_until' it disappears. The page's eyebrow and primary call to
| action follow the same three phases. Nobody has to remember to switch it.
|
| Nothing shows until 'published' is true: /ibs2027 and its form answer 404,
| the banner stays off, and the page is left out of the sitemap. It is set by
| TRADE_SHOW_PUBLISHED in .env, so a local copy can preview the page while
| production stays dark. Hold it at false until the show has been approved.
|
| 'booth', 'venue', 'hall' and 'offer' may be null. The page leaves out
| whatever is null, so it never prints a placeholder.
|
*/

return [

    'show' => [
        'published' => (bool) env('TRADE_SHOW_PUBLISHED', false),

        'name' => "NAHB International Builders' Show",
        'short_name' => 'IBS 2027',
        // The heading of the corner card the rest of the site carries.
        'banner_label' => "NAHB International Builders' Show (IBS) 2027",
        'website' => 'https://www.buildersshow.com',
        'city' => 'Las Vegas',
        'venue' => 'Las Vegas Convention Center',
        'hall' => 'West Hall',
        'booth' => 'W4963',

        'starts_on' => '2027-02-02',
        'ends_on' => '2027-02-04',
        'banner_from' => '2026-11-01',
        'follow_up_until' => '2027-03-06',

        // e.g. ['heading' => 'Free sample takeoff', 'text' => 'Bring a plan set...']
        'offer' => null,

        // The CoreSched page a visitor books a meeting on, in person at the
        // booth or online. Every meeting button on the page goes straight to
        // it; while null they open the page's own request form instead.
        'booking_url' => 'https://coresched.com/book/corepathbpocom/nahb-internation-builders-show-2027',

        'hero' => [
            'headline' => 'Build More.',
            // Printed in the brand green, on its own line.
            'highlight' => 'Hire Smarter.',
            'subheading' => "Meet CorePathBPO at the 2027 NAHB International Builders' Show",
            'heading' => 'Expand Your Construction Team Without the Traditional Hiring Costs',
            'paragraphs' => [
                'Your construction business needs capable people to keep projects moving. But finding qualified employees, managing growing workloads, and controlling overhead can be challenging.',
                'CorePathBPO helps U.S. builders, general contractors, remodelers, and construction companies expand their teams through dedicated, office-based offshore professionals in the Philippines.',
                'Our employees work exclusively for your business, follow your processes, use your systems, and align their schedules with your U.S. operations.',
                'Whether you need full-time or part-time support, we help you build the team your business needs.',
            ],
            'secondary_cta' => 'Explore Our Construction Staffing Solutions',
            'secondary_href' => '/services/construction-offshore-staffing',
        ],

        // What changes with the calendar: the eyebrow over the headline and
        // the primary call to action, wherever it appears on the page.
        'phases' => [
            'upcoming' => [
                'eyebrow' => 'Meet us in Las Vegas',
                'primary_cta' => 'Book a Meeting at IBS 2027',
            ],
            'live' => [
                'eyebrow' => 'We are at the show now',
                'primary_cta' => 'Visit Booth W4963 / Request a Consultation',
            ],
            'past' => [
                'eyebrow' => 'Missed us at the show?',
                'primary_cta' => 'Continue the Conversation — Schedule a Consultation',
            ],
        ],

        'stats' => [
            ['value' => '60–70%', 'label' => 'Potential labor cost savings'],
            ['value' => 'U.S. Hours', 'label' => 'Aligned work schedules'],
            ['value' => 'Full / Part', 'label' => 'Flexible staffing options'],
        ],

        'capacity' => [
            'heading' => 'Construction Companies Need More Than Additional Labor. They Need Capacity.',
            'paragraphs' => [
                'As your construction business grows, your office team can become overwhelmed by estimating requests, project documentation, vendor coordination, accounting tasks, and administrative responsibilities.',
                'These challenges can slow down your operations and take valuable time away from managing projects and serving customers.',
                'What if you could expand your team without significantly increasing your labor costs?',
                'With CorePathBPO, you can delegate suitable office-based responsibilities to dedicated offshore professionals while maintaining control over your operations.',
            ],
            'benefits_heading' => 'More Time for What Matters',
            'benefits' => [
                'Reduce estimating and administrative backlogs.',
                'Support project managers with day-to-day coordination.',
                'Improve documentation and reporting consistency.',
                'Give your U.S. team more time for clients, projects, and business development.',
                'Expand staffing capacity with a more flexible cost structure.',
            ],
        ],

        // Card photos are Unsplash images, free under the Unsplash licence.
        'roles' => [
            'heading' => 'Construction Roles We Can Support',
            'items' => [
                [
                    'title' => 'Construction Estimators & Quantity Takeoff Specialists',
                    'text' => 'Support your estimating process with material quantity takeoffs, bid preparation, estimate documentation, supplier pricing coordination, and cost tracking.',
                    'href' => '/services/construction-estimator',
                    'image' => '/photo-construction-estimator-card.jpg',
                    'image_alt' => 'Construction plans and blueprints on a desk',
                ],
                [
                    'title' => 'Construction Project Coordinators',
                    'text' => 'Keep project information organized through scheduling support, subcontractor communication, project documentation, purchase order tracking, and progress reporting.',
                    'href' => '/services/project-coordinator',
                    'image' => '/photo-project-coordinator-card.jpg',
                    'image_alt' => 'A construction crew reviewing a job site',
                ],
                [
                    'title' => 'CAD & Drafting Support',
                    'text' => 'Access professionals who can assist with drafting, drawing revisions, technical documentation, and design-related production tasks within their qualifications and assigned scope.',
                    'href' => '/services/offshore-cad-drafting',
                    'image' => '/photo-offshore-cad-drafting-card.jpg',
                    'image_alt' => 'Hands sketching technical drawings',
                ],
                [
                    'title' => 'Construction Accounting & Bookkeeping',
                    'text' => 'Support your financial operations with accounts payable, accounts receivable, invoice processing, job-cost tracking, reconciliations, and financial reporting.',
                    'href' => '/services/offshore-bookkeeper',
                    'image' => '/photo-accounting-card.jpg',
                    'image_alt' => 'Tax forms and a calculator on a desk',
                ],
                [
                    'title' => 'Administrative & Operations Support',
                    'text' => 'Reduce office workload with document management, data entry, scheduling, customer communication, vendor coordination, and general administrative support.',
                    'href' => null,
                    'image' => '/ibs-role-admin.jpg',
                    'image_alt' => 'Paperwork and a laptop on an office desk',
                ],
            ],
            'other' => [
                'image' => '/photo-construction-card.jpg',
                'heading' => 'Need a different construction support role?',
                'text' => "Tell us what your business needs. We'll help assess whether the position is suitable for dedicated offshore staffing.",
                'cta' => 'Discuss Your Staffing Requirements',
            ],
        ],

        'model' => [
            'heading' => 'Your Dedicated Offshore Employee. Your Team. Your Processes.',
            'paragraphs' => [
                'CorePathBPO is not a traditional task-based virtual assistant service.',
                'We provide dedicated employees who work exclusively for your business as an extension of your existing team.',
                'You direct their day-to-day work, set priorities, establish procedures, and manage performance expectations.',
                'CorePathBPO handles the employment administration and office infrastructure that support your offshore employee.',
            ],
            'reasons_heading' => 'Why Construction Companies Choose This Model',
            'reasons' => [
                ['title' => 'Dedicated Staff', 'text' => 'Your employee works exclusively for your company rather than dividing time among multiple clients.'],
                ['title' => 'Office-Based Operations', 'text' => 'Employees work from our managed office in the Philippines, with local supervision and administrative support.'],
                ['title' => 'U.S. Business-Hour Alignment', 'text' => 'Your offshore employee follows an agreed schedule aligned with your U.S. operations.'],
                ['title' => 'Your Systems and Processes', 'text' => 'Your employee works within the software, workflows, communication platforms, and reporting requirements you establish.'],
                ['title' => 'Full-Time or Part-Time Options', 'text' => 'Build staffing capacity based on your workload, business needs, and available role arrangements.'],
                ['title' => 'Potential Labor Cost Savings', 'text' => 'Depending on the role and comparison assumptions, offshore staffing may reduce labor costs by approximately 60–70% compared with hiring an equivalent U.S.-based employee.'],
            ],
        ],

        'team' => [
            'heading' => 'Meet the Professionals Behind CorePathBPO',
            'subheading' => 'Real People. Real Qualifications. Dedicated to Your Business.',
            'paragraphs' => [
                'Our offshore staffing model connects U.S. businesses with professionals working from our office in the Philippines.',
                'Meet members of our team supporting construction-related operations, including estimating, quantity takeoffs, project coordination, and technical documentation.',
            ],
            'spotlight' => [
                'label' => 'Employee Spotlight: Construction Estimator & Project Coordinator',
                // Point this at the estimator's own spotlight once it is published.
                'href' => '/spotlight',
            ],
            'tour' => [
                'label' => 'Watch Our Office Tour',
                'text' => 'See the people, work environment, and infrastructure behind our services.',
                // Swap for the office tour video once it is uploaded.
                'href' => '/life-at-corepath',
            ],
        ],

        'accountability' => [
            'heading' => 'How We Help Keep Your Offshore Team Accountable',
            'paragraphs' => [
                'We understand that hiring an employee in another country raises important questions.',
                'How do you know the employee is working? How do you communicate? Who supervises attendance? What happens if there is an internet or power interruption?',
                'CorePathBPO is structured to address these operational concerns.',
            ],
            'items' => [
                ['title' => 'Attendance and Office Supervision', 'text' => 'Employees work from our managed office environment. Attendance records and local supervision provide additional oversight.'],
                ['title' => 'Direct Communication', 'text' => 'Your employee communicates through your preferred business platforms, such as Microsoft Teams, email, or other approved systems.'],
                ['title' => 'Performance Visibility', 'text' => 'You can establish daily deliverables, task assignments, progress reports, and performance scorecards using your existing tools.'],
                ['title' => 'Reliable Office Infrastructure', 'text' => 'Our Philippine office is supported by fiber internet, Starlink backup connectivity, and generator power to help reduce operational interruptions.'],
                ['title' => 'Data Access and Confidentiality', 'text' => "Client access permissions, confidentiality requirements, and information-handling procedures should be defined during onboarding according to your company's security requirements."],
            ],
            'closing' => 'You maintain control over the work. We provide the environment and employment support behind it.',
        ],

        'savings' => [
            'heading' => 'How Much Could Your Construction Business Save?',
            'paragraphs' => [
                'Hiring additional U.S.-based office staff can involve salary, payroll taxes, benefits, equipment, and other employment-related costs.',
                'Dedicated offshore staffing offers an alternative cost structure.',
                "CorePathBPO's estimated labor cost savings can reach approximately 60–70% for suitable roles, depending on the position, compensation benchmarks, and services included.",
            ],
            'request_heading' => 'Request Your Personalized Staffing Cost Comparison',
            'request_text' => "Tell us which position you're considering, and we'll help you compare the potential cost of a U.S.-based employee with a dedicated offshore staffing arrangement.",
            'cta' => 'Get My Free Staffing Cost Comparison',
            'disclaimer' => 'Illustrative savings are estimates, not guarantees. Actual costs vary by role, experience, schedule, and service requirements.',
        ],

        'steps' => [
            'heading' => 'How to Build Your Offshore Construction Team',
            'items' => [
                ['title' => 'Discuss Your Staffing Needs', 'text' => 'We learn about your company, the role you need, and the tasks you want to delegate.'],
                ['title' => 'Recruitment and Screening', 'text' => 'CorePathBPO identifies and screens candidates based on the qualifications and requirements you establish.'],
                ['title' => 'Interview and Select', 'text' => 'You interview qualified candidates and decide who best fits your business.'],
                ['title' => 'Onboarding and Integration', 'text' => 'We coordinate the office setup, employment administration, and onboarding requirements while you introduce your systems and processes.'],
                ['title' => 'Ongoing Operations', 'text' => 'Your employee works with your team, while CorePathBPO provides local administrative, HR, and infrastructure support.'],
            ],
        ],

        // Also published as this page's FAQPage schema (config/seo.php).
        'faq' => [
            'heading' => 'Frequently Asked Questions',
            'items' => [
                ['question' => 'Can I hire an offshore employee part-time?', 'answer' => 'Yes. CorePathBPO offers full-time and part-time staffing options, depending on the role and agreed work arrangement.'],
                ['question' => 'Will my offshore employee work during U.S. business hours?', 'answer' => 'Yes. We can arrange schedules aligned with your U.S. business hours.'],
                ['question' => 'Will the employee work for other clients?', 'answer' => 'No. Under our dedicated staffing model, the employee works exclusively for your business.'],
                ['question' => "Who manages the employee's daily responsibilities?", 'answer' => "You manage the employee's work priorities, assignments, and deliverables. CorePathBPO provides local employment administration and office support."],
                ['question' => 'Can offshore employees use our construction software?', 'answer' => 'Employees can work with your approved systems and software, subject to licensing, training, qualifications, and access permissions.'],
                ['question' => 'Can I start with one employee?', 'answer' => 'Yes. You can begin with one dedicated employee and expand your offshore team as your needs grow.'],
                ['question' => 'What if I am not attending IBS 2027?', 'answer' => 'You can still schedule a virtual consultation to discuss your construction staffing needs.'],
            ],
        ],

        'closing' => [
            'heading' => "Let's Meet at IBS 2027",
            'subheading' => 'Your Next Construction Team Member Could Be Working From Our Office in the Philippines.',
            'text' => "We're looking forward to meeting builders, contractors, and construction industry professionals at the 2027 NAHB International Builders' Show.",
            'pitch' => "Let's discuss how dedicated offshore staffing could help your construction business increase capacity, reduce administrative workload, and manage staffing costs.",
            'booth_cta' => 'Schedule a Meeting at Booth W4963',
            'virtual_cta' => 'Request a Virtual Consultation',
            'cant_attend' => "Can't attend the show? We would still love to connect.",
        ],

        'form' => [
            'booth' => [
                'tab' => 'Meet at IBS',
                'heading' => 'Schedule a Meeting at Booth W4963',
                'text' => 'Meet our team in Las Vegas, February 2–4, 2027.',
                'submit' => 'Request My Booth Meeting',
            ],
            'call' => [
                'tab' => 'Virtual Consultation',
                'heading' => 'Request a Virtual Consultation',
                'text' => 'Not at the show? Tell us about your company, then pick a time for a video call.',
                'submit' => 'Continue to Pick a Time',
            ],
        ],

        'disclaimer' => 'CorePathBPO.com Corp is an exhibitor at IBS 2027. This is an independent exhibitor promotional page and is not an official NAHB event website.',
    ],

];
