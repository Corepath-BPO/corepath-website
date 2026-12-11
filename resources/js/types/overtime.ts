/**
 * One overtime request, exactly as App\Support\OvertimePayload hands it over.
 *
 * Shared by all three screens — the employee's own list, the supervisor's
 * queue and HR's — so a field cannot come to mean one thing on one and
 * something else on another.
 */
export type OvertimeRow = {
    id: number;
    employee_name: string | null;
    employee_number: string | null;
    work_date: string;
    work_date_label: string;
    started_at: string;
    ended_at: string;
    hours: number;
    reason: string;
    status: string;
    status_label: string;
    is_open: boolean;
    review_note: string | null;
    reviewer_name: string | null;
    reviewed_at: string | null;
    payroll_processed_at: string | null;
    payroll_processed_by: string | null;
    can_withdraw: boolean;
    filed_at: string | null;
    filed_at_label: string | null;
    filed_at_time: string | null;
};

/**
 * What the clock actually recorded on the day being claimed for.
 *
 * `covered` is the punched time falling inside the requested window, so an
 * approver can see the hours were really worked rather than take the typed
 * window on trust.
 */
export type OvertimeAttendance = {
    shifts: { in: string; out: string; worked: string }[];
    worked: string;
    covered: string;
    covered_hours: number;
    covers_request: boolean;
    has_punches: boolean;
};

export type OvertimeApprovalRow = OvertimeRow & {
    attendance: OvertimeAttendance;
};

/**
 * A punched shift that falls inside overtime its employee filed, exactly as
 * App\Support\ShiftOvertime hands it over. Absent (null) on every shift that
 * is not overtime.
 */
export type ShiftOvertime = {
    status: string;
    status_label: string;
    minutes: number;
    /** "2h 30m" — the punched time inside the requested window. */
    duration: string;
    /** "Overtime 2h 30m · Approved", for anything printed. */
    label: string;
};

export const overtimeStatusClass = (status: string): string => {
    if (status === 'approved') {
        return 'bg-emerald-500/10 text-emerald-600';
    }

    if (status === 'rejected') {
        return 'bg-destructive/10 text-destructive';
    }

    return 'bg-amber-500/10 text-amber-600';
};
