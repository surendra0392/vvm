# Public Portfolio Architecture (`Our Work`)

**Canonical Routes:** `GET /portfolio` (`public.portfolio.index`), `GET /portfolio/{slug}` (`public.portfolio.show`)  
**Controllers:** `App\Http\Controllers\Public\PortfolioPublicController`  
**Resolver:** `App\Services\PublicContent\PublicPortfolioResolver` + `App\Services\PublicContent\PublicContentResolver`

---

## 1. Architectural Overview
- The public portfolio operates as an exhibition-led experience integrated into Visual Vibe Media's Laravel 13 / React 19 / Inertia 3 monolith, reusing `PublicLayout`, `CinematicHero`, `PortfolioCard`, `ServiceCard`, `IndustryCard`, `RichTextRenderer`, `VideoPresentation`, and `CtaSection`.
- `PublicPortfolioResolver::resolveIndexPublic()` and `resolveShowPublic()` assemble strictly scoped DTO arrays. Unrestricted Eloquent models, private notes, unverified metrics, internal budgets, confidential projects, demo records, and working drafts are never serialized to public pages.
- Header navigation highlights `Our Work` (`aria-current="page"`) on both `/portfolio` and `/portfolio/{slug}` (`isActiveNavPath()` in `resources/js/lib/public/links.ts`), ensuring film-related portfolio projects do not falsely activate `/film-promotions`.

---

## 2. Draft & Empty-Portfolio Fallback Behavior
- When `pages.slug = 'portfolio'` is `Draft` and `0` eligible non-demo public projects exist, `GET /portfolio` returns `HTTP 200` with a dignified Obsidian/Champagne exhibition empty state: *"Selected projects will be added as they become available for public presentation."* plus a project enquiry CTA and zero filter clutter.
- When `pages.slug = 'portfolio'` is `Published` but `0` genuine public projects exist, CMS intro, hero (`08H-01-portfolio-hero`), empty archive notice, and CTA render while optional featured projects, case studies, showreel, and social-proof bands omit cleanly without blank gaps or fabricated placeholders.

---

## 3. Canonical Separation from Case Studies & Film Promotions
- Case studies are integrated canonically into `/portfolio/{slug}` (`PortfolioProjectDetailComposition`) rather than duplicated as separate indexable pages.
- `Film & Entertainment Promotions` retains `/film-promotions` as its dedicated Phase 09N destination.
