<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Site Defaults
    |--------------------------------------------------------------------------
    |
    | These values are used as fallbacks for any page that does not define
    | its own SEO metadata. They are also used as the base for canonical
    | URLs and Open Graph / Twitter card image references.
    |
    | 'content_updated_at' is the <lastmod> a sitemap entry reports when the
    | page does not carry one of its own. It is a fixed date rather than
    | today's, because a lastmod that moves every day tells a crawler the
    | whole site changed every day and it stops being believed. Bump it when
    | the public pages are substantively rewritten.
    |
    */

    'defaults' => [
        'site_name' => 'CorePathBPO.com',
        'site_url' => env('APP_URL', 'https://corepathbpo.com'),
        'title' => 'CorePathBPO.com',
        'description' => 'Build a dedicated offshore team for your U.S. business with office space, equipment, IT infrastructure, and administrative support included.',
        'image' => '/logo.png',
        'content_updated_at' => '2026-08-26',
    ],

    /*
    |--------------------------------------------------------------------------
    | Organization Info
    |--------------------------------------------------------------------------
    |
    | Used to render the Organization JSON-LD block on every public page.
    | This is the canonical "knowledge graph" entry Google reads for the
    | brand — phone, address, social profiles, etc.
    |
    */

    'organization' => [
        'legal_name' => 'CorePathBPO.com Corp',
        'alternate_name' => 'CorePathBPO',
        'description' => 'CorePathBPO helps U.S. businesses build dedicated, office-based offshore teams supported by recruiting, HR, payroll, equipment, IT infrastructure, and local workplace management.',
        'email' => 'john@corepathbpo.com',
        'telephone' => '+1-281-545-7685',
        'address' => [
            'street' => '2/F Pormento Bldg, Fag St, Poblacion II',
            'locality' => 'Oroquieta City',
            'region' => 'Misamis Occidental',
            'postal_code' => '7207',
            'country' => 'PH',
        ],
        'area_served' => 'US',
        // Only profiles that are verifiably ours belong here: sameAs is how a
        // search engine decides which accounts speak for the brand.
        'same_as' => [
            'https://www.facebook.com/profile.php?id=61579484210731',
            'https://www.linkedin.com/company/corepathbpo-com-corp/',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Services (for /services Service schema)
    |--------------------------------------------------------------------------
    */

    /**
     * Mirrors the practice areas in resources/js/lib/marketing.ts. Keep the two
     * in step: this is what crawlers read as the offer catalog, so drift here
     * advertises services the page itself no longer lists.
     */
    'services' => [
        'Construction Support',
        'Accounting & Finance',
        'Customer Support & Operations',
    ],

    /*
    |--------------------------------------------------------------------------
    | FAQ (for /faq FAQPage schema)
    |--------------------------------------------------------------------------
    |
    | Mirrors the questions rendered in resources/js/pages/public/Faq.vue so
    | crawlers can read them as structured data. Keep the wording in sync
    | with the page; minor drift is tolerated but obvious mismatches hurt
    | trust signals.
    |
    | This block belongs to /faq alone. Repeating the same questions as FAQ
    | schema on other pages is what gets rich results withdrawn.
    |
    */

    'faq' => [
        ['question' => 'Is this outsourcing?', 'answer' => 'No. You get a dedicated employee who works exclusively for your business.'],
        ['question' => 'Who manages the employee?', 'answer' => 'You do. We provide HR, infrastructure, and support.'],
        ['question' => 'What happens if the employee leaves?', 'answer' => 'We handle replacement at no additional cost.'],
        ['question' => 'What are the working hours?', 'answer' => 'Working hours are aligned with your U.S. business hours.'],
        ['question' => 'How do you ensure reliability?', 'answer' => 'Our office setup includes fiber internet, Starlink backup, and a power generator.'],
        ['question' => 'How quickly can my team be up and running?', 'answer' => 'Most clients begin interviewing candidates within 1-2 weeks of consultation. Onboarding, workspace, and equipment setup typically takes another week so a fully integrated team is usually live within 3-4 weeks.'],
        ['question' => 'Can I scale my team up or down?', 'answer' => 'Yes. The CorePathBPO model is built for flexible scaling. You can add roles as you grow or adjust your team composition without long-term hiring friction.'],
        ['question' => 'What does the $8-$15 hourly rate include?', 'answer' => 'Employee compensation, government-mandated benefits, HMO healthcare coverage, office space, computer equipment, IT infrastructure, and HR/admin support — all bundled into the fixed rate.'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Per-Route Metadata
    |--------------------------------------------------------------------------
    |
    | Keyed by route name. Any value omitted here falls back to the default
    | above. To add SEO for a new public page, give the route a name in
    | routes/web.php and add an entry to this array.
    |
    | The optional 'sitemap' key controls sitemap inclusion and priority:
    |   include => bool (default true)
    |   priority => float 0.0–1.0
    |   changefreq => 'daily' | 'weekly' | 'monthly' | etc.
    |   lastmod => 'YYYY-MM-DD' (defaults to defaults.content_updated_at)
    |   include_when_config => config key that must be non-empty for the page
    |                          to be listed, for a page that is only published
    |                          once there is something to put on it
    |
    | 'breadcrumb' gives the page its place in the trail: the label it is
    | called, and the route name of the page above it. The label has to match
    | the breadcrumb the page itself displays — the two are read together.
    |
    | 'service' renders the one Service the page sells, as structured data.
    | The full offer catalog stays on /services; a commercial page describes
    | only itself.
    |
    | 'noindex' keeps the page out of the index (and out of the sitemap).
    |
    */

    'pages' => [

        'home' => [
            'title' => 'Offshore Teams for Construction & Property Management | CorePathBPO',
            'description' => 'CorePathBPO staffs U.S. construction, property management, and home-services companies with dedicated office-based employees working your U.S. business hours.',
            // No breadcrumb: the homepage is the root of every trail and never
            // an item in one.
            'sitemap' => ['priority' => 1.0, 'changefreq' => 'weekly'],
        ],

        'about' => [
            'title' => 'About | CorePathBPO',
            'description' => 'CorePathBPO.com Corp helps small and mid-sized U.S. businesses build dedicated offshore teams without the cost and complexity of traditional hiring.',
            'breadcrumb' => ['label' => 'About'],
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'monthly'],
        ],

        'services' => [
            'title' => 'Services | CorePathBPO',
            'description' => 'Dedicated offshore staff across three practice areas — construction support, accounting and finance, and customer support and operations — fully supported by CorePathBPO.',
            'breadcrumb' => ['label' => 'Services'],
            'sitemap' => ['priority' => 0.9, 'changefreq' => 'monthly'],
        ],

        'services.property-management' => [
            'title' => 'Property Management Offshore Staffing | CorePathBPO',
            'description' => 'Build a dedicated offshore property management team for leasing, maintenance, accounting, applications, renewals, and resident support. Office-based professionals working U.S. hours.',
            'breadcrumb' => ['label' => 'Property Management', 'parent' => 'services'],
            'service' => [
                'name' => 'Property Management Offshore Staffing',
                'service_type' => 'Dedicated offshore property management staffing',
                'audience' => 'Property management companies',
            ],
            'sitemap' => ['priority' => 0.9, 'changefreq' => 'monthly'],
        ],

        'services.construction' => [
            'title' => 'Construction Offshore Staffing Services | CorePathBPO',
            'description' => 'Build an offshore construction support team for estimating, project coordination, and CAD drafting — dedicated offshore AutoCAD drafters, CAD technicians, and estimators working U.S. hours.',
            'breadcrumb' => ['label' => 'Construction', 'parent' => 'services'],
            'service' => [
                'name' => 'Construction Offshore Staffing',
                'service_type' => 'Dedicated offshore construction support staffing',
                'audience' => 'Construction companies',
            ],
            'sitemap' => ['priority' => 0.9, 'changefreq' => 'monthly'],
        ],

        'services.home-services' => [
            'title' => 'Home Services Offshore Staffing | CorePathBPO',
            'description' => 'Build a dedicated offshore team for scheduling, dispatch, work orders, customer service, invoicing, estimating, and administrative support. U.S.-hour coverage.',
            'breadcrumb' => ['label' => 'Home Services', 'parent' => 'services'],
            'service' => [
                'name' => 'Home Services Offshore Staffing',
                'service_type' => 'Dedicated offshore home services staffing',
                'audience' => 'Home services companies',
            ],
            'sitemap' => ['priority' => 0.9, 'changefreq' => 'monthly'],
        ],

        'services.accounting' => [
            'title' => 'Dedicated Offshore Accounting Staff for U.S. Accounting Firms | CorePathBPO',
            'description' => 'Hire dedicated offshore bookkeepers and accounting support staff in the Philippines. Office-based teams, U.S. hours, and cost-efficient staffing.',
            'breadcrumb' => ['label' => 'Accounting', 'parent' => 'services'],
            'service' => [
                'name' => 'Accounting Offshore Staffing',
                'service_type' => 'Dedicated offshore accounting staffing',
                'audience' => 'CPA firms, accounting firms, and bookkeeping companies',
            ],
            'sitemap' => ['priority' => 0.9, 'changefreq' => 'monthly'],
        ],

        'roles.construction-estimator' => [
            'title' => 'Hire an Offshore Construction Estimator | CorePathBPO',
            'description' => 'Hire a dedicated offshore construction estimator for plan review, quantity takeoffs, cost estimates, bid coordination, and subcontractor outreach.',
            'breadcrumb' => ['label' => 'Construction Estimator', 'parent' => 'services'],
            'service' => [
                'name' => 'Offshore Construction Estimator Staffing',
                'service_type' => 'Dedicated offshore construction estimator staffing',
                'audience' => 'Construction companies',
            ],
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'monthly'],
        ],

        'roles.offshore-cad-drafting' => [
            'title' => 'Offshore CAD Drafting Services | Hire an AutoCAD Drafter | CorePathBPO',
            'description' => 'Hire a dedicated offshore AutoCAD drafter or CAD technician for 2D drawings, architectural and civil drafting, revisions, and as-builts — working your CAD standards and U.S. hours.',
            'breadcrumb' => ['label' => 'CAD & Drafting', 'parent' => 'services'],
            'service' => [
                'name' => 'Offshore CAD Drafting Staffing',
                'service_type' => 'Dedicated offshore CAD and drafting staffing',
                'audience' => 'Construction, architectural, and engineering companies',
            ],
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'monthly'],
        ],

        'roles.project-coordinator' => [
            'title' => 'Hire an Offshore Project Coordinator | CorePathBPO',
            'description' => 'Hire a dedicated offshore project coordinator for scheduling, documentation, purchase orders, change orders, reports, and project follow-up.',
            'breadcrumb' => ['label' => 'Project Coordinator', 'parent' => 'services'],
            'service' => [
                'name' => 'Offshore Project Coordinator Staffing',
                'service_type' => 'Dedicated offshore project coordinator staffing',
                'audience' => 'Construction and home services companies',
            ],
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'monthly'],
        ],

        'roles.work-order-coordinator' => [
            'title' => 'Hire an Offshore Work Order Coordinator | CorePathBPO',
            'description' => 'Hire an offshore work order coordinator for customer communication, scheduling, dispatch, vendor follow-up, and maintenance tracking.',
            'breadcrumb' => ['label' => 'Work Order Coordinator', 'parent' => 'services'],
            'service' => [
                'name' => 'Offshore Work Order Coordinator Staffing',
                'service_type' => 'Dedicated offshore work order coordinator staffing',
                'audience' => 'Property management and home services companies',
            ],
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'monthly'],
        ],

        'roles.offshore-bookkeeper' => [
            'title' => 'Hire a Dedicated Offshore Bookkeeper | CorePathBPO',
            'description' => 'Hire a dedicated offshore bookkeeper for reconciliations, accounts payable, receivables, transaction recording, and monthly financial reporting.',
            'breadcrumb' => ['label' => 'Bookkeeper', 'parent' => 'services'],
            'service' => [
                'name' => 'Offshore Bookkeeping Staffing',
                'service_type' => 'Dedicated offshore bookkeeping staffing',
                'audience' => 'Small and mid-sized U.S. businesses',
            ],
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'monthly'],
        ],

        'roles.senior-accountant' => [
            'title' => 'Hire an Offshore Senior Accountant | CorePathBPO',
            'description' => 'Hire an offshore senior accountant for month-end close, reconciliations, financial statements, variance analysis, controls, and management reporting.',
            'breadcrumb' => ['label' => 'Senior Accountant', 'parent' => 'services'],
            'service' => [
                'name' => 'Offshore Senior Accountant Staffing',
                'service_type' => 'Dedicated offshore senior accountant staffing',
                'audience' => 'Small and mid-sized U.S. businesses',
            ],
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'monthly'],
        ],

        'roles.executive-assistant' => [
            'title' => 'Hire a Dedicated Offshore Executive Assistant | CorePathBPO',
            'description' => 'Hire a dedicated offshore executive assistant for calendar management, email organization, documents, reporting, research, and executive follow-up.',
            'breadcrumb' => ['label' => 'Executive Assistant', 'parent' => 'services'],
            'service' => [
                'name' => 'Offshore Executive Assistant Staffing',
                'service_type' => 'Dedicated offshore executive assistant staffing',
                'audience' => 'Business owners and executives',
            ],
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'monthly'],
        ],

        'how-it-works' => [
            'title' => 'How Offshore Staffing Works | CorePathBPO',
            'description' => 'See how CorePathBPO defines your role, recruits candidates, coordinates interviews, establishes employment, supports onboarding, and manages ongoing offshore staffing.',
            'breadcrumb' => ['label' => 'How It Works'],
            // The questions about the process. The questions about the rate
            // belong to /faq; neither set is published twice.
            'faq_config' => 'how-it-works.faqs',
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'monthly'],
        ],

        'pricing' => [
            'title' => 'Offshore Staffing Costs and Pricing | CorePathBPO',
            'description' => 'What offshore staffing costs with CorePathBPO — hourly client rates by role level, what the rate covers, and how it compares with a freelancer or a U.S. hire.',
            'breadcrumb' => ['label' => 'Pricing'],
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'monthly'],
        ],

        'case-studies' => [
            'title' => 'Offshore Staffing Case Studies | CorePathBPO',
            'description' => 'How U.S. businesses use dedicated offshore employees to add operational capacity, keep work moving during U.S. hours, and report on it consistently.',
            'breadcrumb' => ['label' => 'Case Studies'],
            // Listed only once there is a study to read. Until then the route
            // answers 404, and a sitemap must never point at one.
            'sitemap' => [
                'priority' => 0.7,
                'changefreq' => 'monthly',
                'include_when_config' => 'case-studies.entries',
            ],
        ],

        'security' => [
            'title' => 'Security, Reliability & Compliance | CorePathBPO',
            'description' => 'How CorePathBPO protects client data: NDAs, employee screening, managed devices, MFA and access control, backups, fiber and Starlink redundancy, generator power, and Philippine employment compliance.',
            'breadcrumb' => ['label' => 'Security & Compliance'],
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'monthly'],
        ],

        'faq' => [
            'title' => 'FAQ & Pricing | CorePathBPO',
            'description' => 'What offshore staffing costs and how CorePathBPO prices it — hourly client rates by role level, what the rate includes, setup fees, invoicing, and how it compares to a freelancer or a U.S. hire.',
            'breadcrumb' => ['label' => 'FAQ'],
            'faq_config' => 'seo.faq',
            'sitemap' => ['priority' => 0.7, 'changefreq' => 'monthly'],
        ],

        'cookie-policy' => [
            'title' => 'Cookie Policy | CorePathBPO',
            'description' => 'The cookies CorePathBPO uses on corepathbpo.com, what each category does, and how to change or withdraw your consent at any time.',
            'breadcrumb' => ['label' => 'Cookie Policy'],
            'sitemap' => ['priority' => 0.3, 'changefreq' => 'yearly'],
        ],

        'wall-of-fame' => [
            'title' => 'Wall of Fame | CorePathBPO',
            'description' => 'The people behind CorePathBPO — our Employees of the Month, Stars of the Month, and the colleagues we recognise for outstanding work.',
            'sitemap' => ['priority' => 0.6, 'changefreq' => 'monthly'],
        ],

        'spotlight' => [
            'title' => 'Employee Spotlight | CorePathBPO',
            'description' => 'Meet the people of CorePathBPO — the colleagues we feature, their roles, and the work they do for our clients.',
            'sitemap' => ['priority' => 0.6, 'changefreq' => 'monthly'],
        ],

        'life.index' => [
            'title' => 'Life at CorePath | CorePathBPO',
            'description' => 'Inside CorePathBPO — our people, our office, and the moments that make up a working year. Team events, celebrations, and everyday life on the floor.',
            'sitemap' => ['priority' => 0.7, 'changefreq' => 'monthly'],
        ],

        'community.index' => [
            'title' => 'Community Services | CorePathBPO',
            'description' => 'Corporate social responsibility at CorePathBPO — the outreach, donation drives, and community programmes we run in Oroquieta City and Misamis Occidental.',
            'sitemap' => ['priority' => 0.7, 'changefreq' => 'monthly'],
        ],

        'blog.index' => [
            'title' => 'Blog | CorePathBPO',
            'description' => 'Insights on offshore staffing, outsourcing, and building dedicated teams — written by the CorePathBPO team.',
            'breadcrumb' => ['label' => 'Blog'],
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'weekly'],
        ],

        'careers.index' => [
            'title' => 'Careers at CorePathBPO | Office-Based Jobs in Oroquieta City',
            'description' => 'Open roles at CorePathBPO — office-based positions in Oroquieta City supporting U.S. construction, property management, and home-services companies.',
            'breadcrumb' => ['label' => 'Careers'],
            'sitemap' => ['priority' => 0.7, 'changefreq' => 'weekly'],
        ],

        // The application wizard is the form behind a job posting, not a page
        // worth finding in a search result.
        'careers.apply.form' => [
            'title' => 'Apply | CorePathBPO Careers',
            'description' => 'Submit your application for an open CorePathBPO position.',
            'noindex' => true,
            'sitemap' => ['include' => false],
        ],

        'readiness-assessment' => [
            'title' => 'Offshore Readiness Assessment | CorePathBPO',
            'description' => 'A ten-question assessment of whether your business is ready for a dedicated offshore employee — processes, workload, management capacity, technology, and role readiness.',
            'breadcrumb' => ['label' => 'Readiness Assessment'],
            'sitemap' => ['priority' => 0.7, 'changefreq' => 'monthly'],
        ],

        'savings-calculator' => [
            'title' => 'Offshore Staffing Savings Calculator | CorePathBPO',
            'description' => 'Compare the estimated annual cost of a U.S.-based employee with a dedicated offshore professional supported by CorePathBPO — wages, payroll tax, benefits, and recruiting included.',
            'breadcrumb' => ['label' => 'Savings Calculator'],
            'sitemap' => ['priority' => 0.7, 'changefreq' => 'monthly'],
        ],

        'trade-show' => [
            'title' => 'Meet CorePathBPO at IBS 2027 — Booth W4963',
            'description' => 'Meet CorePathBPO at IBS 2027 in Las Vegas, Booth W4963. Discover dedicated offshore construction estimators, coordinators, CAD and accounting support.',
            'breadcrumb' => ['label' => 'IBS 2027'],
            'faq_config' => 'events.show.faq.items',
            'sitemap' => ['priority' => 0.7, 'changefreq' => 'weekly', 'include_when_config' => 'events.show.published'],
        ],

        'contact' => [
            'title' => 'Contact | CorePathBPO',
            'description' => 'Get in touch with CorePathBPO. Schedule a consultation and discover how a dedicated offshore team can reduce your cost while scaling your operations.',
            'breadcrumb' => ['label' => 'Contact'],
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'monthly'],
        ],

    ],

];
