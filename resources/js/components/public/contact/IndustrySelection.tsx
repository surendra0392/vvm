import { PublicSelect } from '@/components/public/forms/form-primitives';
import type { ContactFormOption, ContactIndustryOption } from '@/types/contact';

export function IndustrySelection({
    industries,
    fallbacks,
    industryId,
    industryFallback,
    onChange,
    error,
}: {
    industries: ContactIndustryOption[];
    fallbacks: ContactFormOption[];
    industryId: string;
    industryFallback: string;
    onChange: (nextIndustryId: string, nextFallback: string) => void;
    error?: string;
}) {
    const value = industryId !== '' ? `id:${industryId}` : industryFallback;
    const options: ContactFormOption[] = [
        ...industries.map((i) => ({ value: `id:${i.id}`, label: i.name })),
        ...fallbacks.map((f) => ({ value: f.value, label: f.label })),
    ];

    const handleChange = (raw: string) => {
        if (raw.startsWith('id:')) {
            onChange(raw.slice(3), '');
        } else {
            onChange('', raw);
        }
    };

    return (
        <PublicSelect
            id="enquiry-industry"
            name="industry_id"
            label="Industry"
            placeholder="Select industry (optional)"
            options={options}
            value={value}
            onChange={(e) => handleChange(e.target.value)}
            theme="light"
            error={error}
        />
    );
}
