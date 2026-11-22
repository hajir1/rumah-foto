import type { Auth } from '@/types/auth';
import type { Category, Site } from '@/types/content';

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
            site: Site;
            nav: { frame: Category[]; cafe: Category[] } | null;
            flash: { success?: string | null; error?: string | null };
            [key: string]: unknown;
        };
    }
}
