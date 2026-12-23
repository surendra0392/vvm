import { Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import Action from '@/components/admin/action';
import AuthPanel from '@/components/admin/auth-panel';
import Field from '@/components/admin/field';

type Setup = { manual_key: string; qr: string };

export default function Enrollment({
    configured,
    confirmed,
    recentlyConfirmed,
}: {
    configured: boolean;
    confirmed: boolean;
    recentlyConfirmed: boolean;
}) {
    const [setup, setSetup] = useState<Setup | null>(null);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState('');
    const form = useForm({ code: '' });

    async function reveal() {
        setLoading(true);
        setError('');
        try {
            const response = await fetch('/admin/two-factor/setup', {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            if (!response.ok) throw new Error('Setup could not load');
            setSetup((await response.json()) as Setup);
        } catch {
            setError(
                'Setup details are unavailable. Confirm your password and try again.',
            );
        } finally {
            setLoading(false);
        }
    }

    return (
        <AuthPanel
            heading="Secure Your Administrator Account"
            description="Set up an authenticator app to protect your account."
        >
            <div className="grid gap-5">
                {confirmed ? (
                    <Link
                        className="text-primary underline"
                        href="/admin/security"
                    >
                        Return to security settings
                    </Link>
                ) : !recentlyConfirmed ? (
                    <Link
                        href="/admin/confirm-password?flow=enrollment"
                        className="text-primary underline"
                    >
                        Confirm your password to continue
                    </Link>
                ) : !configured ? (
                    <Action
                        onClick={() => form.post('/admin/two-factor')}
                        disabled={form.processing}
                    >
                        {form.processing ? 'Preparing…' : 'Start setup'}
                    </Action>
                ) : (
                    <>
                        {!setup && (
                            <Action
                                onClick={() => void reveal()}
                                disabled={loading}
                            >
                                {loading ? 'Loading…' : 'Show setup details'}
                            </Action>
                        )}
                        {error && (
                            <p role="alert" className="text-sm text-error">
                                {error}
                            </p>
                        )}
                        {setup && (
                            <div className="grid gap-3 rounded-lg border border-border bg-card p-4">
                                <p className="text-sm text-muted-foreground">
                                    Scan the QR code or enter this setup key in
                                    your authenticator app.
                                </p>
                                <img
                                    src={setup.qr}
                                    alt="Authenticator enrollment QR code"
                                    width="224"
                                    height="224"
                                    className="max-w-full"
                                />
                                <p className="text-sm font-semibold break-all">
                                    Setup key{' '}
                                    <code className="block font-mono">
                                        {setup.manual_key}
                                    </code>
                                </p>
                                <button
                                    className="w-fit text-sm text-primary underline"
                                    onClick={() => setSetup(null)}
                                >
                                    Hide setup details
                                </button>
                            </div>
                        )}
                        <form
                            className="grid gap-4"
                            onSubmit={(event) => {
                                event.preventDefault();
                                form.post('/admin/two-factor/confirm', {
                                    onFinish: () => form.reset(),
                                    onSuccess: () => setSetup(null),
                                });
                            }}
                        >
                            <Field
                                name="code"
                                label="Authentication code"
                                inputMode="numeric"
                                autoComplete="one-time-code"
                                required
                                value={form.data.code}
                                error={form.errors.code}
                                onChange={(event) =>
                                    form.setData('code', event.target.value)
                                }
                            />
                            <Action type="submit" disabled={form.processing}>
                                {form.processing
                                    ? 'Verifying…'
                                    : 'Confirm setup'}
                            </Action>
                        </form>
                    </>
                )}
                <button
                    className="w-fit text-sm text-primary underline"
                    onClick={() => router.post('/admin/logout')}
                >
                    Sign out
                </button>
            </div>
        </AuthPanel>
    );
}
