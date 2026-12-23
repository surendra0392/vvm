# Industries Public Architecture (Phase 09L)

## Canonical Routes & Controllers
- **Overview URL**: `/industries` (`GET /industries`, `public.industries.index`) -> `IndustryPublicController::index` -> [`resources/js/pages/public/industries/index.tsx`](file:///d:/Herd/vvm/resources/js/pages/public/industries/index.tsx)
- **Detail URL Pattern**: `/industries/{slug}` (`GET /industries/{slug}`, `public.industries.show`, constraint `[a-z0-9-]+`) -> `IndustryPublicController::show` -> [`resources/js/pages/public/industries/show.tsx`](file:///d:/Herd/vvm/resources/js/pages/public/industries/show.tsx)
- **Composition Components**:
  - [`IndustriesIndexComposition.tsx`](file:///d:/Herd/vvm/resources/js/components/public/industries/IndustriesIndexComposition.tsx)
  - [`IndustryDetailComposition.tsx`](file:///d:/Herd/vvm/resources/js/components/public/industries/IndustryDetailComposition.tsx)
- **Admin Previews**:
  - Overview page preview: `/admin/pages/{industriesPageId}/preview`
  - Sector detail preview: `/admin/industries/{industryId}/preview` ([`CatalogPreviewController::industry`](file:///d:/Herd/vvm/app/Http/Controllers/Admin/CatalogPreviewController.php))

## Six Approved Industry Sectors
1. `film-entertainment` (**Film & Entertainment**) — Sector-level perspective distinguishing broad entertainment communication needs from the dedicated `/film-promotions` service offering.
2. `real-estate` (**Real Estate**)
3. `fashion-lifestyle` (**Fashion & Lifestyle**)
4. `food-hospitality` (**Food & Hospitality**)
5. `corporate-business` (**Corporate & Business**)
6. `consumer-brands` (**Consumer Brands**)

## Visual Differentiation From Services Overview
The Industries Overview leads with full-bleed blue-hour architectural photography (`08f-industries-56aeb5f7adc99779`), displays all six sectors using dark editorial overlay cards (`IndustryCard variant="overlay"`), presents numbered sector methodology pillars in Graphite, and pairs a dark compact cross-capability Service grid below rather than mirroring the Services index layout.
