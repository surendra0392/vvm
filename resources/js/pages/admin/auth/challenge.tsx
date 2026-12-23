import { Link, useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import Action from '@/components/admin/action';
import AuthPanel from '@/components/admin/auth-panel';
import Field from '@/components/admin/field';

export default function Challenge() {
    const [recovery, setRecovery] = useState(false);
    const form = useForm({ code: '', recovery_code: '' });
    const fieldGroup = useRef<HTMLDivElement>(null);

    useEffect(() => {
        fieldGroup.current?.querySelector('input')?.focus();
    }, [recovery]);

    return (
        <AuthPanel
            heading="Verify Your Identity"
            description={
                recovery
                    ? 'Enter an unused recovery code.'
                    : 'Enter the authentication code from your authenticator app.'
            }
        >
            <form
                className="grid gap-5"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post('/admin/two-factor-challenge', {
                        onFinish: () => form.reset(),
                    });
                }}
            >
                <div ref={fieldGroup}>
                    {recovery ? (
                        <Field
                            key="recovery"
                            name="recovery_code"
                            label="Recovery code"
                            required
                            value={form.data.recovery_code}
                            error={
                                form.errors.recovery_code ?? form.errors.code
                            }
                            onChange={(event) =>
                                form.setData(
                                    'recovery_code',
                                    event.target.value,
                                )
                            }
                        />
                    ) : (
                        <Field
                            key="totp"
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
                    )}
                </div>
                <Action type="submit" disabled={form.processing}>
                    {form.processing ? 'Verifying…' : 'Verify identity'}
                </Action>
            </form>
            <button
                type="button"
                className="mt-6 text-sm font-medium text-primary underline"
                onClick={() => {
                    form.reset();
                    form.clearErrors();
                    setRecovery(!recovery);
                }}
            >
                {recovery ? 'Use authenticator app' : 'Use a recovery code'}
            </button>
            <Link
                href="/admin/login"
                className="mt-4 block text-sm text-primary underline"
            >
                Return to sign in
            </Link>
        </AuthPanel>
    );
}
