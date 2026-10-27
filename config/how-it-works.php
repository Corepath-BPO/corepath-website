<?php

/*
|--------------------------------------------------------------------------
| How It Works
|--------------------------------------------------------------------------
|
| Everything the public /how-it-works page says. Held here rather than in the
| Vue component for the same reason as config/pricing.php: it is long, it is
| edited by people who do not read Vue, and several passages -- the timing
| estimates, the employment structure, the replacement policy -- are
| commitments somebody has to be able to change in one place.
|
| Each of the six steps has the same shape: paragraphs, then any number of
| titled lists, then any number of titled notes, then an optional call to
| action. One template renders all six.
|
*/

return [

    'hero' => [
        'eyebrow' => 'How CorePathBPO works',
        'headline' => 'From Role Design to a Fully Integrated Offshore Employee',
        'highlight' => 'Fully Integrated',
        'paragraphs' => [
            'CorePathBPO helps you define the right position, recruit qualified candidates, select your employee, establish an office-based workspace, and integrate the new team member into your operation.',
            'You control the employee’s responsibilities, priorities, systems, training, and performance expectations. We support recruitment, employment administration, office infrastructure, payroll, attendance, and local workplace operations.',
        ],
        'primary_cta' => 'Start Building Your Team',
        'secondary_cta' => 'Request a Staffing Consultation',
        'trust_line' => 'Dedicated Employees • Client-Selected Candidates • U.S. Business Hours • Office-Based Operations',
    ],

    'timeline' => [
        'eyebrow' => 'The process',
        'heading' => 'Your Offshore Team in Six Clear Steps',
        'paragraphs' => [
            'Our process is designed to give you visibility and control at every stage. You approve the role, interview the candidates, make the final selection, provide role-specific training, and manage the employee’s daily priorities.',
            'CorePathBPO coordinates the recruitment, employment, infrastructure, and local administrative support needed to maintain the position.',
        ],
        'columns' => ['Step', 'Stage', 'Typical timing'],
        'rows' => [
            ['step' => '1', 'stage' => 'Discovery and staffing assessment', 'timing' => '1–2 business days'],
            ['step' => '2', 'stage' => 'Role design and approval', 'timing' => '1–3 business days'],
            ['step' => '3', 'stage' => 'Recruitment and screening', 'timing' => 'Approximately 1–3 weeks'],
            ['step' => '4', 'stage' => 'Client interviews and selection', 'timing' => 'Approximately 2–5 business days'],
            ['step' => '5', 'stage' => 'Employment setup and onboarding', 'timing' => 'Approximately 3–10 business days'],
            ['step' => '6', 'stage' => 'Integration and ongoing support', 'timing' => 'Begins on the employee’s start date'],
        ],
        'disclaimer' => 'Recruitment and onboarding timelines are estimates, not guarantees. Timing depends on the role’s complexity, required experience, compensation, schedule, candidate availability, interview availability, background checks, notice periods, equipment, and system-access requirements.',
    ],

    'steps' => [

        [
            'number' => '01',
            'stage' => 'Discovery and staffing assessment',
            'heading' => 'We Begin With the Work—Not Just a Job Title',
            'paragraphs' => [
                'During the initial consultation, we learn what your company needs to accomplish, which responsibilities are consuming local management time, and what a successful staffing arrangement would look like.',
            ],
            'lists' => [
                [
                    'title' => 'We evaluate',
                    'items' => [
                        'Business objectives',
                        'Current operational challenges',
                        'Position title and department',
                        'Daily, weekly, and monthly responsibilities',
                        'Required experience',
                        'Required technical skills',
                        'Systems and software',
                        'Full-time or part-time schedule, and time zone',
                        'Communication requirements',
                        'Reporting structure',
                        'Expected outputs',
                        'Performance indicators',
                        'Target start date',
                        'Number of employees required',
                        'Available onboarding and training resources',
                    ],
                ],
            ],
            'notes' => [
                [
                    'title' => 'Client responsibility',
                    'text' => 'You provide accurate information about the position, required skills, schedule, systems, and expected outcomes.',
                ],
                [
                    'title' => 'CorePathBPO responsibility',
                    'text' => 'We assess whether the responsibilities can be performed successfully through an office-based offshore position and recommend an appropriate role structure.',
                ],
            ],
            'cta' => ['label' => 'Schedule a Staffing Assessment', 'route' => 'contact'],
        ],

        [
            'number' => '02',
            'stage' => 'Role design and approval',
            'heading' => 'We Turn Your Needs Into a Clear Role Scorecard',
            'paragraphs' => [
                'Before recruitment begins, CorePathBPO works with you to document the position. A clearly defined role improves candidate matching, interview quality, onboarding, and long-term performance.',
            ],
            'lists' => [
                [
                    'title' => 'The role profile should include',
                    'items' => [
                        'Position title',
                        'Role purpose',
                        'Primary responsibilities',
                        'Daily, weekly, and monthly tasks',
                        'Required education or professional background',
                        'Minimum experience',
                        'Required systems and software',
                        'Work schedule',
                        'Direct supervisor',
                        'Communication expectations',
                        'Decision-making authority',
                        'Approval requirements',
                        'Escalation procedures',
                        'Expected turnaround times',
                        'Quality standards',
                        'Key performance indicators',
                        'First 30-, 60-, and 90-day expectations',
                        'Approved compensation and client-rate range',
                    ],
                ],
            ],
            'notes' => [
                [
                    'title' => 'Approval',
                    'text' => 'Recruitment begins after the client approves the position profile, required qualifications, schedule, and commercial terms.',
                ],
            ],
            'cta' => ['label' => 'Download a Role Scorecard', 'route' => 'contact'],
        ],

        [
            'number' => '03',
            'stage' => 'Recruitment and screening',
            'heading' => 'We Recruit for the Actual Responsibilities of the Role',
            'paragraphs' => [
                'CorePathBPO sources and evaluates candidates against the approved role profile. We focus on relevant experience, demonstrated skills, communication ability, schedule compatibility, and long-term suitability.',
            ],
            'lists' => [
                [
                    'title' => 'Standard screening process',
                    'intro' => 'Depending on the position, screening may include:',
                    'items' => [
                        'Résumé and employment-history review',
                        'Initial application review',
                        'Work-schedule and location verification',
                        'Compensation alignment',
                        'English communication assessment',
                        'Behavioral or competency-based interview',
                        'Role-specific technical interview',
                        'Skills assessment or practical exercise',
                        'Software-experience verification',
                        'Reference checks',
                        'Identity and background checks, when authorized',
                        'Final review against the approved scorecard',
                    ],
                ],
                [
                    'title' => 'Role-specific assessments',
                    'intro' => 'Assessments may include:',
                    'items' => [
                        'Accounting or bookkeeping exercises',
                        'Spreadsheet proficiency',
                        'Written communication',
                        'Customer-service scenarios',
                        'Construction plan interpretation',
                        'Quantity takeoff exercises',
                        'Estimating exercises',
                        'Project-coordination scenarios',
                        'Work-order prioritization',
                        'Software or systems exercises',
                        'Administrative accuracy tests',
                        'Technical or automation exercises',
                    ],
                ],
            ],
            'notes' => [
                [
                    'title' => 'About the assessments',
                    'text' => 'The assessment process is customized to the role. Not every test or screening step applies to every candidate. Any specialized, paid, regulated, or enhanced background screening will be identified before it is performed.',
                ],
                [
                    'title' => 'Candidate volume',
                    'text' => 'CorePathBPO prioritizes candidate quality over résumé volume. We present candidates who substantially meet the approved role requirements rather than forwarding every available application.',
                ],
            ],
            'cta' => null,
        ],

        [
            'number' => '04',
            'stage' => 'Client interviews and selection',
            'heading' => 'You Interview the Candidates and Make the Final Selection',
            'paragraphs' => [
                'CorePathBPO coordinates interviews between your company and the shortlisted candidates. You can evaluate technical ability, communication style, experience, judgment, and fit with your team.',
            ],
            'lists' => [
                [
                    'title' => 'The client may',
                    'items' => [
                        'Review candidate résumés',
                        'Review available assessment results',
                        'Participate in one or more interviews',
                        'Ask role-specific questions',
                        'Request a practical exercise when appropriate',
                        'Compare qualified candidates',
                        'Identify a preferred candidate',
                        'Decline candidates who do not meet expectations',
                        'Request continued recruitment when appropriate',
                    ],
                ],
                [
                    'title' => 'CorePathBPO will',
                    'items' => [
                        'Coordinate interview schedules',
                        'Provide candidate information',
                        'Prepare candidates for the interview process',
                        'Collect structured client feedback',
                        'Communicate next steps',
                        'Coordinate any approved follow-up assessment',
                    ],
                ],
                [
                    'title' => 'The client will',
                    'items' => [
                        'Provide timely interview availability',
                        'Use lawful and job-related questions',
                        'Evaluate candidates consistently',
                        'Protect candidate information',
                        'Provide prompt and specific feedback',
                        'Make the final selection decision',
                    ],
                ],
            ],
            'notes' => [
                [
                    'title' => 'Selection',
                    'text' => 'No candidate is assigned to your company without your approval. Final employment remains subject to CorePathBPO’s internal requirements, completion of applicable screening, acceptance of the employment offer, and confirmation of the agreed start date.',
                ],
            ],
            'cta' => null,
        ],

        [
            'number' => '05',
            'stage' => 'Employment setup and onboarding',
            'heading' => 'We Prepare the Employee and Workplace for Launch',
            'paragraphs' => [
                'After selection, CorePathBPO coordinates the employment and workplace setup required for the employee’s start date.',
            ],
            'lists' => [
                [
                    'title' => 'CorePathBPO onboarding',
                    'intro' => 'The setup process may include:',
                    'items' => [
                        'Employment-offer preparation',
                        'Employment-document completion',
                        'HR orientation',
                        'Payroll enrollment',
                        'Timekeeping setup',
                        'Policy acknowledgment',
                        'Confidentiality documentation',
                        'Workstation assignment',
                        'Standard computer preparation',
                        'Internet and backup-connectivity testing',
                        'Headset and communication testing',
                        'Installation of approved software',
                        'Account and access coordination',
                        'Security settings',
                        'Client and employee kickoff meeting',
                        'First-week schedule',
                        'Initial performance-scorecard setup',
                    ],
                ],
                [
                    'title' => 'Client onboarding',
                    'intro' => 'The client is generally responsible for:',
                    'items' => [
                        'Company orientation',
                        'Role-specific training',
                        'Process and procedure training',
                        'Software licenses and client-system access',
                        'Login credentials',
                        'Standard operating procedures',
                        'Communication-channel access',
                        'Sample completed work',
                        'Templates and scripts',
                        'Approval limits',
                        'Escalation rules',
                        'Quality standards',
                        'Initial task assignments',
                        'Designating a direct supervisor',
                        'Providing timely feedback',
                    ],
                ],
            ],
            'notes' => [
                [
                    'title' => 'Data security',
                    'text' => 'Access should follow the principle of least privilege. Employees should receive only the systems and information required for their responsibilities. Clients should use individual user accounts and avoid sharing master passwords. Access should be updated promptly when responsibilities change and removed when an assignment ends.',
                ],
            ],
            'cta' => null,
        ],

        [
            'number' => '06',
            'stage' => 'Integration and ongoing support',
            'heading' => 'The Employee Becomes Part of Your Operating Team',
            'paragraphs' => [
                'The employee works within your established procedures, systems, schedule, and reporting structure. Your company directs the employee’s day-to-day responsibilities, while CorePathBPO provides local employment and workplace support.',
            ],
            'lists' => [
                [
                    'title' => 'The client manages',
                    'items' => [
                        'Daily priorities',
                        'Role-specific assignments',
                        'Process training',
                        'Work-product review',
                        'Approval authority',
                        'Operational feedback',
                        'Performance expectations',
                        'Department communication',
                        'Access to required systems',
                        'Changes to responsibilities',
                    ],
                ],
                [
                    'title' => 'CorePathBPO supports',
                    'items' => [
                        'HR administration',
                        'Payroll administration',
                        'Attendance monitoring',
                        'Leave coordination',
                        'Local workplace supervision',
                        'Office facilities',
                        'Standard workstation support',
                        'Internet and business-continuity infrastructure',
                        'Employee-relations administration',
                        'Performance-documentation coordination',
                        'Recruitment support when an approved replacement is required',
                    ],
                ],
                [
                    'title' => 'The employee is expected to',
                    'items' => [
                        'Work the approved schedule',
                        'Follow client and CorePathBPO policies',
                        'Complete assigned responsibilities',
                        'Maintain accurate records',
                        'Communicate progress and blockers',
                        'Protect confidential information',
                        'Meet agreed quality and turnaround standards',
                        'Escalate issues according to the approved procedure',
                        'Participate in coaching and performance reviews',
                    ],
                ],
            ],
            'notes' => [],
            'cta' => null,
        ],

    ],

    'employment' => [
        'eyebrow' => 'Employment structure',
        'heading' => 'Who Employs the Offshore Employee?',
        'paragraphs' => [
            'The offshore employee is employed and paid by CorePathBPO in the Philippines. CorePathBPO administers employment documentation, payroll, attendance, statutory employment requirements, and local workplace matters.',
            'The client directs the employee’s role-specific work, priorities, systems, training, deliverables, and performance expectations within the staffing arrangement.',
            'Clients should coordinate compensation changes, disciplinary concerns, employment-status requests, bonuses, leave matters, and termination requests through CorePathBPO rather than taking direct employment action.',
        ],
        'control' => [
            'heading' => 'What Decisions Does the Client Control?',
            'intro' => 'The client controls:',
            'items' => [
                'Which candidate is selected',
                'Role responsibilities',
                'Work priorities',
                'Required systems',
                'Operating procedures',
                'Training content',
                'Work-product approval',
                'Performance expectations',
                'Reporting relationships',
                'Requests to add or remove responsibilities',
                'Requests to replace an assigned employee',
            ],
            'note' => 'CorePathBPO retains responsibility for formal employment decisions and procedures under applicable Philippine requirements and the governing agreements.',
        ],
    ],

    'performance' => [
        'heading' => 'What Happens if the Employee Is Not Meeting Expectations?',
        'paragraphs' => [
            'If performance falls below the agreed standard, the client should notify CorePathBPO promptly and provide specific examples. CorePathBPO will coordinate with the client and employee to determine the appropriate next step.',
        ],
        'lists' => [
            [
                'title' => 'The performance process may include',
                'items' => [
                    'Documenting the concern',
                    'Confirming the expected standard',
                    'Reviewing whether training, access, or instructions were sufficient',
                    'Providing direct feedback and coaching',
                    'Establishing measurable corrective actions',
                    'Monitoring performance for an agreed period',
                    'Reviewing progress with the client',
                    'Determining whether continued coaching, reassignment, replacement, or formal employment action is appropriate',
                ],
            ],
            [
                'title' => 'A performance improvement plan may document',
                'items' => [
                    'Specific performance concern',
                    'Required improvement',
                    'Measurement method',
                    'Support or retraining provided',
                    'Review period',
                    'Progress checkpoints',
                    'Consequences if improvement does not occur',
                ],
            ],
        ],
        'note' => 'CorePathBPO will administer formal employment action in accordance with applicable law, company policy, the employment agreement, and the client-service agreement. A client’s request to remove an employee from its account does not automatically determine how or when the individual’s employment may legally end.',
    ],

    'departure' => [
        'heading' => 'What Happens if the Employee Resigns?',
        'paragraphs' => [
            'If an employee resigns, CorePathBPO will notify the client promptly after receiving and validating the resignation. We will coordinate transition steps, protect client access, collect available documentation, and begin an approved replacement search.',
        ],
        'lists' => [
            [
                'title' => 'The transition may include',
                'items' => [
                    'Confirming the employee’s expected final working date',
                    'Identifying open responsibilities',
                    'Updating work-status reports',
                    'Organizing process documents',
                    'Transferring available knowledge',
                    'Reassigning urgent work where practical',
                    'Removing or updating system access',
                    'Beginning replacement recruitment',
                    'Coordinating interviews for replacement candidates',
                ],
            ],
        ],
        'note' => 'Transition support depends on the employee’s availability, required notice, circumstances of departure, and the client’s documented processes.',
        'absence' => [
            'heading' => 'What Happens During an Unplanned Absence?',
            'paragraphs' => [
                'CorePathBPO will notify the designated client contact when an unplanned absence is reported. We will coordinate the employee’s expected return and available operational options.',
                'Unless backup coverage is specifically included in the service agreement, CorePathBPO cannot guarantee that another employee will immediately perform the absent employee’s specialized responsibilities.',
            ],
        ],
    ],

    'replacement' => [
        'heading' => 'What Happens if the Employee Is Not the Right Fit?',
        'paragraphs' => [
            'The client may request a review when an assigned employee is not meeting documented role requirements or is no longer the right fit for the position.',
        ],
        'lists' => [
            [
                'title' => 'CorePathBPO will review',
                'items' => [
                    'The approved job description',
                    'Training provided',
                    'Performance expectations',
                    'Client feedback',
                    'Documented performance examples',
                    'System and access availability',
                    'Prior coaching',
                    'Employee response',
                    'Operational and employment considerations',
                ],
            ],
        ],
        'closing' => 'If replacement is determined to be the appropriate solution, CorePathBPO will initiate recruitment and coordinate candidate interviews.',
        'note' => 'CorePathBPO will begin replacement recruitment promptly after the request and role requirements are confirmed. We do not guarantee an immediate replacement or uninterrupted coverage because candidate availability, screening, interviews, notice periods, and technical requirements vary by position.',
    ],

    'risk_controls' => [
        'eyebrow' => 'Risk control',
        'heading' => 'How CorePathBPO Reduces Offshore Staffing Risk',
        'cards' => [
            [
                'title' => 'Client-Selected Candidates',
                'text' => 'You review and interview shortlisted candidates before making the final selection.',
            ],
            [
                'title' => 'Defined Role Scorecards',
                'text' => 'Responsibilities, systems, schedules, quality standards, and KPIs are documented before recruitment.',
            ],
            [
                'title' => 'Office-Based Operations',
                'text' => 'Employees work from a managed office environment with standard workstations and local workplace support.',
            ],
            [
                'title' => 'Business Continuity',
                'text' => 'Primary internet, backup connectivity, and backup power help support operating continuity.',
            ],
            [
                'title' => 'Performance Visibility',
                'text' => 'Attendance, deliverables, turnaround times, quality, and role-specific KPIs can be monitored.',
            ],
            [
                'title' => 'Structured Employment Support',
                'text' => 'CorePathBPO administers payroll, HR documentation, attendance, workplace matters, and formal employment procedures.',
            ],
        ],
    ],

    'ramp_up' => [
        'eyebrow' => 'The first 90 days',
        'heading' => 'What Should You Expect During the First 90 Days?',
        'phases' => [
            [
                'title' => 'First 30 days',
                'subtitle' => 'Learn and establish',
                'items' => [
                    'Complete company and role-specific training',
                    'Learn systems and communication channels',
                    'Review procedures and examples',
                    'Shadow existing team members',
                    'Complete supervised assignments',
                    'Establish baseline accuracy and productivity',
                    'Hold frequent feedback meetings',
                ],
            ],
            [
                'title' => 'Days 31–60',
                'subtitle' => 'Perform consistently',
                'items' => [
                    'Take ownership of recurring responsibilities',
                    'Improve speed and accuracy',
                    'Reduce reliance on direct supervision',
                    'Follow escalation procedures',
                    'Begin reporting against established KPIs',
                    'Identify process questions and documentation gaps',
                ],
            ],
            [
                'title' => 'Days 61–90',
                'subtitle' => 'Operate independently',
                'items' => [
                    'Manage assigned recurring workflows',
                    'Meet agreed turnaround and quality standards',
                    'Provide reliable progress reporting',
                    'Suggest appropriate process improvements',
                    'Complete the 90-day performance review',
                    'Confirm ongoing objectives and development needs',
                ],
            ],
        ],
        'note' => 'The exact ramp-up period depends on the complexity of the role, quality of documentation, client training availability, and employee experience.',
    ],

    'cadence' => [
        'heading' => 'Recommended Management Rhythm',
        'columns' => ['Frequency', 'Recommended activity'],
        'rows' => [
            ['frequency' => 'Daily during onboarding', 'activity' => 'Short check-in on priorities, questions, and blockers'],
            ['frequency' => 'Weekly', 'activity' => 'Performance review, workload planning, and process feedback'],
            ['frequency' => 'Monthly', 'activity' => 'KPI and scorecard review'],
            ['frequency' => 'Quarterly', 'activity' => 'Role-development and compensation discussion, when applicable'],
            ['frequency' => 'As needed', 'activity' => 'Escalation of urgent operational, HR, attendance, or security issues'],
        ],
        'text' => 'The most successful offshore employees receive clear priorities, documented procedures, timely feedback, access to decision-makers, and measurable standards.',
    ],

    /*
     * These are read as FAQPage structured data as well as rendered on the
     * page, so an answer edited here changes both. They are the questions
     * about the process; the questions about the rate belong to /faq, and the
     * two sets must not be published as the same block twice.
     */
    'faqs' => [
        [
            'question' => 'How long does it take to hire an offshore employee?',
            'answer' => 'Many roles can move from approved job profile to onboarding in approximately two to four weeks. Specialized or senior positions may require additional time. No start date is guaranteed until screening, client selection, offer acceptance, notice requirements, and setup are complete.',
        ],
        [
            'question' => 'Can we interview and select the employee?',
            'answer' => 'Yes. CorePathBPO screens candidates, but the client participates in interviews and makes the final selection.',
        ],
        [
            'question' => 'Can we reject a candidate?',
            'answer' => 'Yes. You are not required to select a candidate who does not meet the approved requirements. Specific feedback helps CorePathBPO refine the search.',
        ],
        [
            'question' => 'Who provides training?',
            'answer' => 'CorePathBPO provides general employment and workplace onboarding. The client provides training on its services, customers, procedures, systems, standards, and role-specific responsibilities.',
        ],
        [
            'question' => 'Who manages the employee?',
            'answer' => 'The client directs daily work, priorities, procedures, and deliverables. CorePathBPO administers local HR, payroll, attendance, workplace support, and formal employment matters.',
        ],
        [
            'question' => 'Where does the employee work?',
            'answer' => 'CorePathBPO’s staffing model is designed around office-based employees supported by business internet, backup connectivity, backup power, standard equipment, and local workplace management.',
        ],
        [
            'question' => 'Will the employee work U.S. business hours?',
            'answer' => 'The employee can be scheduled to align with the agreed U.S. time zone and business hours. The exact schedule is established in the approved role profile and service agreement.',
        ],
        [
            'question' => 'What if the employee is not performing?',
            'answer' => 'Notify CorePathBPO with specific examples. We will help document expectations, coordinate feedback, monitor improvement, and determine whether coaching, a performance plan, reassignment, or replacement is appropriate.',
        ],
        [
            'question' => 'What if the employee resigns?',
            'answer' => 'CorePathBPO will notify the client, coordinate available transition activities, protect system access, and begin an approved replacement search. Immediate replacement and uninterrupted coverage are not guaranteed.',
        ],
        [
            'question' => 'Can we request a replacement?',
            'answer' => 'Yes. Replacement requests are reviewed against the role requirements, training, performance documentation, contractual terms, and applicable employment procedures.',
        ],
        [
            'question' => 'Can we hire more employees later?',
            'answer' => 'Yes. Clients can begin with one role and expand as operational volume and management capacity increase.',
        ],
        [
            'question' => 'How are confidential information and system access handled?',
            'answer' => 'Employees receive access based on their assigned responsibilities. Clients should provide individual accounts, apply least-privilege access, use multifactor authentication where available, and promptly notify CorePathBPO when access must be changed or removed.',
        ],
    ],

    'cta' => [
        'heading' => 'Ready to Build Your Offshore Team?',
        'text' => 'Tell us about the position, responsibilities, systems, work schedule, and outcomes you need. We’ll help you define the role and determine the appropriate next step.',
        'primary' => 'Schedule a Free Consultation',
        'secondary' => 'Complete the Offshore Readiness Assessment',
        'note' => 'No obligation. Start with one clearly defined role and expand when your business is ready.',
    ],

    'form' => [
        'heading' => 'Tell Us About the Role You Need',
        'text' => 'The more you can tell us about the position, the closer our recommendation will be to what you actually need.',
        'submit' => 'Start My Staffing Assessment',
        'consent' => 'By submitting this form, you agree that CorePathBPO may contact you regarding your staffing inquiry. We respect your privacy and will not sell your information.',
        'confirmation' => 'Thank you. We’ve received your staffing requirements. A CorePathBPO representative will review the information and contact you within one business day.',
    ],

];
