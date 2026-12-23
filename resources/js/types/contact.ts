import type {
    PublicBreadcrumbItem,
    PublicFaqItem,
    PublicSectionDto,
} from '@/types/public';
import type { Seo } from '@/types/seo';

export type PublicEnquiryTypeKey =
    'general' | 'service' | 'film_promotion' | 'business_partnership';

export type ContactFormOption = {
    value: string;
    label: string;
    description?: string;
};

export type ContactServiceOption = {
    id: number;
    name: string;
    slug: string;
    short_description?: string | null;
    destination_type: string;
};

export type ContactIndustryOption = {
    id: number;
    name: string;
    slug: string;
    short_description?: string | null;
};

export type ContactFormSchemaData = {
    enquiry_types: Array<{
        value: PublicEnquiryTypeKey;
        label: string;
        description: string;
    }>;
    general_subjects: ContactFormOption[];
    project_objectives: ContactFormOption[];
    project_budget_ranges: ContactFormOption[];
    film_budget_ranges: ContactFormOption[];
    project_timelines: ContactFormOption[];
    contact_methods: ContactFormOption[];
    industry_fallbacks: ContactFormOption[];
    film_languages: ContactFormOption[];
    film_genres: ContactFormOption[];
    film_statuses: ContactFormOption[];
    film_release_types: ContactFormOption[];
    film_stages: ContactFormOption[];
    film_requirements: Record<
        'pre_release' | 'theatrical_release' | 'post_release' | 'cross_stage',
        ContactFormOption[]
    >;
    collaboration_types: ContactFormOption[];
    default_phone_country: string;
};

export type ContactContextData = {
    initial_type: PublicEnquiryTypeKey;
    initial_service_ids: number[];
    initial_industry_id: number | null;
    context_service_slug?: string | null;
    context_industry_slug?: string | null;
    project?: {
        slug: string;
        title: string;
        project_type?: string | null;
        href: string;
    } | null;
    film_campaign?: {
        slug: string;
        title: string;
    } | null;
    context_notice?: string | null;
    source_page: string;
    source_channel: string;
    utm: Record<string, string>;
};

export type ContactPrivacyNotice = {
    available: boolean;
    href: string | null;
    is_draft_notice: boolean;
    consent_version: string;
    statement: string;
};

export type ContactSecurityTokens = {
    submission_token: string;
    idempotency_key: string;
};

export type ContactPageData = {
    is_published: boolean;
    is_preview?: boolean;
    has_hero: boolean;
    page: {
        id: number;
        title: string;
        slug: string;
        published_at?: string | null;
    } | null;
    breadcrumbs: PublicBreadcrumbItem[];
    sections: PublicSectionDto[];
    services: ContactServiceOption[];
    industries: ContactIndustryOption[];
    context: ContactContextData;
    form_schema: ContactFormSchemaData;
    privacy: ContactPrivacyNotice;
    security: ContactSecurityTokens;
    faqs: PublicFaqItem[];
    seo: Seo;
    json_ld: Array<Record<string, unknown>>;
};

export type EnquiryReceipt = {
    enquiry_reference: string;
    enquiry_type: string;
    submitted_at: string;
    email_acknowledgement_status: 'queued' | 'not_applicable' | string;
    duplicate_replayed?: boolean;
};

export type FilmDetailsFormData = {
    film_title: string;
    production_house: string;
    language: string;
    genre: string;
    film_status: string;
    release_type: string;
    release_date: string;
    promotional_start_date: string;
    target_audience: string;
    selected_stages: string[];
    selected_requirements: string[];
    promotional_requirements: string;
};

export type ContactFormPayload = {
    enquiry_type: PublicEnquiryTypeKey;
    full_name: string;
    email: string;
    phone: string;
    company_name: string;
    designation: string;
    preferred_contact_method: string;
    city: string;
    subject: string;
    project_name: string;
    service_ids: number[];
    industry_id: string;
    industry_fallback: string;
    project_objectives: string[];
    budget_range_key: string;
    project_timeline: string;
    expected_start_date: string;
    website_url: string;
    collaboration_type: string;
    message: string;
    film_details: FilmDetailsFormData;
    privacy_consent: boolean;
    consent_version: string;
    privacy_policy_available: boolean;
    submission_token: string;
    idempotency_key: string;
    source_page: string;
    source_channel: string;
    utm_source: string;
    utm_medium: string;
    utm_campaign: string;
    utm_term: string;
    utm_content: string;
    context_service: string;
    context_industry: string;
    context_project: string;
    context_campaign: string;
    website_hp: string;
};
