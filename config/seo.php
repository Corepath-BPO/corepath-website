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
    */

    'defaults' => [
        'site_name' => 'CorePathBPO.com',
        'site_url' => env('APP_URL', 'https://corepathbpo.com'),
        'title' => 'CorePathBPO.com',
        'description' => 'Build a dedicated offshore team for your U.S. business with office space, equipment, IT infrastructure, and administrative support included.',
        'image' => '/logo.png',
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
        'same_as' => [
            // Add LinkedIn / Facebook / X profile URLs here when available.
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
    |
    */

    'pages' => [

        'home' => [
            'title' => 'Offshore Teams for Construction & Property Management | CorePathBPO',
            'description' => 'CorePathBPO staffs U.S. construction, property management, and home-services companies with dedicated office-based employees working your U.S. business hours.',
            'sitemap' => ['priority' => 1.0, 'changefreq' => 'weekly'],
        ],

        'about' => [
            'title' => 'About | CorePathBPO',
            'description' => 'CorePathBPO.com Corp helps small and mid-sized U.S. businesses build dedicated offshore teams without the cost and complexity of traditional hiring.',
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'monthly'],
        ],

        'services' => [
            'title' => 'Services | CorePathBPO',
            'description' => 'Dedicated offshore staff across three practice areas — construction support, accounting and finance, and customer support and operations — fully supported by CorePathBPO.',
            'sitemap' => ['priority' => 0.9, 'changefreq' => 'monthly'],
        ],

        'services.property-management' => [
            'title' => 'Property Management Offshore Staffing | CorePathBPO',
            'description' => 'Build a dedicated offshore property management team for leasing, maintenance, accounting, applications, renewals, and resident support. Office-based professionals working U.S. hours.',
            'sitemap' => ['priority' => 0.9, 'changefreq' => 'monthly'],
        ],

        'services.construction' => [
            'title' => 'Construction Offshore Staffing Services | CorePathBPO',
            'description' => 'Build an offshore construction support team for estimating, takeoffs, bid coordination, project administration, accounting, and documentation. Dedicated staff working U.S. hours.',
            'sitemap' => ['priority' => 0.9, 'changefreq' => 'monthly'],
        ],

        'services.home-services' => [
            'title' => 'Home Services Offshore Staffing | CorePathBPO',
            'description' => 'Build a dedicated offshore team for scheduling, dispatch, work orders, customer service, invoicing, estimating, and administrative support. U.S.-hour coverage.',
            'sitemap' => ['priority' => 0.9, 'changefreq' => 'monthly'],
        ],

        'roles.construction-estimator' => [
            'title' => 'Hire an Offshore Construction Estimator | CorePathBPO',
            'description' => 'Hire a dedicated offshore construction estimator for plan review, quantity takeoffs, cost estimates, bid coordination, and subcontractor outreach.',
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'monthly'],
        ],

        'roles.project-coordinator' => [
            'title' => 'Hire an Offshore Project Coordinator | CorePathBPO',
            'description' => 'Hire a dedicated offshore project coordinator for scheduling, documentation, purchase orders, change orders, reports, and project follow-up.',
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'monthly'],
        ],

        'roles.work-order-coordinator' => [
            'title' => 'Hire an Offshore Work Order Coordinator | CorePathBPO',
            'description' => 'Hire an offshore work order coordinator for customer communication, scheduling, dispatch, vendor follow-up, and maintenance tracking.',
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'monthly'],
        ],

        'roles.offshore-bookkeeper' => [
            'title' => 'Hire a Dedicated Offshore Bookkeeper | CorePathBPO',
            'description' => 'Hire a dedicated offshore bookkeeper for reconciliations, accounts payable, receivables, transaction recording, and monthly financial reporting.',
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'monthly'],
        ],

        'roles.senior-accountant' => [
            'title' => 'Hire an Offshore Senior Accountant | CorePathBPO',
            'description' => 'Hire an offshore senior accountant for month-end close, reconciliations, financial statements, variance analysis, controls, and management reporting.',
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'monthly'],
        ],

        'roles.executive-assistant' => [
            'title' => 'Hire a Dedicated Offshore Executive Assistant | CorePathBPO',
            'description' => 'Hire a dedicated offshore executive assistant for calendar management, email organization, documents, reporting, research, and executive follow-up.',
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'monthly'],
        ],

        'how-it-works' => [
            'title' => 'How It Works | CorePathBPO',
            'description' => 'A structured approach to scaling your team. You manage your team. We handle recruiting support, onboarding, workspace, HR, payroll, and infrastructure.',
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'monthly'],
        ],

        'security' => [
            'title' => 'Security, Reliability & Compliance | CorePathBPO',
            'description' => 'How CorePathBPO protects client data: NDAs, employee screening, managed devices, MFA and access control, backups, fiber and Starlink redundancy, generator power, and Philippine employment compliance.',
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'monthly'],
        ],

        'faq' => [
            'title' => 'FAQ & Pricing | CorePathBPO',
            'description' => 'What offshore staffing costs and how CorePathBPO prices it — hourly client rates by role level, what the rate includes, setup fees, invoicing, and how it compares to a freelancer or a U.S. hire.',
            'sitemap' => ['priority' => 0.7, 'changefreq' => 'monthly'],
        ],

        'wall-of-fame' => [
            'title' => 'Wall of Fame | CorePathBPO',
            'description' => 'The people behind CorePathBPO — our Employees of the Month, Stars of the Month, and the colleagues we recognise for outstanding work.',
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
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'weekly'],
        ],

        'readiness-assessment' => [
            'title' => 'Offshore Readiness Assessment | CorePathBPO',
            'description' => 'A ten-question assessment of whether your business is ready for a dedicated offshore employee — processes, workload, management capacity, technology, and role readiness.',
            'sitemap' => ['priority' => 0.7, 'changefreq' => 'monthly'],
        ],

        'savings-calculator' => [
            'title' => 'Offshore Staffing Savings Calculator | CorePathBPO',
            'description' => 'Compare the estimated annual cost of a U.S.-based employee with a dedicated offshore professional supported by CorePathBPO — wages, payroll tax, benefits, and recruiting included.',
            'sitemap' => ['priority' => 0.7, 'changefreq' => 'monthly'],
        ],

        'contact' => [
            'title' => 'Contact | CorePathBPO',
            'description' => 'Get in touch with CorePathBPO. Schedule a consultation and discover how a dedicated offshore team can reduce your cost while scaling your operations.',
            'sitemap' => ['priority' => 0.8, 'changefreq' => 'monthly'],
        ],

    ],

];
