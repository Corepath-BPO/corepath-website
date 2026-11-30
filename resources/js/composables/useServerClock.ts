import type { Ref } from 'vue';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import * as timeClock from '@/routes/time-clock';

export type UseServerClockReturn = {
    now: Ref<Date>;
    timeZone: Ref<string | undefined>;
};

/**
 * A ticking clock that reads the server's time rather than the device's.
 *
 * Punches are stamped by the server, so a clock drawn from the device shows a
 * different time from the one recorded whenever the device runs fast or slow.
 * The server is asked once how far apart the two are, and the difference is
 * applied to every tick. Half the round trip is added because the answer was
 * already that old when it arrived.
 *
 * Until the answer is in, or if it never comes, the device's clock is shown:
 * a clock that may be a little off is more use than none.
 */
export function useServerClock(): UseServerClockReturn {
    const offsetMs = ref(0);
    const timeZone = ref<string | undefined>(undefined);
    const now = ref(new Date());
    let timer: ReturnType<typeof setInterval> | undefined;

    const tick = (): void => {
        now.value = new Date(Date.now() + offsetMs.value);
    };

    const sync = async (): Promise<void> => {
        try {
            const sentAt = Date.now();
            const response = await fetch(timeClock.now().url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                cache: 'no-store',
            });

            if (!response.ok) {
                return;
            }

            const body = (await response.json()) as {
                now: number;
                timezone: string;
            };
            const receivedAt = Date.now();

            offsetMs.value = body.now + (receivedAt - sentAt) / 2 - receivedAt;
            timeZone.value = body.timezone;
            tick();
        } catch {
            // Offline or interrupted: the device's clock stays on screen.
        }
    };

    onMounted(() => {
        timer = setInterval(tick, 1000);
        void sync();
    });

    onBeforeUnmount(() => clearInterval(timer));

    return { now, timeZone };
}
