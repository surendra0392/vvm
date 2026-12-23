import { useForm } from '@inertiajs/react';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';

type SettingCell = { value: unknown };

export default function EnquirySettingsPage({
    enquiries,
    defaultFormConfig,
    visitorTypes,
    eligibleAdmins,
}: {
    enquiries: Record<string, SettingCell>;
    defaultFormConfig: Record<string, unknown>;
    visitorTypes: string[];
    eligibleAdmins: Array<{ id: number; name: string; email: string }>;
}) {
    const canEdit = useAdminPermissions().has('settings.update');
    const cfg = (enquiries.public_form_configuration?.value ??
        defaultFormConfig) as Record<string, unknown>;
    const prefs = (enquiries.notification_preferences?.value ?? {}) as Record<
        string,
        unknown
    >;

    const initialVisible = Array.isArray(cfg.visible_enquiry_types)
        ? (cfg.visible_enquiry_types as string[])
        : visitorTypes;

    const form = useForm({
        default_priority: String(enquiries.default_priority?.value ?? 'normal'),
        public_form_configuration: {
            enabled: cfg.enabled !== false,
            visible_enquiry_types: initialVisible,
            default_type: String(
                cfg.default_type ?? initialVisible[0] ?? 'general',
            ),
            allow_multiple_services: cfg.allow_multiple_services !== false,
            section_heading: String(
                cfg.section_heading ?? 'Start Your Project Enquiry',
            ),
            section_intro: String(
                cfg.section_intro ??
                    'Select your enquiry category and share the details below so our team can respond thoughtfully.',
            ),
        },
        notification_preferences: {
            ...prefs,
            default_assignee_admin_id:
                (prefs.default_assignee_admin_id as string | number | null) ??
                '',
            film_assignee_admin_id:
                (prefs.film_assignee_admin_id as string | number | null) ?? '',
        },
    });

    const toggleType = (key: string) => {
        const current =
            form.data.public_form_configuration.visible_enquiry_types;
        const exists = current.includes(key);
        const next = exists
            ? current.filter((t) => t !== key)
            : [...current, key];
        form.setData('public_form_configuration', {
            ...form.data.public_form_configuration,
            visible_enquiry_types: next,
        });
    };

    return (
        <AdminShell
            title="Public Enquiry & Lead Routing Settings"
            subtitle="Manage visible Contact enquiry categories, section copy, and default CRM lead assignment without weakening CSRF or validation."
            breadcrumbs={[{ label: 'Enquiry Settings' }]}
        >
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    form.patch('/admin/settings/enquiries');
                }}
                className="max-w-3xl space-y-6 rounded-xl border border-border bg-card p-6"
            >
                <label className="flex items-start gap-3 rounded-lg border border-border bg-background p-4 text-sm">
                    <input
                        type="checkbox"
                        checked={form.data.public_form_configuration.enabled}
                        disabled={!canEdit}
                        onChange={(e) =>
                            form.setData('public_form_configuration', {
                                ...form.data.public_form_configuration,
                                enabled: e.target.checked,
                            })
                        }
                        className="mt-1 h-4 w-4"
                    />
                    <span>
                        <strong className="block text-obsidian">
                            Accept Public Website Enquiries
                        </strong>
                        <span className="text-xs text-muted-foreground">
                            CSRF, server validation, honeypot, and rate limits
                            always remain enforced automatically.
                        </span>
                    </span>
                </label>

                <div className="space-y-2">
                    <Label>Visible Public Enquiry Categories</Label>
                    <div className="grid gap-2 sm:grid-cols-2">
                        {visitorTypes.map((typeKey) => (
                            <label
                                key={typeKey}
                                className="flex items-center gap-2 rounded border border-border bg-background p-3 text-xs"
                            >
                                <input
                                    type="checkbox"
                                    checked={form.data.public_form_configuration.visible_enquiry_types.includes(
                                        typeKey,
                                    )}
                                    disabled={!canEdit}
                                    onChange={() => toggleType(typeKey)}
                                />
                                <span className="font-medium capitalize text-obsidian">
                                    {typeKey.replace('_', ' ')}
                                </span>
                            </label>
                        ))}
                    </div>
                    {form.errors.public_form_configuration ? (
                        <p className="text-xs text-error">
                            {form.errors.public_form_configuration}
                        </p>
                    ) : null}
                </div>

                <Field
                    label="Enquiry Section Heading"
                    value={form.data.public_form_configuration.section_heading}
                    onChange={(e) =>
                        form.setData('public_form_configuration', {
                            ...form.data.public_form_configuration,
                            section_heading: e.target.value,
                        })
                    }
                    disabled={!canEdit}
                />

                <div className="grid gap-2">
                    <Label htmlFor="enq-intro">Enquiry Section Intro</Label>
                    <textarea
                        id="enq-intro"
                        rows={2}
                        value={
                            form.data.public_form_configuration.section_intro
                        }
                        onChange={(e) =>
                            form.setData('public_form_configuration', {
                                ...form.data.public_form_configuration,
                                section_intro: e.target.value,
                            })
                        }
                        disabled={!canEdit}
                        className="w-full rounded-md border border-input bg-card px-3 py-2 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
                    />
                </div>

                <div className="grid gap-4 border-t border-border pt-4 sm:grid-cols-3">
                    <div className="grid gap-1.5">
                        <Label htmlFor="def-priority">
                            Default Lead Priority
                        </Label>
                        <select
                            id="def-priority"
                            value={form.data.default_priority}
                            disabled={!canEdit}
                            onChange={(e) =>
                                form.setData('default_priority', e.target.value)
                            }
                            className="h-10 rounded-md border border-input bg-background px-3 text-xs"
                        >
                            <option value="low">Low</option>
                            <option value="normal">Normal</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                    <div className="grid gap-1.5">
                        <Label htmlFor="def-assignee">Default Assignee</Label>
                        <select
                            id="def-assignee"
                            value={String(
                                form.data.notification_preferences
                                    .default_assignee_admin_id ?? '',
                            )}
                            disabled={!canEdit}
                            onChange={(e) =>
                                form.setData('notification_preferences', {
                                    ...form.data.notification_preferences,
                                    default_assignee_admin_id: e.target.value,
                                })
                            }
                            className="h-10 rounded-md border border-input bg-background px-3 text-xs"
                        >
                            <option value="">Unassigned (Manual Triage)</option>
                            {eligibleAdmins.map((a) => (
                                <option key={a.id} value={a.id}>
                                    {a.name}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="grid gap-1.5">
                        <Label htmlFor="film-assignee">
                            Film Promotion Assignee
                        </Label>
                        <select
                            id="film-assignee"
                            value={String(
                                form.data.notification_preferences
                                    .film_assignee_admin_id ?? '',
                            )}
                            disabled={!canEdit}
                            onChange={(e) =>
                                form.setData('notification_preferences', {
                                    ...form.data.notification_preferences,
                                    film_assignee_admin_id: e.target.value,
                                })
                            }
                            className="h-10 rounded-md border border-input bg-background px-3 text-xs"
                        >
                            <option value="">Use Default Assignee</option>
                            {eligibleAdmins.map((a) => (
                                <option key={a.id} value={a.id}>
                                    {a.name}
                                </option>
                            ))}
                        </select>
                    </div>
                </div>

                {canEdit ? (
                    <div className="flex justify-end">
                        <Button type="submit" disabled={form.processing}>
                            Save Enquiry Business Settings
                        </Button>
                    </div>
                ) : null}
            </form>
        </AdminShell>
    );
}
