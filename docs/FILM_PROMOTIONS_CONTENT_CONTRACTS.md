# Film Promotions Public Content Contracts (`PublicFilmPromotionsResolver`)

## Backend Payload Structure (`FilmPromotionsPageData`)
Returned by `App\Services\PublicContent\PublicFilmPromotionsResolver::resolvePublic()` (`GET /film-promotions`) and `::resolveAdminPreview()` (`GET /admin/pages/{page}/preview` for `PageType::FilmPromotions`), typed strictly in `resources/js/types/film-promotions.ts` and `resources/js/types/public.ts`:

```ts
export type FilmPromotionsPageData = {
    is_published: boolean;
    is_preview?: boolean;
    has_hero: boolean;
    page: { id: number; title: string; slug: string; published_at?: string | null } | null;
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
```

---

## `PublicFilmCampaignDetail` DTO
Produced by `PublicContentResolver::projectFilmCampaign(FilmCampaign $campaign)`:
- Core identity: `id`, `title`, `slug`, `film_title`, `language`, `genre`, `release_date`, `stage_label`, `short_description`, `campaign_overview_nodes` (AST parsed via `RichTextSanitizer::toAst()`), `is_featured`.
- Approval-gated studio & client fields:
  - `production_house`: exposed only when `client_id === null` OR linked `Client` is publicly approved (`status = active`, `is_public = true`, `logo_publication_approved_at <= now()`).
  - `client`: `PublicClientSummary | null`.
- Canonical links: `href` (`/portfolio/{slug}` if eligible `PortfolioProject`, else `/film-promotions`), `portfolio_slug`, `portfolio_href`, `has_case_study`, `available`.
- Approved media: `poster_media`, `banner_media`, `gallery: ProjectGalleryItem[]`, `video: ProjectVideoItem | null`.
- Structured details: `stages` (`PublicFilmCampaignStage[]`), `collaborations` (`PublicFilmCollaboration[]`), `media_coverage` (`PublicFilmMediaCoverage[]`), `public_activities`, `metrics` (`VerifiedProjectMetric[]`, strictly omitting `source_description`), `services` (`PublicServiceSummary[]`).

---

## Section Configuration Extensions (`resources/js/types/public.ts`)
`PublicContentResolver::projectSafeConfiguration()` now projects section- and item-level:
- `secondary_cta?: PublicCta | null` (via `secondary_cta_label` + `secondary_cta_url` allowlisted check)
- `stage_key?: 'pre_release' | 'theatrical_release' | 'post_release'`
- `stage_number?: string` (2-digit zero-padded string)
