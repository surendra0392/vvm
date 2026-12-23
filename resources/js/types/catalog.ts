import type { RichTextNode } from '@/types/admin';
import type {
    PublicBreadcrumbItem,
    PublicCta,
    PublicFaqItem,
    PublicIndustrySummary,
    PublicLogoItem,
    PublicMediaDescriptor,
    PublicPortfolioSummary,
    PublicSectionDto,
    PublicServiceSummary,
    PublicTestimonialItem,
} from '@/types/public';
import type { Seo } from '@/types/seo';

export type ContextualEnquiryCta = PublicCta & {
    intended_href?: string;
};

export type CatalogPageMeta = {
    id: number;
    title: string;
    slug: string;
    published_at?: string | null;
};

export type AboutPageData = {
    is_published: boolean;
    has_hero: boolean;
    page: CatalogPageMeta | null;
    breadcrumbs: PublicBreadcrumbItem[];
    sections: PublicSectionDto[];
    services: PublicServiceSummary[];
    clients: PublicLogoItem[];
    partners: PublicLogoItem[];
    testimonials: PublicTestimonialItem[];
    contextual_cta: ContextualEnquiryCta;
    seo: Seo;
    json_ld?: Array<Record<string, unknown>>;
};

export type ServicesIndexData = {
    is_published: boolean;
    has_hero: boolean;
    page: CatalogPageMeta | null;
    breadcrumbs: PublicBreadcrumbItem[];
    sections: PublicSectionDto[];
    services: PublicServiceSummary[];
    industries: PublicIndustrySummary[];
    portfolio: PublicPortfolioSummary[];
    faqs: PublicFaqItem[];
    contextual_cta: ContextualEnquiryCta;
    seo: Seo;
    json_ld?: Array<Record<string, unknown>>;
};

export type ServiceDetailRecord = {
    id: number;
    name: string;
    slug: string;
    eyebrow?: string | null;
    hero_heading: string;
    hero_description?: string | null;
    short_description?: string | null;
    introduction?: string | null;
    description_nodes: RichTextNode[];
    icon_key?: string | null;
    template_key?: string | null;
    canonical_path: string;
    media: Record<string, PublicMediaDescriptor[]>;
};

export type ServiceDetailData = {
    is_preview?: boolean;
    service: ServiceDetailRecord;
    breadcrumbs: PublicBreadcrumbItem[];
    sections: PublicSectionDto[];
    industries: PublicIndustrySummary[];
    related_services: PublicServiceSummary[];
    portfolio_projects: PublicPortfolioSummary[];
    faqs: PublicFaqItem[];
    contextual_cta: ContextualEnquiryCta;
    seo: Seo;
    json_ld?: Array<Record<string, unknown>>;
};

export type IndustriesIndexData = {
    is_published: boolean;
    has_hero: boolean;
    page: CatalogPageMeta | null;
    breadcrumbs: PublicBreadcrumbItem[];
    sections: PublicSectionDto[];
    industries: PublicIndustrySummary[];
    services: PublicServiceSummary[];
    portfolio: PublicPortfolioSummary[];
    faqs: PublicFaqItem[];
    contextual_cta: ContextualEnquiryCta;
    seo: Seo;
    json_ld?: Array<Record<string, unknown>>;
};

export type IndustryDetailRecord = {
    id: number;
    name: string;
    slug: string;
    eyebrow?: string | null;
    hero_heading: string;
    hero_description?: string | null;
    short_description?: string | null;
    introduction?: string | null;
    description_nodes: RichTextNode[];
    icon_key?: string | null;
    template_key?: string | null;
    canonical_path: string;
    media: Record<string, PublicMediaDescriptor[]>;
};

export type IndustryDetailData = {
    is_preview?: boolean;
    industry: IndustryDetailRecord;
    breadcrumbs: PublicBreadcrumbItem[];
    sections: PublicSectionDto[];
    services: PublicServiceSummary[];
    portfolio_projects: PublicPortfolioSummary[];
    faqs: PublicFaqItem[];
    contextual_cta: ContextualEnquiryCta;
    service_enquiry_links?: Record<string, ContextualEnquiryCta>;
    seo: Seo;
    json_ld?: Array<Record<string, unknown>>;
};
