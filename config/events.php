<?php

/*
|--------------------------------------------------------------------------
| Trade Show
|--------------------------------------------------------------------------
|
| The show CorePathBPO is exhibiting at, its page at /ibs, and the banner the
| public site carries around it. One show at a time: when the next one is
| booked, rewrite this entry rather than adding a second.
|
| Dates drive everything. From 'banner_from' the site-wide banner invites
| visitors to meet us; during the show it says we are there now; after
| 'ends_on' it turns into a "missed us?" follow-up, and after
| 'follow_up_until' it disappears. Nobody has to remember to switch it.
|
| Nothing shows until 'published' is true: /ibs and its form answer 404, the
| banner stays off, and the page is left out of the sitemap. Hold it at false
| until the show has been approved.
|
| 'booth', 'venue' and 'offer' stay null until they are confirmed. The page
| leaves out whatever is null, so it never prints a placeholder.
|
*/

return [

    'show' => [
        'published' => false,

        'name' => "NAHB International Builders' Show",
        'short_name' => 'IBS 2027',
        'website' => 'https://www.buildersshow.com',
        'city' => 'Las Vegas, NV',
        'venue' => null,
        'booth' => null,

        'starts_on' => '2027-02-02',
        'ends_on' => '2027-02-04',
        'banner_from' => '2026-10-28',
        'follow_up_until' => '2027-03-06',

        // e.g. ['heading' => 'Free sample takeoff', 'text' => 'Bring a plan set...']
        'offer' => null,

        'hero' => [
            'upcoming' => [
                'eyebrow' => 'Meet us in Las Vegas',
                'headline' => 'Your Back Office for Home Building',
                'text' => 'Dedicated estimators, coordinators, and drafters who work your hours, in your software, for your company only. Come and talk to us at the show about the work that is piling up in your office.',
            ],
            'live' => [
                'eyebrow' => 'We are at the show now',
                'headline' => 'Your Back Office for Home Building',
                'text' => 'Dedicated estimators, coordinators, and drafters who work your hours, in your software, for your company only. Come by and tell us what is piling up in your office.',
            ],
            'past' => [
                'eyebrow' => 'Missed us at the show?',
                'headline' => 'Your Back Office for Home Building',
                'text' => 'Dedicated estimators, coordinators, and drafters who work your hours, in your software, for your company only. Book a call and we will pick up where the show left off.',
            ],
        ],

        'points' => [
            'One dedicated employee per seat, never shared across clients',
            'Working U.S. hours in your time zone',
            'You interview and choose who joins your team',
            'Office-based, with our equipment, IT, HR and payroll',
        ],

        'roles' => [
            'heading' => 'The Roles Home Builders Hire Us For',
            'items' => [
                [
                    'title' => 'Estimator / Takeoffs',
                    'text' => 'Quantity takeoffs, bid preparation, and plan reviews for new plans and options.',
                    'href' => '/services/construction-estimator',
                ],
                [
                    'title' => 'Project Coordinator',
                    'text' => 'Schedules, trade communication, RFIs, submittals, and job files kept current.',
                    'href' => '/services/project-coordinator',
                ],
                [
                    'title' => 'CAD & Drafting',
                    'text' => 'Plan revisions, redlines, permit sets, and as-builts in AutoCAD.',
                    'href' => '/services/offshore-cad-drafting',
                ],
                [
                    'title' => 'Purchasing & PO Coordinator',
                    'text' => 'Purchase orders, vendor pricing, and variance tracking against budget.',
                    'href' => null,
                ],
                [
                    'title' => 'Selections Coordinator',
                    'text' => 'Buyer selections, change orders, and design-center paperwork.',
                    'href' => null,
                ],
                [
                    'title' => 'Warranty & Customer Care',
                    'text' => 'Warranty requests logged, trades scheduled, and homeowners kept informed.',
                    'href' => null,
                ],
                [
                    'title' => 'Permit & HOA Submittals',
                    'text' => 'Permit packages, HOA applications, and tracking until they are approved.',
                    'href' => null,
                ],
            ],
        ],

        'systems' => [
            'heading' => 'Already Working in the Software You Use',
            'items' => ['Buildertrend', 'BuildPro', 'Hyphen', 'Procore', 'Bluebeam', 'PlanSwift', 'STACK', 'AutoCAD', 'Microsoft Excel'],
            'disclaimer' => 'Experience with a given system depends on the candidate; we recruit for the software you name.',
        ],

        'form' => [
            'heading' => 'Book Time With Us',
            'text' => 'Tell us who you are and what you need. We will confirm a time with you by email.',
            'submit' => 'Send',
        ],
    ],

];
