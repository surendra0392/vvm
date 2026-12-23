import { createInertiaApp } from '@inertiajs/react';
import { domAnimation, LazyMotion, MotionConfig } from 'motion/react';
import { lazy, Suspense, type ReactNode } from 'react';
import PublicLayout from '@/layouts/public/public-layout';

const LazyAdminAuthLayout = lazy(
    () => import('@/layouts/admin/admin-auth-layout'),
);
const LazyAdminProtectedLayout = lazy(
    () => import('@/layouts/admin/admin-protected-layout'),
);

function AdminAuthShell({ children }: { children?: ReactNode }) {
    return (
        <Suspense fallback={<div className="min-h-screen bg-[#faf8f3]" />}>
            <LazyAdminAuthLayout>{children}</LazyAdminAuthLayout>
        </Suspense>
    );
}

function AdminProtectedShell({ children }: { children?: ReactNode }) {
    return (
        <Suspense fallback={<div className="min-h-screen bg-[#faf8f3]" />}>
            <LazyAdminProtectedLayout>{children}</LazyAdminProtectedLayout>
        </Suspense>
    );
}

void createInertiaApp({
    layout: (name) => {
        if (name.startsWith('admin/auth/')) return AdminAuthShell;
        return name.startsWith('admin/') ? AdminProtectedShell : PublicLayout;
    },
    strictMode: true,
    withApp(app) {
        return (
            <LazyMotion features={domAnimation}>
                <MotionConfig reducedMotion="user">{app}</MotionConfig>
            </LazyMotion>
        );
    },
    progress: {
        color: '#D9B978',
    },
});
