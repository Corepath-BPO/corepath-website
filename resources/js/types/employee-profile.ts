/** The employee profile as App\Support\EmployeeProfile builds it. */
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
        birthdate: string | null;
        civil_status: string | null;
    };
    about_me: string | null;
    personal_quote: string | null;
    interests: string[];
    /** Level 1-5; null for a skill nobody has rated. */
    skills: { id: number; name: string; level: number | null }[];
    /** Company-wide, sanitized HTML. Null when HR has not written any. */
    core_values: string | null;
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
    /** Employees only ever receive published awards. */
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

export type EmployeeProfileEndpoints = { update: string; pdf: string };
