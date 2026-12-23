import { PublicRadioGroup } from '@/components/public/forms/form-primitives';
import type {
    ContactFormSchemaData,
    PublicEnquiryTypeKey,
} from '@/types/contact';

export function EnquiryTypeSelector({
    options,
    value,
    onChange,
    error,
}: {
    options: ContactFormSchemaData['enquiry_types'];
    value: PublicEnquiryTypeKey;
    onChange: (next: PublicEnquiryTypeKey) => void;
    error?: string;
}) {
    return (
        <PublicRadioGroup
            legend="What would you like to discuss?"
            name="enquiry_type"
            options={options}
            value={value}
            onChange={(next) => onChange(next as PublicEnquiryTypeKey)}
            theme="light"
            error={error}
        />
    );
}
