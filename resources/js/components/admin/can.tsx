import type { PropsWithChildren } from 'react';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';

export default function Can({
    permission,
    children,
}: PropsWithChildren<{ permission: string }>) {
    return useAdminPermissions().has(permission) ? children : null;
}
