import { AlertCircle, CheckCircle2, ChevronDown } from 'lucide-react';
import {
    useId,
    type InputHTMLAttributes,
    type PropsWithChildren,
    type ReactNode,
    type SelectHTMLAttributes,
    type TextareaHTMLAttributes,
} from 'react';
import { cn } from '@/lib/utils';

type FormSurface = 'dark' | 'light';

export type PublicFieldProps = PropsWithChildren<{
    id: string;
    label: string;
    required?: boolean;
    helpText?: string;
    error?: string;
    theme?: FormSurface;
    className?: string;
}>;

// Unified Dark Gallery form surfaces across all public enquiry and interactive forms
export function PublicField({
    id,
    label,
    required = false,
    helpText,
    error,
    theme = 'dark',
    className,
    children,
}: PublicFieldProps) {
    void theme;

    return (
        <div className={cn('flex flex-col gap-2', className)}>
            <label
                htmlFor={id}
                className="font-display text-xs font-semibold tracking-[0.12em] text-[#e5dfd2] uppercase"
            >
                {label}
                {required ? (
                    <span aria-hidden="true" className="ml-1 text-gold">
                        *
                    </span>
                ) : null}
            </label>

            {children}

            {helpText && !error ? (
                <p id={`${id}-help`} className="text-xs text-[#9c968b]">
                    {helpText}
                </p>
            ) : null}

            {error ? (
                <p
                    id={`${id}-error`}
                    role="alert"
                    className="flex items-center gap-1.5 text-xs font-medium text-[#fca5a5]"
                >
                    <AlertCircle
                        className="h-3.5 w-3.5 shrink-0"
                        aria-hidden="true"
                    />
                    <span>{error}</span>
                </p>
            ) : null}
        </div>
    );
}

function controlClasses(hasError: boolean): string {
    return cn(
        'w-full rounded-[2px] border bg-[#0c0b09] px-4 py-3 text-sm text-ivory placeholder:text-[#787266] transition-all duration-200 focus:outline-none focus:ring-1',
        hasError
            ? 'border-[#fca5a5] focus:border-[#fca5a5] focus:ring-[#fca5a5]/30'
            : 'border-white/16 hover:border-gold/40 focus:border-gold focus:ring-gold/30',
        'disabled:cursor-not-allowed disabled:opacity-55',
    );
}

export function PublicInput({
    label,
    helpText,
    error,
    theme = 'dark',
    leadingIcon,
    id: providedId,
    required,
    className,
    ...props
}: {
    label: string;
    helpText?: string;
    error?: string;
    theme?: FormSurface;
    leadingIcon?: ReactNode;
} & InputHTMLAttributes<HTMLInputElement>) {
    const generatedId = useId();
    const id = providedId ?? generatedId;
    const describedBy = error
        ? `${id}-error`
        : helpText
          ? `${id}-help`
          : undefined;

    return (
        <PublicField
            id={id}
            label={label}
            required={required}
            helpText={helpText}
            error={error}
            theme={theme}
        >
            <div className="relative">
                {leadingIcon ? (
                    <span
                        aria-hidden="true"
                        className="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-gold/80"
                    >
                        {leadingIcon}
                    </span>
                ) : null}
                <input
                    id={id}
                    required={required}
                    aria-invalid={Boolean(error) || undefined}
                    aria-describedby={describedBy}
                    className={cn(
                        'min-h-11',
                        controlClasses(Boolean(error)),
                        leadingIcon ? 'pl-10' : null,
                        className,
                    )}
                    {...props}
                />
            </div>
        </PublicField>
    );
}

export function PublicSelect({
    label,
    options,
    placeholder,
    helpText,
    error,
    theme = 'dark',
    id: providedId,
    required,
    className,
    ...props
}: {
    label: string;
    options: Array<{ value: string; label: string }>;
    placeholder?: string;
    helpText?: string;
    error?: string;
    theme?: FormSurface;
} & SelectHTMLAttributes<HTMLSelectElement>) {
    const generatedId = useId();
    const id = providedId ?? generatedId;
    const describedBy = error
        ? `${id}-error`
        : helpText
          ? `${id}-help`
          : undefined;

    return (
        <PublicField
            id={id}
            label={label}
            required={required}
            helpText={helpText}
            error={error}
            theme={theme}
        >
            <div className="relative">
                <select
                    id={id}
                    required={required}
                    aria-invalid={Boolean(error) || undefined}
                    aria-describedby={describedBy}
                    className={cn(
                        'min-h-11 appearance-none pr-10',
                        controlClasses(Boolean(error)),
                        className,
                    )}
                    {...props}
                >
                    {placeholder ? (
                        <option value="" className="bg-[#0c0b09] text-ivory">
                            {placeholder}
                        </option>
                    ) : null}
                    {options.map((opt) => (
                        <option
                            key={opt.value}
                            value={opt.value}
                            className="bg-[#0c0b09] text-ivory"
                        >
                            {opt.label}
                        </option>
                    ))}
                </select>
                <ChevronDown
                    aria-hidden="true"
                    className="pointer-events-none absolute top-1/2 right-3.5 h-4 w-4 -translate-y-1/2 text-gold/80"
                />
            </div>
        </PublicField>
    );
}

export function PublicMultiSelect({
    legend,
    options,
    selected,
    onChange,
    helpText,
    error,
    theme = 'dark',
}: {
    legend: string;
    options: Array<{ value: string; label: string }>;
    selected: string[];
    onChange: (next: string[]) => void;
    helpText?: string;
    error?: string;
    theme?: FormSurface;
}) {
    void theme;

    const toggle = (value: string) => {
        if (selected.includes(value)) {
            onChange(selected.filter((item) => item !== value));
        } else {
            onChange([...selected, value]);
        }
    };

    return (
        <fieldset className="space-y-2.5">
            <legend className="font-display text-xs font-semibold tracking-[0.12em] text-[#e5dfd2] uppercase">
                {legend}
            </legend>
            <div className="flex flex-wrap gap-2">
                {options.map((opt) => {
                    const active = selected.includes(opt.value);
                    return (
                        <button
                            key={opt.value}
                            type="button"
                            aria-pressed={active}
                            onClick={() => toggle(opt.value)}
                            className={cn(
                                'min-h-9 rounded-[2px] border px-3.5 py-1.5 text-xs font-medium transition-all duration-200',
                                active
                                    ? 'border-gold bg-gold text-obsidian shadow-[0_0_16px_rgba(217,185,120,0.22)]'
                                    : 'border-white/16 bg-[#0c0b09] text-[#d8d2c6] hover:border-gold/60 hover:text-gold',
                            )}
                        >
                            {opt.label}
                        </button>
                    );
                })}
            </div>
            {helpText && !error ? (
                <p className="text-xs text-[#9c968b]">{helpText}</p>
            ) : null}
            {error ? (
                <p role="alert" className="text-xs font-medium text-[#fca5a5]">
                    {error}
                </p>
            ) : null}
        </fieldset>
    );
}

export function PublicTextarea({
    label,
    helpText,
    error,
    theme = 'dark',
    id: providedId,
    required,
    className,
    rows = 4,
    ...props
}: {
    label: string;
    helpText?: string;
    error?: string;
    theme?: FormSurface;
} & TextareaHTMLAttributes<HTMLTextAreaElement>) {
    const generatedId = useId();
    const id = providedId ?? generatedId;
    const describedBy = error
        ? `${id}-error`
        : helpText
          ? `${id}-help`
          : undefined;

    return (
        <PublicField
            id={id}
            label={label}
            required={required}
            helpText={helpText}
            error={error}
            theme={theme}
        >
            <textarea
                id={id}
                rows={rows}
                required={required}
                aria-invalid={Boolean(error) || undefined}
                aria-describedby={describedBy}
                className={cn(
                    controlClasses(Boolean(error)),
                    'resize-y',
                    className,
                )}
                {...props}
            />
        </PublicField>
    );
}

export function PublicCheckbox({
    label,
    error,
    theme = 'dark',
    id: providedId,
    className,
    ...props
}: {
    label: ReactNode;
    error?: string;
    theme?: FormSurface;
} & Omit<InputHTMLAttributes<HTMLInputElement>, 'type'>) {
    void theme;
    const generatedId = useId();
    const id = providedId ?? generatedId;

    return (
        <div className={cn('space-y-1.5', className)}>
            <label
                htmlFor={id}
                className="flex cursor-pointer items-start gap-3 text-sm leading-relaxed text-[#d8d3c8]"
            >
                <input
                    id={id}
                    type="checkbox"
                    aria-invalid={Boolean(error) || undefined}
                    className="mt-1 h-4 w-4 shrink-0 rounded-[2px] border border-white/30 bg-[#0c0b09] accent-gold"
                    {...props}
                />
                <span>{label}</span>
            </label>
            {error ? (
                <p role="alert" className="text-xs font-medium text-[#fca5a5]">
                    {error}
                </p>
            ) : null}
        </div>
    );
}

export function PublicRadioGroup({
    legend,
    name,
    options,
    value,
    onChange,
    theme = 'dark',
    error,
}: {
    legend: string;
    name: string;
    options: Array<{ value: string; label: string; description?: string }>;
    value: string;
    onChange: (value: string) => void;
    theme?: FormSurface;
    error?: string;
}) {
    void theme;

    return (
        <fieldset className="space-y-2.5">
            <legend className="font-display text-xs font-semibold tracking-[0.12em] text-[#e5dfd2] uppercase">
                {legend}
            </legend>
            <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                {options.map((opt) => {
                    const checked = value === opt.value;
                    return (
                        <label
                            key={opt.value}
                            className={cn(
                                'relative flex cursor-pointer items-start gap-3 rounded-[2px] border p-3.5 text-sm transition-all duration-200 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-gold',
                                checked
                                    ? 'border-gold bg-[#1a160f]'
                                    : 'border-white/14 bg-[#0c0b09] hover:border-gold/45',
                            )}
                        >
                            <input
                                type="radio"
                                name={name}
                                value={opt.value}
                                checked={checked}
                                onChange={() => onChange(opt.value)}
                                className="sr-only"
                            />
                            <span
                                aria-hidden="true"
                                className={cn(
                                    'mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full border transition-colors',
                                    checked
                                        ? 'border-gold bg-obsidian'
                                        : 'border-white/30 bg-[#0c0b09]',
                                )}
                            >
                                <span
                                    className={cn(
                                        'h-2 w-2 rounded-full bg-gold transition-transform duration-150',
                                        checked ? 'scale-100' : 'scale-0',
                                    )}
                                />
                            </span>
                            <span>
                                <span className="block font-medium text-ivory">
                                    {opt.label}
                                </span>
                                {opt.description ? (
                                    <span className="mt-0.5 block text-xs text-[#a9a398]">
                                        {opt.description}
                                    </span>
                                ) : null}
                            </span>
                        </label>
                    );
                })}
            </div>
            {error ? (
                <p role="alert" className="text-xs font-medium text-[#fca5a5]">
                    {error}
                </p>
            ) : null}
        </fieldset>
    );
}

export function PublicFormAlert({
    status,
    title,
    message,
    theme = 'dark',
}: {
    status: 'success' | 'error';
    title: string;
    message: string;
    theme?: FormSurface;
}) {
    void theme;
    const isSuccess = status === 'success';

    return (
        <div
            role={isSuccess ? 'status' : 'alert'}
            className={cn(
                'flex items-start gap-3 rounded-[2px] border p-4 text-sm',
                isSuccess
                    ? 'border-[#86efac]/35 bg-[#14532d]/30 text-[#dcfce7]'
                    : 'border-[#fca5a5]/35 bg-[#7f1d1d]/30 text-[#fee2e2]',
            )}
        >
            {isSuccess ? (
                <CheckCircle2
                    className="mt-0.5 h-4 w-4 shrink-0"
                    aria-hidden="true"
                />
            ) : (
                <AlertCircle
                    className="mt-0.5 h-4 w-4 shrink-0"
                    aria-hidden="true"
                />
            )}
            <div>
                <p className="font-display font-semibold">{title}</p>
                <p className="mt-0.5 text-xs leading-relaxed opacity-90">
                    {message}
                </p>
            </div>
        </div>
    );
}
