<?php

/*
|--------------------------------------------------------------------------
| Role Staffing Landing Pages
|--------------------------------------------------------------------------
|
| One page per position CorePathBPO staffs, at /services/{slug}. They share a
| single Vue component and differ only in the content below.
|
| Each role carries its own pain points, responsibilities, qualifications,
| software, and KPIs on purpose. Six pages that differ only in the job title
| rank as duplicates and convert nobody.
|
*/

return [

    'shared' => [

        'model' => [
            'heading' => 'A Dedicated Employee Supported by CorePathBPO',
            'text' => 'Your employee works exclusively in the role established for your company. You control responsibilities, priorities, systems, training, and performance expectations. CorePathBPO provides the office environment, HR administration, payroll support, attendance monitoring, local workplace supervision, and reliable operating infrastructure.',
        ],

        'process' => [
            'heading' => 'How Hiring Through CorePathBPO Works',
            'steps' => [
                [
                    'title' => 'Define the role',
                    'text' => 'We document responsibilities, required experience, systems, schedule, and success measures.',
                ],
                [
                    'title' => 'Recruit and screen',
                    'text' => 'CorePathBPO sources and evaluates candidates against the approved role profile.',
                ],
                [
                    'title' => 'Interview and select',
                    'text' => 'You interview qualified candidates and select the person who best fits your team.',
                ],
                [
                    'title' => 'Onboard and train',
                    'text' => 'Your selected employee is introduced to your processes, systems, communication standards, and reporting structure.',
                ],
                [
                    'title' => 'Manage and improve',
                    'text' => 'Performance is measured through agreed responsibilities, deliverables, and KPIs.',
                ],
            ],
        ],

        'faq' => [
            'heading' => 'Frequently Asked Questions',
            'items' => [
                [
                    'question' => 'Is the employee dedicated to our company?',
                    'answer' => 'Yes. The employee is assigned to the role and schedule established for your business.',
                ],
                [
                    'question' => 'Can we interview candidates?',
                    'answer' => 'Yes. CorePathBPO screens candidates first, and you participate in the final interview and selection process.',
                ],
                [
                    'question' => 'What hours will the employee work?',
                    'answer' => 'Employees can be scheduled to align with your U.S. business hours and operational requirements.',
                ],
                [
                    'question' => 'Who trains the employee?',
                    'answer' => 'CorePathBPO manages general onboarding and workplace requirements. Your company provides training on its procedures, systems, customers, and role-specific expectations.',
                ],
                [
                    'question' => 'Can the employee use our existing software?',
                    'answer' => 'Yes. Candidates can be screened for relevant software experience and trained to use your company’s systems.',
                ],
                [
                    'question' => 'Can we begin with one employee?',
                    'answer' => 'Yes. You can begin with one clearly defined position and expand the team as your workload and business needs grow.',
                ],
                [
                    'question' => 'How is performance measured?',
                    'answer' => 'We recommend creating a role scorecard with specific responsibilities, turnaround times, quality standards, and measurable KPIs.',
                ],
                [
                    'question' => 'How much does it cost?',
                    'answer' => 'Pricing depends on the position, experience level, schedule, technical requirements, and number of employees. Contact CorePathBPO for a customized estimate.',
                ],
            ],
        ],

        'form' => [
            'heading' => 'Tell Us About the Role You Need',
            'text' => 'The more you can tell us about the responsibilities, systems, and schedule, the faster we can put the right shortlist in front of you.',
            'submit' => 'Request a Staffing Consultation',
            'consent' => 'By submitting this form, you agree that CorePathBPO may contact you regarding your staffing inquiry. We respect your privacy and will not sell your information.',
            'confirmation' => 'Thank you. We’ve received your staffing requirements. A CorePathBPO representative will review the role and contact you within one business day.',
        ],

        'systems_disclaimer' => 'Software names are shown as examples of platforms this role commonly works in. CorePathBPO is not affiliated with or endorsed by these providers.',

        'closing' => [
            'heading' => 'Don’t See the Role You Need?',
            'text' => 'Tell us about the responsibilities, systems, experience requirements, and outcomes you need. We can help you define and recruit for a customized offshore position.',
            'cta' => 'Design a Custom Role',
        ],

    ],

    'pages' => [

        'construction-estimator' => [
            'slug' => 'construction-estimator',
            'label' => 'Construction Estimator',
            // Unsplash photo, free under the Unsplash licence: this page's hero, and its card on /services.
            'photo' => [
                'hero' => '/photo-construction-estimator.jpg',
                'card' => '/photo-construction-estimator-card.jpg',
                'alt' => 'Construction plans and blueprints on a desk',
            ],
            'consultation_industry' => 'construction',
            'industry_page' => 'construction-offshore-staffing',
            'industry_label' => 'Construction',
            'related' => ['project-coordinator', 'offshore-bookkeeper'],
            'card' => [
                'description' => 'Increase estimating capacity with support for plan review, quantity takeoffs, bid preparation, subcontractor outreach, and cost analysis.',
                'cta' => 'Explore Construction Estimators',
            ],
            'hero' => [
                'eyebrow' => 'Offshore Construction Estimator',
                'headline' => 'Expand Your Estimating Capacity With a Dedicated Construction Estimator',
                // Printed in the brand green.
                'highlight' => 'Capacity',
                'text' => 'Build a more consistent estimating process with an office-based professional supporting plan review, quantity takeoffs, cost estimates, bid preparation, and subcontractor coordination during your U.S. business hours.',
                'primary_cta' => 'Discuss Your Estimating Needs',
                'secondary_cta' => 'Request a Sample Candidate Profile',
                // Directly under the opening text: some buyers need only part of a
                // full-time workload and must see that before anything else.
                'availability' => 'Hire a dedicated construction estimator full-time or part-time to support quantity takeoffs, bid preparation, and project estimates.',
            ],
            'problem' => [
                'heading' => 'Are Estimating Backlogs Costing You Opportunities?',
                'text' => 'Your senior estimators should focus on pricing strategy, risk, scope validation, and winning work — not spend every hour organizing plans, performing routine takeoffs, and following up on quotes.',
                'points' => [
                    'Bid opportunities are declined because of limited estimating capacity.',
                    'Quantity takeoffs take too long to complete.',
                    'Subcontractor quote coverage is inconsistent.',
                    'Senior estimators spend too much time on administrative work.',
                    'Bid calendars and deadlines are difficult to manage.',
                    'Historical pricing information is not organized.',
                    'Estimates are prepared differently by each team member.',
                ],
            ],
            'responsibilities' => [
                'heading' => 'What Your Construction Estimator Can Support',
                'items' => [
                    'Review plans, specifications, and bid documents',
                    'Complete quantity takeoffs',
                    'Develop labor and material estimates',
                    'Prepare estimate worksheets',
                    'Organize scopes of work',
                    'Maintain bid calendars',
                    'Distribute bid invitations',
                    'Follow up with subcontractors and suppliers',
                    'Compile and compare quotations',
                    'Identify missing scope information',
                    'Maintain historical cost databases',
                    'Prepare bid summaries',
                    'Organize estimate documentation',
                    'Assist with handoff from estimating to operations',
                ],
            ],
            'qualifications' => [
                'heading' => 'Ideal Qualifications',
                'items' => [
                    'Degree or background in engineering, architecture, construction management, or a related field',
                    'Experience reviewing construction plans and specifications',
                    'Knowledge of construction materials, methods, and terminology',
                    'Strong numerical and analytical skills',
                    'Experience with takeoff or estimating software',
                    'Written English communication skills',
                    'High attention to detail',
                ],
            ],
            'systems' => [
                'heading' => 'Systems and Software',
                'items' => ['Bluebeam', 'PlanSwift', 'STACK', 'BuildingConnected', 'Buildertrend', 'Procore', 'Autodesk Construction Cloud', 'Microsoft Excel', 'Google Sheets'],
            ],
            'kpis' => [
                'heading' => 'Role-Specific KPIs',
                'items' => [
                    'Estimates completed per week',
                    'Takeoff turnaround time',
                    'Bid submission timeliness',
                    'Estimate accuracy',
                    'Percentage of bids with complete quote coverage',
                    'Subcontractor response rate',
                    'Revision frequency',
                    'Bid-document completeness',
                    'On-time task completion rate',
                ],
            ],
            'reporting' => [
                'heading' => 'Suggested Reporting Structure',
                'text' => 'Most clients place this role under the person who owns the number that goes out the door.',
                'points' => [
                    'Reports to your Chief Estimator or Preconstruction Manager',
                    'Takes scope and pricing decisions from your senior estimator, never independently',
                    'Coordinates day to day with project managers, purchasing, and subcontractors',
                    'Escalates missing scope, unclear drawings, and bid-date risk the same day it is found',
                ],
            ],
            'compliance_note' => null,
            'cta' => [
                'heading' => 'Add Estimating Capacity Without Expanding Local Overhead',
                'button' => 'Hire a Construction Estimator',
            ],
        ],

        'project-coordinator' => [
            'slug' => 'project-coordinator',
            'label' => 'Project Coordinator',
            // Unsplash photo, free under the Unsplash licence: this page's hero, and its card on /services.
            'photo' => [
                'hero' => '/photo-project-coordinator.jpg',
                'card' => '/photo-project-coordinator-card.jpg',
                'alt' => 'A construction crew reviewing a job site',
            ],
            'consultation_industry' => 'construction',
            'industry_page' => 'construction-offshore-staffing',
            'industry_label' => 'Construction',
            'related' => ['construction-estimator', 'work-order-coordinator'],
            'card' => [
                'description' => 'Keep projects organized with dedicated support for schedules, documentation, purchase orders, change orders, reports, and stakeholder follow-up.',
                'cta' => 'Explore Project Coordinators',
            ],
            'hero' => [
                'eyebrow' => 'Offshore Project Coordinator',
                'headline' => 'Keep Your Projects Organized, Documented, and Moving Forward',
                // Printed in the brand green.
                'highlight' => 'Organized',
                'text' => 'A dedicated project coordinator can support schedules, documents, purchase orders, change orders, reporting, and follow-up so your project managers can concentrate on execution and client relationships.',
                'primary_cta' => 'Discuss Your Project Support Needs',
                'secondary_cta' => 'Request a Role Scorecard',
                'availability' => 'Add full-time or part-time project coordination support for schedules, documentation, subcontractor follow-ups, and project administration.',
            ],
            'problem' => [
                'heading' => 'Is Project Administration Outrunning Your Project Managers?',
                'text' => null,
                'points' => [
                    'Project managers are overwhelmed by administrative work.',
                    'Schedules and project records are not updated consistently.',
                    'Purchase orders and change orders are delayed.',
                    'Submittals, RFIs, and open items require constant follow-up.',
                    'Project documents are stored in multiple locations.',
                    'Management reports take too long to prepare.',
                    'Closeout documents remain incomplete.',
                ],
            ],
            'responsibilities' => [
                'heading' => 'What Your Project Coordinator Can Support',
                'items' => [
                    'Create and maintain project folders',
                    'Update project schedules',
                    'Track project milestones and deadlines',
                    'Prepare purchase orders',
                    'Maintain change-order logs',
                    'Track RFIs and submittals',
                    'Coordinate document distribution',
                    'Maintain vendor and subcontractor records',
                    'Collect daily and weekly reports',
                    'Prepare meeting agendas and notes',
                    'Follow up on outstanding action items',
                    'Update budget and cost-tracking files',
                    'Coordinate project closeout documents',
                    'Maintain client and project-management systems',
                ],
            ],
            'qualifications' => [
                'heading' => 'Ideal Qualifications',
                'items' => [
                    'Construction, engineering, project-management, or administrative background',
                    'Strong documentation and organizational skills',
                    'Ability to manage multiple deadlines',
                    'Familiarity with construction or project-management terminology',
                    'Strong written communication',
                    'Experience with project-management software',
                ],
            ],
            'systems' => [
                'heading' => 'Systems and Software',
                'items' => ['Buildertrend', 'Procore', 'Autodesk Construction Cloud', 'Monday.com', 'Asana', 'Smartsheet', 'Microsoft Project', 'Bluebeam', 'Microsoft 365', 'Google Workspace'],
            ],
            'kpis' => [
                'heading' => 'Role-Specific KPIs',
                'items' => [
                    'Percentage of milestones updated on time',
                    'Open action-item aging',
                    'Purchase-order turnaround time',
                    'Change-order log accuracy',
                    'RFI and submittal tracking accuracy',
                    'Document completeness',
                    'Weekly report completion rate',
                    'Closeout-document completion',
                    'Task completion by deadline',
                ],
            ],
            'reporting' => [
                'heading' => 'Suggested Reporting Structure',
                'text' => 'This role works best sitting directly beneath the person accountable for delivery.',
                'points' => [
                    'Reports to your Project Manager or Operations Manager',
                    'Coordinates with superintendents, purchasing, and accounting',
                    'Holds no approval authority: purchase orders and change orders are prepared for your sign-off',
                    'Escalates schedule slippage and unanswered RFIs rather than absorbing them',
                ],
            ],
            'compliance_note' => null,
            'cta' => [
                'heading' => 'Give Your Project Managers More Time to Manage Projects',
                'button' => 'Hire a Project Coordinator',
            ],
        ],

        'offshore-cad-drafting' => [
            'slug' => 'offshore-cad-drafting',
            'label' => 'CAD Drafter',
            // Unsplash photo, free under the Unsplash licence: this page's hero, and its card on /services.
            'photo' => [
                'hero' => '/photo-offshore-cad-drafting.jpg',
                'card' => '/photo-offshore-cad-drafting-card.jpg',
                'alt' => 'Hands sketching technical drawings',
            ],
            'consultation_industry' => 'construction',
            'industry_page' => 'construction-offshore-staffing',
            'industry_label' => 'Construction',
            'related' => ['construction-estimator', 'project-coordinator'],
            'card' => [
                'description' => 'Expand drafting capacity with dedicated AutoCAD, architectural, civil, and construction drafters working to your CAD standards.',
                'cta' => 'Explore CAD & Drafting Support',
            ],
            'hero' => [
                'eyebrow' => 'Offshore CAD & Drafting Services',
                'headline' => 'Expand Your Drafting Capacity With Dedicated Offshore CAD Professionals',
                // Printed in the brand green.
                'highlight' => 'Drafting Capacity',
                'text' => 'CorePathBPO.com Corp helps U.S. construction, architectural, and engineering companies build dedicated offshore CAD and drafting teams in the Philippines — office-based professionals who work exclusively for your business, following your drafting standards, software requirements, project workflows, and preferred U.S. working hours.',
                'primary_cta' => 'Hire an Offshore CAD Drafter',
                'secondary_cta' => 'Request a Sample Candidate Profile',
                'availability' => 'Expand your drafting capacity with a dedicated offshore CAD professional on an approved full-time or part-time schedule.',
            ],
            // The positions this page staffs, printed as chips under the hero.
            'titles' => [
                'heading' => 'Offshore CAD & Drafting Roles We Support',
                'items' => [
                    'AutoCAD Drafter',
                    'CAD Drafter',
                    'CAD Technician',
                    'Drafting Technician',
                    'Construction Drafter',
                    'Architectural Drafter',
                    'Civil Drafter',
                ],
            ],
            'problem' => [
                'heading' => 'Is Drafting Work Holding Up Your Projects?',
                'text' => 'Whether you need additional drafting support for construction plans, architectural drawings, civil engineering projects, or technical documentation, a dedicated offshore drafter expands your team’s capacity without the overhead of hiring additional U.S.-based employees.',
                'points' => [
                    'Drawing revisions queue up behind new design work.',
                    'Engineers and architects spend hours on routine drafting.',
                    'As-built drawings are delayed until long after closeout.',
                    'CAD standards drift from one drafter to the next.',
                    'Drawing files and layouts are hard to find and keep current.',
                    'Local drafting hires are slow and expensive to fill.',
                ],
            ],
            'responsibilities' => [
                'heading' => 'How Our Offshore CAD & Drafting Professionals Can Support Your Business',
                'items' => [
                    'Preparing and updating 2D CAD drawings',
                    'Revising architectural and construction drawings',
                    'Supporting civil and site development drafting',
                    'Preparing as-built drawings and technical documentation',
                    'Updating drawings based on approved design changes',
                    'Organizing drawing files, layouts, and project documentation',
                    'Supporting drawing coordination and quality-control reviews',
                    'Maintaining client-specific CAD standards and templates',
                ],
            ],
            'qualifications' => [
                'heading' => 'Ideal Qualifications',
                'items' => [
                    'Degree or diploma in drafting, architecture, civil engineering, or a related field',
                    'Hands-on experience producing 2D construction or architectural drawings',
                    'Working knowledge of drafting conventions, layers, and title blocks',
                    'Ability to read and interpret construction plans and redlines',
                    'Experience following a client’s CAD standards and templates',
                    'Written English communication skills',
                    'High attention to detail',
                ],
            ],
            'systems' => [
                'heading' => 'Your Software, Your Standards',
                'items' => ['AutoCAD', 'AutoCAD Civil 3D', 'Revit', 'MicroStation', 'SketchUp', 'Bluebeam', 'Autodesk Construction Cloud', 'Procore'],
            ],
            'kpis' => [
                'heading' => 'Role-Specific KPIs',
                'items' => [
                    'Drawing turnaround time',
                    'Revisions completed per week',
                    'Drawings returned for correction',
                    'Adherence to CAD standards and templates',
                    'As-built completion after closeout',
                    'File and layout organization accuracy',
                    'On-time task completion rate',
                ],
            ],
            'reporting' => [
                'heading' => 'Suggested Reporting Structure',
                'text' => 'Drafting works best under the person who owns the design and signs the drawings.',
                'points' => [
                    'Reports to your Design Manager, Project Engineer, or CAD Manager',
                    'Works from redlines and approved design changes, never independent design decisions',
                    'Coordinates with project managers and estimators on drawing needs and deadlines',
                    'Flags unclear markups and conflicting information before drafting around them',
                ],
            ],
            'compliance_note' => 'Technical drawings requiring professional approval, certification, or stamping remain subject to review by appropriately licensed professionals.',
            'cta' => [
                'heading' => 'Need a Dedicated Offshore CAD Drafter?',
                'button' => 'Hire an Offshore CAD Drafter',
            ],
        ],

        'work-order-coordinator' => [
            'slug' => 'work-order-coordinator',
            'label' => 'Work Order Coordinator',
            // Unsplash photo, free under the Unsplash licence: this page's hero, and its card on /services.
            'photo' => [
                'hero' => '/photo-work-order-coordinator.jpg',
                'card' => '/photo-work-order-coordinator-card.jpg',
                'alt' => 'A set of maintenance tools',
            ],
            'consultation_industry' => 'property_management',
            'industry_page' => 'property-management-offshore-staffing',
            'industry_label' => 'Property Management',
            'related' => ['project-coordinator', 'executive-assistant'],
            'card' => [
                'description' => 'Improve maintenance response and completion with consistent tenant, customer, technician, and vendor coordination.',
                'cta' => 'Explore Work Order Coordinators',
            ],
            'hero' => [
                'eyebrow' => 'Offshore Work Order Coordinator',
                'headline' => 'Move Work Orders From Request to Resolution Faster',
                // Printed in the brand green.
                'highlight' => 'Faster',
                'text' => 'Improve communication, scheduling, vendor coordination, and work-order follow-up with a dedicated coordinator working as an extension of your property management or home-service operation.',
                'primary_cta' => 'Discuss Your Work Order Workflow',
                'secondary_cta' => 'Request a Sample Profile',
                'availability' => 'Add full-time or part-time work order coordination support aligned with your dispatch schedule and U.S. working hours.',
            ],
            'problem' => [
                'heading' => 'Do Work Orders Stall Between Request and Resolution?',
                'text' => null,
                'points' => [
                    'New maintenance requests are not acknowledged promptly.',
                    'Customers and tenants repeatedly ask for updates.',
                    'Vendors and technicians require constant follow-up.',
                    'Work orders remain open after work is completed.',
                    'Emergency requests are not escalated consistently.',
                    'Estimates and approvals delay scheduling.',
                    'Managers lack visibility into overdue work orders.',
                ],
            ],
            'responsibilities' => [
                'heading' => 'What Your Work Order Coordinator Can Support',
                'items' => [
                    'Receive and review maintenance requests',
                    'Create and categorize work orders',
                    'Request missing photos or information',
                    'Troubleshoot using approved procedures',
                    'Assign vendors or technicians',
                    'Coordinate scheduling',
                    'Confirm appointments',
                    'Communicate updates to tenants or customers',
                    'Follow up with vendors and technicians',
                    'Obtain estimates and approvals',
                    'Monitor aging and overdue work orders',
                    'Escalate emergencies and unresolved issues',
                    'Confirm completion',
                    'Collect invoices and completion documentation',
                    'Close work orders',
                    'Prepare daily and weekly reports',
                ],
            ],
            'qualifications' => [
                'heading' => 'Ideal Qualifications',
                'items' => [
                    'Property management, maintenance, dispatch, or customer-service experience',
                    'Strong telephone and written communication',
                    'Ability to manage competing priorities',
                    'Customer de-escalation skills',
                    'Strong documentation and follow-up',
                    'Comfortable coordinating technicians and vendors',
                ],
            ],
            'systems' => [
                'heading' => 'Systems and Software',
                'items' => ['Propertyware', 'AppFolio', 'Buildium', 'Property Meld', 'Jobber', 'ServiceTitan', 'Housecall Pro', 'FieldEdge', 'Dialpad', 'RingCentral', 'Asana', 'Monday.com'],
            ],
            'kpis' => [
                'heading' => 'Role-Specific KPIs',
                'items' => [
                    'Initial response time',
                    'Scheduling turnaround time',
                    'Average work-order resolution time',
                    'Number of overdue work orders',
                    'Percentage of work orders updated daily',
                    'Vendor follow-up completion rate',
                    'Appointment confirmation rate',
                    'Emergency escalation compliance',
                    'Work-order documentation accuracy',
                    'Customer satisfaction score',
                    'Reopened work-order rate',
                ],
            ],
            'reporting' => [
                'heading' => 'Suggested Reporting Structure',
                'text' => 'Maintenance runs on escalation rules, so this role needs one clear person to escalate to.',
                'points' => [
                    'Reports to your Maintenance Supervisor, Property Manager, or Operations Manager',
                    'Works to your written approval limits for estimates and vendor spend',
                    'Follows your emergency and after-hours escalation procedure without exception',
                    'Coordinates directly with tenants, customers, technicians, and vendors on your behalf',
                ],
            ],
            'compliance_note' => null,
            'cta' => [
                'heading' => 'Create a More Consistent Maintenance Experience',
                'button' => 'Hire a Work Order Coordinator',
            ],
        ],

        'offshore-bookkeeper' => [
            'slug' => 'offshore-bookkeeper',
            'label' => 'Bookkeeper',
            // Unsplash photo, free under the Unsplash licence: this page's hero, and its card on /services.
            'photo' => [
                'hero' => '/photo-offshore-bookkeeper.jpg',
                'card' => '/photo-offshore-bookkeeper-card.jpg',
                'alt' => 'Financial charts on a laptop',
            ],
            'consultation_industry' => 'accounting_and_finance',
            'industry_page' => 'accounting-offshore-staffing',
            'industry_label' => 'Accounting',
            'related' => ['senior-accountant', 'work-order-coordinator'],
            'card' => [
                'description' => 'Maintain accurate and current financial records with support for transactions, reconciliations, receivables, payables, and reporting.',
                'cta' => 'Explore Offshore Bookkeepers',
            ],
            'hero' => [
                'eyebrow' => 'Offshore Bookkeeper',
                'headline' => 'Keep Your Books Accurate, Current, and Ready for Review',
                // Printed in the brand green.
                'highlight' => 'Accurate',
                'text' => 'Hire a dedicated bookkeeper to support transaction recording, bank reconciliations, accounts payable, accounts receivable, documentation, and recurring financial reports.',
                'primary_cta' => 'Discuss Your Bookkeeping Needs',
                'secondary_cta' => 'Request a Sample Candidate Profile',
                'availability' => 'Hire a dedicated offshore bookkeeper full-time or part-time for daily accounting, reconciliations, reporting, and month-end close support.',
            ],
            'problem' => [
                'heading' => 'Are You Closing the Month on Numbers You Do Not Trust?',
                'text' => null,
                'points' => [
                    'Bank and credit-card reconciliations are behind.',
                    'Transactions are recorded inconsistently.',
                    'Vendor invoices are not processed promptly.',
                    'Receivables require more consistent follow-up.',
                    'Supporting documents are incomplete.',
                    'Month-end reporting is delayed.',
                    'Business owners lack current financial information.',
                ],
            ],
            'responsibilities' => [
                'heading' => 'What Your Bookkeeper Can Support',
                'items' => [
                    'Record and categorize transactions',
                    'Reconcile bank accounts',
                    'Reconcile credit-card accounts',
                    'Enter vendor bills',
                    'Prepare bills for approval',
                    'Record customer payments',
                    'Maintain accounts receivable records',
                    'Follow up on outstanding balances',
                    'Maintain vendor and customer files',
                    'Match receipts and supporting documents',
                    'Assist with payroll entries',
                    'Maintain recurring schedules',
                    'Prepare preliminary financial reports',
                    'Support month-end close',
                    'Coordinate questions with management or the external accountant',
                ],
            ],
            'qualifications' => [
                'heading' => 'Ideal Qualifications',
                'items' => [
                    'Accounting, finance, or bookkeeping background',
                    'Experience with double-entry accounting',
                    'Bank-reconciliation experience',
                    'Knowledge of accounts payable and receivable',
                    'Strong spreadsheet skills',
                    'High accuracy and confidentiality',
                    'Familiarity with cloud accounting systems',
                ],
            ],
            'systems' => [
                'heading' => 'Systems and Software',
                'items' => ['QuickBooks Online', 'Xero', 'Sage', 'Bill.com', 'Melio', 'Gusto', 'Microsoft Excel', 'Google Sheets', 'Dext', 'Hubdoc'],
            ],
            'kpis' => [
                'heading' => 'Role-Specific KPIs',
                'items' => [
                    'Reconciliations completed by deadline',
                    'Number of unreconciled items',
                    'Transaction-coding accuracy',
                    'Invoice-processing turnaround time',
                    'Accounts receivable follow-up completion',
                    'Missing-document count',
                    'Month-end task completion',
                    'Number of correcting entries',
                    'Financial-report delivery date',
                ],
            ],
            'reporting' => [
                'heading' => 'Suggested Reporting Structure',
                'text' => 'Books need one reviewer. This role is built to prepare, not to approve.',
                'points' => [
                    'Reports to your Controller, Owner, or external accountant',
                    'Prepares payments for approval; release of funds stays with your team',
                    'Escalates unexplained variances and unreconciled items rather than forcing a balance',
                    'Works to your chart of accounts and coding rules, not their own',
                ],
            ],
            'compliance_note' => null,
            'cta' => [
                'heading' => 'Build a More Reliable Bookkeeping Process',
                'button' => 'Hire an Offshore Bookkeeper',
            ],
        ],

        'senior-accountant' => [
            'slug' => 'senior-accountant',
            'label' => 'Senior Accountant',
            // Unsplash photo, free under the Unsplash licence: this page's hero, and its card on /services.
            'photo' => [
                'hero' => '/photo-senior-accountant.jpg',
                'card' => '/photo-senior-accountant-card.jpg',
                'alt' => 'A financial reporting dashboard',
            ],
            'consultation_industry' => 'accounting_and_finance',
            'industry_page' => 'accounting-offshore-staffing',
            'industry_label' => 'Accounting',
            'related' => ['offshore-bookkeeper', 'executive-assistant'],
            'card' => [
                'description' => 'Strengthen financial controls, reporting, close procedures, reconciliations, and management analysis with an experienced accounting professional.',
                'cta' => 'Explore Senior Accountants',
            ],
            'hero' => [
                'eyebrow' => 'Offshore Senior Accountant',
                'headline' => 'Strengthen Your Financial Reporting and Close Process',
                // Printed in the brand green.
                'highlight' => 'Strengthen',
                'text' => 'Add an experienced accounting professional to manage reconciliations, journal entries, month-end close, financial statements, variance analysis, and management reporting.',
                'primary_cta' => 'Discuss Your Accounting Requirements',
                'secondary_cta' => 'Request a Sample Profile',
                'availability' => 'Hire a dedicated offshore accountant full-time or part-time for daily accounting, reconciliations, reporting, and month-end close support.',
            ],
            'problem' => [
                'heading' => 'Is Your Controller Doing Work a Senior Accountant Should Own?',
                'text' => null,
                'points' => [
                    'Month-end close takes too long.',
                    'Balance-sheet reconciliations are incomplete.',
                    'Financial reports require repeated corrections.',
                    'Management does not receive timely variance analysis.',
                    'Accounting procedures are not documented.',
                    'The controller or CFO handles too many routine tasks.',
                    'Multiple entities make consolidated reporting difficult.',
                ],
            ],
            'responsibilities' => [
                'heading' => 'What Your Senior Accountant Can Support',
                'items' => [
                    'Lead month-end and year-end close activities',
                    'Prepare and review journal entries',
                    'Reconcile balance-sheet accounts',
                    'Review bank and credit-card reconciliations',
                    'Maintain accrual and prepaid schedules',
                    'Prepare financial statements',
                    'Produce budget-to-actual reports',
                    'Perform variance analysis',
                    'Maintain fixed-asset schedules',
                    'Support intercompany accounting',
                    'Assist with cash-flow reporting',
                    'Review accounts payable and receivable',
                    'Document accounting procedures',
                    'Support auditors and tax professionals',
                    'Assist with internal controls',
                    'Supervise junior accounting personnel where applicable',
                ],
            ],
            'qualifications' => [
                'heading' => 'Ideal Qualifications',
                'items' => [
                    'Accounting or finance degree',
                    'Senior-level accounting experience',
                    'Strong knowledge of generally accepted accounting principles',
                    'Month-end and year-end close experience',
                    'Financial-statement preparation experience',
                    'Advanced spreadsheet skills',
                    'Strong analytical and review capabilities',
                ],
            ],
            'systems' => [
                'heading' => 'Systems and Software',
                'items' => ['QuickBooks Online', 'Xero', 'Sage', 'NetSuite', 'Microsoft Dynamics', 'Bill.com', 'Melio', 'Gusto', 'Microsoft Excel', 'Google Sheets', 'Power BI'],
            ],
            'kpis' => [
                'heading' => 'Role-Specific KPIs',
                'items' => [
                    'Days required to close the month',
                    'Reconciliations completed by deadline',
                    'Number of unreconciled balances',
                    'Journal-entry accuracy',
                    'Financial-statement delivery date',
                    'Reporting correction rate',
                    'Variance explanations completed',
                    'Audit-request response time',
                    'Completion of accounting schedules',
                    'Procedure-documentation progress',
                ],
            ],
            'reporting' => [
                'heading' => 'Suggested Reporting Structure',
                'text' => 'Senior enough to review other people’s work, and still reporting into yours.',
                'points' => [
                    'Reports to your Controller or CFO',
                    'May review the work of a bookkeeper or junior accountant on your team',
                    'Prepares statements and schedules for your review and sign-off',
                    'Coordinates directly with your auditors and tax professionals when you ask them to',
                ],
            ],
            'compliance_note' => 'CorePathBPO accounting professionals provide operational accounting support based on the client’s procedures. Services requiring a licensed CPA, independent audit opinion, legal opinion, or regulated tax representation must be handled by an appropriately licensed professional.',
            'cta' => [
                'heading' => 'Give Management More Reliable Financial Information',
                'button' => 'Hire a Senior Accountant',
            ],
        ],

        'executive-assistant' => [
            'slug' => 'executive-assistant',
            'label' => 'Executive Assistant',
            // Unsplash photo, free under the Unsplash licence: this page's hero, and its card on /services.
            'photo' => [
                'hero' => '/photo-executive-assistant.jpg',
                'card' => '/photo-executive-assistant-card.jpg',
                'alt' => 'A team meeting around laptops',
            ],
            'consultation_industry' => 'professional_services',
            'industry_page' => null,
            'industry_label' => null,
            'related' => ['project-coordinator', 'senior-accountant'],
            'card' => [
                'description' => 'Give executives more time to lead with dedicated support for schedules, communication, documents, research, reporting, and follow-up.',
                'cta' => 'Explore Executive Assistants',
            ],
            'hero' => [
                'eyebrow' => 'Offshore Executive Assistant',
                'headline' => 'Protect Your Time and Keep Priorities Moving',
                // Printed in the brand green.
                'highlight' => 'Protect Your Time',
                'text' => 'Hire a dedicated executive assistant to manage scheduling, communication, documents, research, reporting, meeting preparation, and follow-up during your U.S. business hours.',
                'primary_cta' => 'Discuss Your Executive Support Needs',
                'secondary_cta' => 'Request a Sample Profile',
                'availability' => 'Get reliable full-time or part-time administrative assistance aligned with your business processes and working hours.',
            ],
            'problem' => [
                'heading' => 'Is the Inbox Setting Your Agenda?',
                'text' => null,
                'points' => [
                    'The executive’s inbox controls the workday.',
                    'Important follow-ups are missed.',
                    'Meetings are scheduled without enough preparation.',
                    'Information is spread across emails, notes, and systems.',
                    'Reports and documents take too long to prepare.',
                    'Executives spend time on tasks that can be delegated.',
                    'Projects stall because action items are not tracked.',
                ],
            ],
            'responsibilities' => [
                'heading' => 'What Your Executive Assistant Can Support',
                'items' => [
                    'Manage calendars and appointments',
                    'Coordinate internal and external meetings',
                    'Organize and prioritize email',
                    'Prepare meeting agendas',
                    'Record and distribute meeting notes',
                    'Track action items and deadlines',
                    'Prepare reports and presentations',
                    'Format documents and correspondence',
                    'Conduct online research',
                    'Maintain contact and CRM records',
                    'Coordinate travel arrangements',
                    'Organize digital files',
                    'Follow up with team members and vendors',
                    'Support special projects',
                    'Maintain confidential information',
                ],
            ],
            'qualifications' => [
                'heading' => 'Ideal Qualifications',
                'items' => [
                    'Executive or administrative support experience',
                    'Excellent written and spoken English',
                    'Strong organizational judgment',
                    'Ability to anticipate next steps',
                    'Professional communication skills',
                    'Discretion with confidential information',
                    'Strong document and spreadsheet skills',
                ],
            ],
            'systems' => [
                'heading' => 'Systems and Software',
                'items' => ['Microsoft Outlook', 'Microsoft Teams', 'Microsoft 365', 'Google Workspace', 'Zoom', 'Calendly', 'Asana', 'Monday.com', 'ClickUp', 'HubSpot', 'Salesforce', 'DocuSign', 'Canva'],
            ],
            'kpis' => [
                'heading' => 'Role-Specific KPIs',
                'items' => [
                    'Scheduling accuracy',
                    'Meeting-preparation completion rate',
                    'Follow-up completion rate',
                    'Action items completed by deadline',
                    'Email response or routing time',
                    'Document accuracy',
                    'CRM update accuracy',
                    'Executive hours saved',
                    'Task completion rate',
                    'Stakeholder satisfaction',
                ],
            ],
            'reporting' => [
                'heading' => 'Suggested Reporting Structure',
                'text' => 'The only role here that reports to one person and works to their judgment.',
                'points' => [
                    'Reports directly to the executive they support',
                    'Works to a standing agreement on what may be answered, scheduled, or declined on your behalf',
                    'Handles confidential material under the same NDA every CorePathBPO employee signs',
                    'Escalates anything outside the agreed authority rather than guessing at it',
                ],
            ],
            'compliance_note' => null,
            'cta' => [
                'heading' => 'Give Your Leadership Team More Time to Lead',
                'button' => 'Hire an Executive Assistant',
            ],
        ],

    ],

];
