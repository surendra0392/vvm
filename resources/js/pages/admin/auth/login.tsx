import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import Action from '@/components/admin/action';
import AuthPanel from '@/components/admin/auth-panel';
import Field from '@/components/admin/field';

export default function Login() {
    const form = useForm({ email: '', password: '' });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post('/admin/login', {
            onFinish: () => {
                form.reset('password');
            },
        });
    }

    return (
        <AuthPanel
            heading="Welcome Back"
            description="Sign in to access the Visual Vibe Media administration panel."
        >
            <form
                className="grid gap-5"
                onSubmit={submit}
                aria-busy={form.processing}
            >
                <Field
                    name="email"
                    label="Email address"
                    type="email"
                    autoComplete="username"
                    required
                    value={form.data.email}
                    error={form.errors.email}
                    onChange={(event) =>
                        form.setData('email', event.target.value)
                    }
                />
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
                    {form.processing ? 'Please wait…' : 'Sign In'}
                </Action>
            </form>

            <Link
                className="mt-6 inline-block text-sm font-medium text-primary underline underline-offset-4"
                href="/admin/forgot-password"
            >
                Forgot your password?
            </Link>
        </AuthPanel>
    );
}
