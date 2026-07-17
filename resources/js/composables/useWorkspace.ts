import { ref } from 'vue';

export type Workspace =
    | 'personal'
    | 'hr'
    | 'recruitment'
    | 'company'
    | 'inventory';

const WORKSPACES: readonly Workspace[] = [
    'personal',
    'hr',
    'recruitment',
    'company',
    'inventory',
];

const STORAGE_KEY = 'workspace';

const stored =
    typeof window !== 'undefined'
        ? window.localStorage.getItem(STORAGE_KEY)
        : null;

const initial: Workspace = WORKSPACES.includes(stored as Workspace)
    ? (stored as Workspace)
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
