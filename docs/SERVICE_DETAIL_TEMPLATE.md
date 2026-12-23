# Service Detail Template Architecture (Phase 09L)

## Single Reusable Template With Controlled Diversity
- **Component**: [`ServiceDetailComposition.tsx`](file:///d:/Herd/vvm/resources/js/components/public/services/ServiceDetailComposition.tsx)
- **Page Wrapper**: [`resources/js/pages/public/services/show.tsx`](file:///d:/Herd/vvm/resources/js/pages/public/services/show.tsx)
- **Template Keys** (`service.template_key`):
  - `editorial-strategy` (`Digital Marketing`, `Performance Marketing`) — numbered capability blocks on Obsidian with light structured deliverable cards and responsive split overview.
  - `creator-studio` (`Influencer Marketing`, `Video Production & Content Creation`, `Podcast & Media Production`) — high-contrast cinema hero, numbered capabilities, light deliverables, graphite execution workflow.
  - `brand-atelier` (`Creative Designing & Branding`) — bordered editorial grid geometry for both capabilities (`dark`) and deliverables (`dark`) contrasting against light editorial overview.
  - `communications-desk` (`Public Relations & Promotions`, `N-HOUSE PR & PUBLIC RELATIONS`) — horizontal hairline `dividers` capability matrix on Obsidian paired with structured light deliverables and graphite PR cadence.

## Snapshot & Security Guarantees
- [`PublicContentResolver::resolveService()`](file:///d:/Herd/vvm/app/Services/PublicContent/PublicContentResolver.php) reads `published_revision.snapshot` (`schema_version >= 2`) for attributes, sections, section items, curated `industry_ids`, curated `related_service_ids`, `faq_ids`, media assignments, and SEO metadata.
- Live database overrides remain authoritative for entity publication status, media visibility (`isPubliclyDeliverable()`), and portfolio confidentiality/demo exclusion (`PortfolioProject::published()`).
- Unknown slugs, Draft/Archived services, and dedicated-page exceptions return clean HTTP `404`.
- Responsive long-title safety verified for `Video Production & Content Creation` and `N-HOUSE PR & PUBLIC RELATIONS` down to `320px`/`390px` viewports.
