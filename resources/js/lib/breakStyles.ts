import { Coffee, Utensils } from 'lucide-vue-next';

/**
 * How each kind of break looks wherever it appears, so the unpaid meal break is
 * never mistaken for a paid coffee break: sky with utensils against amber with
 * a cup.
 */
export const breakStyles = {
    meal: {
        icon: Utensils,
        badge: 'bg-sky-500/10 text-sky-700 dark:text-sky-400',
        button: 'border-sky-500/40 bg-sky-500/10 text-sky-700 hover:bg-sky-500/20 hover:text-sky-700 dark:border-sky-500/40 dark:bg-sky-500/10 dark:text-sky-400 dark:hover:bg-sky-500/20 dark:hover:text-sky-400',
    },
    coffee: {
        icon: Coffee,
        badge: 'bg-amber-500/10 text-amber-700 dark:text-amber-400',
        button: 'border-amber-500/40 bg-amber-500/10 text-amber-700 hover:bg-amber-500/20 hover:text-amber-700 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-400 dark:hover:bg-amber-500/20 dark:hover:text-amber-400',
    },
} as const;
