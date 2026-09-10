/**
 * Employment statuses, worded exactly as App\Enums\EmploymentStatus labels them.
 *
 * The badges used to print the stored value with a `capitalize` class, which
 * only ever worked because every value was one word. These labels carry the
 * wording instead, so a value like `end_of_contract` reads as HR writes it.
 */
const employmentStatusLabels: Record<string, string> = {
    active: 'Active',
    inactive: 'Inactive',
    resigned: 'Resigned',
    terminated: 'Terminated - Just Cause',
    end_of_contract: 'Terminated - End of Contract',
};

export const employmentStatusOptions = Object.entries(
    employmentStatusLabels,
).map(([value, label]) => ({ value, label }));

export const employmentStatusLabel = (status: string): string =>
    employmentStatusLabels[status] ?? status;

/**
 * A contract running out is amber, not red.
 *
 * Only a just-cause dismissal is a mark against the employee; every other
 * departure is an ordinary one and should not be flagged as though it were.
 */
export const employmentStatusTone = (status: string): string => {
    if (status === 'active') {
        return 'bg-emerald-500/10 text-emerald-600';
    }

    if (status === 'terminated') {
        return 'bg-destructive/10 text-destructive';
    }

    return 'bg-amber-500/10 text-amber-600';
};
