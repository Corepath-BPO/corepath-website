import { router } from '@inertiajs/vue3';
import type { Ref } from 'vue';
import { onBeforeUnmount, ref } from 'vue';
import { reloadWithToast } from '@/lib/flashToast';
import type { FlashToast } from '@/types/ui';

/**
 * How long the buttons stay disabled after a punch lands.
 *
 * The clock swaps its buttons the moment a punch is recorded, so the second
 * click of a double-click falls on the button that took the first one's
 * place -- Start Meal Break becomes End Meal Break. Disabling only while the
 * request is in flight is not enough: on a fast connection the response is
 * back before the second click arrives.
 */
const SETTLE_MS = 1500;

export type UsePunchReturn = {
    punching: Ref<boolean>;
    punch: (url: string) => void;
};

/**
 * Send a time-clock punch, one at a time.
 *
 * The server ignores a punch that follows the last too closely as well; this
 * keeps the button from offering one in the first place.
 *
 * A punch that lands reloads the whole page. The clock, the day's hours and
 * the recent attendance all read the shift, and a page left open since an
 * earlier shift must not go on showing it after the punch.
 */
export function usePunch(): UsePunchReturn {
    const punching = ref(false);
    let settle: ReturnType<typeof setTimeout> | undefined;

    onBeforeUnmount(() => clearTimeout(settle));

    const punch = (url: string): void => {
        if (punching.value) {
            return;
        }

        punching.value = true;

        router.post(
            url,
            {},
            {
                preserveScroll: true,
                onSuccess: (page) =>
                    reloadWithToast(
                        page.flash?.toast as FlashToast | undefined,
                    ),
                onFinish: () => {
                    settle = setTimeout(
                        () => (punching.value = false),
                        SETTLE_MS,
                    );
                },
            },
        );
    };

    return { punching, punch };
}
