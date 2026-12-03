import type { Auth } from '@/types/auth';
import type { SpaceNavigationItem } from '@/types/spaces';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            switcherSpaces: SpaceNavigationItem[];
            [key: string]: unknown;
        };
    }
}
