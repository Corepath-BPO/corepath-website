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

/**
 * A leave duration, with its unit.
 *
 * Not formatCredits: that is for balances, where a column of figures has to
 * line up and "5" must not read as exact. A duration is only ever a whole
 * number of days or a half, so "3 days" is the honest rendering and "3.00
 * days" is noise — but a half day must never round away to "1 day".
 */
export const formatDays = (days: number): string => {
    const value = Number(days ?? 0);
    const printed = Number.isInteger(value) ? String(value) : value.toFixed(2);

    return `${printed} ${value === 1 ? 'day' : 'days'}`;
};
