import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import Action from '@/components/admin/action';
import AuthPanel from '@/components/admin/auth-panel';
import Field from '@/components/admin/field';

export default function Forgot() {
    const form = useForm({ email: '' });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post('/admin/forgot-password', { onFinish: () => {} });
    }

    return (
        <AuthPanel
            heading="Forgot Your Password?"
            description="Enter your administrator email address to request a password reset link."
        >
            <form
                className="grid gap-5"
                onSubmit={submit}
                aria-busy={form.processing}
            >
                <Field
                    name="email"
                    label="Administrator email address"
                    type="email"
                    autoComplete="email"
                    required
                    value={form.data.email}
                    error={form.errors.email}
                    onChange={(event) =>
                        form.setData('email', event.target.value)
                    }
                />
                <Action type="submit" disabled={form.processing}>
                    {form.processing ? 'Please wait…' : 'Send Reset Link'}
                </Action>
            </form>

            <Link
                className="mt-6 inline-block text-sm font-medium text-primary underline underline-offset-4"
                href="/admin/login"
            >
                Return to sign in
            </Link>
        </AuthPanel>
    );
}
