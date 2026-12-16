export type ProfileField = { label: string; value: string | null };

/** A released KPI review or appraisal: drafts never appear here. */
export type ProfileResult = {
    period: string;
    score: number;
    band: string | null;
    /** The score as it should read: "4.10" for a KPI review, "76.85%" for an appraisal. */
    display: string;
};

/** HR's staff summary as App\Support\EmployeeProfile builds it. */
export type EmployeeProfileData = {
    identity: {
        name: string;
        photo: string | null;
        position: string | null;
        department: string | null;
        employee_number: string | null;
        hire_date: string | null;
        employment_status: string;
        reports_to: string | null;
        email: string | null;
        phone: string | null;
        address: string | null;
    };
    at_a_glance: {
        tenure: string | null;
        /** The shift in force today. */
        schedule: { name: string; window: string } | null;
        latest_kpi: ProfileResult | null;
        latest_evaluation: ProfileResult | null;
        leave_balance: number;
    };
    personal: ProfileField[];
    emergency_contact: ProfileField[];
    government_ids: ProfileField[];
    /** Skill names, in the Information Sheet's order. */
    skills: string[];
    educations: {
        id: number;
        level: string | null;
        school: string | null;
        course: string | null;
        period: string | null;
        year_graduated: string | null;
        honors: string | null;
    }[];
    /** The role held here first, then earlier jobs newest first. */
    work: {
        key: string;
        title: string | null;
        organization: string | null;
        period: string | null;
        status: string | null;
        is_current_company: boolean;
    }[];
    trainings: {
        id: number;
        title: string | null;
        period: string | null;
        hours: number | string | null;
        type: string | null;
        conducted_by: string | null;
    }[];
    certificates: {
        id: number;
        title: string | null;
        rating: string | null;
        license_number: string | null;
        valid_until: string | null;
    }[];
    /** Every award, unpublished ones included: this is HR's view. */
    awards: {
        id: number;
        title: string;
        period: string;
        citation: string | null;
        is_published: boolean;
    }[];
    honors: {
        id: number;
        school: string | null;
        honors: string;
        year: string | null;
    }[];
};
