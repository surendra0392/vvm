import { Head, useForm, usePage } from '@inertiajs/react';
import Action from '@/components/admin/action';
import AdminDate from '@/components/admin/date';
import Field from '@/components/admin/field';
import type { AdminPageProps } from '@/types/admin';

type ProfileData = {
    name: string;
    email: string;
    phone: string | null;
    job_title: string | null;
    status: string;
    last_login_at: string | null;
};

export default function Profile({ profile }: { profile: ProfileData }) {
    const { admin } = usePage<AdminPageProps>().props;
    const form = useForm({
        name: profile.name,
        email: profile.email,
        phone: profile.phone ?? '',
        job_title: profile.job_title ?? '',
    });

    return (
        <div className="max-w-xl">
            <Head title="Profile | Visual Vibe Media" />
            <h1 className="font-display text-3xl font-semibold">
                Profile settings
            </h1>
            <dl className="mt-6 grid gap-3 rounded-lg border border-border bg-card p-4 text-sm">
                <div>
                    <dt className="font-medium">Account status</dt>
                    <dd className="capitalize">{profile.status}</dd>
                </div>
                <div>
                    <dt className="font-medium">Roles</dt>
                    <dd>
                        {admin?.roles
                            .map((role) => role.replaceAll('-', ' '))
                            .join(', ') || 'None assigned'}
                    </dd>
                </div>
                <div>
                    <dt className="font-medium">Last successful sign in</dt>
                    <dd>
                        <AdminDate value={profile.last_login_at} />
                    </dd>
                </div>
            </dl>
            <form
                className="mt-6 grid gap-4 rounded-lg border border-border bg-card p-6"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.patch('/admin/profile', { preserveScroll: true });
                }}
            >
                <Field
                    name="name"
                    label="Name"
                    autoComplete="name"
                    required
                    value={form.data.name}
                    error={form.errors.name}
                    onChange={(event) =>
                        form.setData('name', event.target.value)
                    }
                />
                <Field
                    type="email"
                    name="email"
                    label="Email address"
                    autoComplete="email"
                    required
                    value={form.data.email}
                    error={form.errors.email}
                    onChange={(event) =>
                        form.setData('email', event.target.value)
                    }
                />
                <Field
                    type="tel"
                    name="phone"
                    label="Phone number"
                    autoComplete="tel"
                    value={form.data.phone}
                    error={form.errors.phone}
                    onChange={(event) =>
                        form.setData('phone', event.target.value)
                    }
                />
                <Field
                    name="job_title"
                    label="Job title"
                    autoComplete="organization-title"
                    value={form.data.job_title}
                    error={form.errors.job_title}
                    onChange={(event) =>
                        form.setData('job_title', event.target.value)
                    }
                />
                <Action type="submit" disabled={form.processing}>
                    {form.processing ? 'Saving…' : 'Save profile'}
                </Action>
            </form>
        </div>
    );
}
