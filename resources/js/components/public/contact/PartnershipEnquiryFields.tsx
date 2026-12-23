import { Globe } from 'lucide-react';
import {
    PublicInput,
    PublicSelect,
    PublicTextarea,
} from '@/components/public/forms/form-primitives';
import type { ContactFormOption } from '@/types/contact';

export function PartnershipEnquiryFields({
    websiteUrl,
    collaborationType,
    message,
    collaborationOptions,
    onChange,
    errors,
}: {
    websiteUrl: string;
    collaborationType: string;
    message: string;
    collaborationOptions: ContactFormOption[];
    onChange: (
        field: 'website_url' | 'collaboration_type' | 'message',
        val: string,
    ) => void;
    errors: {
        website_url?: string;
        collaboration_type?: string;
        message?: string;
    };
}) {
    return (
        <fieldset className="space-y-4">
            <legend className="font-display text-sm font-semibold tracking-[0.16em] text-gold uppercase">
                Partnership &amp; Collaboration Details
            </legend>

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <PublicSelect
                    id="enquiry-collaboration-type"
                    name="collaboration_type"
                    label="Collaboration Category"
                    placeholder="Select collaboration category"
                    required
                    options={collaborationOptions}
                    value={collaborationType}
                    onChange={(e) =>
                        onChange('collaboration_type', e.target.value)
                    }
                    theme="light"
                    error={errors.collaboration_type}
                />

                <PublicInput
                    id="enquiry-website-url"
                    name="website_url"
                    type="url"
                    label="Organization or Portfolio Website (Optional)"
                    leadingIcon={<Globe className="h-4 w-4" />}
                    placeholder="https://example.com"
                    helpText="Must use https:// when supplied."
                    value={websiteUrl}
                    onChange={(e) => onChange('website_url', e.target.value)}
                    theme="light"
                    error={errors.website_url}
                />
            </div>

            <PublicTextarea
                id="enquiry-message"
                name="message"
                label="Collaboration Proposal & Overview"
                required
                rows={5}
                placeholder="Describe the proposed partnership, capabilities or entertainment collaboration opportunity."
                value={message}
                onChange={(e) => onChange('message', e.target.value)}
                theme="light"
                error={errors.message}
            />
        </fieldset>
    );
}
