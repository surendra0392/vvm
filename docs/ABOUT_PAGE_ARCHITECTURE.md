# About Us Page Architecture (Phase 09L)

## Canonical Route & Controller
- **Public URL**: `/about` (`GET /about`, route name `public.about`)
- **Controller**: [`AboutController`](file:///d:/Herd/vvm/app/Http/Controllers/Public/AboutController.php)
- **Assembler**: [`PublicCatalogResolver::resolveAboutPublic()`](file:///d:/Herd/vvm/app/Services/PublicContent/PublicCatalogResolver.php)
- **Inertia Page**: [`resources/js/pages/public/about.tsx`](file:///d:/Herd/vvm/resources/js/pages/public/about.tsx)
- **Composition**: [`AboutComposition.tsx`](file:///d:/Herd/vvm/resources/js/components/public/about/AboutComposition.tsx)
- **Authorized Admin Preview**: `GET /admin/pages/{page}/preview` (`PagePreviewController` -> `admin/pages/preview`)

## CMS Section Architecture (10 Draft Sections Seeded Idempotently)
1. `about-hero` (`hero`): Eyebrow, heading, highlighted phrase (`Communication With Impact.`), breadcrumbs (`Home / About Us`), `08b-about-0256e1f5f1f8cd51` hero asset, CTA (`/services`).
2. `company-introduction` (`introduction`): Asymmetric editorial text-and-image layout (`08b-about-87037f0c602573f1`), link to `/industries`.
3. `our-story` (`image_text`): Present-day multidisciplinary positioning narrative (`08b-about-8a1b942e051cfa9f`, zero invented historical milestones).
4. `vision-mission` (`mission_vision`): Architectural two-column Vision & Mission editorial block.
5. `about-business-verticals` (`business_verticals`): Three core business verticals aligned with homepage descriptions (`Digital Marketing`, `Creative Media`, `Film & Entertainment`).
6. `core-values` (`core_values`): Six numbered editorial principle blocks (`01`–`06`).
7. `about-working-approach` (`working_process`): Five-step discovery-to-refinement horizontal rail.
8. `creative-capabilities` (`capabilities`): Split-column multidisciplinary capability showcase paired with `08b-about-f821c65e047900cc` (no fabricated team profiles or biographies).
9. `about-social-proof` (`client_logos`): Optional approved client/partner logo and testimonial block; renders `null` when zero approved public records exist.
10. `about-cta` (`cta`): Champagne Satin enquiry band resolving to `/contact` when active or `mailto:info@visualvibemedia.in` until Phase 09O.

## Draft & Fallback Isolation
- While the `about` `Page` record stays `status = draft`, `GET /about` returns HTTP 200 with `is_published: false`, zero leaked draft sections/copy, and a semantic `<h1>` awaiting-publication banner.
- Authorized administrators can review the full draft composition and private `08B` media assets safely at `/admin/pages/{aboutId}/preview`.
