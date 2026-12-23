import {
    PublicSelect,
    PublicTextarea,
} from '@/components/public/forms/form-primitives';
import type { ContactFormOption } from '@/types/contact';

export function GeneralEnquiryFields({
    subject,
    message,
    subjectOptions,
    onChange,
    errors,
}: {
    subject: string;
    message: string;
    subjectOptions: ContactFormOption[];
    onChange: (field: 'subject' | 'message', val: string) => void;
    errors: { subject?: string; message?: string };
}) {
    return (
        <fieldset className="space-y-4">
            <legend className="font-display text-sm font-semibold tracking-[0.16em] text-gold uppercase">
                General Enquiry Details
            </legend>

            <PublicSelect
                id="enquiry-general-subject"
                name="subject"
                label="Enquiry Subject"
                placeholder="Select a topic (optional)"
                options={subjectOptions}
                value={subject}
                onChange={(e) => onChange('subject', e.target.value)}
                theme="light"
                error={errors.subject}
            />

            <PublicTextarea
                id="enquiry-message"
                name="message"
                label="Message"
                required
                rows={5}
                placeholder="How can Visual Vibe Media assist you?"
                value={message}
                onChange={(e) => onChange('message', e.target.value)}
                theme="light"
                error={errors.message}
            />
        </fieldset>
    );
}
