import type {
    PublicFilmCampaignPresentation,
    PublicIndustrySummary,
    PublicLogoItem,
    PublicPortfolioSummary,
    PublicSectionDto,
    PublicServiceSummary,
    PublicTestimonialItem,
} from '@/types/public';
import type { Seo } from '@/types/seo';

export type HomepagePageMeta = {
    id: number;
    title: string;
    slug: string;
    published_at?: string | null;
};

export type HomepageCollections = {
    services: PublicServiceSummary[];
    industries: PublicIndustrySummary[];
    portfolio: PublicPortfolioSummary[];
    film_campaigns: PublicFilmCampaignPresentation[];
    clients: PublicLogoItem[];
    partners: PublicLogoItem[];
    testimonials: PublicTestimonialItem[];
};

export type HomepageData = {
    is_published: boolean;
    has_hero: boolean;
    preview_uses_draft_catalog?: boolean;
    page: HomepagePageMeta | null;
    sections: PublicSectionDto[];
    collections: HomepageCollections;
    seo: Seo;
    json_ld?: Array<Record<string, unknown>>;
};

export type HomePageProps = {
    tagline: string;
    email: string;
    seo: Seo;
    headerVariant?: 'transparent' | 'solid' | 'light';
    homepage?: HomepageData;
};
