import type { RichTextNode } from '@/types/admin';
import type { ContextualEnquiryCta } from '@/types/catalog';
import type {
    ProjectGalleryItem,
    ProjectVideoItem,
    PublicClientSummary,
    VerifiedProjectMetric,
} from '@/types/portfolio';
import type {
    PublicBreadcrumbItem,
    PublicFaqItem,
    PublicIndustrySummary,
    PublicMediaDescriptor,
    PublicPortfolioSummary,
    PublicSectionDto,
    PublicServiceSummary,
} from '@/types/public';
import type { Seo } from '@/types/seo';

export type PublicFilmCampaignStage = {
    stage_type: 'pre_release' | 'theatrical_release' | 'post_release' | string;
    title: string;
    description?: string | null;
};

export type PublicFilmCollaboration = {
    id: number;
    title: string;
    role: string;
    activity_type: string;
    film_title: string;
    campaign_slug: string;
    description?: string | null;
    external_url?: string | null;
    portrait_media?: PublicMediaDescriptor | null;
};

export type PublicFilmMediaCoverage = {
    id: number;
    title: string;
    coverage_type: string;
    coverage_kind: string;
    film_title: string;
    campaign_slug: string;
    description?: string | null;
    published_date?: string | null;
    external_url?: string | null;
    thumbnail?: PublicMediaDescriptor | null;
};

export type PublicFilmCampaignActivitySummary = {
    id: number;
    title: string;
    activity_type: string;
    stage_type?: string | null;
    stage_title?: string | null;
    description?: string | null;
    external_url?: string | null;
};

export type PublicFilmCampaignDetail = {
    is_preview?: boolean;
    id: number;
    title: string;
    slug: string;
    film_title: string;
    production_house?: string | null;
    client?: PublicClientSummary | null;
    language?: string | null;
    genre?: string | null;
    release_date?: string | null;
    stage_label?: string | null;
    short_description?: string | null;
    href: string;
    portfolio_slug?: string | null;
    portfolio_href?: string | null;
    has_case_study?: boolean;
    available?: boolean;
    campaign_overview_nodes: RichTextNode[];
    is_featured: boolean;
    poster_media?: PublicMediaDescriptor | null;
    banner_media?: PublicMediaDescriptor | null;
    gallery: ProjectGalleryItem[];
    video?: ProjectVideoItem | null;
    media?: Record<string, PublicMediaDescriptor[]>;
    stages: PublicFilmCampaignStage[];
    collaborations: PublicFilmCollaboration[];
    media_coverage: PublicFilmMediaCoverage[];
    public_activities: PublicFilmCampaignActivitySummary[];
    metrics: Array<VerifiedProjectMetric & { is_verified?: boolean }>;
    services: PublicServiceSummary[];
};

export type FilmPromotionsPageData = {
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
    service: PublicServiceSummary | null;
    film_industry: PublicIndustrySummary | null;
    sections: PublicSectionDto[];
    related_services: PublicServiceSummary[];
    featured_campaigns: PublicFilmCampaignDetail[];
    collaborations: PublicFilmCollaboration[];
    media_coverage: PublicFilmMediaCoverage[];
    related_projects: PublicPortfolioSummary[];
    faqs: PublicFaqItem[];
    contextual_cta: ContextualEnquiryCta;
    seo: Seo;
    json_ld?: Array<Record<string, unknown>>;
};
