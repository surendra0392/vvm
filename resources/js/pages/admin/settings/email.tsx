import { useForm } from '@inertiajs/react';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { Button } from '@/components/ui/button';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';

type SettingCell = {
    value: unknown;
};

export default function EmailSettingsPage({
    enquiries,
    infrastructure,
    notificationStats,
}: {
    enquiries: Record<string, SettingCell>;
    infrastructure: {
        mailer: string;
        queue_connection: string;
        env_from_address: string;
        env_from_name: string;
        smtp_host_configured: string;
        smtp_port: number | null;
        external_delivery_verified: boolean;
        environment: string;
    };
    notificationStats: {
        sent: number;
        failed: number;
    };
}) {
    const canEdit = useAdminPermissions().has('settings.notifications.update');

    const prefs = (enquiries.notification_preferences?.value ?? {}) as Record<
        string,
        boolean
    >;

    const form = useForm({
        sender_name: String(
            enquiries.sender_name?.value ?? 'Visual Vibe Media',
        ),
        sender_email: String(
            enquiries.sender_email?.value ?? 'info@visualvibemedia.in',
        ),
        reply_to_email: String(
            enquiries.reply_to_email?.value ?? 'info@visualvibemedia.in',
        ),
        recipient_email: String(enquiries.recipient_email?.value ?? ''),
        customer_acknowledgement_enabled: Boolean(
            enquiries.customer_acknowledgement_enabled?.value ?? true,
        ),
        admin_alert_enabled: Boolean(
            enquiries.admin_alert_enabled?.value ?? true,
        ),
        notification_preferences: {
            general: Boolean(prefs.general ?? true),
            service: Boolean(prefs.service ?? true),
            film_promotion: Boolean(prefs.film_promotion ?? true),
            business_partnership: Boolean(prefs.business_partnership ?? true),
            assignment: Boolean(prefs.assignment ?? true),
            follow_up: Boolean(prefs.follow_up ?? true),
        },
    });

    const testForm = useForm({
        test_recipient: 'info@visualvibemedia.in',
    });

    return (
        <AdminShell
            title="Email Identity & Notification Routing"
            subtitle="Configure business sender identities and notification rules while keeping environment SMTP secrets isolated."
            breadcrumbs={[{ label: 'Email & Notifications' }]}
        >
            <div className="grid gap-6 lg:grid-cols-12">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.patch('/admin/settings/email');
                    }}
                    className="space-y-5 rounded-xl border border-border bg-card p-6 lg:col-span-7"
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Outbound Sender Display Name"
                            value={form.data.sender_name}
                            onChange={(e) =>
                                form.setData('sender_name', e.target.value)
                            }
                            disabled={!canEdit}
                        />
                        <Field
                            label="Outbound Sender Email"
                            type="email"
                            value={form.data.sender_email}
                            onChange={(e) =>
                                form.setData('sender_email', e.target.value)
                            }
                            disabled={!canEdit}
                            error={form.errors.sender_email}
                        />
                        <Field
                            label="Public Reply-To Email"
                            type="email"
                            value={form.data.reply_to_email}
                            onChange={(e) =>
                                form.setData('reply_to_email', e.target.value)
                            }
                            disabled={!canEdit}
                            error={form.errors.reply_to_email}
                        />
                        <Field
                            label="Internal Enquiry Alert Recipient (optional override)"
                            type="email"
                            value={form.data.recipient_email}
                            onChange={(e) =>
                                form.setData('recipient_email', e.target.value)
                            }
                            placeholder="Active admins with enquiries.view notified by default"
                            disabled={!canEdit}
                            error={form.errors.recipient_email}
                        />
                    </div>

                    <div className="space-y-2.5 border-t border-border pt-4 text-xs text-obsidian">
                        <label className="flex items-center gap-2.5">
                            <input
                                type="checkbox"
                                checked={
                                    form.data.customer_acknowledgement_enabled
                                }
                                disabled={!canEdit}
                                onChange={(e) =>
                                    form.setData(
                                        'customer_acknowledgement_enabled',
                                        e.target.checked,
                                    )
                                }
                            />
                            Enable Customer Enquiry Acknowledgement Emails
                        </label>
                        <label className="flex items-center gap-2.5">
                            <input
                                type="checkbox"
                                checked={form.data.admin_alert_enabled}
                                disabled={!canEdit}
                                onChange={(e) =>
                                    form.setData(
                                        'admin_alert_enabled',
                                        e.target.checked,
                                    )
                                }
                            />
                            Enable Internal Administrator Alert Emails
                        </label>
                    </div>

                    <div className="grid gap-2 border-t border-border pt-4 sm:grid-cols-2 text-xs">
                        {Object.entries(form.data.notification_preferences).map(
                            ([k, val]) => (
                                <label
                                    key={k}
                                    className="flex items-center gap-2 rounded border border-border bg-background p-2.5"
                                >
                                    <input
                                        type="checkbox"
                                        checked={val}
                                        disabled={!canEdit}
                                        onChange={(e) =>
                                            form.setData(
                                                'notification_preferences',
                                                {
                                                    ...form.data
                                                        .notification_preferences,
                                                    [k]: e.target.checked,
                                                },
                                            )
                                        }
                                    />
                                    <span className="capitalize">
                                        {k.replace('_', ' ')} Notifications
                                    </span>
                                </label>
                            ),
                        )}
                    </div>

                    {canEdit ? (
                        <div className="flex justify-end">
                            <Button type="submit" disabled={form.processing}>
                                Save Email Configuration
                            </Button>
                        </div>
                    ) : null}
                </form>

                <div className="space-y-6 lg:col-span-5">
                    <div className="space-y-3 rounded-xl border border-border bg-card p-6 text-xs">
                        <h2 className="font-display text-sm font-semibold text-obsidian">
                            Protected Infrastructure Status (Read-Only)
                        </h2>
                        <dl className="space-y-2">
                            <div className="flex justify-between">
                                <dt className="text-muted-foreground">
                                    Mail Transport:
                                </dt>
                                <dd className="font-mono font-semibold text-obsidian">
                                    {infrastructure.mailer}
                                </dd>
                            </div>
                            <div className="flex justify-between">
                                <dt className="text-muted-foreground">
                                    Queue Driver:
                                </dt>
                                <dd className="font-mono font-semibold text-obsidian">
                                    {infrastructure.queue_connection}
                                </dd>
                            </div>
                            <div className="flex justify-between">
                                <dt className="text-muted-foreground">
                                    SMTP Status:
                                </dt>
                                <dd className="font-medium text-obsidian">
                                    {infrastructure.smtp_host_configured}
                                </dd>
                            </div>
                            <div className="flex justify-between">
                                <dt className="text-muted-foreground">
                                    Outbox Sent / Failed:
                                </dt>
                                <dd className="font-medium text-obsidian">
                                    {notificationStats.sent} sent ·{' '}
                                    {notificationStats.failed} failed
                                </dd>
                            </div>
                        </dl>
                        <p className="rounded bg-muted/60 p-3 text-[11px] text-muted-foreground">
                            SMTP usernames, passwords, and API secrets remain
                            exclusively in environment configuration and are
                            never exposed to browser props.
                        </p>
                    </div>

                    {canEdit ? (
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                testForm.post(
                                    '/admin/settings/email/test-mail',
                                );
                            }}
                            className="space-y-4 rounded-xl border border-border bg-card p-6"
                        >
                            <h2 className="font-display text-sm font-semibold text-obsidian">
                                Send Authorized Test Verification Email
                            </h2>
                            <p className="text-xs text-muted-foreground">
                                Password confirmation required. Sends a clean
                                template with zero customer/CRM data.
                            </p>
                            <Field
                                label="Authorized Test Recipient Email"
                                type="email"
                                value={testForm.data.test_recipient}
                                onChange={(e) =>
                                    testForm.setData(
                                        'test_recipient',
                                        e.target.value,
                                    )
                                }
                                error={testForm.errors.test_recipient}
                            />
                            <Button
                                type="submit"
                                variant="outline"
                                disabled={testForm.processing}
                                className="w-full"
                            >
                                Dispatch Test Verification
                            </Button>
                        </form>
                    ) : null}
                </div>
            </div>
        </AdminShell>
    );
}
