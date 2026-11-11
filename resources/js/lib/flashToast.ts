import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import type { FlashToast } from '@/types/ui';

/** A toast waiting to be shown after a full page reload. */
const CARRIED_TOAST_KEY = 'carried-toast';

export function initializeFlashToast(): void {
    showCarriedToast();

    router.on('flash', (event) => {
        const flash = (event as CustomEvent).detail?.flash;
        const data = flash?.toast as FlashToast | undefined;

        if (!data) {
            return;
        }

        toast[data.type](data.message);
    });
}

/**
 * Reload the whole page, showing the given toast once it is back.
 *
 * For actions whose result must be read fresh from the server everywhere on
 * the page, not only in what the Inertia response carried.
 */
export function reloadWithToast(data: FlashToast | undefined): void {
    try {
        if (data) {
            sessionStorage.setItem(CARRIED_TOAST_KEY, JSON.stringify(data));
        }
    } catch {
        // Storage blocked: the page still reloads, just without the toast.
    }

    window.location.reload();
}

function showCarriedToast(): void {
    try {
        const stored = sessionStorage.getItem(CARRIED_TOAST_KEY);

        if (!stored) {
            return;
        }

        sessionStorage.removeItem(CARRIED_TOAST_KEY);
        const data = JSON.parse(stored) as FlashToast;
        // Once the toaster has mounted with the page.
        setTimeout(() => toast[data.type](data.message), 0);
    } catch {
        // Storage blocked or the entry unreadable: nothing to show.
    }
}
