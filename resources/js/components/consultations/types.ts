export type Consultation = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    company: string | null;
    position_wanted: string | null;
    message: string;
    status: string;
    owner: string | null;
    assigned_to: number | null;
    follow_up_at: string | null;
    follow_up_label: string | null;
    is_overdue: boolean;
    is_due_today: boolean;
    created_at: string;
};

export type StatusOption = { value: string; label: string };

export type OwnerOption = { id: number; name: string };

/** The three fields a lead can be changed by, each optional and each nullable. */
export type Change = {
    status?: string;
    assigned_to?: number | null;
    follow_up_at?: string | null;
};

/**
 * One colour per stage, shared by every layout so a lead reads the same in the
 * table, in its group heading, and on the board.
 */
export const statusClasses = (status: string): string =>
    ({
        new: 'bg-blue-500/10 text-blue-600',
        contacted: 'bg-sky-500/10 text-sky-600',
        qualified: 'bg-amber-500/10 text-amber-600',
        proposal_sent: 'bg-violet-500/10 text-violet-600',
        won: 'bg-emerald-500/10 text-emerald-600',
        lost: 'bg-rose-500/10 text-rose-600',
        // Deliberately colourless. Lost is a prospect worth having chased;
        // unqualified never was one, and should not draw the eye like a defeat.
        unqualified: 'bg-muted text-muted-foreground',
    })[status] ?? 'bg-muted text-muted-foreground';

/** The accent rail down a board column, matching that stage's colour. */
export const statusRailClasses = (status: string): string =>
    ({
        new: 'bg-blue-500',
        contacted: 'bg-sky-500',
        qualified: 'bg-amber-500',
        proposal_sent: 'bg-violet-500',
        won: 'bg-emerald-500',
        lost: 'bg-rose-500',
        unqualified: 'bg-muted-foreground/40',
    })[status] ?? 'bg-muted-foreground';
