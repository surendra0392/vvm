# Visual Vibe Media — Public Frontend Implementation Contracts (Phases 09J–09P)

**Authoritative Service:** `App\Services\PublicContent\PublicContentResolver` & `PublicLegalResolver`  
**SEO Metadata Resolver:** `App\Services\Seo\SeoMetadataResolver` & `StructuredDataBuilder`  
**Rich Text Renderer:** `resources/js/components/shared/rich-text-renderer.tsx` (AST-based, SSR-safe, zero `dangerouslySetInnerHTML`)  
**Enquiry Domain Service:** `App\Services\Crm\PublicEnquirySubmissionService`

---

## 1. Canonical Public Route Map & Page Identities
| Page Identity | Page Type | Canonical Path | Planned Route Name | Template Key | Target Phase |
| --- | --- | --- | --- | --- | --- |
| Home | `home` | `/` | `public.home` | `home` | Phase 09K |
| About Us | `about` | `/about` | `public.about` | `about` | Phase 09L |
| Services Listing | `services` | `/services` | `public.services.index` | `services` | Phase 09L |
| Service Detail (8 ordinary services) | `service` entity | `/services/{slug}` | `public.services.show` | `service-detail` | Phase 09L |
| Film Promotions (dedicated canonical destination) | `film-promotions` | `/film-promotions` | `public.film-promotions` | `film-promotions` | Phase 09N |
| Industries Listing | `industries` | `/industries` | `public.industries.index` | `industries` | Phase 09L |
| Industry Detail (6 industries) | `industry` entity | `/industries/{slug}` | `public.industries.show` | `industry-detail` | Phase 09L |
| Our Work (Portfolio Listing) | `portfolio` | `/portfolio` | `public.portfolio.index` | `portfolio` | Phase 09M |
| Portfolio Project Detail | `portfolio-project` entity | `/portfolio/{slug}` | `public.portfolio.show` | `portfolio-detail` | Phase 09M |
| Contact | `contact` | `/contact` | `public.contact.show` | `contact` | Phase 09O |
| Thank You Receipt | `receipt` | `/contact/thank-you` | `public.contact.thank-you` | `thank-you` | Phase 09O |
| Privacy Policy | `legal` | `/privacy-policy` | `public.privacy-policy` | `legal` | Phase 09P |
| Terms and Conditions | `legal` | `/terms-and-conditions` | `public.terms-and-conditions` | `legal` | Phase 09P |
| Custom CMS Pages | `custom` | `/pages/{slug}` | `public.pages.show` | `custom-standard` | Phase 09P |
| XML Sitemap | `xml` | `/sitemap.xml` | `public.sitemap` | XML | Phase 09P |
| Robots Policy | `text` | `/robots.txt` | `public.robots` | Plain text | Phase 09P |

> **Canonical Rule:** `Film & Entertainment Promotions` (`destination_type = dedicated_page`, `destination_url = /film-promotions`) MUST NEVER render an ordinary `/services/film-entertainment-promotions` duplicate detail page. `PublicContentResolver::resolveService('film-entertainment-promotions')` returns `{"redirect_to": "/film-promotions", "canonical_path": "/film-promotions", "summary": {...}}`.

---

## 2. Section Type Registry (`App\Enums\SectionType`)
Supported structured section types for Homepage and inner CMS pages:
`hero`, `introduction`, `business_verticals`, `services_grid`, `industries_grid`, `portfolio_showcase`, `featured_projects`, `statistics`, `why_choose_us`, `mission_vision`, `core_values`, `working_process`, `film_promotion_lifecycle`, `testimonials`, `client_logos`, `faqs`, `image_text`, `video`, `gallery`, `cta`, `contact_information`, `enquiry_form`, `custom_structured`, `overview`, `capabilities`, `offerings`, `benefits`, `deliverables`, `market_challenges`, `marketing_opportunities`, `portfolio_highlights`, `campaign_background`, `research`, `creative_direction`, `execution_timeline`, `results`, `client_feedback`.

Supported repeatable item types (`App\Enums\SectionItemType`):
`text`, `slide`, `feature`, `statistic`, `step`, `value`, `mission`, `vision`, `cta`, `link`, `media`.

---

## 3. Shared Sub-Schemas

### 3.1 Safe Media Descriptor (`resolveMediaDescriptor`)
Returned as `null` whenever an asset is missing, `Private`, `PendingImport`, `Archived`, or soft-deleted. Public frontends MUST handle `null` gracefully with designed editorial fallbacks without querying administration endpoints.
```json
{
  "id": 12,
  "src": "/storage/12/conversions/hero-hero.webp",
  "variants": {
    "thumb": "/storage/12/conversions/hero-thumb.webp",
    "card": "/storage/12/conversions/hero-card.webp",
    "hero": "/storage/12/conversions/hero-hero.webp"
  },
  "srcset": [
    { "url": "/storage/12/conversions/hero-thumb.webp", "width": 360 },
    { "url": "/storage/12/conversions/hero-card.webp", "width": 960 },
    { "url": "/storage/12/conversions/hero-hero.webp", "width": 1600 }
  ],
  "width": 1672,
  "height": 941,
  "aspect_ratio": 1.7768,
  "alt": "Visual Vibe Media creative production studio",
  "is_decorative": false,
  "focal_point": { "x": 0.5, "y": 0.5 },
  "caption": null
}
```

### 3.2 Safe Rich Text AST (`RichTextSanitizer::toAst`)
Rendered exclusively through `<RichTextRenderer nodes={...} />`. Allowed node types: `p`, `h2`, `h3`, `h4`, `ul`, `ol`, `li`, `blockquote`, `hr`, `br`, `strong`, `em`, `u`, `a`, `img`, `text`.
```json
[
  { "type": "h2", "children": [{ "type": "text", "text": "Brand Strategy" }] },
  {
    "type": "p",
    "children": [
      { "type": "text", "text": "We build measurable visibility across " },
      { "type": "strong", "children": [{ "type": "text", "text": "digital and cinema" }] },
      { "type": "text", "text": "." }
    ]
  }
]
```

### 3.3 CTA Schema
Validated server-side via `RichTextSanitizer::isSafeHref()` (permits internal `/path`, `#anchor`, `https://`, `mailto:`, `tel:` only):
```json
{
  "label": "Start a Project",
  "href": "/contact",
  "is_external": false
}
```

### 3.4 SEO Metadata Schema
Draft/private content NEVER resolves publicly, so SEO flags apply strictly to live published records:
```json
{
  "title": "Services — Visual Vibe Media",
  "description": "Multidisciplinary creative, digital marketing, and film promotions.",
  "canonical": "https://visualvibemedia.in/services",
  "og_title": "Services",
  "og_description": "Multidisciplinary creative, digital marketing, and film promotions.",
  "og_image": null,
  "robots_index": true,
  "robots_follow": true
}
```

### 3.5 Shared Public Site Layout Data (`publicSite` via `PublicSiteDataService`)
Injected exclusively on non-admin routes via `HandleInertiaRequests` using allowlisted `Setting::valueForPublic()`, safe verified social URLs (`SafeDestination::external()`), published navigation items, and dynamic `Route::has()` availability flags:
```json
{
  "brand": {
    "name": "Visual Vibe Media",
    "tagline": "We Create. We Connect. We Make Brands Visible.",
    "description": null,
    "website_url": "https://visualvibemedia.in/",
    "copyright": "© 2026 Visual Vibe Media. All Rights Reserved.",
    "logos": {
      "primary": null,
      "alternate": null,
      "footer": null,
      "light_surface_asset": "/images/brand/vvm-logo-light.png"
    },
    "favicon": null
  },
  "contact": {
    "email": "info@visualvibemedia.in",
    "phone": null,
    "whatsapp": null,
    "address": null,
    "business_hours": null
  },
  "social": [],
  "cta": {
    "label": "Start a Project",
    "href": "/contact",
    "route_available": true,
    "is_external": false
  },
  "navigation": {
    "primary": [{ "key": "home", "label": "Home", "href": "/", "route_name": "public.home", "available": true, "dropdown": null }],
    "services": [],
    "industries": [],
    "footer_explore": [],
    "footer_legal": [],
    "routes_available": {
      "services_index": true,
      "industries_index": true,
      "portfolio_index": true,
      "film_promotions": true,
      "contact": true
    }
  },
  "seo_defaults": {
    "site_name": "Visual Vibe Media",
    "canonical_base": "https://visualvibemedia.in",
    "default_og_image": null
  },
  "route": { "current_name": "public.home", "current_path": "/" },
  "showcase_available": true
}
```

---

## 4. Public Entity DTO Contracts

### 4.1 Published Page (`resolvePage(string $slug)`)
Reads from `publishedRevision->snapshot` (Schema v2) when available so working-draft edits never leak publicly.
```json
{
  "id": 1,
  "title": "Home",
  "slug": "home",
  "page_type": "home",
  "template_key": "home",
  "excerpt": "We Create. We Connect. We Make Brands Visible.",
  "published_at": "2026-12-15T06:30:00+00:00",
  "sections": [
    {
      "section_key": "hero-slider",
      "section_type": "hero",
      "eyebrow": "Visual Vibe Media",
      "heading": "We Create. We Connect. We Make Brands Visible.",
      "subheading": null,
      "description": null,
      "body_nodes": [],
      "layout_variant": null,
      "theme_variant": "dark",
      "items": [
        {
          "item_type": "slide",
          "title": "Creative & Digital Growth",
          "subtitle": "Strategy, Content & Performance",
          "description": "Integrated campaigns built for measurable visibility.",
          "body_nodes": [],
          "icon_key": null,
          "cta": { "label": "Explore Services", "href": "/services", "is_external": false },
          "media": { "hero": [] }
        }
      ],
      "reusable_blocks": [],
      "media": {}
    }
  ],
  "media": { "hero": [] },
  "faqs": [{ "id": 1, "question": "How do engagements start?", "answer_nodes": [] }],
  "testimonials": [],
  "seo": { "title": "Home — Visual Vibe Media", "description": "", "canonical": "https://visualvibemedia.in/", "og_title": "Home", "og_description": "", "og_image": null, "robots_index": false, "robots_follow": false }
}
```

### 4.2 Service Summary & Detail (`resolveServices()` / `resolveService(string $slug)`)
- **Summary:** `{ id, name, slug, short_description, icon_key, destination_type, href, is_featured, card_media }`.
- **Detail:** Adds `{ eyebrow, hero_heading, hero_description, introduction, description_nodes, template_key, canonical_path, media, sections, industries[], related_services[], portfolio_projects[], faqs[], seo }`.
- Note: `portfolio_projects[]` contains ONLY published, non-demo, `confidentiality_level = public` projects (empty array when none exist; frontend MUST hide or render clean optional state rather than placeholder projects).

### 4.3 Industry Summary & Detail (`resolveIndustries()` / `resolveIndustry(string $slug)`)
- **Summary:** `{ id, name, slug, short_description, icon_key, href, is_featured, card_media }`.
- **Detail:** Adds `{ eyebrow, hero_heading, hero_description, introduction, description_nodes, template_key, canonical_path, media, sections, services[], portfolio_projects[], faqs[], seo }`.

### 4.4 Portfolio Summary, Detail & Case Study (`resolvePortfolioProjects()` / `resolvePortfolioProject(string $slug)`)
- **Live Privacy Override:** Returns `null` immediately if `is_demo = true`, `confidentiality_level !== 'public'`, or unpublished.
- **Client Attribution:** `client_name` resolves from `Client->name` ONLY when `client.status = active && client.is_public && client.logo_publication_approved_at <= now()`, else optional approved `display_client_name`, else `null`.
- **Metrics:** Includes ONLY `verification_status = verified && is_public = true` metrics (`{ label, display_value, unit, measurement_period }`).
- **Case Study:** Included as `{ challenge_nodes, objectives_nodes, strategy_nodes, execution_nodes, outcomes_nodes, conclusion_nodes }` ONLY when the child `CaseStudy` is independently `published`.

### 4.5 Film Campaign Presentation (`resolveFilmCampaigns()`)
- Excludes unpublished, archived, demo, and private campaigns.
- Excludes internal operational fields (`distribution_notes`, internal status logs, non-public activities).
- Returns `{ id, title, slug, film_title, language, genre, release_date, campaign_overview_nodes, is_featured, media, public_activities[], metrics[] }`.

### 4.6 Social Proof (`resolveSocialProof()`)
Returns `{ clients[], partners[], testimonials[] }`:
- `clients[]` & `partners[]`: ONLY active records with `is_public = true` and `logo_publication_approved_at <= now()`.
- `testimonials[]`: ONLY published records with `approval_status = approved` and `publication_permission_at <= now()`.

---

## 5. Empty-State & Optional Section Rules (Mandatory for Phases 09J–09O)
- When `resolvePortfolioProjects()` returns `[]`, `resolveFilmCampaigns()` returns `[]`, or `resolveSocialProof()` returns empty arrays, public pages MUST omit optional social-proof/selected-work bands or display approved editorial messaging—NEVER fabricate placeholder clients, projects, film titles, testimonials, or statistics.
- When a `MediaDescriptor` is `null`, components MUST render deliberate obsidian/champagne typographic or gradient surfaces with preserved layout dimensions (preventing CLS).

---

## 6. Public Enquiry Submission Contract (Phase 09O Live Implementation)
`PublicEnquiryPublicController` (`POST /enquiries`, `public.enquiries.store`) delegates to `PublicEnquirySubmissionService::submit(array $input, ?string $ipAddress = null, ?string $userAgent = null)`:
- **Supported visitor-facing `enquiry_type` values:** `general`, `service`, `film_promotion`, `business_partnership` (aliases `project` -> `service` and `partnership` -> `business_partnership` are normalized in `EnquiryFormSchema`).
- **Required fields:** `enquiry_type`, `full_name`, `message`, `privacy_consent` (`accepted`), `consent_version`, valid HMAC `submission_token` + `idempotency_key`, plus at least one valid contact channel matching `preferred_contact_method` (`email` or valid `phone`).
- **Optional validated fields:** `email`, `phone`, `company_name`, `designation`, `city`, `website_url` (HTTP/HTTPS), `project_name`, `collaboration_type`, `budget_range_key`, `project_objectives`, `service_id` / `selected_service_ids[]` (published only), `industry_id` (published only), `portfolio_project_id` (published non-demo public only), `film_campaign_id` (published non-demo public only), `subject`, `budget_min`, `budget_max` (`>= budget_min`), `currency`, `preferred_contact_method`, `expected_start_date`, `project_timeline`, `source_page`, `utm_*`, `honeypot` (must be empty), plus film specifications (`film_title`, `production_house`, `language`, `genre`, `film_status`, `release_date`, `release_type`, `promotional_start_date`, `target_audience`, `current_campaign_stage`, `selected_stages[]`, `selected_requirements[]`, `promotional_requirements`).
- **Server-controlled protections:** Assigns `status = new`, `priority = medium`, unique `VVM-YYYYMMDD-XXXXXX` reference, enforces HMAC/session idempotency (`idempotency_key_hash` / `idempotency_payload_hash`) + 10-minute content duplicate fallback, records `privacy_evidence`, creates `enquiry_notifications` outbox rows, records audit log, and dispatches post-commit email jobs (`SendEnquiryCustomerAcknowledgementJob`, `SendEnquiryAdminNotificationJob`) + `AdminNotificationService` alerts.
- **Session-Authorized Receipt (`GET /contact/thank-you`):** Sets `enquiry_receipt` in session and renders `public/contact/thank-you` (`noindex, nofollow`, `no-store, private`, excluded from SSR) with:
```json
{
  "enquiry_reference": "VVM-20261215-A8F2K9",
  "status": "new",
  "submitted_at": "2026-12-15T10:15:00+00:00"
}
```

---

## 7. Homepage Orchestration Contract (`HomePageProps` — Phase 09K)
Returned by `App\Http\Controllers\Public\HomeController` via `PublicHomepageResolver::resolvePublic()` (and shared identically with `PagePreviewController` via `resolveAdminPreview()`):
```json
{
  "tagline": "We Create. We Connect. We Make Brands Visible.",
  "email": "info@visualvibemedia.in",
  "headerVariant": "transparent",
  "homepage": {
    "is_published": true,
    "has_hero": true,
    "preview_uses_draft_catalog": false,
    "page": { "id": 1, "title": "Home", "slug": "home", "published_at": "2026-12-15T06:30:00+00:00" },
    "sections": [],
    "collections": {
      "services": [],
      "industries": [],
      "portfolio": [],
      "film_campaigns": [],
      "clients": [],
      "partners": [],
      "testimonials": []
    },
    "seo": {},
    "json_ld": []
  }
}
```
- Sections and items project allowlisted `config` keys only (`surface_theme`, `highlighted_phrase`, `autoplay`, `interval_ms`, `max_items`, `related_service_slugs`, `focal_x`, `focal_y`, `secondary_cta`).
- When `homepage.is_published` is `false`, `headerVariant` defaults to `"solid"`, `sections` is `[]`, and `public/home` renders the minimal approved launch fallback without exposing working drafts.

---

## 8. Public Catalog Page Contracts (`PublicCatalogResolver` — Phase 09L)
Assembled by `App\Services\PublicContent\PublicCatalogResolver` for `AboutController`, `ServicePublicController`, `IndustryPublicController`, `PagePreviewController` (`about`, `services`, `industries`), and `CatalogPreviewController` (`admin.services.preview`, `admin.industries.preview`). TypeScript contracts live in `resources/js/types/catalog.ts`:
- **`AboutPageData`**: `{ is_published, has_hero, page, breadcrumbs, sections, services, clients, partners, testimonials, contextual_cta, seo, json_ld }`
- **`ServicesIndexData`**: `{ is_published, has_hero, page, breadcrumbs, sections, services, industries, portfolio, faqs, contextual_cta, seo, json_ld }`
- **`ServiceDetailData`**: `{ is_preview?, service, breadcrumbs, sections, industries, related_services, portfolio_projects, faqs, contextual_cta, seo, json_ld }` (adds deterministic up-to-3 published peer fallback when manual `related_services` are empty)
- **`IndustriesIndexData`**: `{ is_published, has_hero, page, breadcrumbs, sections, industries, services, portfolio, faqs, contextual_cta, seo, json_ld }`
- **`IndustryDetailData`**: `{ is_preview?, industry, breadcrumbs, sections, services, portfolio_projects, faqs, contextual_cta, service_enquiry_links?, seo, json_ld }`
- **Contextual Enquiry CTA Contract (`ContextualEnquiryCta`)**: `{ label, href, intended_href, available, is_external }` — builds `/contact?service=...&industry=...` as `intended_href` while safely routing `href` to `mailto:info@visualvibemedia.in?subject=...` until `public.contact.show` (`Phase 09O`) is live. See [Contextual Enquiry Links](CONTEXTUAL_ENQUIRY_LINKS.md).

---

## 9. Public Portfolio & Case Study Contracts (`PublicPortfolioResolver` — Phase 09M)
Assembled by `App\Services\PublicContent\PublicPortfolioResolver` for `PortfolioPublicController` (`GET /portfolio`, `GET /portfolio/{slug}`), `PagePreviewController` (`portfolio`), and `CatalogPreviewController` (`admin.portfolio.preview`). TypeScript contracts live in `resources/js/types/portfolio.ts` and `resources/js/types/public.ts`:
- **`PortfolioIndexData`**: `{ is_published, is_preview?, has_hero, page, breadcrumbs, sections, categories, filter_services, filter_industries, filters, featured_projects, projects, paginated_projects, featured_case_studies, clients, partners, contextual_cta, seo, json_ld }`
- **`PortfolioPaginatedCollection`**: `{ data, current_page, last_page, per_page, total, from, to, path, first_page_url, last_page_url, prev_page_url, next_page_url, links }` — all pagination URLs normalized via `toRelativePaginationUrl()` so Inertia links pass `isSafePublicHref()`.
- **`PortfolioProjectDetailData`**: `{ is_preview?, project, breadcrumbs, navigation: { previous, next }, related_projects, contextual_cta, seo, json_ld }`
- **`PublicPortfolioDetail` (`PublicPortfolioSummary` extension)**: adds `has_case_study`, `project_type`, `hero_variant`, `featured_image`, `hero_image`, `gallery`, `video`, `client`, `services`, `industries`, `case_study`, `deliverables`, `metrics` (verified + public only, without `source_description`), `testimonials` (`is_public && is_approved`), `film_campaigns` (without `distribution_notes`), `seo`. See [Portfolio Public Content Contracts](PORTFOLIO_PUBLIC_CONTENT_CONTRACTS.md).

---

## 10. Dedicated Film & Entertainment Promotions Contracts (`PublicFilmPromotionsResolver` — Phase 09N)
Assembled by `App\Services\PublicContent\PublicFilmPromotionsResolver` for `FilmPromotionsPublicController` (`GET /film-promotions`), `PagePreviewController` (`film-promotions`), and `CatalogPreviewController::filmCampaign()` (`admin.film-campaigns.preview`). TypeScript contracts live in `resources/js/types/film-promotions.ts` and `resources/js/types/public.ts`:
- **`FilmPromotionsPageData`**: `{ is_published, is_preview?, has_hero, page, breadcrumbs, service, film_industry, sections, related_services, featured_campaigns, collaborations, media_coverage, related_projects, faqs, contextual_cta, seo, json_ld }`
- **`PublicFilmCampaignDetail`**: `{ is_preview?, id, title, slug, film_title, production_house?, client?, language?, genre?, release_date?, stage_label?, short_description?, href, portfolio_slug?, portfolio_href?, has_case_study?, available?, campaign_overview_nodes, is_featured, poster_media?, banner_media?, gallery, video?, media?, stages, collaborations, media_coverage, public_activities, metrics, services }`
- **Film Campaign Enquiry CTA**: uses `EnquiryType::FilmPromotion` (`type=film_promotion&service=film-entertainment-promotions`) for live `/contact?...` routing (`route_available: true` since Phase 09O). See [Film Promotions Content Contracts](FILM_PROMOTIONS_CONTENT_CONTRACTS.md) and [Film Enquiry Context](FILM_ENQUIRY_CONTEXT.md).

---

## 11. Contact & Public Enquiry Contracts (`PublicContactResolver` — Phase 09O)
Assembled by `App\Services\PublicContent\PublicContactResolver` for `ContactPublicController::show()` (`GET /contact`) and `PagePreviewController` (`contact`), with TypeScript contracts in `resources/js/types/contact.ts`:
- **`ContactPageData`**: `{ is_published, is_preview?, has_hero, hero_variant ('compact' | 'cinematic' | 'editorial'), page, breadcrumbs, sections, direct_channels, form_configuration, prefill, faqs, seo, json_ld }`
- **`PublicEnquiryThankYouProps`**: `{ receipt: { enquiry_reference, enquiry_type, enquiry_type_label, submitted_at_display, next_steps[] }, contact_email }` (served on `GET /contact/thank-you` with session authorization, `noindex, nofollow`, `no-store, private`). See [Enquiry Form Contracts](ENQUIRY_FORM_CONTRACTS.md) and [Contact Public Architecture](CONTACT_PUBLIC_ARCHITECTURE.md).


