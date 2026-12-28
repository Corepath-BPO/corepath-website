import type { Auth } from '@/types/auth';

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            timeClock: {
                status: string;
                meal_break?: { started_at: number; allowed_minutes: number };
                rest_break?: {
                    key: string;
                    label: string;
                    started_at: number;
                    allowed_minutes: number;
                };
            } | null;
            hrApprovals: {
                leaves: number;
                changeRequests: number;
                monetizations: number;
                attendanceRequests: number;
                overtime: number;
                overtimeSince: string | null;
                disciplineReviews: number;
            };
            announcementFeed: {
                id: number;
                title: string;
                body: string;
                is_pinned: boolean;
                author_name: string | null;
                created_at: string | null;
            }[];
            activeWorkspace: string | null;
            caseStudiesPublished: boolean;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}

declare module 'vue' {
    interface ComponentCustomProperties {
        $inertia: typeof Router;
        $page: Page;
        $headManager: ReturnType<typeof createHeadManager>;
    }
}
