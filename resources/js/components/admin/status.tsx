import { usePage } from '@inertiajs/react';
import { AlertCircle, AlertTriangle, CheckCircle2 } from 'lucide-react';
import type { AdminPageProps } from '@/types/admin';

export function AdminStatus() {
    const { adminStatus, adminError, adminWarnings } =
        usePage<AdminPageProps>().props;
    const warnings = Array.isArray(adminWarnings) ? adminWarnings : [];

    if (!adminStatus && !adminError && warnings.length === 0) {
        return null;
    }

    return (
        <div className="space-y-2">
            {adminStatus && (
                <div
                    role="status"
                    className="flex items-start gap-2 rounded-md border border-success/30 bg-success/10 px-4 py-3 text-sm text-success"
                >
                    <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0" />
                    <span>{adminStatus}</span>
                </div>
            )}
            {adminError && (
                <div
                    role="alert"
                    className="flex items-start gap-2 rounded-md border border-error/30 bg-error/10 px-4 py-3 text-sm text-error"
                >
                    <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" />
                    <span>{adminError}</span>
                </div>
            )}
            {warnings.length > 0 && (
                <div
                    role="alert"
                    className="rounded-md border border-warning/40 bg-warning/10 px-4 py-3 text-sm text-warning"
                >
                    <div className="flex items-center gap-2 font-medium">
                        <AlertTriangle className="h-4 w-4 shrink-0" />
                        <span>Attention required</span>
                    </div>
                    <ul className="mt-1.5 list-disc space-y-1 pl-6">
                        {warnings.map((w, i) => (
                            <li key={i}>{w}</li>
                        ))}
                    </ul>
                </div>
            )}
        </div>
    );
}

export default AdminStatus;
