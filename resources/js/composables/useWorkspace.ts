import { ref } from 'vue';
import { dashboard } from '@/routes';
import * as adminCompany from '@/routes/admin/company';
import * as adminHr from '@/routes/admin/hr';
import * as adminInventory from '@/routes/admin/inventory';
import * as adminRecruitment from '@/routes/admin/recruitment';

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

/** Each workspace's landing page — where the switcher navigates to. */
export const workspaceDashboards = {
    personal: dashboard,
    hr: adminHr.dashboard,
    recruitment: adminRecruitment.dashboard,
    company: adminCompany.dashboard,
    inventory: adminInventory.dashboard,
} satisfies Record<Workspace, () => { url: string }>;

const STORAGE_KEY = 'workspace';

const stored =
    typeof window !== 'undefined'
        ? window.localStorage.getItem(STORAGE_KEY)
        : null;

// Defaults to 'personal', the only workspace every user can reach. Defaulting
// to 'hr' pointed staff at /admin/hr, which is behind the admin middleware, so
// their Dashboard link returned 403.
const initial: Workspace = WORKSPACES.includes(stored as Workspace)
    ? (stored as Workspace)
    : 'personal';

// Module-scoped so the sidebar and dashboard share one reactive source of truth.
const workspace = ref<Workspace>(initial);

export function isWorkspace(value: unknown): value is Workspace {
    return WORKSPACES.includes(value as Workspace);
}

export function useWorkspace() {
    const setWorkspace = (value: Workspace) => {
        workspace.value = value;

        if (typeof window !== 'undefined') {
            window.localStorage.setItem(STORAGE_KEY, value);
        }
    };

    const workspaceDashboard = (value: Workspace) =>
        workspaceDashboards[value]();

    return { workspace, setWorkspace, workspaceDashboard };
}
