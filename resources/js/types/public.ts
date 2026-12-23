import type { RichTextNode } from '@/types/admin';
import type { Seo } from '@/types/seo';

export type PublicSectionTheme =
    'dark' | 'light' | 'graphite' | 'champagne' | 'media';

export type PublicContainerVariant = 'standard' | 'wide' | 'narrow' | 'full';

export type PublicSpacingPreset = 'lg' | 'md' | 'sm' | 'none';

export type PublicMediaSrcsetEntry = {
    url: string;
    width: number;
};

export type PublicMediaDescriptor = {
    id: number;
    src: string;
    variants?: Partial<Record<'thumb' | 'card' | 'hero', string>>;
    srcset?: PublicMediaSrcsetEntry[];
    width?: number | null;
    height?: number | null;
    aspect_ratio?: number | null;
    alt: string;
    is_decorative?: boolean;
    caption?: string | null;
    focal_point?: { x: number; y: number } | null;
};

export type PublicCta = {
    label: string;
    href: string;
    target?: '_self' | '_blank' | string;
    rel?: string | null;
    is_external?: boolean;
    available?: boolean;
};

export type PublicPrimaryNavKey =
    | 'home'
    | 'about'
    | 'services'
    | 'industries'
    | 'portfolio'
    | 'film-promotions'
    | 'contact';

export type PublicNavItem = {
    key: PublicPrimaryNavKey | string;
    label: string;
    href: string;
    route_name: string;
    available: boolean;
    dropdown?: 'services' | 'industries' | null;
};

export type PublicServiceSummary = {
    id: number;
    name: string;
    slug: string;
    short_description?: string | null;
    icon_key?: string | null;
    destination_type: 'detail' | 'dedicated_page' | string;
    href: string;
    is_featured?: boolean;
    available?: boolean;
    card_media?: PublicMediaDescriptor | null;
};

export type PublicIndustrySummary = {
    id: number;
    name: string;
    slug: string;
    short_description?: string | null;
    icon_key?: string | null;
    href: string;
    is_featured?: boolean;
    available?: boolean;
    card_media?: PublicMediaDescriptor | null;
};

export type PublicPortfolioSummary = {
    id: number;
    title: string;
    slug: string;
    project_type?: string | null;
    short_description?: string | null;
    client_name?: string | null;
    year?: string | null;
    href: string;
    available?: boolean;
    is_featured?: boolean;
    has_case_study?: boolean;
    categories?: Array<{ name: string; slug: string }>;
    services?: string[];
    card_media?: PublicMediaDescriptor | null;
};

export type PublicFilmCampaignPresentation = {
    id: number;
    title: string;
    slug: string;
    film_title: string;
    language?: string | null;
    genre?: string | null;
    release_date?: string | null;
    stage_label?: string | null;
    short_description?: string | null;
    href?: string;
    available?: boolean;
    is_featured?: boolean;
    poster_media?: PublicMediaDescriptor | null;
    banner_media?: PublicMediaDescriptor | null;
};

export type PublicFeatureItem = {
    id?: string | number;
    title: string;
    description?: string | null;
    icon_key?: string | null;
    media?: PublicMediaDescriptor | null;
    href?: string | null;
    available?: boolean;
};

export type PublicProcessStep = {
    step: string;
    title: string;
    description: string;
    icon_key?: string | null;
};

export type PublicStatisticItem = {
    label: string;
    value: string;
    unit?: string | null;
    description?: string | null;
    verified?: boolean;
};

export type PublicFaqItem = {
    id: number | string;
    question: string;
    answer_nodes: RichTextNode[];
};

export type PublicTestimonialItem = {
    id: number | string;
    testimonial: string;
    author_name: string;
    author_designation?: string | null;
    organization_name?: string | null;
    rating?: number | null;
    avatar?: PublicMediaDescriptor | null;
};

export type PublicLogoItem = {
    name: string;
    slug?: string;
    website_url?: string | null;
    logo?: PublicMediaDescriptor | null;
    partner_type?: string | null;
};

export type PublicVideoSource =
    | {
          provider: 'managed';
          src: string;
          mimeType?: string;
      }
    | {
          provider: 'youtube' | 'vimeo';
          url: string;
      };

export type PublicBreadcrumbItem = {
    label: string;
    href?: string | null;
    available?: boolean;
};

export type PublicSectionConfig = {
    surface_theme?: PublicSectionTheme;
    highlighted_phrase?: string;
    autoplay?: boolean;
    interval_ms?: number;
    max_items?: number;
    hero_variant?: string;
    gallery_layout?: string;
    image_fit?: string;
    show_filters?: boolean;
    show_search?: boolean;
    per_page?: number;
    secondary_cta?: PublicCta | null;
    stage_key?: 'pre_release' | 'theatrical_release' | 'post_release';
    stage_number?: string;
};

export type PublicSectionItemConfig = {
    highlighted_phrase?: string;
    secondary_cta?: PublicCta | null;
    related_service_slugs?: string[];
    focal_x?: number;
    focal_y?: number;
    stage_key?: 'pre_release' | 'theatrical_release' | 'post_release';
    stage_number?: string;
};

export type PublicSectionItemDto = {
    item_type: string;
    title?: string | null;
    subtitle?: string | null;
    description?: string | null;
    body_nodes?: RichTextNode[];
    icon_key?: string | null;
    cta?: PublicCta | null;
    config?: PublicSectionItemConfig;
    media?: Record<string, PublicMediaDescriptor[]>;
};

export type PublicReusableBlockDto = {
    block_key: string;
    block_type: string;
    heading?: string | null;
    body_nodes?: RichTextNode[];
    content?: Record<string, unknown> | null;
};

export type PublicSectionDto = {
    section_key: string;
    section_type: string;
    eyebrow?: string | null;
    heading?: string | null;
    subheading?: string | null;
    description?: string | null;
    body_nodes?: RichTextNode[];
    layout_variant?: string | null;
    theme_variant?: string | null;
    config?: PublicSectionConfig;
    items?: PublicSectionItemDto[];
    reusable_blocks?: PublicReusableBlockDto[];
    media?: Record<string, PublicMediaDescriptor[]>;
};

export type PublicSocialLink = {
    platform: 'instagram' | 'facebook' | 'linkedin' | 'youtube' | 'x' | string;
    label: string;
    href: string;
};

export type PublicSiteData = {
    brand: {
        name: string;
        legal_name?: string | null;
        tagline: string;
        description: string | null;
        website_url: string;
        copyright: string;
        logos: {
            primary: string | null;
            alternate: string | null;
            dark?: string | null;
            horizontal?: string | null;
            symbol?: string | null;
            footer: string | null;
            light_surface_asset: string | null;
        };
        favicon: string | null;
    };
    contact: {
        email: string;
        phone: string | null;
        whatsapp: string | null;
        whatsapp_url?: string | null;
        address: string | null;
        business_hours: string | null;
        map_url?: string | null;
    };
    social: PublicSocialLink[];
    cta: {
        label: string;
        href: string;
        route_available: boolean;
        is_external: boolean;
    };
    footer?: {
        brand_statement?: string | null;
        section_order?: string[];
    };
    navigation: {
        primary: PublicNavItem[];
        services: PublicServiceSummary[];
        industries: PublicIndustrySummary[];
        footer_explore: PublicNavItem[];
        footer_legal: PublicNavItem[];
        routes_available: {
            services_index: boolean;
            industries_index: boolean;
            portfolio_index: boolean;
            film_promotions: boolean;
            contact: boolean;
            privacy_policy?: boolean;
            terms_and_conditions?: boolean;
        };
    };
    seo_defaults: {
        site_name: string;
        canonical_base: string;
        default_og_image: string | null;
    };
    verification?: {
        google: string | null;
        bing: string | null;
    };
    analytics?: {
        enabled: boolean;
        require_consent: boolean;
        ga4_id: string | null;
        gtm_id: string | null;
        meta_pixel_id: string | null;
        allowed_events: string[];
    };
    consent?: {
        enabled: boolean;
        version: string;
        heading: string;
        description: string;
        categories: Record<
            string,
            { label: string; description: string; locked?: boolean }
        >;
        privacy_policy_href?: string | null;
    };
    route: {
        current_name: string | null;
        current_path: string;
    };
    showcase_available: boolean;
};

export type PublicPageProps = {
    publicSite?: PublicSiteData;
    seo?: Seo;
    headerVariant?: 'transparent' | 'solid' | 'light';
};
