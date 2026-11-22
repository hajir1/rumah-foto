import { createInertiaApp } from '@inertiajs/react';
import AdminLayout from '@/layouts/admin-layout';
import PublicLayout from '@/layouts/public-layout';

const appName = import.meta.env.VITE_APP_NAME || 'Rumah Foto';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => (name.startsWith('public/') ? PublicLayout : name.startsWith('admin/') ? AdminLayout : null),
    strictMode: true,
    progress: {
        color: '#764b28',
    },
});
