import { ref } from 'vue';

export type Workspace = 'hr' | 'company';

const STORAGE_KEY = 'workspace';

const initial: Workspace =
    typeof window !== 'undefined' &&
    window.localStorage.getItem(STORAGE_KEY) === 'company'
        ? 'company'
        : 'hr';

// Module-scoped so the sidebar and dashboard share one reactive source of truth.
const workspace = ref<Workspace>(initial);

export function useWorkspace() {
    const setWorkspace = (value: Workspace) => {
        workspace.value = value;

        if (typeof window !== 'undefined') {
            window.localStorage.setItem(STORAGE_KEY, value);
        }
    };

    return { workspace, setWorkspace };
}
