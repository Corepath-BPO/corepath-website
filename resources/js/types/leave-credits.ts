/** One movement in an employee's leave credit ledger. */
export type LeaveCredit = {
    id: number;
    type: string;
    type_label: string;
    /** Signed: positive earns credits, negative spends them. */
    days: number;
    balance_before: number;
    balance_after: number;
    effective_date: string;
    note: string | null;
    recorded_by: string | null;
    /** Only sent on the company-wide feed. */
    employee_name?: string | null;
    created_at: string | null;
};

/** The accrual policy in force, so a balance can be read in context. */
export type LeavePolicy = {
    annual_entitlement: number;
    monthly_rate: number;
    accrual_months?: number;
    target_ytd?: number;
    /** Granted by accrual this year, read off the ledger — not the clock position. */
    accrued_ytd?: number;
    /** What the next accrual run will grant. Zero when on schedule. */
    pending_accrual?: number;
    next_accrual_on?: string;
};
