import { useForm } from '@inertiajs/react';
import { Info, Send } from 'lucide-react';
import { useRef, useState, type FormEvent } from 'react';
import { ContactDetailsFields } from '@/components/public/contact/ContactDetailsFields';
import { EnquiryTypeSelector } from '@/components/public/contact/EnquiryTypeSelector';
import { FilmEnquiryFields } from '@/components/public/contact/FilmEnquiryFields';
import { GeneralEnquiryFields } from '@/components/public/contact/GeneralEnquiryFields';
import { PartnershipEnquiryFields } from '@/components/public/contact/PartnershipEnquiryFields';
import { PrivacyAcknowledgement } from '@/components/public/contact/PrivacyAcknowledgement';
import { ProjectEnquiryFields } from '@/components/public/contact/ProjectEnquiryFields';
import { PublicButton } from '@/components/public/buttons/public-button';
import { PublicFormAlert } from '@/components/public/forms/form-primitives';
import type {
    ContactContextData,
    ContactFormPayload,
    ContactFormSchemaData,
    ContactIndustryOption,
    ContactPrivacyNotice,
    ContactSecurityTokens,
    ContactServiceOption,
    FilmDetailsFormData,
    PublicEnquiryTypeKey,
} from '@/types/contact';

function buildInitialMessage(context: ContactContextData): string {
    if (context.project) {
        return `We would like to discuss a project similar in spirit to "${context.project.title}".`;
    }

    return '';
}

export function EnquiryForm({
    services,
    industries,
    context,
    schema,
    privacy,
    security,
    fallbackEmail = 'info@visualvibemedia.in',
    isPreview = false,
}: {
    services: ContactServiceOption[];
    industries: ContactIndustryOption[];
    context: ContactContextData;
    schema: ContactFormSchemaData;
    privacy: ContactPrivacyNotice;
    security: ContactSecurityTokens;
    fallbackEmail?: string;
    isPreview?: boolean;
}) {
    const errorSummaryRef = useRef<HTMLDivElement>(null);
    const [clientErrors, setClientErrors] = useState<Record<string, string>>(
        {},
    );
    const [networkFailure, setNetworkFailure] = useState<string | null>(null);

    const initialType: PublicEnquiryTypeKey = context.initial_type ?? 'general';

    const form = useForm<ContactFormPayload>({
        enquiry_type: initialType,
        full_name: '',
        email: '',
        phone: '',
        company_name: '',
        designation: '',
        preferred_contact_method: '',
        city: '',
        subject: '',
        project_name: '',
        service_ids: context.initial_service_ids ?? [],
        industry_id:
            context.initial_industry_id !== null
                ? String(context.initial_industry_id)
                : '',
        industry_fallback: '',
        project_objectives: [],
        budget_range_key: '',
        project_timeline: '',
        expected_start_date: '',
        website_url: '',
        collaboration_type: '',
        message: buildInitialMessage(context),
        film_details: {
            film_title: '',
            production_house: '',
            language: '',
            genre: '',
            film_status: '',
            release_type: '',
            release_date: '',
            promotional_start_date: '',
            target_audience: '',
            selected_stages:
                initialType === 'film_promotion' ? ['pre_release'] : [],
            selected_requirements: [],
            promotional_requirements: '',
        },
        privacy_consent: false,
        consent_version: privacy.consent_version,
        privacy_policy_available: privacy.available,
        submission_token: security.submission_token,
        idempotency_key: security.idempotency_key,
        source_page: context.source_page || '/contact',
        source_channel: context.source_channel || 'website',
        utm_source: context.utm?.utm_source ?? '',
        utm_medium: context.utm?.utm_medium ?? '',
        utm_campaign: context.utm?.utm_campaign ?? '',
        utm_term: context.utm?.utm_term ?? '',
        utm_content: context.utm?.utm_content ?? '',
        context_service: context.context_service_slug ?? '',
        context_industry: context.context_industry_slug ?? '',
        context_project: context.project?.slug ?? '',
        context_campaign: context.film_campaign?.slug ?? '',
        website_hp: '',
    });

    const mergedErrors: Record<string, string | undefined> = {
        ...clientErrors,
        ...(form.errors as Record<string, string | undefined>),
    };

    const errorEntries = Object.entries(mergedErrors).filter(
        ([, message]) => typeof message === 'string' && message.trim() !== '',
    );

    const handleTypeChange = (nextType: PublicEnquiryTypeKey) => {
        setClientErrors({});
        setNetworkFailure(null);
        form.clearErrors();
        form.setData('enquiry_type', nextType);

        if (
            nextType === 'film_promotion' &&
            form.data.film_details.selected_stages.length === 0
        ) {
            form.setData('film_details', {
                ...form.data.film_details,
                selected_stages: ['pre_release'],
            });
        }
    };

    const handleContactFieldChange = (
        field:
            | 'full_name'
            | 'email'
            | 'phone'
            | 'company_name'
            | 'designation'
            | 'preferred_contact_method'
            | 'city',
        value: string,
    ) => {
        setClientErrors((prev) => {
            const copy = { ...prev };
            delete copy[field];
            return copy;
        });
        form.setData(field, value);
    };

    const updateFilmField = <K extends keyof FilmDetailsFormData>(
        field: K,
        value: FilmDetailsFormData[K],
    ) => {
        form.setData('film_details', {
            ...form.data.film_details,
            [field]: value,
        });
    };

    const validateClient = (): Record<string, string> => {
        const next: Record<string, string> = {};
        const name = form.data.full_name.trim();
        const email = form.data.email.trim();
        const phone = form.data.phone.trim();
        const message = form.data.message.trim();

        if (name.length < 2) {
            next.full_name =
                'Please enter your full name (at least 2 characters).';
        }
        if (email === '' && phone === '') {
            next.email = 'Please enter an email address or a telephone number.';
            next.phone = 'Please enter an email address or a telephone number.';
        }
        if (email !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            next.email = 'Please enter a valid email address.';
        }
        if (phone !== '') {
            const digits = phone.replace(/\D+/g, '');
            if (digits.length < 7 || digits.length > 15) {
                next.phone =
                    'Please enter a valid telephone number (7 to 15 digits).';
            }
        }
        if (form.data.preferred_contact_method === 'email' && email === '') {
            next.email =
                'An email address is required when Email is your preferred contact method.';
        }
        if (
            (form.data.preferred_contact_method === 'phone' ||
                form.data.preferred_contact_method === 'whatsapp') &&
            phone === ''
        ) {
            next.phone =
                'A phone number is required for your selected preferred contact method.';
        }
        if (
            form.data.enquiry_type === 'business_partnership' &&
            form.data.collaboration_type === ''
        ) {
            next.collaboration_type = 'Please select a collaboration category.';
        }
        if (message.length < 10) {
            next.message =
                'Please share at least 10 characters describing your enquiry.';
        }
        if (!form.data.privacy_consent) {
            next.privacy_consent =
                'Please acknowledge the privacy statement before submitting.';
        }

        return next;
    };

    const handleSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (isPreview || form.processing) {
            return;
        }

        setNetworkFailure(null);
        const validation = validateClient();
        if (Object.keys(validation).length > 0) {
            setClientErrors(validation);
            requestAnimationFrame(() => {
                errorSummaryRef.current?.focus();
            });
            return;
        }

        setClientErrors({});

        // Strip unrelated type-specific fields so stale hidden state never reaches the server.
        form.transform((data) => {
            const base = {
                enquiry_type: data.enquiry_type,
                full_name: data.full_name.trim(),
                email: data.email.trim() || null,
                phone: data.phone.trim() || null,
                company_name: data.company_name.trim() || null,
                designation: data.designation.trim() || null,
                preferred_contact_method: data.preferred_contact_method || null,
                city: data.city.trim() || null,
                message: data.message.trim(),
                privacy_consent: data.privacy_consent,
                consent_version: data.consent_version,
                privacy_policy_available: data.privacy_policy_available,
                submission_token: data.submission_token,
                idempotency_key: data.idempotency_key,
                source_page: data.source_page,
                source_channel: data.source_channel,
                utm_source: data.utm_source || null,
                utm_medium: data.utm_medium || null,
                utm_campaign: data.utm_campaign || null,
                utm_term: data.utm_term || null,
                utm_content: data.utm_content || null,
                context_service: data.context_service || null,
                context_industry: data.context_industry || null,
                context_project: data.context_project || null,
                context_campaign: data.context_campaign || null,
                website_hp: data.website_hp,
            };

            if (data.enquiry_type === 'general') {
                return {
                    ...base,
                    subject: data.subject || null,
                    service_ids: data.service_ids,
                    industry_id: data.industry_id
                        ? Number(data.industry_id)
                        : null,
                };
            }

            if (data.enquiry_type === 'service') {
                return {
                    ...base,
                    project_name: data.project_name.trim() || null,
                    service_ids: data.service_ids,
                    industry_id: data.industry_id
                        ? Number(data.industry_id)
                        : null,
                    industry_fallback: data.industry_id
                        ? null
                        : data.industry_fallback || null,
                    project_objectives: data.project_objectives,
                    budget_range_key: data.budget_range_key || null,
                    project_timeline: data.project_timeline || null,
                    expected_start_date: data.expected_start_date || null,
                };
            }

            if (data.enquiry_type === 'film_promotion') {
                return {
                    ...base,
                    service_ids: data.service_ids,
                    industry_id: data.industry_id
                        ? Number(data.industry_id)
                        : null,
                    budget_range_key: data.budget_range_key || null,
                    film_details: {
                        film_title: data.film_details.film_title.trim() || null,
                        production_house:
                            data.film_details.production_house.trim() || null,
                        language: data.film_details.language || null,
                        genre: data.film_details.genre || null,
                        film_status: data.film_details.film_status || null,
                        release_type: data.film_details.release_type || null,
                        release_date: data.film_details.release_date || null,
                        promotional_start_date:
                            data.film_details.promotional_start_date || null,
                        target_audience:
                            data.film_details.target_audience.trim() || null,
                        selected_stages: data.film_details.selected_stages,
                        selected_requirements:
                            data.film_details.selected_requirements,
                        promotional_requirements:
                            data.film_details.promotional_requirements.trim() ||
                            null,
                    },
                };
            }

            return {
                ...base,
                collaboration_type: data.collaboration_type || null,
                website_url: data.website_url.trim() || null,
            };
        });

        form.post('/enquiries', {
            preserveScroll: false,
            onError: () => {
                requestAnimationFrame(() => {
                    errorSummaryRef.current?.focus();
                });
            },
            onCancel: () => {
                setNetworkFailure(
                    `We couldn't confirm your submission. Please try again, or contact us directly at ${fallbackEmail}.`,
                );
            },
        });
    };

    const submitLabel =
        form.data.enquiry_type === 'film_promotion'
            ? 'Submit Film Campaign Enquiry'
            : form.data.enquiry_type === 'service'
              ? 'Submit Project Enquiry'
              : form.data.enquiry_type === 'business_partnership'
                ? 'Submit Partnership Enquiry'
                : 'Send Enquiry';

    return (
        <form
            id="enquiry-form"
            noValidate
            onSubmit={handleSubmit}
            className="space-y-8 border border-gold/25 bg-[#12110f] p-6 shadow-[0_24px_70px_rgba(0,0,0,0.55)] sm:p-8 lg:p-10"
        >
            {isPreview ? (
                <PublicFormAlert
                    status="success"
                    theme="dark"
                    title="Admin Preview Mode"
                    message="You are inspecting the live Contact form composition. Public submission is disabled inside admin preview."
                />
            ) : null}

            {context.context_notice ? (
                <div className="flex items-start gap-3 border border-gold/35 bg-[#18150f] px-4 py-3 text-sm text-ivory">
                    <Info
                        className="mt-0.5 h-4 w-4 shrink-0 text-gold"
                        aria-hidden="true"
                    />
                    <div className="space-y-1">
                        <p className="font-medium">{context.context_notice}</p>
                        {context.project ? (
                            <p className="text-xs text-[#b8b2a6]">
                                Reference work:{' '}
                                <span className="font-semibold text-gold">
                                    {context.project.title}
                                </span>{' '}
                                — share your own scope and goals below.
                            </p>
                        ) : null}
                    </div>
                </div>
            ) : null}

            {networkFailure ? (
                <PublicFormAlert
                    status="error"
                    theme="dark"
                    title="Submission Could Not Be Confirmed"
                    message={networkFailure}
                />
            ) : null}

            {errorEntries.length > 0 ? (
                <div
                    ref={errorSummaryRef}
                    tabIndex={-1}
                    role="alert"
                    aria-live="polite"
                    className="border border-[#fca5a5]/40 bg-[#7f1d1d]/30 p-4 text-sm text-[#fee2e2] focus:ring-2 focus:ring-[#fca5a5] focus:outline-none"
                >
                    <p className="font-display font-semibold">
                        Please review the following details before submitting:
                    </p>
                    <ul className="mt-2 list-disc space-y-1 pl-5 text-xs">
                        {errorEntries.map(([field, msg]) => (
                            <li key={field}>{msg}</li>
                        ))}
                    </ul>
                </div>
            ) : null}

            {/* Accessible honeypot field excluded from keyboard navigation and assistive tech */}
            <div
                aria-hidden="true"
                className="pointer-events-none absolute -left-[9999px] h-0 w-0 overflow-hidden opacity-0"
            >
                <label htmlFor="enquiry-website-hp">Leave this empty</label>
                <input
                    id="enquiry-website-hp"
                    name="website_hp"
                    type="text"
                    tabIndex={-1}
                    autoComplete="new-password"
                    value={form.data.website_hp}
                    onChange={(e) => form.setData('website_hp', e.target.value)}
                />
            </div>

            <EnquiryTypeSelector
                options={schema.enquiry_types}
                value={form.data.enquiry_type}
                onChange={handleTypeChange}
                error={mergedErrors.enquiry_type}
            />

            <hr className="border-white/10" />

            <ContactDetailsFields
                fullName={form.data.full_name}
                email={form.data.email}
                phone={form.data.phone}
                companyName={form.data.company_name}
                designation={form.data.designation}
                preferredContactMethod={form.data.preferred_contact_method}
                city={form.data.city}
                contactMethodOptions={schema.contact_methods}
                companyRequiredLabel={
                    form.data.enquiry_type === 'film_promotion'
                        ? 'Production House / Organization'
                        : 'Company / Organization'
                }
                designationLabel={
                    form.data.enquiry_type === 'film_promotion'
                        ? 'Role / Designation'
                        : 'Designation'
                }
                showCity={form.data.enquiry_type !== 'film_promotion'}
                errors={mergedErrors}
                onChange={handleContactFieldChange}
            />

            <hr className="border-white/10" />

            {form.data.enquiry_type === 'general' ? (
                <GeneralEnquiryFields
                    subject={form.data.subject}
                    message={form.data.message}
                    subjectOptions={schema.general_subjects}
                    onChange={(field, val) => form.setData(field, val)}
                    errors={{
                        subject: mergedErrors.subject,
                        message: mergedErrors.message,
                    }}
                />
            ) : null}

            {form.data.enquiry_type === 'service' ? (
                <ProjectEnquiryFields
                    projectName={form.data.project_name}
                    serviceIds={form.data.service_ids}
                    industryId={form.data.industry_id}
                    industryFallback={form.data.industry_fallback}
                    projectObjectives={form.data.project_objectives}
                    budgetRangeKey={form.data.budget_range_key}
                    projectTimeline={form.data.project_timeline}
                    expectedStartDate={form.data.expected_start_date}
                    message={form.data.message}
                    services={services}
                    industries={industries}
                    schema={schema}
                    onFieldChange={(field, val) => form.setData(field, val)}
                    onServicesChange={(ids) => form.setData('service_ids', ids)}
                    onIndustryChange={(indId, fallback) => {
                        form.setData((prev) => ({
                            ...prev,
                            industry_id: indId,
                            industry_fallback: fallback,
                        }));
                    }}
                    onObjectivesChange={(objs) =>
                        form.setData('project_objectives', objs)
                    }
                    onSwitchToFilmEnquiry={() =>
                        handleTypeChange('film_promotion')
                    }
                    errors={mergedErrors}
                />
            ) : null}

            {form.data.enquiry_type === 'film_promotion' ? (
                <FilmEnquiryFields
                    filmDetails={form.data.film_details}
                    budgetRangeKey={form.data.budget_range_key}
                    message={form.data.message}
                    schema={schema}
                    onFilmChange={updateFilmField}
                    onBudgetChange={(val) =>
                        form.setData('budget_range_key', val)
                    }
                    onMessageChange={(val) => form.setData('message', val)}
                    errors={mergedErrors}
                />
            ) : null}

            {form.data.enquiry_type === 'business_partnership' ? (
                <PartnershipEnquiryFields
                    websiteUrl={form.data.website_url}
                    collaborationType={form.data.collaboration_type}
                    message={form.data.message}
                    collaborationOptions={schema.collaboration_types}
                    onChange={(field, val) => form.setData(field, val)}
                    errors={{
                        website_url: mergedErrors.website_url,
                        collaboration_type: mergedErrors.collaboration_type,
                        message: mergedErrors.message,
                    }}
                />
            ) : null}

            <PrivacyAcknowledgement
                privacy={privacy}
                checked={form.data.privacy_consent}
                onChange={(next) => {
                    setClientErrors((prev) => {
                        const copy = { ...prev };
                        delete copy.privacy_consent;
                        return copy;
                    });
                    form.setData('privacy_consent', next);
                }}
                error={mergedErrors.privacy_consent}
            />

            <div className="flex flex-wrap items-center justify-between gap-4 pt-2">
                <PublicButton
                    type="submit"
                    variant="primary"
                    surface="dark"
                    size="lg"
                    loading={form.processing}
                    disabled={isPreview || form.processing}
                    leadingIcon={
                        <Send className="h-4 w-4" aria-hidden="true" />
                    }
                    className="min-w-56"
                >
                    {form.processing ? 'Submitting Enquiry...' : submitLabel}
                </PublicButton>

                <p className="text-xs text-[#a9a398]">
                    Direct email:{' '}
                    <a
                        href={`mailto:${fallbackEmail}`}
                        className="font-medium text-gold underline underline-offset-4 hover:text-champagne"
                    >
                        {fallbackEmail}
                    </a>
                </p>
            </div>
        </form>
    );
}
