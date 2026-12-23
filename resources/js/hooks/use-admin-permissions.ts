import { usePage } from '@inertiajs/react';
import type { AdminPageProps } from '@/types/admin';

export function useAdminPermissions() {
    const { admin } = usePage<AdminPageProps>().props;
    const has = (permission: string) =>
        admin?.permissions.includes(permission) ?? false;

    return {
        has,
        any: (permissions: readonly string[]) => permissions.some(has),
        all: (permissions: readonly string[]) =>
            permissions.length > 0 && permissions.every(has),
        role: (slug: string) => admin?.roles.includes(slug) ?? false,
    };
}
