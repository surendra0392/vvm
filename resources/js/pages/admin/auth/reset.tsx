import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import Action from '@/components/admin/action';
import AuthPanel from '@/components/admin/auth-panel';
import Field from '@/components/admin/field';

export default function Reset({ valid }: { valid: boolean }) {
    const form = useForm({ password: '', password_confirmation: '' });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post('/admin/reset-password', {
            onFinish: () => {
                form.reset('password');
                form.reset('password_confirmation');
            },
        });
    }

    return (
        <AuthPanel
            heading="Create a New Password"
            description="Use a passphrase with at least 12 characters."
        >
            {valid ? (
                <form
                    className="grid gap-5"
                    onSubmit={submit}
                    aria-busy={form.processing}
                >
                    <Field
                        name="password"
                        label="New password"
                        type="password"
                        autoComplete="new-password"
                        required
                        value={form.data.password}
                        error={form.errors.password}
                        onChange={(event) =>
                            form.setData('password', event.target.value)
                        }
                    />
                    <Field
                        name="password_confirmation"
                        label="Confirm new password"
                        type="password"
                        autoComplete="new-password"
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
                    <Action type="submit" disabled={form.processing}>
                        {form.processing ? 'Please wait…' : 'Reset Password'}
                    </Action>
                </form>
            ) : (
                <p role="alert" className="text-sm text-error">
                    This reset link is invalid or has expired.
                </p>
            )}
            <Link
                className="mt-6 inline-block text-sm font-medium text-primary underline underline-offset-4"
                href="/admin/forgot-password"
            >
                Request a new reset link
            </Link>
        </AuthPanel>
    );
}
