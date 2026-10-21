<?php

/*
|--------------------------------------------------------------------------
| Industry Staffing Landing Pages
|--------------------------------------------------------------------------
|
| The three verticals CorePathBPO sells to hardest, each with its own landing
| page at /services/{slug}. The pages share one Vue component and differ only
| in the content below -- three near-identical templates would drift apart the
| first time a shared section was reworded.
|
| Keyed by the route-name suffix: services.property-management and so on.
|
*/

return [

    /*
    |----------------------------------------------------------------------
    | Shared Across Every Industry Page
    |----------------------------------------------------------------------
    |
    | The process, the questions, and the trust line do not change with the
    | vertical, so they are written once rather than three times.
    |
    */

    'shared' => [

        'trust_line' => [
            'Dedicated Employees',
            'U.S. Business Hours',
            'Office-Based Operations',
            'Reliable Infrastructure',
        ],

        'process' => [
            'heading' => 'How CorePathBPO Builds Your Dedicated Team',
            'steps' => [
                [
                    'title' => 'Discovery',
                    'text' => 'We identify the responsibilities, systems, schedule, experience requirements, and expected outcomes.',
                ],
                [
                    'title' => 'Role Design',
                    'text' => 'We create a clear position profile and performance scorecard.',
                ],
                [
                    'title' => 'Recruitment and Selection',
                    'text' => 'We recruit, screen, and present qualified candidates for your review.',
                ],
                [
                    'title' => 'Onboarding and Integration',
                    'text' => 'Your selected employee is onboarded into your systems, procedures, and team structure.',
                ],
                [
                    'title' => 'Ongoing Support',
                    'text' => 'CorePathBPO provides office infrastructure, HR administration, attendance monitoring, payroll support, and workplace supervision.',
                ],
            ],
        ],

        'faq' => [
            'heading' => 'Questions U.S. Companies Ask Us',
            'items' => [
                [
                    'question' => 'Is the employee dedicated exclusively to our company?',
                    'answer' => 'Yes. Your employee works only for your business. They are not shared across clients and their day is not split between accounts.',
                ],
                [
                    'question' => 'What hours will the employee work?',
                    'answer' => 'Your business hours. Shifts are set to your time zone, whether that is Eastern, Central, Mountain, or Pacific.',
                ],
                [
                    'question' => 'Can we interview and select the candidate?',
                    'answer' => 'Yes. We recruit and screen, then present a shortlist. You interview them and choose who joins your team, and nobody is assigned to you sight unseen.',
                ],
                [
                    'question' => 'Can the employee use our current software?',
                    'answer' => 'Yes. We recruit against the systems you already run and train on them during onboarding. You provide the access; the work happens in your platforms, not a copy of them.',
                ],
                [
                    'question' => 'Who trains and manages the employee?',
                    'answer' => 'You do. You set the priorities, the training, and the performance expectations. We handle HR administration, attendance, payroll, and day-to-day workplace supervision.',
                ],
                [
                    'question' => 'What office and technology support does CorePathBPO provide?',
                    'answer' => 'A desk in our office, a company-managed computer, fiber internet with Starlink failover, generator-backed power, IT support, and the HR and admin operations behind all of it.',
                ],
                [
                    'question' => 'Can we begin with one employee?',
                    'answer' => 'Yes, and most clients do. One role proves the workflow before anything is scaled.',
                ],
                [
                    'question' => 'Can we expand the team later?',
                    'answer' => 'Yes. Adding a seat does not restart the relationship, and there is no local hiring cycle to wait through.',
                ],
                [
                    'question' => 'How long does recruitment usually take?',
                    'answer' => 'Most clients begin interviewing within one to two weeks of the consultation. Onboarding, workspace, and equipment setup takes about another week, so a fully integrated team is usually live within three to four weeks.',
                ],
                [
                    'question' => 'How is pricing determined?',
                    'answer' => 'A fixed hourly rate, typically $8 to $15 depending on the role and experience required. It bundles compensation, government-mandated benefits, HMO coverage, office space, equipment, IT, and HR support, with no separate overhead.',
                ],
            ],
        ],

        'form' => [
            'heading' => 'Tell Us What You Need',
            'text' => 'Share the role, the systems, and the schedule. We will come back within one business day with the roles that fit and what they cost.',
            'submit' => 'Build My Offshore Team',
            'confirmation' => 'Thank you for contacting CorePathBPO. We’ve received your staffing requirements, and a member of our team will contact you within one business day.',
        ],

    ],

    'pages' => [

        'property-management' => [
            'slug' => 'property-management-offshore-staffing',
            // Preselected in this page's form, and what the lead is filed under.
            'consultation_industry' => 'property_management',
            'label' => 'Property Management',

            'hero' => [
                'eyebrow' => 'Property Management Offshore Staffing',
                'headline' => 'Build a More Efficient Property Management Team',
                // Printed in the brand green.
                'highlight' => 'Efficient',
                'text' => 'Dedicated, office-based professionals who support your leasing, maintenance, accounting, resident communication, and administrative workflows while working your U.S. business hours.',
                'primary_cta' => 'Discuss Your Staffing Needs',
                'secondary_cta' => 'View Property Management Roles',
            ],

            'pain' => [
                'heading' => 'Is Administrative Work Limiting Your Portfolio’s Growth?',
                'text' => 'As a property management company grows, its local team can become overwhelmed by repetitive communication, maintenance follow-up, application processing, accounting tasks, and data entry. Important work gets delayed while managers spend valuable time keeping up with routine processes.',
                'points' => [
                    'Leasing staff spend too much time following up on applications and documents.',
                    'Maintenance coordinators struggle to manage tenant and vendor communication.',
                    'Property managers are pulled into repetitive administrative work.',
                    'Accounting teams face backlogs in reconciliation, invoice processing, and reporting.',
                    'Leads and inquiries do not receive consistent follow-up.',
                    'Renewals, inspections, and compliance deadlines require manual tracking.',
                    'Processes vary between team members and properties.',
                    'Local hiring costs make it difficult to add enough support.',
                ],
            ],

            'solution' => [
                'heading' => 'Dedicated Support Built Around Your Property Management Workflow',
                'paragraphs' => [
                    'CorePathBPO helps property management companies build dedicated offshore teams that operate as an extension of their existing staff. Your employee follows your procedures, uses your systems, works your preferred schedule, and reports to the manager you designate.',
                    'We support recruitment, office infrastructure, HR administration, payroll, attendance, and workplace supervision while you maintain control over responsibilities, priorities, training, and performance expectations.',
                ],
            ],

            'roles' => [
                'heading' => 'Property Management Roles You Can Build Through CorePathBPO',
                'groups' => [
                    [
                        'title' => 'Leasing and applications',
                        'roles' => [
                            'Leasing Coordinator',
                            'Leasing Administrative Assistant',
                            'Application Processing Specialist',
                            'Lead Follow-Up Specialist',
                            'Showing Coordinator',
                            'Renewal Coordinator',
                        ],
                    ],
                    [
                        'title' => 'Maintenance operations',
                        'roles' => [
                            'Maintenance Coordinator',
                            'Work Order Coordinator',
                            'Vendor Coordinator',
                            'Make-Ready Coordinator',
                            'Maintenance Administrative Assistant',
                            'After-Hours Call Coordinator',
                        ],
                    ],
                    [
                        'title' => 'Resident and owner support',
                        'roles' => [
                            'Resident Services Coordinator',
                            'Tenant Communication Specialist',
                            'Owner Services Assistant',
                            'Customer Support Representative',
                            'Move-In and Move-Out Coordinator',
                        ],
                    ],
                    [
                        'title' => 'Accounting and administration',
                        'roles' => [
                            'Property Management Bookkeeper',
                            'Accounts Payable Specialist',
                            'Accounts Receivable Specialist',
                            'Reconciliation Specialist',
                            'Administrative Assistant',
                            'Data and Reporting Specialist',
                        ],
                    ],
                ],
            ],

            'workflows' => [
                'heading' => 'Workflows Your Offshore Team Can Support',
                'items' => [
                    'Responding to leasing inquiries',
                    'Following up with prospective tenants',
                    'Processing applications and supporting documents',
                    'Coordinating income and identity verification',
                    'Preparing lease and renewal documentation',
                    'Monitoring lease expirations',
                    'Creating and updating work orders',
                    'Communicating with tenants and vendors',
                    'Scheduling maintenance appointments',
                    'Following up on incomplete work orders',
                    'Coordinating make-ready work',
                    'Processing vendor invoices',
                    'Reconciling bank and trust accounts',
                    'Tracking owner and tenant balances',
                    'Preparing recurring operational reports',
                    'Updating CRM and property-management records',
                ],
            ],

            'systems' => [
                'heading' => 'Work Within the Systems You Already Use',
                'text' => 'CorePathBPO recruits based on your operational and technical requirements. Team members can be trained to work within platforms such as:',
                'items' => [
                    'AppFolio', 'Propertyware', 'Buildium', 'Rent Manager', 'Yardi',
                    'Property Meld', 'ShowMojo', 'LeadSimple', 'DocuSign', 'QuickBooks',
                    'Xero', 'Microsoft 365', 'Google Workspace', 'Asana', 'Monday.com', 'Dialpad',
                ],
                'disclaimer' => 'Software names are shown as examples of platforms commonly used by property management companies. CorePathBPO is not affiliated with or endorsed by these providers.',
            ],

            'kpis' => [
                'heading' => 'Measure Performance With Role-Specific KPIs',
                'text' => 'Your employee’s scorecard can be built around measurable operational outcomes, including:',
                'items' => [
                    'Lead response time',
                    'Application processing turnaround time',
                    'Percentage of applications with complete documentation',
                    'Renewal follow-up completion rate',
                    'Work orders acknowledged within target time',
                    'Average work-order resolution time',
                    'Number of overdue work orders',
                    'Vendor follow-up completion rate',
                    'Resident response time',
                    'Invoice processing accuracy',
                    'Reconciliation completion rate',
                    'CRM record accuracy',
                    'Task completion rate',
                    'Customer satisfaction score',
                ],
            ],

            'teams' => [
                'heading' => 'Start With One Role or Build a Complete Support Team',
                'tiers' => [
                    [
                        'title' => 'Starter team',
                        'roles' => ['One Leasing or Administrative Coordinator'],
                        'note' => 'Reports directly to your U.S. manager. Best for companies needing immediate administrative capacity.',
                    ],
                    [
                        'title' => 'Operations support team',
                        'roles' => ['Leasing Coordinator', 'Maintenance Coordinator', 'Property Management Bookkeeper'],
                        'note' => 'Supported by a CorePathBPO team lead.',
                    ],
                    [
                        'title' => 'Scaled portfolio team',
                        'roles' => [
                            'Leasing and Applications Specialist',
                            'Renewal Coordinator',
                            'Maintenance Coordinator',
                            'Vendor Coordinator',
                            'Bookkeeper or Accounting Specialist',
                            'Operations Supervisor',
                        ],
                        'note' => null,
                    ],
                ],
                'note' => 'Final team structure should be based on portfolio size, transaction volume, service model, operating hours, and existing management capacity.',
            ],

            'case_study' => [
                'heading' => 'How a U.S. Property Services Business Expanded Its Operational Capacity',
                'paragraphs' => [
                    'A growing U.S. property services business needed additional support for daily scheduling, work-order coordination, make-ready projects, customer communication, and operational follow-up.',
                    'CorePathBPO helped establish an office-based offshore team with defined responsibilities, U.S.-hour coverage, documented workflows, and regular performance reporting. This provided the local management team with more consistent administrative support and greater visibility into daily operations.',
                ],
                'cta_label' => 'Read the Property Services Case Study',
                // No case study has been published yet, so the button is withheld
                // rather than pointed at a page that does not exist.
                'cta_url' => null,
            ],

            'cta' => [
                'heading' => 'Build the Support Structure Your Portfolio Needs',
                'text' => 'Tell us about your portfolio, current workload, systems, and operational challenges. We’ll help you identify the right role and team structure.',
                'primary' => 'Schedule a Free Consultation',
                'secondary' => 'Request a Sample Role Scorecard',
            ],
        ],

        'construction' => [
            'slug' => 'construction-offshore-staffing',
            // Preselected in this page's form, and what the lead is filed under.
            'consultation_industry' => 'construction',
            'label' => 'Construction',

            'hero' => [
                'eyebrow' => 'Construction Offshore Staffing',
                'headline' => 'Expand Your Construction Team Without Adding Local Overhead',
                // Printed in the brand green.
                'highlight' => 'Expand',
                'text' => 'Dedicated professionals supporting estimating, preconstruction, project coordination, CAD drafting, documentation, accounting, and administrative operations during your U.S. business hours.',
                'primary_cta' => 'Discuss Your Construction Role',
                'secondary_cta' => 'View Construction Roles',
            ],

            'pain' => [
                'heading' => 'Is Administrative and Preconstruction Work Slowing Down Your Projects?',
                'text' => null,
                'points' => [
                    'Estimators do not have enough time to evaluate every opportunity.',
                    'Bid invitations and subcontractor quotes require constant follow-up.',
                    'Project managers spend too much time updating records and documents.',
                    'Purchase orders and change orders are not processed consistently.',
                    'Project files are incomplete or difficult to locate.',
                    'Daily reports and cost updates are delayed.',
                    'Accounting teams struggle with invoice and job-costing backlogs.',
                    'Local hiring costs make support positions difficult to fill.',
                ],
            ],

            'solution' => [
                'heading' => 'Dedicated Construction Support Integrated With Your Existing Team',
                'paragraphs' => [
                    'CorePathBPO recruits professionals based on your construction specialty, project type, software, and workflow. Your offshore employee works as a dedicated member of your organization, following your estimating standards, approval process, reporting structure, and project procedures.',
                ],
            ],

            'roles' => [
                'heading' => 'Construction Roles You Can Build Through CorePathBPO',
                // One stacked card, a row per category, rather than a grid
                // of columns. Each row may carry an icon and a page of its own.
                'layout' => 'list',
                'groups' => [
                    [
                        'title' => 'Construction Estimating & Preconstruction',
                        'icon' => 'calculator',
                        'href' => '/services/construction-estimator',
                        'roles' => [
                            'Construction Estimators',
                            'Senior Estimators',
                            'Project Estimators',
                            'Preconstruction Estimators',
                        ],
                    ],
                    [
                        'title' => 'Project Coordination & Administration',
                        'icon' => 'clipboard',
                        'href' => '/services/project-coordinator',
                        'roles' => [
                            'Preconstruction Coordinators',
                            'Project Coordinators',
                            'Construction Project Coordinators',
                            'Project Administrators',
                            'Project Support Specialists',
                        ],
                    ],
                    [
                        'title' => 'CAD & Drafting Support',
                        'icon' => 'drafting',
                        'href' => '/services/offshore-cad-drafting',
                        'roles' => [
                            'AutoCAD Drafters',
                            'CAD Drafters',
                            'CAD Technicians',
                            'Drafting Technicians',
                            'Construction Drafters',
                            'Architectural Drafters',
                            'Civil Drafters',
                        ],
                    ],
                ],
            ],

            // A specialty with a section of its own on this page, below the
            // roles. Optional: only construction has one.
            'specialty' => [
                'id' => 'cad-drafting',
                'eyebrow' => 'CAD & Drafting Support',
                'heading' => 'Offshore CAD & Drafting Support',
                'subheading' => 'Expand Your Drafting Capacity With Dedicated Offshore CAD Professionals',
                'paragraphs' => [
                    'CorePathBPO.com Corp helps U.S. construction, architectural, and engineering companies build dedicated offshore CAD and drafting teams in the Philippines.',
                    'Our office-based professionals work exclusively for your business, following your drafting standards, software requirements, project workflows, and preferred U.S. working hours.',
                    'Whether you need additional drafting support for construction plans, architectural drawings, civil engineering projects, or technical documentation, our staffing model provides a cost-effective way to expand your team’s capacity without the overhead of hiring additional U.S.-based employees.',
                ],
                'roles' => [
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
                'support' => [
                    'heading' => 'How Our Offshore CAD & Drafting Professionals Can Support Your Business',
                    'text' => 'Depending on their qualifications and your project requirements, dedicated offshore drafting professionals can assist with:',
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
                    'note' => 'Our professionals can work with your existing CAD software, project management tools, and documentation systems, based on the qualifications required for each position.',
                ],
                'compliance_note' => 'Technical drawings requiring professional approval, certification, or stamping remain subject to review by appropriately licensed professionals.',
                'benefits' => [
                    'heading' => 'Why Choose CorePathBPO for Offshore CAD & Drafting Staffing?',
                    'items' => [
                        ['title' => 'Dedicated Team Members', 'text' => 'Your offshore professional works exclusively for your company.'],
                        ['title' => 'Office-Based Operations', 'text' => 'Employees work from CorePathBPO’s office in the Philippines, supported by reliable connectivity and backup infrastructure.'],
                        ['title' => 'U.S. Business Hours Alignment', 'text' => 'Coordinate with your offshore team during your preferred U.S. working hours.'],
                        ['title' => 'Your Software, Your Standards', 'text' => 'Our professionals follow your established drafting procedures, software requirements, and project specifications.'],
                        ['title' => 'Cost-Efficient Team Expansion', 'text' => 'Build additional drafting capacity while potentially reducing overall staffing costs compared with equivalent U.S.-based positions.'],
                    ],
                ],
                'cta' => [
                    'heading' => 'Need a Dedicated Offshore CAD Drafter?',
                    'paragraphs' => [
                        'Whether you need an AutoCAD Drafter, Architectural Drafter, Civil Drafter, or an entire CAD support team, CorePathBPO can help you identify qualified offshore professionals suited to your business requirements.',
                        'Build your offshore CAD and drafting team with CorePathBPO. Contact us today to discuss your staffing needs and request a customized staffing proposal.',
                    ],
                    'button' => 'Hire an Offshore CAD Drafter',
                    // The dedicated page for this specialty, for the visitor
                    // who wants the full detail before enquiring.
                    'learn_more' => ['label' => 'Explore offshore CAD drafting', 'href' => '/services/offshore-cad-drafting'],
                    // Filled into the enquiry form's position field when the
                    // button takes the visitor there.
                    'position' => 'CAD Drafter',
                ],
            ],

            'workflows' => [
                'heading' => 'Construction Workflows Your Team Can Support',
                'items' => [
                    'Reviewing plans and specifications',
                    'Preparing quantity takeoffs',
                    'Building estimate worksheets',
                    'Organizing bid invitations',
                    'Following up with subcontractors',
                    'Compiling subcontractor quotes',
                    'Maintaining bid calendars',
                    'Creating project folders',
                    'Updating budgets and cost codes',
                    'Preparing purchase orders',
                    'Tracking submittals and requests for information',
                    'Maintaining change-order logs',
                    'Updating project schedules',
                    'Processing vendor invoices',
                    'Preparing daily or weekly project reports',
                    'Organizing closeout documentation',
                ],
            ],

            'systems' => [
                'heading' => 'Work Within the Systems You Already Use',
                'text' => 'CorePathBPO recruits based on your operational and technical requirements. Team members can be trained to work within platforms such as:',
                'items' => [
                    'Buildertrend', 'Procore', 'BuildingConnected', 'Bluebeam', 'PlanSwift',
                    'STACK', 'Autodesk Construction Cloud', 'CoConstruct', 'Sage', 'QuickBooks',
                    'Xero', 'Microsoft Project', 'Smartsheet', 'Monday.com', 'Asana',
                    'Microsoft 365', 'Google Workspace',
                ],
                'disclaimer' => 'Software names are shown as examples of platforms commonly used by construction companies. CorePathBPO is not affiliated with or endorsed by these providers.',
            ],

            'kpis' => [
                'heading' => 'Construction KPIs You Can Track',
                'text' => 'Your employee’s scorecard can be built around measurable operational outcomes, including:',
                'items' => [
                    'Takeoff turnaround time',
                    'Estimate completion rate',
                    'Bid submission timeliness',
                    'Bid invitation response rate',
                    'Subcontractor quote coverage',
                    'Estimate accuracy',
                    'Project-file completeness',
                    'Purchase-order processing time',
                    'Change-order log accuracy',
                    'Submittal and RFI tracking accuracy',
                    'Invoice coding accuracy',
                    'Schedule update completion',
                    'On-time reporting rate',
                    'Open-item aging',
                ],
            ],

            'teams' => [
                'heading' => 'Start With One Role or Build a Complete Support Team',
                'tiers' => [
                    [
                        'title' => 'Estimating support',
                        'roles' => ['Takeoff Specialist', 'Estimator or Bid Coordinator'],
                        'note' => 'Reports to your Chief Estimator or Preconstruction Manager.',
                    ],
                    [
                        'title' => 'Project support',
                        'roles' => ['Project Coordinator', 'Document Control Specialist', 'Purchasing or Accounting Assistant'],
                        'note' => 'Reports to your Project Manager or Operations Manager.',
                    ],
                    [
                        'title' => 'Scaled construction support team',
                        'roles' => [
                            'Estimator',
                            'Bid Coordinator',
                            'Project Coordinator',
                            'Accounting Specialist',
                            'Administrative Team Lead',
                        ],
                        'note' => null,
                    ],
                ],
                'note' => 'Final team structure should be based on project volume, bid activity, contract type, operating hours, and existing management capacity.',
            ],

            'case_study' => [
                'heading' => 'Turn Repetitive Construction Work Into a Managed Process',
                'paragraphs' => [
                    'CorePathBPO can help a construction company document a role around its estimating or project-management workflow, recruit for the required technical background, and establish measurable expectations for turnaround time, accuracy, communication, and follow-up.',
                ],
                'cta_label' => null,
                'cta_url' => null,
            ],

            'cta' => [
                'heading' => 'Give Your Construction Team More Capacity',
                'text' => 'Tell us about your projects, software, workflow, and current bottlenecks. We’ll help you design a role that supports measurable operational outcomes.',
                'primary' => 'Schedule a Construction Staffing Consultation',
                'secondary' => 'Request a Construction Role Scorecard',
            ],
        ],

        'home-services' => [
            'slug' => 'home-services-offshore-staffing',
            // Preselected in this page's form, and what the lead is filed under.
            'consultation_industry' => 'home_services',
            'label' => 'Home Services',

            'hero' => [
                'eyebrow' => 'Home-Services Offshore Staffing',
                'headline' => 'Keep Your Technicians Productive and Your Customers Informed',
                // Printed in the brand green.
                'highlight' => 'Productive',
                'text' => 'Dedicated offshore professionals supporting calls, scheduling, dispatch, work orders, estimates, invoicing, and customer follow-up during your U.S. business hours.',
                'primary_cta' => 'Discuss Your Staffing Needs',
                'secondary_cta' => 'View Home-Service Roles',
            ],

            'pain' => [
                'heading' => 'Your Field Team Should Not Be Buried in Administrative Work',
                'text' => null,
                'points' => [
                    'Calls and online inquiries are not answered quickly.',
                    'Technicians lose time handling scheduling and customer updates.',
                    'Work orders are not consistently monitored from start to finish.',
                    'Estimates and invoices are delayed.',
                    'Customers do not receive timely appointment reminders.',
                    'Vendor and material follow-ups require significant management time.',
                    'Maintenance agreements and recurring services are not tracked consistently.',
                    'Dispatchers and local coordinators become overloaded during busy periods.',
                ],
            ],

            'solution' => [
                'heading' => 'Reliable Back-Office Support for Your Field-Service Operation',
                'paragraphs' => [
                    'CorePathBPO provides dedicated, office-based employees who support your customer and operational workflows. Your employee works inside your systems, follows your scripts and procedures, and coordinates directly with your local managers and technicians.',
                ],
            ],

            'roles' => [
                'heading' => 'Home-Service Roles You Can Build Through CorePathBPO',
                'groups' => [
                    [
                        'title' => 'Customer and dispatch support',
                        'roles' => [
                            'Customer Service Representative',
                            'Appointment Scheduler',
                            'Dispatcher',
                            'Call Coordinator',
                            'After-Hours Support Coordinator',
                            'Lead Follow-Up Specialist',
                        ],
                    ],
                    [
                        'title' => 'Operational support',
                        'roles' => [
                            'Work Order Coordinator',
                            'Field Service Coordinator',
                            'Maintenance Agreement Coordinator',
                            'Estimate Follow-Up Specialist',
                            'Vendor Coordinator',
                            'Inventory Administrative Assistant',
                        ],
                    ],
                    [
                        'title' => 'Accounting and administration',
                        'roles' => [
                            'Accounts Receivable Specialist',
                            'Accounts Payable Specialist',
                            'Invoicing Coordinator',
                            'Bookkeeper',
                            'Administrative Assistant',
                            'Operations Reporting Specialist',
                        ],
                    ],
                ],
            ],

            'workflows' => [
                'heading' => 'Workflows Your Offshore Team Can Support',
                'items' => [
                    'Answering calls and online inquiries',
                    'Scheduling and confirming appointments',
                    'Dispatching technicians',
                    'Sending appointment reminders',
                    'Updating customers regarding technician arrival',
                    'Creating and monitoring work orders',
                    'Following up on incomplete jobs',
                    'Preparing and sending estimates',
                    'Following up on unapproved estimates',
                    'Processing invoices',
                    'Following up on unpaid balances',
                    'Coordinating vendors and materials',
                    'Updating customer records',
                    'Tracking recurring service agreements',
                    'Requesting customer reviews',
                    'Preparing daily operational reports',
                ],
            ],

            'systems' => [
                'heading' => 'Work Within the Systems You Already Use',
                'text' => 'CorePathBPO recruits based on your operational and technical requirements. Team members can be trained to work within platforms such as:',
                'items' => [
                    'ServiceTitan', 'Jobber', 'Housecall Pro', 'FieldEdge', 'Service Fusion',
                    'Workiz', 'BuildOps', 'Salesforce', 'HubSpot', 'QuickBooks', 'Xero',
                    'Dialpad', 'RingCentral', 'Microsoft 365', 'Google Workspace', 'Asana', 'Monday.com',
                ],
                'disclaimer' => 'Software names are shown as examples of platforms commonly used by home-service companies. CorePathBPO is not affiliated with or endorsed by these providers.',
            ],

            'kpis' => [
                'heading' => 'Home-Service KPIs You Can Monitor',
                'text' => 'Your employee’s scorecard can be built around measurable operational outcomes, including:',
                'items' => [
                    'Call answer rate',
                    'Missed-call follow-up time',
                    'Lead response time',
                    'Booking conversion rate',
                    'Schedule accuracy',
                    'On-time appointment confirmation rate',
                    'Work orders completed per day',
                    'Number of overdue work orders',
                    'Estimate follow-up completion',
                    'Estimate approval rate',
                    'Invoice-processing turnaround time',
                    'Accounts receivable follow-up rate',
                    'Customer response time',
                    'Review-request completion rate',
                    'Customer satisfaction score',
                ],
            ],

            'teams' => [
                'heading' => 'Start With One Role or Build a Complete Support Team',
                'tiers' => [
                    [
                        'title' => 'Customer-service support',
                        'roles' => ['Customer Service Representative', 'Scheduler or Dispatcher'],
                        'note' => 'Reports to your local Operations Manager.',
                    ],
                    [
                        'title' => 'Operational support',
                        'roles' => ['Work Order Coordinator', 'Estimate and Invoice Coordinator', 'Customer Follow-Up Specialist'],
                        'note' => null,
                    ],
                    [
                        'title' => 'Scaled home-services team',
                        'roles' => [
                            'Customer Service Representative',
                            'Dispatcher',
                            'Work Order Coordinator',
                            'Accounting Specialist',
                            'Offshore Operations Supervisor',
                        ],
                        'note' => null,
                    ],
                ],
                'note' => 'Final team structure should be based on call volume, technician headcount, service area, operating hours, and existing management capacity.',
            ],

            'case_study' => [
                'heading' => 'Supporting Growth Without Overloading the Local Team',
                'paragraphs' => [
                    'A U.S. home and property services company needed more consistent support for scheduling, work orders, make-ready projects, customer communication, and daily operational reporting.',
                    'CorePathBPO helped organize dedicated offshore roles around these workflows. The office-based team worked U.S. hours, coordinated with local managers and field technicians, and followed measurable daily expectations.',
                ],
                'cta_label' => null,
                'cta_url' => null,
            ],

            'cta' => [
                'heading' => 'Let Your Field Team Focus on the Work That Generates Revenue',
                'text' => 'We’ll help you identify which calls, scheduling, dispatch, work-order, accounting, and follow-up responsibilities can be assigned to a dedicated offshore employee.',
                'primary' => 'Schedule a Free Consultation',
                'secondary' => 'Request a Sample Candidate Profile',
            ],
        ],

    ],

];
