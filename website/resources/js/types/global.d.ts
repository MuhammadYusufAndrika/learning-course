import type { Auth } from '@/types/auth';
import type { InstituteContact } from '@/types/institute';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            institute: InstituteContact;
            auth: Auth;
            unreadNotifications: number;
            locale: 'id' | 'en';
            requiresConsent: boolean;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
