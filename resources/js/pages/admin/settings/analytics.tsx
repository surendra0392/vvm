import { useForm } from '@inertiajs/react';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';

type SettingCell = { value: unknown };

export default function AnalyticsSettingsPage({
    analytics,
    allowedEvents,
    environment,
}: {
    analytics: Record<string, SettingCell>;
    allowedEvents: string[];
    environment: string;
}) {
    const canEdit = useAdminPermissions().has('settings.analytics.update');

    const initialEvents = Array.isArray(analytics.allowed_events?.value)
        ? (analytics.allowed_events.value as string[])
        : allowedEvents;

    const form = useForm({
        enabled: Boolean(analytics.enabled?.value ?? false),
        require_consent: Boolean(analytics.require_consent?.value ?? true),
        google_analytics_measurement_id: String(
            analytics.google_analytics_measurement_id?.value ?? '',
        ),
        google_tag_manager_container_id: String(
            analytics.google_tag_manager_container_id?.value ?? '',
        ),
        meta_pixel_id: String(analytics.meta_pixel_id?.value ?? ''),
        allowed_events: initialEvents,
    });

    const toggleEvent = (eventKey: string) => {
        const exists = form.data.allowed_events.includes(eventKey);
        form.setData(
            'allowed_events',
            exists
                ? form.data.allowed_events.filter((e) => e !== eventKey)
                : [...form.data.allowed_events, eventKey],
        );
    };

    return (
        <AdminShell
            title="Privacy-Conscious Analytics Configuration"
            subtitle="Disabled by default until authorized. Strictly validates provider IDs, respects consent choices, and strips PII from events."
            breadcrumbs={[{ label: 'Analytics Configuration' }]}
        >
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    form.patch('/admin/settings/analytics');
                }}
                className="max-w-3xl space-y-6 rounded-xl border border-border bg-card p-6"
            >
                <div className="rounded-lg border border-border bg-background p-4 text-xs text-muted-foreground">
                    Current Environment:{' '}
                    <strong className="text-obsidian">{environment}</strong>.
                    Tracking scripts are completely blocked on{' '}
                    <code>/admin</code> routes, CMS previews, and before
                    affirmative visitor consent when Consent Requirement is
                    active.
                </div>

                <div className="grid gap-3 sm:grid-cols-2">
                    <label className="flex items-start gap-3 rounded-lg border border-border bg-background p-4 text-xs">
                        <input
                            type="checkbox"
                            checked={form.data.enabled}
                            disabled={!canEdit}
                            onChange={(e) =>
                                form.setData('enabled', e.target.checked)
                            }
                            className="mt-0.5 h-4 w-4"
                        />
                        <span>
                            <strong className="block text-sm text-obsidian">
                                Enable Public Analytics
                            </strong>
                            Password confirmation required. Keep disabled until
                            properties are authorized.
                        </span>
                    </label>
                    <label className="flex items-start gap-3 rounded-lg border border-border bg-background p-4 text-xs">
                        <input
                            type="checkbox"
                            checked={form.data.require_consent}
                            disabled={!canEdit}
                            onChange={(e) =>
                                form.setData(
                                    'require_consent',
                                    e.target.checked,
                                )
                            }
                            className="mt-0.5 h-4 w-4"
                        />
                        <span>
                            <strong className="block text-sm text-obsidian">
                                Require Visitor Consent First
                            </strong>
                            Prevents any optional analytics or pixel network
                            request before explicit consent.
                        </span>
                    </label>
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    <Field
                        label="GA4 Measurement ID"
                        value={form.data.google_analytics_measurement_id}
                        onChange={(e) =>
                            form.setData(
                                'google_analytics_measurement_id',
                                e.target.value,
                            )
                        }
                        placeholder="G-XXXXXXXXXX"
                        disabled={!canEdit}
                        error={form.errors.google_analytics_measurement_id}
                    />
                    <Field
                        label="GTM Container ID (Super Admin)"
                        value={form.data.google_tag_manager_container_id}
                        onChange={(e) =>
                            form.setData(
                                'google_tag_manager_container_id',
                                e.target.value,
                            )
                        }
                        placeholder="GTM-XXXXXXX"
                        disabled={!canEdit}
                        error={form.errors.google_tag_manager_container_id}
                    />
                    <Field
                        label="Meta Pixel ID"
                        value={form.data.meta_pixel_id}
                        onChange={(e) =>
                            form.setData('meta_pixel_id', e.target.value)
                        }
                        placeholder="Numeric ID"
                        disabled={!canEdit}
                        error={form.errors.meta_pixel_id}
                    />
                </div>

                <div className="space-y-2 border-t border-border pt-4">
                    <Label>Allowlisted Non-PII Conversion & Page Events</Label>
                    <div className="grid gap-2 sm:grid-cols-2">
                        {allowedEvents.map((ev) => (
                            <label
                                key={ev}
                                className="flex items-center gap-2 rounded border border-border bg-background px-3 py-2 text-xs"
                            >
                                <input
                                    type="checkbox"
                                    checked={form.data.allowed_events.includes(
                                        ev,
                                    )}
                                    disabled={!canEdit}
                                    onChange={() => toggleEvent(ev)}
                                />
                                <span className="font-mono text-obsidian">
                                    {ev}
                                </span>
                            </label>
                        ))}
                    </div>
                </div>

                {canEdit ? (
                    <div className="flex justify-end">
                        <Button type="submit" disabled={form.processing}>
                            Save Analytics Configuration
                        </Button>
                    </div>
                ) : null}
            </form>
        </AdminShell>
    );
}
