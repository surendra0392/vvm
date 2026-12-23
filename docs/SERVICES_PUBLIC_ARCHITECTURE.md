# Services Public Architecture (Phase 09L)

## Canonical Routes & Controllers
- **Overview URL**: `/services` (`GET /services`, `public.services.index`) -> `ServicePublicController::index` -> [`resources/js/pages/public/services/index.tsx`](file:///d:/Herd/vvm/resources/js/pages/public/services/index.tsx)
- **Detail URL Pattern**: `/services/{slug}` (`GET /services/{slug}`, `public.services.show`, constraint `[a-z0-9-]+`) -> `ServicePublicController::show` -> [`resources/js/pages/public/services/show.tsx`](file:///d:/Herd/vvm/resources/js/pages/public/services/show.tsx)
- **Assembler**: [`PublicCatalogResolver`](file:///d:/Herd/vvm/app/Services/PublicContent/PublicCatalogResolver.php) + [`PublicContentResolver`](file:///d:/Herd/vvm/app/Services/PublicContent/PublicContentResolver.php)
- **Admin Previews**:
  - Overview page preview: `/admin/pages/{servicesPageId}/preview`
  - Service detail preview: `/admin/services/{serviceId}/preview` ([`CatalogPreviewController::service`](file:///d:/Herd/vvm/app/Http/Controllers/Admin/CatalogPreviewController.php))

## Nine-Service Catalog & Film Promotions Canonical Exception
All nine canonical services resolve from the single `services` master table (no duplicate tables or duplicate frontend arrays):
1. `digital-marketing` -> `/services/digital-marketing`
2. `influencer-marketing` -> `/services/influencer-marketing`
3. `film-entertainment-promotions` -> `destination_type = dedicated_page`, `destination_url = /film-promotions` (Phase 09N). Requesting `/services/film-entertainment-promotions` returns `404` while `/film-promotions` is unbuilt and `301` redirect once `public.film-promotions` is registered.
4. `video-production-content-creation` -> `/services/video-production-content-creation`
5. `creative-designing-branding` -> `/services/creative-designing-branding`
6. `performance-marketing` -> `/services/performance-marketing`
7. `podcast-media-production` -> `/services/podcast-media-production`
8. `public-relations-promotions` -> `/services/public-relations-promotions`
9. `n-house-pr-public-relations` -> `/services/n-house-pr-public-relations` (exact name `N-HOUSE PR & PUBLIC RELATIONS` preserved)

## Services Overview Sections & Filtering
- [`ServicesIndexComposition.tsx`](file:///d:/Herd/vvm/resources/js/components/public/services/ServicesIndexComposition.tsx) provides a non-hiding discipline filter strip (`All Services (9)` active by default alongside `Digital Marketing`, `Creative Media`, `PR & Entertainment` pills) above a responsive 3-column `ServiceCard` grid without pagination.
- Supported CMS sections: Hero (`08c-services-9c662709a50fd9fd`), Introduction, Services Grid, Working Process, Relevant Industries bridge, optional Selected Work (omitted when empty), FAQs, and Contextual Enquiry CTA.
