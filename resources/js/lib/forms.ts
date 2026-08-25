/**
 * The input and label styles the public marketing forms share.
 *
 * Four forms on the contact page alone use them; repeating the class strings
 * in each was how they drifted apart the last time.
 */
export const publicFieldClass =
    'mt-2 block w-full rounded-lg border border-[#eceee6] bg-white px-4 py-3 text-sm text-[#0b2545] placeholder-[#a5b0bd] transition focus:border-[#7bc043] focus:ring-2 focus:ring-[#7bc043]/30 focus:outline-none';

export const publicLabelClass =
    'block text-xs font-bold tracking-wider text-[#7d8a9a] uppercase';

export type Choice = { value: string; label: string };
