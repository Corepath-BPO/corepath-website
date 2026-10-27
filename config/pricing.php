<?php

/*
|--------------------------------------------------------------------------
| Pricing Page
|--------------------------------------------------------------------------
|
| Everything the public /pricing page says. Held here rather than in the Vue
| component because it is long, it is edited by people who do not read Vue,
| and the rate table is the sort of thing that must be changed in one place.
|
| A FAQ answer is a list of blocks so the page can mix paragraphs, bullet
| lists, and comparison tables without a template per question.
|
*/

return [

    'intro' => [
        'heading' => 'How CorePathBPO Pricing Works',
        'paragraphs' => [
            'CorePathBPO uses a transparent hourly pricing model based on the position, required experience, technical skills, work schedule, and level of management support.',
            'The amount paid by a CorePathBPO client is not the same as the employee’s salary. The client rate includes the employee’s compensation plus the infrastructure, employment administration, and operational support required to maintain a reliable, office-based offshore team.',
            'There is no one-size-fits-all rate. Each position is priced according to its actual responsibilities and qualification requirements.',
        ],
    ],

    'framework' => [
        'eyebrow' => 'Pricing framework',
        'heading' => 'What is the typical CorePathBPO client rate?',
        'text' => 'CorePathBPO’s standard client rates generally fall within the following approved ranges:',
        'columns' => ['Role level', 'Examples', 'Client rate'],
        'rows' => [
            [
                'level' => 'Administrative support',
                'examples' => 'Administrative Assistant, Data Entry Specialist, Customer Support Representative',
                'rate' => '$8–$9/hour',
            ],
            [
                'level' => 'Coordinator',
                'examples' => 'Work Order Coordinator, Leasing Coordinator, Project Coordinator, Dispatcher',
                'rate' => '$9–$10/hour',
            ],
            [
                'level' => 'Accounting support',
                'examples' => 'Bookkeeper, AP Specialist, AR Specialist, Payroll Assistant',
                'rate' => '$9–$10/hour',
            ],
            [
                'level' => 'Specialized professional',
                'examples' => 'Construction Estimator, Digital Marketing Specialist, Automation Specialist',
                'rate' => '$12–$13/hour',
            ],
            [
                'level' => 'Senior professional',
                'examples' => 'Senior Accountant, Senior Estimator, Executive Assistant, Team Lead',
                'rate' => '$13–$15/hour',
            ],
        ],
        'note' => 'These ranges are provided for planning purposes. Final pricing depends on the position’s responsibilities, required experience, software knowledge, schedule, employment arrangement, equipment, and service requirements.',
        'cta' => 'Request a Role-Specific Estimate',
    ],

    'faq_heading' => 'Pricing questions, answered',

    /*
     * Each answer is a list of blocks so one template can render paragraphs,
     * bullet lists, and the two comparison tables without a case per question.
     */
    'faqs' => [

        [
            'question' => 'Is the advertised employee salary the same as the CorePathBPO client rate?',
            'blocks' => [
                ['type' => 'text', 'value' => 'No. Employee compensation and the CorePathBPO client rate are two different amounts.'],
                ['type' => 'text', 'value' => 'The employee’s salary or hourly pay is the compensation paid to the employee. The client rate also supports the employment, infrastructure, and operational requirements associated with maintaining a dedicated offshore team member.'],
                ['type' => 'text', 'value' => 'The client rate may include:'],
                ['type' => 'list', 'items' => [
                    'Employee compensation',
                    'Applicable Philippine employment costs',
                    'Payroll administration',
                    'HR administration',
                    'Office workspace',
                    'Workstation and standard equipment',
                    'Primary business internet',
                    'Backup internet connectivity',
                    'Backup power or generator access',
                    'Attendance monitoring',
                    'Local workplace support',
                    'Ongoing account coordination',
                ]],
                ['type' => 'text', 'value' => 'The exact inclusions will be identified in the client’s service proposal and agreement.'],
            ],
        ],

        [
            'question' => 'What is included in the employee’s compensation?',
            'blocks' => [
                ['type' => 'text', 'value' => 'Employee compensation is the amount paid directly to the employee for performing the assigned role. Depending on the employment arrangement and applicable requirements, it may include:'],
                ['type' => 'list', 'items' => [
                    'Base salary or hourly compensation',
                    'Night-shift differential, when applicable',
                    'Statutory employer contributions',
                    '13th-month pay',
                    'Paid leave based on the employment package',
                    'Health or HMO benefits, when included',
                ]],
                ['type' => 'text', 'value' => 'Employee compensation is only one component of the total client rate.'],
            ],
        ],

        [
            'question' => 'What does the CorePathBPO client rate include?',
            'blocks' => [
                ['type' => 'text', 'value' => 'Unless otherwise stated in the proposal, the CorePathBPO client rate covers the agreed employee compensation and the standard support required to operate an office-based offshore position.'],
                ['type' => 'text', 'value' => 'Standard inclusions may consist of:'],
                ['type' => 'list', 'items' => [
                    'Dedicated office workspace',
                    'Standard computer and workstation',
                    'Primary and backup internet access',
                    'Backup power support',
                    'HR and payroll administration',
                    'Employee attendance monitoring',
                    'Local workplace supervision',
                    'Standard IT and administrative support',
                    'Account coordination',
                    'Employment compliance administration',
                ]],
                ['type' => 'text', 'value' => 'Any role-specific expenses or exclusions will be disclosed before the engagement begins.'],
            ],
        ],

        [
            'question' => 'How is CorePathBPO different from hiring a freelancer?',
            'blocks' => [
                ['type' => 'text', 'value' => 'A freelancer normally operates as an independent service provider. The client may be responsible for locating candidates, evaluating qualifications, managing availability, replacing the freelancer, providing software, maintaining data-security procedures, and monitoring work continuity.'],
                ['type' => 'text', 'value' => 'CorePathBPO provides a structured, office-based staffing model with:'],
                ['type' => 'list', 'items' => [
                    'Dedicated employees',
                    'Defined work schedules',
                    'U.S. business-hour alignment',
                    'Office-based workstations',
                    'Primary and backup connectivity',
                    'Local HR and workplace support',
                    'Attendance monitoring',
                    'Candidate screening',
                    'Documented roles and performance expectations',
                    'Operational continuity support',
                ]],
                ['type' => 'text', 'value' => 'Freelancers may be appropriate for short-term projects. CorePathBPO is designed primarily for companies seeking stable, ongoing team capacity.'],
            ],
        ],

        [
            'question' => 'How should we compare CorePathBPO with a freelancer?',
            'blocks' => [
                ['type' => 'text', 'value' => 'Compare the complete operating arrangement — not only the stated hourly amount.'],
                ['type' => 'table', 'columns' => ['Cost or support item', 'Independent freelancer', 'CorePathBPO'], 'rows' => [
                    ['Worker’s quoted rate', 'Usually included', 'Included in client rate'],
                    ['Recruitment and screening', 'Usually handled by client', 'Supported by CorePathBPO'],
                    ['Dedicated office', 'Not normally included', 'Standard office-based model'],
                    ['Computer and workstation', 'Varies', 'Standard equipment included unless otherwise stated'],
                    ['Backup internet', 'Varies', 'Supported'],
                    ['Backup power', 'Varies', 'Supported'],
                    ['HR and payroll administration', 'Usually handled by client or not applicable', 'Included'],
                    ['Attendance monitoring', 'Managed by client', 'Supported'],
                    ['U.S.-hour schedule', 'Depends on freelancer', 'Established for the role'],
                    ['Local workplace support', 'Not normally included', 'Included'],
                    ['Replacement assistance', 'Varies', 'Included'],
                    ['Long-term team expansion', 'Individually arranged', 'Supported'],
                ]],
                ['type' => 'note', 'value' => 'Freelancer rates vary widely and may not include infrastructure, employment administration, supervision, benefits, backup systems, or long-term staffing support.'],
            ],
        ],

        [
            'question' => 'How should we compare CorePathBPO with a U.S.-based employee?',
            'blocks' => [
                ['type' => 'text', 'value' => 'The salary or hourly wage of a U.S.-based employee is not the employer’s complete cost. A proper comparison may also include:'],
                ['type' => 'list', 'items' => [
                    'Employer payroll taxes',
                    'Health insurance',
                    'Retirement contributions',
                    'Paid leave',
                    'Recruiting expenses',
                    'Background checks',
                    'Computer and equipment',
                    'Software licenses',
                    'Office space',
                    'Training and onboarding',
                    'Management time',
                    'Overtime',
                    'Workers’ compensation',
                    'Unemployment insurance',
                    'Turnover and replacement costs',
                ]],
                ['type' => 'text', 'value' => 'CorePathBPO’s client rate combines the offshore employee and the agreed operational support into one recurring staffing charge.'],
            ],
        ],

        [
            'question' => 'How is a monthly estimate calculated?',
            'blocks' => [
                ['type' => 'text', 'value' => 'For a full-time or part-time position, the estimated monthly service amount can be calculated as follows:'],
                ['type' => 'formula', 'value' => 'Hourly client rate × scheduled weekly hours × 52 weeks ÷ 12 months'],
                ['type' => 'text', 'value' => 'Example using a hypothetical rate:'],
                ['type' => 'formula', 'value' => '$10 per hour × 40 hours × 52 ÷ 12 = approximately $1,733.33 per month'],
                ['type' => 'note', 'value' => 'The $10 rate is used only to demonstrate the calculation and should not be interpreted as CorePathBPO’s standard or guaranteed price.'],
                ['type' => 'text', 'value' => 'Actual invoices may vary based on scheduled hours, holidays, approved overtime, leave arrangements, billing terms, and other contractual provisions.'],
            ],
        ],

        [
            'question' => 'Does CorePathBPO offer fixed monthly pricing?',
            'blocks' => [
                ['type' => 'text', 'value' => 'CorePathBPO currently uses hourly pricing so clients can clearly understand the cost associated with the employee’s approved work schedule.'],
            ],
        ],

        [
            'question' => 'Is there a setup or onboarding fee?',
            'blocks' => [
                ['type' => 'text', 'value' => 'A one-time setup fee of $950 applies per employee. The one-time setup and onboarding fee covers the administrative and technical preparation required to launch your dedicated employee successfully. This may include role finalization, recruitment coordination, employment documentation, HR onboarding, workstation preparation, standard equipment configuration, account setup, security configuration, timekeeping enrollment, and kickoff coordination.'],
            ],
        ],

        [
            'question' => 'Are software licenses included?',
            'blocks' => [
                ['type' => 'text', 'value' => 'Standard office productivity tools provided by CorePathBPO should be identified in the proposal.'],
                ['type' => 'text', 'value' => 'Client-specific platforms, paid subscriptions, user licenses, specialized software, and proprietary systems are generally provided by the client unless the agreement states otherwise.'],
            ],
        ],

        [
            'question' => 'Is there a minimum number of employees?',
            'blocks' => [
                ['type' => 'text', 'value' => 'You can begin with one dedicated employee. CorePathBPO can then help you expand the team as responsibilities, transaction volume, or operational requirements increase.'],
            ],
        ],

        [
            'question' => 'Does CorePathBPO offer both full-time and part-time offshore employees?',
            'blocks' => [
                ['type' => 'text', 'value' => 'Yes. CorePathBPO offers full-time staffing and can arrange part-time support for qualifying roles. Both options are designed to provide dedicated, office-based professionals who work within your company’s systems and workflows.'],
            ],
        ],

        [
            'question' => 'What is the minimum number of hours required?',
            'blocks' => [
                ['type' => 'text', 'value' => 'Full-time positions are generally scheduled for 40 hours per week. Part-time schedules are evaluated based on the responsibilities, required coverage, candidate availability, and minimum engagement requirements. We will confirm the approved schedule during your consultation.'],
            ],
        ],

        [
            'question' => 'Are part-time employees dedicated to our company?',
            'blocks' => [
                ['type' => 'text', 'value' => 'Yes. During their agreed working hours, your assigned employee is dedicated to your business, rather than being shared across multiple clients during those hours.'],
            ],
        ],

        [
            'question' => 'Is part-time staffing priced differently?',
            'blocks' => [
                ['type' => 'text', 'value' => 'Both arrangements are quoted based on the role, qualifications, schedule, and support requirements. Part-time rates and any applicable minimum fees will be confirmed in a customized proposal.'],
            ],
        ],

        [
            'question' => 'Can we transition from part-time to full-time?',
            'blocks' => [
                ['type' => 'text', 'value' => 'You can request an increase in your employee’s scheduled hours as your workload grows. Changes are subject to employee availability, staffing requirements, and an updated service agreement.'],
            ],
        ],

        [
            'question' => 'Do you require a long-term agreement?',
            'blocks' => [
                ['type' => 'text', 'value' => 'CorePathBPO’s standard agreement has an initial 12-month term and automatically renews for additional 12-month periods unless either party provides the required notice of nonrenewal.'],
                ['type' => 'text', 'value' => 'The exact term, notice requirements, termination provisions, and other conditions will be stated in the signed service agreement.'],
            ],
        ],

        [
            'question' => 'Do we pay the employee directly?',
            'blocks' => [
                ['type' => 'text', 'value' => 'No. The client pays CorePathBPO according to the agreed invoice and payment terms. CorePathBPO administers the employee’s payroll and applicable employment-related payments.'],
                ['type' => 'text', 'value' => 'Clients should not make direct salary, bonus, allowance, or reimbursement payments to an employee unless coordinated and approved through CorePathBPO.'],
            ],
        ],

        [
            'question' => 'How often will we be invoiced?',
            'blocks' => [
                ['type' => 'text', 'value' => 'Clients are invoiced monthly based on approved hours. Payment is due 5 days after the invoice date through ACH or bank transfer.'],
                ['type' => 'text', 'value' => 'Invoices will identify the applicable billing period and authorized additional charges.'],
            ],
        ],

        [
            'question' => 'Is a deposit required?',
            'blocks' => [
                ['type' => 'text', 'value' => 'A refundable service deposit of 1.5× the employee’s estimated monthly rate is required before the employee’s start date. The rationale behind this structure is tied to the difference between our payroll and billing cycles. We pay employees on a semi-monthly basis, while client invoices are issued monthly and are payable 5 days after receipt.'],
                ['type' => 'text', 'value' => 'The deposit terms and conditions will be explained in the service agreement.'],
            ],
        ],

        [
            'question' => 'Can you provide a customized estimate?',
            'blocks' => [
                ['type' => 'text', 'value' => 'Yes. CorePathBPO can prepare a customized estimate after reviewing:'],
                ['type' => 'list', 'items' => [
                    'Position title',
                    'Responsibilities',
                    'Required experience',
                    'Systems and software',
                    'Work schedule',
                    'Number of employees',
                    'Required equipment',
                    'Performance expectations',
                    'Target start date',
                ]],
            ],
        ],

    ],

    /*
     * The parts of the pricing story that only /pricing tells. The FAQ page
     * answers the same questions one at a time; this is the same material laid
     * out as a page somebody can read top to bottom before asking for a quote.
     */
    'page' => [

        'hero' => [
            'eyebrow' => 'Pricing',
            'headline' => 'What a dedicated offshore employee costs.',
            'highlight' => 'offshore employee',
            'text' => 'One hourly client rate covers the employee and everything it takes to keep them working — the office, the equipment, the connectivity, the payroll, and the people who supervise the floor.',
        ],

        'includes' => [
            'heading' => 'What the client rate covers',
            'text' => 'The rate a client pays is not the employee’s salary. It is the employee’s compensation plus the employment administration, workplace, and infrastructure required to keep an office-based position running.',
            'groups' => [
                [
                    'title' => 'The employee',
                    'items' => [
                        'Base salary or hourly compensation',
                        'Night-shift differential, when applicable',
                        'Statutory employer contributions',
                        '13th-month pay',
                        'Paid leave based on the employment package',
                        'Health or HMO benefits, when included',
                    ],
                ],
                [
                    'title' => 'The workplace',
                    'items' => [
                        'Dedicated office workspace',
                        'Standard computer and workstation',
                        'Primary and backup internet access',
                        'Backup power support',
                        'Standard IT and administrative support',
                    ],
                ],
                [
                    'title' => 'The employer of record',
                    'items' => [
                        'HR and payroll administration',
                        'Employment compliance administration',
                        'Employee attendance monitoring',
                        'Local workplace supervision',
                        'Account coordination',
                    ],
                ],
            ],
            'note' => 'The exact inclusions for a position are identified in the client’s service proposal and agreement. Role-specific expenses or exclusions are disclosed before the engagement begins.',
        ],

        'estimate' => [
            'heading' => 'Working out a monthly figure',
            'text' => 'For a full-time or part-time position, the estimated monthly service amount is calculated as:',
            'formula' => 'Hourly client rate × scheduled weekly hours × 52 weeks ÷ 12 months',
            'example_label' => 'Example using a hypothetical rate',
            'example' => '$10 per hour × 40 hours × 52 ÷ 12 = approximately $1,733.33 per month',
            'note' => 'The $10 rate demonstrates the calculation only and is not a standard or guaranteed price. Actual invoices vary with scheduled hours, holidays, approved overtime, leave arrangements, and billing terms.',
        ],

        'terms' => [
            'heading' => 'The commercial terms, in short',
            'items' => [
                ['label' => 'Setup fee', 'value' => '$950 one time, per employee'],
                ['label' => 'Minimum engagement', 'value' => 'One employee, full-time (40 hours per week) or part-time on an approved schedule'],
                ['label' => 'Agreement term', 'value' => 'Initial 12 months, renewing unless notice is given'],
                ['label' => 'Invoicing', 'value' => 'Monthly on approved hours, due 5 days after invoice date'],
                ['label' => 'Deposit', 'value' => 'Refundable, 1.5× the estimated monthly rate'],
            ],
        ],

        'more' => [
            'heading' => 'The longer answers',
            'text' => 'Setup fees, deposits, software licences, part-time arrangements, invoicing, and how the rate compares with a freelancer or a U.S. hire are all answered in full on the FAQ.',
            'link_label' => 'Read the pricing questions in full',
        ],

    ],

    'cta' => [
        'heading' => 'Get a Role-Specific Staffing Estimate',
        'text' => 'Tell us what position you need, the responsibilities involved, the required experience, and your preferred work schedule. We’ll provide a clear estimate showing the hourly client rate, standard inclusions, and any optional costs.',
        'primary' => 'Request My Staffing Estimate',
        'secondary' => 'Compare Staffing Costs',
    ],

    'form' => [
        'heading' => 'Request a Customized Staffing Estimate',
        'text' => 'The more you can tell us about the position, the closer the estimate will be to the final proposal.',
        'submit' => 'Get My Customized Estimate',
        'consent' => 'By submitting this form, you agree that CorePathBPO may contact you regarding your staffing inquiry. We respect your privacy and will not sell your information.',
        'confirmation' => 'Thank you. We’ve received your staffing requirements. A CorePathBPO representative will review the position and contact you within one business day.',
    ],

];
