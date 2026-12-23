import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Action from '@/components/admin/action';
import AdminDate from '@/components/admin/date';
import ConfirmAction from '@/components/admin/confirm-action';
import Field from '@/components/admin/field';
import type { AdminPageProps, SessionView } from '@/types/admin';

type Props = {
    passwordChanged: string | null;
    sessions: SessionView[];
    recentlyConfirmed: boolean;
};

export default function Security({
    passwordChanged,
    sessions,
    recentlyConfirmed,
}: Props) {
    const { admin } = usePage<AdminPageProps>().props;
    const form = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });
    const [codes, setCodes] = useState<string[]>([]);
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(false);

    async function showCodes() {
        setLoading(true);
        setError('');
        try {
            const response = await fetch('/admin/security/recovery-codes', {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            if (!response.ok) throw new Error('Could not load recovery codes');
            const result = (await response.json()) as { codes: string[] };
            setCodes(result.codes);
            if (!result.codes.length)
                setError('No unused codes remain. Generate new codes.');
        } catch {
            setError(
                'Recovery codes are unavailable. Confirm your password and try again.',
            );
        } finally {
            setLoading(false);
        }
    }

    return (
        <div className="max-w-2xl space-y-6">
            <Head title="Security | Visual Vibe Media" />
            <h1 className="font-display text-3xl font-semibold">
                Security settings
            </h1>
            {!recentlyConfirmed && (
                <Link
                    className="inline-block text-primary underline"
                    href="/admin/confirm-password"
                >
                    Confirm password to change security settings
                </Link>
            )}
            <section
                aria-labelledby="password-heading"
                className="grid gap-4 rounded-lg border border-border bg-card p-6"
            >
                <h2
                    id="password-heading"
                    className="font-display text-xl font-semibold"
                >
                    Password
                </h2>
                <p className="text-sm text-muted-foreground">
                    Last changed <AdminDate value={passwordChanged} />
                </p>
                <form
                    className="grid gap-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.put('/admin/security/password', {
                            onFinish: () => form.reset(),
                        });
                    }}
                >
                    <Field
                        label="Current password"
                        name="current_password"
                        autoComplete="current-password"
                        type="password"
                        required
                        value={form.data.current_password}
                        error={form.errors.current_password}
                        onChange={(event) =>
                            form.setData('current_password', event.target.value)
                        }
                    />
                    <Field
                        label="New password"
                        name="password"
                        autoComplete="new-password"
                        type="password"
                        required
                        value={form.data.password}
                        error={form.errors.password}
                        onChange={(event) =>
                            form.setData('password', event.target.value)
                        }
                    />
                    <Field
                        label="Confirm new password"
                        name="password_confirmation"
                        autoComplete="new-password"
                        type="password"
                        required
                        value={form.data.password_confirmation}
                        error={form.errors.password_confirmation}
                        onChange={(event) =>
                            form.setData(
                                'password_confirmation',
                                event.target.value,
                            )
                        }
                    />
                    <Action
                        type="submit"
                        disabled={form.processing || !recentlyConfirmed}
                    >
                        {form.processing ? 'Changing…' : 'Change password'}
                    </Action>
                </form>
            </section>
            <section
                aria-labelledby="factor-heading"
                className="grid gap-4 rounded-lg border border-border bg-card p-6"
            >
                <h2
                    id="factor-heading"
                    className="font-display text-xl font-semibold"
                >
                    Two-factor authentication
                </h2>
                {admin?.confirmedTwoFactor ? (
                    <>
                        <p className="text-sm text-success">Enabled</p>
                        <p className="text-sm text-muted-foreground">
                            Save unused recovery codes in a password manager or
                            another secure place.
                        </p>
                        {recentlyConfirmed && (
                            <>
                                <div className="flex flex-wrap gap-3">
                                    <Action
                                        onClick={() =>
                                            codes.length
                                                ? setCodes([])
                                                : void showCodes()
                                        }
                                        disabled={loading}
                                    >
                                        {loading
                                            ? 'Loading…'
                                            : codes.length
                                              ? 'Hide recovery codes'
                                              : 'Show recovery codes'}
                                    </Action>
                                    <ConfirmAction
                                        label="Regenerate codes"
                                        message="Previously issued recovery codes will stop working."
                                        onConfirm={() => {
                                            setCodes([]);
                                            setError('');
                                            router.post(
                                                '/admin/security/recovery-codes',
                                                {},
                                                { preserveScroll: true },
                                            );
                                        }}
                                    />
                                    {!admin.requiredTwoFactor && (
                                        <ConfirmAction
                                            label="Disable two-factor"
                                            message="Your account will use password-only sign in."
                                            onConfirm={() => {
                                                setCodes([]);
                                                router.delete(
                                                    '/admin/security/two-factor',
                                                );
                                            }}
                                        />
                                    )}
                                </div>
                                {error && (
                                    <p role="alert" className="text-error">
                                        {error}
                                    </p>
                                )}
                                {codes.length > 0 && (
                                    <ul className="grid gap-2 rounded-md bg-muted p-4 font-mono text-sm sm:grid-cols-2">
                                        {codes.map((code) => (
                                            <li key={code}>{code}</li>
                                        ))}
                                    </ul>
                                )}
                            </>
                        )}
                    </>
                ) : (
                    <Link
                        href="/admin/two-factor/enrollment"
                        className="text-primary underline"
                    >
                        Set up an authenticator
                    </Link>
                )}
            </section>
            <section
                aria-labelledby="sessions-heading"
                className="grid gap-4 rounded-lg border border-border bg-card p-6"
            >
                <h2
                    id="sessions-heading"
                    className="font-display text-xl font-semibold"
                >
                    Active sessions
                </h2>
                <ul className="divide-y divide-border">
                    {sessions.map((session) => (
                        <li
                            key={session.reference}
                            className="flex flex-wrap items-center justify-between gap-3 py-3"
                        >
                            <div>
                                <p className="font-medium">
                                    {session.device}
                                    {session.current && ' (current session)'}
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    <AdminDate value={session.last_seen_at} />
                                </p>
                            </div>
                            {!session.current && recentlyConfirmed && (
                                <ConfirmAction
                                    label="Sign out session"
                                    message="This device will need to sign in again."
                                    onConfirm={() =>
                                        router.delete(
                                            '/admin/security/sessions/' +
                                                session.reference,
                                        )
                                    }
                                />
                            )}
                        </li>
                    ))}
                </ul>
                {recentlyConfirmed &&
                    sessions.some((session) => !session.current) && (
                        <ConfirmAction
                            label="Sign out other sessions"
                            message="Your current session will stay signed in."
                            onConfirm={() =>
                                router.delete('/admin/security/sessions/others')
                            }
                        />
                    )}
            </section>
        </div>
    );
}
