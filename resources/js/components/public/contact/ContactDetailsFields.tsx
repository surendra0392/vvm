import { Mail, MapPin, Phone, User } from 'lucide-react';
import {
    PublicInput,
    PublicSelect,
} from '@/components/public/forms/form-primitives';
import type { ContactFormOption } from '@/types/contact';

export function ContactDetailsFields({
    fullName,
    email,
    phone,
    companyName,
    designation,
    preferredContactMethod,
    city,
    contactMethodOptions,
    companyRequiredLabel = 'Company / Organization',
    designationLabel = 'Designation',
    showCity = true,
    errors,
    onChange,
}: {
    fullName: string;
    email: string;
    phone: string;
    companyName: string;
    designation: string;
    preferredContactMethod: string;
    city: string;
    contactMethodOptions: ContactFormOption[];
    companyRequiredLabel?: string;
    designationLabel?: string;
    showCity?: boolean;
    errors: Record<string, string | undefined>;
    onChange: (
        field:
            | 'full_name'
            | 'email'
            | 'phone'
            | 'company_name'
            | 'designation'
            | 'preferred_contact_method'
            | 'city',
        value: string,
    ) => void;
}) {
    return (
        <fieldset className="space-y-4">
            <legend className="font-display text-sm font-semibold tracking-[0.16em] text-gold uppercase">
                Contact Details
            </legend>
            <p className="text-xs text-[#a9a398]">
                Please provide at least an email address or a telephone number
                so our team can reach you.
            </p>

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <PublicInput
                    id="enquiry-full-name"
                    name="full_name"
                    type="text"
                    autoComplete="name"
                    label="Full Name"
                    required
                    theme="light"
                    leadingIcon={<User className="h-4 w-4" />}
                    placeholder="Your full name"
                    value={fullName}
                    onChange={(e) => onChange('full_name', e.target.value)}
                    error={errors.full_name}
                />

                <PublicInput
                    id="enquiry-email"
                    name="email"
                    type="email"
                    autoComplete="email"
                    label="Email Address"
                    theme="light"
                    leadingIcon={<Mail className="h-4 w-4" />}
                    placeholder="name@company.com"
                    value={email}
                    onChange={(e) => onChange('email', e.target.value)}
                    error={errors.email}
                />

                <PublicInput
                    id="enquiry-phone"
                    name="phone"
                    type="tel"
                    inputMode="tel"
                    autoComplete="tel"
                    label="Phone / WhatsApp Number"
                    theme="light"
                    leadingIcon={<Phone className="h-4 w-4" />}
                    placeholder="+91 98XXX XXXXX"
                    helpText="India (+91) or international telephone numbers accepted."
                    value={phone}
                    onChange={(e) => onChange('phone', e.target.value)}
                    error={errors.phone}
                />

                <PublicSelect
                    id="enquiry-preferred-contact-method"
                    name="preferred_contact_method"
                    label="Preferred Contact Method"
                    placeholder="No preference"
                    options={contactMethodOptions}
                    theme="light"
                    value={preferredContactMethod}
                    onChange={(e) =>
                        onChange('preferred_contact_method', e.target.value)
                    }
                    error={errors.preferred_contact_method}
                />

                <PublicInput
                    id="enquiry-company-name"
                    name="company_name"
                    type="text"
                    autoComplete="organization"
                    label={companyRequiredLabel}
                    theme="light"
                    placeholder="Organization or brand name"
                    value={companyName}
                    onChange={(e) => onChange('company_name', e.target.value)}
                    error={errors.company_name}
                />

                <PublicInput
                    id="enquiry-designation"
                    name="designation"
                    type="text"
                    autoComplete="organization-title"
                    label={designationLabel}
                    theme="light"
                    placeholder="Role or title (optional)"
                    value={designation}
                    onChange={(e) => onChange('designation', e.target.value)}
                    error={errors.designation}
                />
            </div>

            {showCity ? (
                <PublicInput
                    id="enquiry-city"
                    name="city"
                    type="text"
                    autoComplete="address-level2"
                    label="City / Location"
                    theme="light"
                    leadingIcon={<MapPin className="h-4 w-4" />}
                    placeholder="City or region (optional)"
                    value={city}
                    onChange={(e) => onChange('city', e.target.value)}
                    error={errors.city}
                />
            ) : null}
        </fieldset>
    );
}
