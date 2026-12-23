import { fireEvent, render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { AnchorHTMLAttributes, ReactNode } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { ContactComposition } from '@/components/public/contact/ContactComposition';
import { EnquirySuccess } from '@/components/public/contact/EnquirySuccess';
import type { ContactPageData, ContactFormPayload } from '@/types/contact';

const { postMock, useFormState } = vi.hoisted(() => {
    const postMock = vi.fn();
    const state = {
        processing: false,
        errors: {} as Record<string, string>,
        transform: null as
            ((data: ContactFormPayload) => Record<string, unknown>) | null,
    };
    return { postMock, useFormState: state };
});

vi.mock('@inertiajs/react', async () => {
    const React = await import('react');
    return {
        Link: ({
            href,
            children,
            ...rest
        }: AnchorHTMLAttributes<HTMLAnchorElement> & { href: string }) => (
            <a href={href} {...rest}>
                {children}
            </a>
        ),
        Head: ({ children }: { children?: ReactNode }) => <>{children}</>,
        router: { on: () => () => {} },
        usePage: () => ({
            props: {
                publicSite: {
                    brand: {
                        name: 'Visual Vibe Media',
                        tagline:
                            'We Create. We Connect. We Make Brands Visible.',
                        website_url: 'https://visualvibemedia.in/',
                        logos: {},
                    },
                    contact: {
                        email: 'info@visualvibemedia.in',
                        phone: null,
                        whatsapp: null,
                        address: null,
                        business_hours: null,
                    },
                    social: [],
                    cta: {
                        label: 'Start a Project',
                        href: '/contact',
                        route_available: true,
                        is_external: false,
                    },
                },
            },
        }),
        useForm: (initialValues: ContactFormPayload) => {
            const [data, setDataState] =
                React.useState<ContactFormPayload>(initialValues);
            const setData = (
                keyOrUpdater:
                    | keyof ContactFormPayload
                    | ((prev: ContactFormPayload) => ContactFormPayload),
                value?: unknown,
            ) => {
                if (typeof keyOrUpdater === 'function') {
                    setDataState((prev) => keyOrUpdater(prev));
                } else {
                    setDataState((prev) => ({
                        ...prev,
                        [keyOrUpdater]: value,
                    }));
                }
            };
            return {
                data,
                setData,
                errors: useFormState.errors,
                processing: useFormState.processing,
                clearErrors: vi.fn(),
                transform: (
                    fn: (d: ContactFormPayload) => Record<string, unknown>,
                ) => {
                    useFormState.transform = fn;
                },
                post: (url: string, opts?: Record<string, unknown>) => {
                    const transformed = useFormState.transform
                        ? useFormState.transform(data)
                        : data;
                    postMock(url, transformed, opts);
                },
            };
        },
    };
});

const SAMPLE_CONTACT_DATA: ContactPageData = {
    is_published: true,
    is_preview: false,
    has_hero: true,
    page: { id: 7, title: 'Contact Us', slug: 'contact' },
    breadcrumbs: [
        { label: 'Home', href: '/', available: true },
        { label: 'Contact', href: '/contact', available: true },
    ],
    sections: [],
    services: [
        {
            id: 1,
            name: 'Digital Marketing',
            slug: 'digital-marketing',
            destination_type: 'detail',
        },
        {
            id: 3,
            name: 'Film & Entertainment Promotions',
            slug: 'film-entertainment-promotions',
            destination_type: 'dedicated_page',
        },
        {
            id: 9,
            name: 'N-HOUSE PR & PUBLIC RELATIONS',
            slug: 'n-house-pr-public-relations',
            destination_type: 'detail',
        },
    ],
    industries: [
        { id: 1, name: 'Film & Entertainment', slug: 'film-entertainment' },
        { id: 2, name: 'Real Estate', slug: 'real-estate' },
    ],
    context: {
        initial_type: 'service',
        initial_service_ids: [1],
        initial_industry_id: 2,
        context_notice:
            "You're enquiring about Digital Marketing for Real Estate.",
        source_page: '/services/digital-marketing',
        source_channel: 'website',
        utm: {},
    },
    form_schema: {
        enquiry_types: [
            {
                value: 'general',
                label: 'General Enquiry',
                description: 'Questions about VVM.',
            },
            {
                value: 'service',
                label: 'Project / Service Enquiry',
                description: 'Discuss a project.',
            },
            {
                value: 'film_promotion',
                label: 'Film Promotion Enquiry',
                description: 'Film release marketing.',
            },
            {
                value: 'business_partnership',
                label: 'Business / Partnership Enquiry',
                description: 'Collaborations.',
            },
        ],
        general_subjects: [
            { value: 'general_business', label: 'General Business Enquiry' },
        ],
        project_objectives: [
            { value: 'build_brand_awareness', label: 'Build Brand Awareness' },
        ],
        project_budget_ranges: [
            { value: '100k_250k', label: '₹1,00,000 to under ₹2,50,000' },
        ],
        film_budget_ranges: [
            { value: '250k_500k', label: '₹2,50,000 to under ₹5,00,000' },
        ],
        project_timelines: [
            { value: 'within_1_month', label: 'Within One Month' },
        ],
        contact_methods: [
            { value: 'email', label: 'Email' },
            { value: 'phone', label: 'Telephone' },
        ],
        industry_fallbacks: [{ value: 'not_sure', label: 'Not Sure Yet' }],
        film_languages: [{ value: 'telugu', label: 'Telugu' }],
        film_genres: [{ value: 'drama', label: 'Drama' }],
        film_statuses: [{ value: 'post_production', label: 'Post-Production' }],
        film_release_types: [
            { value: 'theatrical_release', label: 'Theatrical Release' },
        ],
        film_stages: [
            { value: 'pre_release', label: 'Pre-Release Marketing' },
            {
                value: 'theatrical_release',
                label: 'Theatrical Release Promotions',
            },
        ],
        film_requirements: {
            pre_release: [
                { value: 'teaser_promotions', label: 'Teaser promotions' },
            ],
            theatrical_release: [
                {
                    value: 'celebrity_promotions',
                    label: 'Celebrity promotions',
                },
            ],
            post_release: [
                { value: 'campaign_reporting', label: 'Campaign reporting' },
            ],
            cross_stage: [{ value: 'meme_marketing', label: 'Meme Marketing' }],
        },
        collaboration_types: [
            { value: 'media_partnership', label: 'Media Partnership' },
        ],
        default_phone_country: 'IN',
    },
    privacy: {
        available: false,
        href: null,
        is_draft_notice: true,
        consent_version: '2026-12-draft-v1',
        statement:
            'I have read the Privacy Policy and understand Visual Vibe Media usage.',
    },
    security: {
        submission_token: 'signed.token',
        idempotency_key: 'vvm-key-123',
    },
    faqs: [
        {
            id: 1,
            question: 'Can I request multiple services?',
            answer_nodes: [
                {
                    type: 'paragraph',
                    children: [
                        {
                            type: 'text',
                            text: 'Yes, multi-service selection is supported.',
                        },
                    ],
                },
            ],
        },
    ],
    seo: {
        title: 'Contact Us | Visual Vibe Media',
        description: 'Contact page',
        canonical: 'https://visualvibemedia.in/contact',
        og_title: 'Contact Us',
        og_description: 'Contact page',
        og_image: null,
        robots_index: false,
        robots_follow: false,
    },
    json_ld: [],
};

describe('Phase 09O Contact Page & Dynamic Enquiry Form', () => {
    beforeEach(() => {
        postMock.mockReset();
        useFormState.processing = false;
        useFormState.errors = {};
        useFormState.transform = null;
    });

    it('renders contextual preselection, preserves contact fields when switching types, and switches to Film Promotion form cleanly', async () => {
        const user = userEvent.setup();
        render(<ContactComposition data={SAMPLE_CONTACT_DATA} />);

        expect(
            screen.getByText(
                "You're enquiring about Digital Marketing for Real Estate.",
            ),
        ).toBeInTheDocument();
        expect(
            screen.getByRole('button', {
                name: 'N-HOUSE PR & PUBLIC RELATIONS',
            }),
        ).toBeInTheDocument();

        await user.type(screen.getByLabelText(/Full Name/i), 'Aarav Mehta');
        await user.type(
            screen.getByLabelText(/Email Address/i),
            'aarav@example.test',
        );

        // Selecting Film & Entertainment Promotions surfaces the guided switch link
        await user.click(
            screen.getByRole('button', {
                name: 'Film & Entertainment Promotions',
            }),
        );
        await user.click(
            screen.getByRole('button', {
                name: /Switch to Film Promotion Form/i,
            }),
        );

        expect(
            screen.getByLabelText(/Film Title or Working Title/i),
        ).toBeInTheDocument();
        expect(screen.getByLabelText(/Full Name/i)).toHaveValue('Aarav Mehta');
        expect(screen.getByLabelText(/Email Address/i)).toHaveValue(
            'aarav@example.test',
        );
        expect(
            screen.getByRole('button', { name: 'Meme Marketing' }),
        ).toBeInTheDocument();

        // Switch to Partnership Enquiry
        await user.click(
            screen.getByLabelText(/Business \/ Partnership Enquiry/i),
        );
        expect(
            screen.getByLabelText(/Collaboration Category/i),
        ).toBeInTheDocument();
        expect(screen.getByLabelText(/Full Name/i)).toHaveValue('Aarav Mehta');
    });

    it('shows accessible client validation errors without losing input and submits transformed payload when valid', async () => {
        const user = userEvent.setup();
        render(<ContactComposition data={SAMPLE_CONTACT_DATA} />);

        await user.type(screen.getByLabelText(/Full Name/i), 'Diya Verma');
        // Submit without email/phone/message/consent -> client validation summary appears and input stays intact
        fireEvent.submit(
            document.getElementById('enquiry-form') as HTMLFormElement,
        );

        expect(
            screen.getByText(
                /Please review the following details before submitting/i,
            ),
        ).toBeInTheDocument();
        expect(postMock).not.toHaveBeenCalled();
        expect(screen.getByLabelText(/Full Name/i)).toHaveValue('Diya Verma');

        // Fill valid details & submit
        await user.type(
            screen.getByLabelText(/Email Address/i),
            'diya@brand.test',
        );
        await user.type(
            screen.getByLabelText(/Project Description & Requirements/i),
            'Planning an integrated brand identity and digital campaign launch.',
        );
        await user.click(screen.getByRole('checkbox'));
        await user.click(
            screen.getByRole('button', { name: /Submit Project Enquiry/i }),
        );

        expect(postMock).toHaveBeenCalledTimes(1);
        expect(postMock.mock.calls[0][0]).toBe('/enquiries');
        expect(postMock.mock.calls[0][1]).toMatchObject({
            enquiry_type: 'service',
            full_name: 'Diya Verma',
            email: 'diya@brand.test',
            idempotency_key: 'vvm-key-123',
        });
    });

    it('disables submission inside admin preview mode and renders Thank You confirmation with reference copy feedback', async () => {
        const user = userEvent.setup();
        const { unmount } = render(
            <ContactComposition
                data={{ ...SAMPLE_CONTACT_DATA, is_preview: true }}
            />,
        );

        expect(screen.getByText(/Admin Preview Mode/i)).toBeInTheDocument();
        expect(
            screen.getByRole('button', { name: /Submit Project Enquiry/i }),
        ).toBeDisabled();
        unmount();

        const writeText = vi.fn().mockResolvedValue(undefined);
        Object.defineProperty(navigator, 'clipboard', {
            value: { writeText },
            configurable: true,
        });

        render(
            <EnquirySuccess
                receipt={{
                    enquiry_reference: 'VVM-20261216-9A2B3C',
                    enquiry_type: 'film_promotion',
                    submitted_at: '2026-12-16T10:00:00Z',
                    email_acknowledgement_status: 'queued',
                }}
            />,
        );

        expect(screen.getByText('VVM-20261216-9A2B3C')).toBeInTheDocument();
        await user.click(
            screen.getByRole('button', { name: /Copy Reference/i }),
        );
        expect(writeText).toHaveBeenCalledWith('VVM-20261216-9A2B3C');
    });
});
