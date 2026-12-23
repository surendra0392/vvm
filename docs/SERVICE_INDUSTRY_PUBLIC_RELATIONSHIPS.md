# Service–Industry Public Relationships (Phase 09L)

## Normalized Architecture & Isolation
All relationships read strictly from normalized database pivots (`industry_service`, `related_services`, `faq_assignments`, `portfolio_project_service`, `industry_portfolio_project`), never duplicated inside frontend React constants:
- **Published Snapshot Isolation**: When a `Service` or `Industry` has a `publishedRevision` (`schema_version >= 2`), [`PublicContentResolver`](file:///d:/Herd/vvm/app/Services/PublicContent/PublicContentResolver.php) resolves curated `industry_ids`, `related_service_ids`, `service_ids`, and `faq_ids` from the published snapshot, intersected against **live `published()` entity visibility checks**. Unpublished draft additions stay isolated to Admin Preview.
- **No Self-Referencing Peer Services**: `PublicContentResolver::resolveService()` and `PublicCatalogResolver` enforce `whereKeyNot($service->id)` so no service links to itself under Related Services.
- **Deterministic Fallback**: If explicit curated `related_services` is empty for an ordinary service, `PublicCatalogResolver` falls back deterministically to up to 3 published peer services in catalog `sort_order`.
- **Availability Flags**: `Film & Entertainment Promotions` resolves with `href: '/film-promotions'` and `available: false` until Phase 09N implements `public.film-promotions`, preventing 404 navigation dead ends.

## Seeded Pivot Matrix (`industry_service` & `related_services`)
- **Film & Entertainment**: `film-entertainment-promotions`, `influencer-marketing`, `video-production-content-creation`, `digital-marketing`, `public-relations-promotions`, `creative-designing-branding`, `performance-marketing`.
- **Real Estate**: `digital-marketing`, `performance-marketing`, `creative-designing-branding`, `video-production-content-creation`, `public-relations-promotions`.
- **Fashion & Lifestyle**: `creative-designing-branding`, `influencer-marketing`, `video-production-content-creation`, `digital-marketing`, `performance-marketing`.
- **Food & Hospitality**: `digital-marketing`, `creative-designing-branding`, `influencer-marketing`, `video-production-content-creation`, `performance-marketing`, `public-relations-promotions`.
- **Corporate & Business**: `creative-designing-branding`, `digital-marketing`, `video-production-content-creation`, `podcast-media-production`, `public-relations-promotions`, `n-house-pr-public-relations`.
- **Consumer Brands**: `creative-designing-branding`, `digital-marketing`, `influencer-marketing`, `performance-marketing`, `video-production-content-creation`, `public-relations-promotions`.
