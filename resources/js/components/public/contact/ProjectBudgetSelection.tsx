import { PublicSelect } from '@/components/public/forms/form-primitives';
import type { ContactFormOption } from '@/types/contact';

export function ProjectBudgetSelection({
    options,
    value,
    onChange,
    label = 'Estimated Budget (INR)',
    error,
}: {
    options: ContactFormOption[];
    value: string;
    onChange: (next: string) => void;
    label?: string;
    error?: string;
}) {
    return (
        <PublicSelect
            id="enquiry-budget-range"
            name="budget_range_key"
            label={label}
            placeholder="Select an indicative range (optional)"
            options={options}
            value={value}
            onChange={(e) => onChange(e.target.value)}
            helpText="Indicative range for initial discussion only — not a fixed quote or commitment."
            theme="light"
            error={error}
        />
    );
}
