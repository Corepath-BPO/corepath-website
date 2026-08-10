/**
 * Leave credits always print to two decimal places.
 *
 * The monthly accrual is 0.83 days, so trimming trailing zeros would show one
 * balance as "5" and the next as "5.83" and invite the reader to assume the
 * first is exact. Two places everywhere makes a column of them comparable.
 */
export const formatCredits = (days: number): string =>
    Number(days ?? 0).toFixed(2);

/** A signed movement, so a credit and a debit are distinguishable at a glance. */
export const creditDays = (days: number): string =>
    `${days >= 0 ? '+' : '−'}${formatCredits(Math.abs(days))}`;

export const formatLedgerDate = (iso: string): string =>
    new Date(`${iso}T00:00:00`).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
