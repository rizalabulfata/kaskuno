import type { Auth } from '@/types/auth';
import type { CurrentWorkspace, WorkspaceSummary } from '@/types/workspace';

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(
            pattern: string,
            options?: { eager?: boolean },
        ) => Record<string, T>;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            workspace: CurrentWorkspace | null;
            workspaces: WorkspaceSummary[];
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
