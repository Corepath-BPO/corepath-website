export const photos = {
    hero: 'https://images.unsplash.com/photo-1556761175-b413da4baf72?auto=format&fit=crop&w=1400&q=80',
    officeTeam:
        'https://images.unsplash.com/photo-1552664730-d307ca884978?auto=format&fit=crop&w=1200&q=80',
    supportTeam:
        'https://images.unsplash.com/photo-1521737604893-d14cc237f11d?auto=format&fit=crop&w=1200&q=80',
    operations:
        'https://images.unsplash.com/photo-1551434678-e076c223a692?auto=format&fit=crop&w=1200&q=80',
    meeting:
        'https://images.unsplash.com/photo-1551836022-d5d88e9218df?auto=format&fit=crop&w=1200&q=80',
    workspace:
        'https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&w=1200&q=80',
};

/**
 * Three specialized practice areas rather than a long undifferentiated service
 * list — a generalist menu reads as "we'll try anything", named practice areas
 * read as depth. The titles here are mirrored in config/seo.php for the
 * /services Service schema; keep the two in step.
 */
export const practiceAreas = [
    {
        title: 'Construction Support',
        roles: [
            'Construction Estimators',
            'Project Coordinators',
            'Administrative Assistants',
        ],
        items: [
            'Quantity takeoffs and material surveys',
            'Bid preparation and proposal assembly',
            'Subcontractor RFQs and bid leveling',
            'Submittals, RFIs, and drawing logs',
            'Project scheduling and progress tracking',
            'Change order and purchase order tracking',
            'Permit and compliance document management',
            'Daily reports and job cost entry',
        ],
    },
    {
        title: 'Accounting & Finance',
        roles: ['Bookkeepers', 'Staff Accountants', 'Payroll Specialists'],
        items: [
            'Accounts payable and receivable',
            'Invoice processing and billing',
            'Bank and credit card reconciliations',
            'Month-end close support',
            'Journal entries and financial reporting',
            'Payroll processing and timesheet review',
            'Expense tracking and categorization',
            'Vendor payment tracking',
        ],
    },
    {
        title: 'Customer Support & Operations',
        roles: [
            'Customer Service Representatives',
            'Dispatchers',
            'Administrative Coordinators',
        ],
        items: [
            'Inbound and outbound calls',
            'Email and chat support',
            'Appointment setting and confirmations',
            'Technician and crew dispatching',
            'Work order management',
            'Complaint handling and escalation support',
            'CRM updates and call logging',
            'Internal reporting and SOP documentation',
        ],
    },
];

/** Flat list of the job titles across every practice area, for role grids. */
export const roles = practiceAreas.flatMap((area) => area.roles);

export const processSteps = [
    {
        title: 'Consultation',
        text: 'We identify your roles, workflow requirements, and whether a full-time or part-time schedule fits.',
    },
    {
        title: 'Recruitment & Screening',
        text: 'We source qualified candidates and prepare them for your review.',
    },
    {
        title: 'Client Interview & Approval',
        text: 'You meet the shortlist and choose the staff who fit your team.',
    },
    {
        title: 'Onboarding & Setup',
        text: 'We prepare workspace, equipment, access, and infrastructure.',
    },
    {
        title: 'Ongoing Support',
        text: 'We handle HR, payroll, admin, and infrastructure behind the scenes.',
    },
];

export const faqItems = [
    {
        question: 'Is this outsourcing?',
        answer: 'No. You get a dedicated employee who works exclusively for your business.',
    },
    {
        question: 'Who manages the employee?',
        answer: 'You do. We provide HR, infrastructure, and support.',
    },
    {
        question: 'What happens if the employee leaves?',
        answer: 'We handle replacement at no additional cost.',
    },
    {
        question: 'What are the working hours?',
        answer: 'Working hours are aligned with your U.S. business hours.',
    },
    {
        question: 'How do you ensure reliability?',
        answer: 'Our office setup includes fiber internet, Starlink backup, and a power generator.',
    },
];
