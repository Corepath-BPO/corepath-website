<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Security, Reliability & Compliance — Shipped Defaults
    |--------------------------------------------------------------------------
    |
    | The content the public /security page starts life with. These rows are
    | written into the database when the trust tables are created, so a fresh
    | deploy has a complete page before anyone opens the editor.
    |
    | This array is the default, not the source of truth: once the rows exist,
    | the admin editor owns them, and editing this file changes nothing on a
    | site that has already been deployed. "Restore defaults" in the editor is
    | the one action that reads it again.
    |
    */

    'page' => [
        'heading' => 'Security, Reliability & Compliance',
        // Printed in the brand green, as on every other public hero.
        'heading_highlight' => 'Reliability',
        'intro' => '<p>Handing an offshore team access to your accounting system, tenant records, customer data, and job files is a real decision, and it deserves more than a promise. This page documents the controls behind that access: how our staff are screened and contracted, how their devices and accounts are secured, what keeps the office running through an outage, and how we stay compliant as a Philippine employer.</p>',
    ],

    'sections' => [

        [
            'slug' => 'confidentiality',
            'icon' => 'file-check',
            'title' => 'Confidentiality & Contracts',
            'summary' => '<p>Your information is protected by signed agreements at both ends — with your company, and with every employee who touches the work.</p>',
            'items' => [
                'A mutual non-disclosure agreement is signed with your company before any work begins.',
                'Every employee signs a confidentiality and non-disclosure agreement as a condition of employment.',
                'Data-handling and acceptable-use obligations are written into the employment contract itself, not just a handbook.',
                'Client-specific confidentiality addenda are available where your industry or your own clients require them.',
                'A clean-desk policy applies on the production floor, and personal removable media is not permitted on client work.',
                'Client files stay in your systems wherever possible; we do not keep shadow copies once an engagement ends.',
            ],
        ],

        [
            'slug' => 'screening',
            'icon' => 'user-check',
            'title' => 'Employee Screening & Vetting',
            'summary' => '<p>Every person placed on your account has been identity-checked, background-checked, and reference-checked before their first shift.</p>',
            'items' => [
                'NBI clearance — the Philippine national criminal record check — is required of every hire.',
                'Identity, address, and government-issued ID are verified against official records.',
                'Employment history is confirmed directly with previous employers, and references are called.',
                'Educational credentials are verified for accounting, finance, and estimating roles.',
                'Staff moved onto a client account handling financial or personal data are re-screened before the transfer.',
                'You interview and approve every candidate before they join your team — nobody is assigned to you sight unseen.',
            ],
        ],

        [
            'slug' => 'access-control',
            'icon' => 'lock',
            'title' => 'Device, Account & Access Security',
            'summary' => '<p>Work happens on company-owned, company-managed machines inside a controlled office — never on a personal laptop at a kitchen table.</p>',
            'items' => [
                'All client work is performed on company-owned workstations that we configure, patch, and manage.',
                'Personal devices are not used for client systems or client data.',
                'Multi-factor authentication is enforced on email, on client platforms, and on administrative tools.',
                'Access is granted on a least-privilege basis: staff receive only the systems their role actually requires.',
                'Provisioning and revocation are handled centrally, and access is removed the same day a role or engagement ends.',
                'Workstations run full-disk encryption, endpoint protection, and centrally applied operating system and browser updates.',
                'Credentials are stored in a managed password vault and rotated when a team member changes.',
                'The office is access-controlled, with CCTV coverage of the production floor and a visitor log at reception.',
            ],
        ],

        [
            'slug' => 'continuity',
            'icon' => 'zap',
            'title' => 'Reliability & Business Continuity',
            'summary' => '<p>An outage in the Philippines should never become a missed deadline in the United States, so redundancy is built into the office rather than bolted on.</p>',
            'items' => [
                'Primary fiber internet, with a second independent fiber line from a different provider.',
                'Starlink satellite failover so a regional ISP outage does not end a shift.',
                'Generator-backed power for the whole office, with a UPS on every workstation to cover the switchover.',
                'Nightly backups of internal systems, retained off-site, with periodic restore testing.',
                'Documented standard operating procedures for each account, so the work survives any change of staff.',
                'Cross-trained backup staff, so leave, illness, or a typhoon day does not leave your seat empty.',
                'Escalation contacts you can reach directly during your business hours, not a ticket queue.',
            ],
        ],

        [
            'slug' => 'compliance',
            'icon' => 'scale',
            'title' => 'Philippine Employment Compliance',
            'summary' => '<p>Your staff are our employees under Philippine law. You direct their work; we carry the employer obligations, and you take on no cross-border employment exposure.</p>',
            'items' => [
                'CorePathBPO.com Corp is a registered Philippine corporation based in Oroquieta City, Misamis Occidental.',
                'Staff are engaged on Philippine employment contracts with us — you are not the employer of record and do not register as an employer abroad.',
                'Employment terms, working hours, rest days, and overtime follow Department of Labor and Employment (DOLE) rules.',
                'SSS, PhilHealth, and Pag-IBIG contributions are remitted monthly on every employee.',
                '13th-month pay, statutory leave, and holiday premiums are computed and paid by us.',
                'Withholding tax is filed and remitted; the company is BIR-registered and files as required.',
                'HMO healthcare coverage is provided for every employee as part of the bundled rate.',
                'Termination, discipline, and due process follow the Philippine Labor Code, handled by our HR team.',
            ],
        ],

    ],

];
