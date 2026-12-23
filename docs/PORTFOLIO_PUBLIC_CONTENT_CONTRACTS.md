# Portfolio Public Content Contracts (Phase 09M)

**PHP Assemblers:** `App\Services\PublicContent\PublicContentResolver` & `App\Services\PublicContent\PublicPortfolioResolver`  
**TypeScript Contracts:** `resources/js/types/portfolio.ts` & `resources/js/types/public.ts`

---

## 1. `PortfolioIndexData` (`GET /portfolio` -> `public/portfolio/index`)
```ts
type PortfolioIndexData = {
    is_published: boolean;
    has_hero: boolean;
    page: { id: number; title: string; slug: string; published_at?: string | null } | null;
    breadcrumbs: PublicBreadcrumbItem[];
    sections: PublicSectionDto[];
    filters: { category: string; service: string; industry: string; q: string };
    has_active_filters: boolean;
    filter_options: {
        categories: Array<{ name: string; slug: string; count: number }>;
        services: Array<{ name: string; slug: string }>;
        industries: Array<{ name: string; slug: string }>;
    };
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
```

## 2. `PortfolioProjectDetailData` (`GET /portfolio/{slug}` -> `public/portfolio/show`)
```ts
type PortfolioProjectDetailData = {
    is_preview?: boolean;
    has_hero?: boolean;
    hero_variant: 'cinematic' | 'editorial' | 'split' | 'video' | string;
    project: { /* safe published attributes, overview_nodes AST, categories, media, hero_media */ };
    information: {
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
    case_study: ProjectCaseStudyData | null; // null unless CaseStudy is independently published
    deliverables: ProjectDeliverableItem[];
    gallery: ProjectGalleryItem[];
    videos: ProjectVideoItem[];
    metrics: VerifiedProjectMetric[]; // verified & is_public = true only
    testimonials: PublicTestimonialItem[];
    film_campaigns: PublicFilmCampaignPresentation[];
    related_services: PublicServiceSummary[];
    related_industries: PublicIndustrySummary[];
    related_projects: PublicPortfolioSummary[]; // up to 3 eligible peers
    previous_project: ProjectNeighborLink | null;
    next_project: ProjectNeighborLink | null;
    breadcrumbs: PublicBreadcrumbItem[];
    contextual_cta: ContextualEnquiryCta;
    seo: Seo;
    json_ld?: Array<Record<string, unknown>>;
};
```
