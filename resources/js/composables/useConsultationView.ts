import { ref } from 'vue';

export type ConsultationView = 'table' | 'grouped' | 'board';

const VIEWS: readonly ConsultationView[] = ['table', 'grouped', 'board'];

const STORAGE_KEY = 'consultations.view';

const stored =
    typeof window !== 'undefined'
        ? window.localStorage.getItem(STORAGE_KEY)
        : null;

// The table is the densest of the three and the only one that shows every
// field at once, so an admin who has never chosen lands there.
const initial: ConsultationView = VIEWS.includes(stored as ConsultationView)
    ? (stored as ConsultationView)
    : 'table';

// Module-scoped, so returning to the queue from a lead reopens the layout the
// admin was last working in rather than resetting under them.
const view = ref<ConsultationView>(initial);

export function isConsultationView(value: unknown): value is ConsultationView {
    return VIEWS.includes(value as ConsultationView);
}

export function useConsultationView() {
    const setView = (value: ConsultationView): void => {
        view.value = value;

        if (typeof window !== 'undefined') {
            window.localStorage.setItem(STORAGE_KEY, value);
        }
    };

    return { view, setView };
}
