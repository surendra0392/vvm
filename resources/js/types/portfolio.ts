import type { RichTextNode } from '@/types/admin';
import type { ContextualEnquiryCta } from '@/types/catalog';
import type {
    PublicBreadcrumbItem,
    PublicFilmCampaignPresentation,
    PublicIndustrySummary,
    PublicLogoItem,
    PublicMediaDescriptor,
    PublicPortfolioSummary,
    PublicSectionDto,
    PublicServiceSummary,
    PublicTestimonialItem,
    PublicVideoSource,
} from '@/types/public';
import type { Seo } from '@/types/seo';

export type PortfolioCategoryFilterOption = {
    name: string;
    slug: string;
    count: number;
};

export type PortfolioEntityFilterOption = {
    name: string;
    slug: string;
};

export type PortfolioFilterState = {
    category: string;
    service: string;
    industry: string;
    q: string;
};

export type PortfolioFilterOptions = {
    categories: PortfolioCategoryFilterOption[];
    services: PortfolioEntityFilterOption[];
    industries: PortfolioEntityFilterOption[];
};

export type PortfolioPaginationLink = {
    label: string;
    url: string | null;
    active: boolean;
};

export type PortfolioPagination = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
    links: PortfolioPaginationLink[];
};

export type PortfolioShowreel = {
    title: string;
    description?: string | null;
    poster?: PublicMediaDescriptor | null;
    source: PublicVideoSource;
};

export type PortfolioIndexData = {
    is_published: boolean;
    has_hero: boolean;
    page: {
        id: number;
        title: string;
        slug: string;
        published_at?: string | null;
    } | null;
    breadcrumbs: PublicBreadcrumbItem[];
    sections: PublicSectionDto[];
    filters: PortfolioFilterState;
    has_active_filters: boolean;
    filter_options: PortfolioFilterOptions;
    total_public_projects: number;
    featured_projects: PublicPortfolioSummary[];
    featured_case_studies: PublicPortfolioSummary[];
    projects: PublicPortfolioSummary[];
    pagination: PortfolioPagination;
    showreel: PortfolioShowreel | null;
    clients: PublicLogoItem[];
    partners: PublicLogoItem[];
    contextual_cta: ContextualEnquiryCta;
    seo: Seo;
    json_ld?: Array<Record<string, unknown>>;
};

export type PublicClientSummary = {
    name: string;
    slug: string;
    website_url?: string | null;
    industry?: string | null;
    logo?: PublicMediaDescriptor | null;
};

export type ProjectGalleryItem = {
    media: PublicMediaDescriptor & {
        credit?: string | null;
        mime_type?: string | null;
    };
    caption?: string | null;
    credit?: string | null;
    collection: string;
    fit: 'cover' | 'contain';
};

export type ProjectVideoItem = {
    title: string;
    caption?: string | null;
    source: PublicVideoSource;
    poster?: PublicMediaDescriptor | null;
};

export type ProjectDeliverableItem = {
    title: string;
    category?: string | null;
    description?: string | null;
    body_nodes: RichTextNode[];
    icon_key?: string | null;
    media?: PublicMediaDescriptor | null;
};

export type ProjectCaseStudyData = {
    challenge_nodes: RichTextNode[];
    objectives_nodes: RichTextNode[];
    strategy_nodes: RichTextNode[];
    execution_nodes: RichTextNode[];
    outcomes_nodes: RichTextNode[];
    conclusion_nodes: RichTextNode[];
    sections: PublicSectionDto[];
    media: Record<string, PublicMediaDescriptor[]>;
};

export type VerifiedProjectMetric = {
    label: string;
    display_value: string | null;
    unit?: string | null;
    measurement_period?: string | null;
};

export type ProjectNeighborLink = {
    title: string;
    slug: string;
    href: string;
    client_name?: string | null;
    card_media?: PublicMediaDescriptor | null;
};

export type ProjectInformationData = {
    client_name?: string | null;
    client?: PublicClientSummary | null;
    industries: string[];
    services: string[];
    categories: string[];
    year?: string | null;
    duration?: string | null;
    location?: string | null;
    project_type?: string | null;
    external_project_url?: string | null;
};

export type PortfolioProjectDetailData = {
    is_preview?: boolean;
    has_hero?: boolean;
    hero_variant: 'cinematic' | 'editorial' | 'split' | 'video' | string;
    project: {
        id: number;
        title: string;
        slug: string;
        project_type: string;
        short_description?: string | null;
        overview_nodes: RichTextNode[];
        client_name?: string | null;
        client?: PublicClientSummary | null;
        location?: string | null;
        project_date?: string | null;
        started_at?: string | null;
        completed_at?: string | null;
        year?: string | null;
        external_project_url?: string | null;
        is_featured: boolean;
        canonical_path: string;
        categories: Array<{ name: string; slug: string }>;
        media: Record<string, PublicMediaDescriptor[]>;
        hero_media?: PublicMediaDescriptor | null;
    };
    information: ProjectInformationData;
    case_study: ProjectCaseStudyData | null;
    deliverables: ProjectDeliverableItem[];
    gallery: ProjectGalleryItem[];
    videos: ProjectVideoItem[];
    metrics: VerifiedProjectMetric[];
    testimonials: PublicTestimonialItem[];
    film_campaigns: PublicFilmCampaignPresentation[];
    related_services: PublicServiceSummary[];
    related_industries: PublicIndustrySummary[];
    related_projects: PublicPortfolioSummary[];
    previous_project: ProjectNeighborLink | null;
    next_project: ProjectNeighborLink | null;
    breadcrumbs: PublicBreadcrumbItem[];
    contextual_cta: ContextualEnquiryCta;
    seo: Seo;
    json_ld?: Array<Record<string, unknown>>;
};
