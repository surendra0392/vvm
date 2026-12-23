export type SeoImage = {
    url: string;
    alt: string;
    width?: number | null;
    height?: number | null;
};

export type SeoMediaImage = {
    id?: number;
    src: string;
    alt: string;
    width?: number | null;
    height?: number | null;
};

export type Seo = {
    title: string;
    description: string;
    canonical: string;
    og_title?: string;
    og_description?: string;
    og_type?: string;
    og_locale?: string;
    og_image?: SeoMediaImage | null;
    twitter_card?: 'summary' | 'summary_large_image' | string;
    twitter_title?: string;
    twitter_description?: string;
    twitter_image?: SeoMediaImage | null;
    twitter_site?: string | null;
    image?: SeoImage;
    robots_index?: boolean;
    robots_follow?: boolean;
    verification?: {
        google?: string | null;
        bing?: string | null;
    };
};
