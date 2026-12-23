import { Link, useForm, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import Action from '@/components/admin/action';
import AuthPanel from '@/components/admin/auth-panel';
import Field from '@/components/admin/field';

export default function Confirm() {
    const form = useForm({ password: '' });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post('/admin/confirm-password', {
            onFinish: () => {
                form.reset('password');
            },
        });
    }

    return (
        <AuthPanel
            heading="Confirm Your Password"
            description="Please confirm your password to continue with this security-sensitive action."
        >
            <form
                className="grid gap-5"
                onSubmit={submit}
                aria-busy={form.processing}
            >
                <Field
                    name="password"
                    label="Password"
                    type="password"
                    autoComplete="current-password"
                    required
                    value={form.data.password}
                    error={form.errors.password}
                    onChange={(event) =>
                        form.setData('password', event.target.value)
                    }
                />
                <Action type="submit" disabled={form.processing}>
                    {form.processing ? 'Please wait…' : 'Confirm password'}
                </Action>
            </form>

            <Link
                className="mt-6 inline-block text-sm font-medium text-primary underline underline-offset-4"
                href="/admin"
            >
                Return to administration
            </Link>
            <button
                className="ml-4 text-sm font-medium text-primary underline"
                onClick={() => router.post('/admin/logout')}
            >
                Sign out
            </button>
        </AuthPanel>
    );
}
