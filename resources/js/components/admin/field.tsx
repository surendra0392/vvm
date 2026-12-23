import { Eye, EyeOff } from 'lucide-react';
import { useId, useState } from 'react';
import type { ComponentProps } from 'react';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Props = ComponentProps<'input'> & { label: string; error?: string };

export default function Field({
    label,
    error,
    type = 'text',
    ...input
}: Props) {
    const identifier = useId();
    const [visible, setVisible] = useState(false);
    const isPassword = type === 'password';

    return (
        <div className="grid min-w-0 gap-2">
            <Label htmlFor={identifier} className="text-foreground">
                {label}
            </Label>
            <div className="relative">
                <Input
                    {...input}
                    id={identifier}
                    type={isPassword && visible ? 'text' : type}
                    aria-invalid={Boolean(error)}
                    aria-describedby={error ? identifier + '-error' : undefined}
                    className={
                        isPassword ? 'h-12 bg-card pr-12' : 'h-12 bg-card'
                    }
                />
                {isPassword && (
                    <button
                        className="absolute inset-y-0 right-0 grid w-12 place-items-center rounded-r-md text-muted-foreground hover:text-foreground"
                        type="button"
                        aria-label={visible ? 'Hide password' : 'Show password'}
                        onClick={() => setVisible(!visible)}
                    >
                        {visible ? (
                            <EyeOff size={18} aria-hidden />
                        ) : (
                            <Eye size={18} aria-hidden />
                        )}
                    </button>
                )}
            </div>
            {error && (
                <p
                    id={identifier + '-error'}
                    role="alert"
                    className="text-sm text-error"
                >
                    {error}
                </p>
            )}
        </div>
    );
}
