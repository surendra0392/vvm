# Portfolio Cross-Module Relationships

## Unified Single Source of Truth
Visual Vibe Media uses one canonical set of `PortfolioProject`, `PortfolioCategory`, `CaseStudy`, `Service`, `Industry`, `Client`, `Testimonial`, and `FilmCampaign` records across the entire public website. There are no duplicated project masters or separate per-page case-study tables.

---

## Integration Points Across Public Pages

| Origin / Destination | Integration Behavior | Canonical Routing & Eligibility Rule |
|---|---|---|
| **Global Navigation (`PublicHeader` & `PublicFooter`)** | `Our Work` links directly to `GET /portfolio` (`public.portfolio.index`). Active underline/state marks `Our Work` on `/portfolio` and `/portfolio/*`. | Updated in `PublicSiteDataService` (`available = true`). `Film Promotions` remains locked cleanly until Phase 09N unless explicitly published. |
| **Homepage (`GET /`) — Selected Work** | `HomeSelectedWork.tsx` renders eligible featured/recent `PublicPortfolioSummary` cards linking cleanly to `/portfolio/{slug}`, plus `View All Work` CTA to `/portfolio`. | Only eligible `published`, non-confidential, genuine projects appear; section omits fake placeholders when `0` projects exist. |
| **Services Overview & Service Details (`/services/{slug}`)** | Related work strip on service detail pages filters strictly for eligible projects attached to that `Service`, linking to `/portfolio/{slug}` and `/portfolio?service={slug}`. | `Film & Entertainment Promotions` preserves its canonical `/film-promotions` destination (kept inactive pre-09N) and never creates a duplicate `/services/film-promotions` detail page; `N-HOUSE PR & PUBLIC RELATIONS` preserves its exact title. |
| **Industries Overview & Industry Details (`/industries/{slug}`)** | Related work strip on industry detail pages filters strictly for eligible projects attached to that `Industry`, linking to `/portfolio/{slug}` and `/portfolio?industry={slug}`. | Enforces identical published + non-confidential + genuine project gates. |
| **Portfolio Showcase (`GET /portfolio`)** | Combines `category`, `service`, and `industry` filters with `AND` semantics; `Service` pills exclude disabled `Film & Entertainment Promotions` targets when inactive and respect canonical routing. | URL query parameters update dynamically with clean relative pagination (`/portfolio?page=N`) via `PublicPortfolioResolver::toRelativePaginationUrl()`. |
| **Project Detail (`GET /portfolio/{slug}`)** | Displays related services (`href` disabled when target service isn't publicly active, e.g. `/film-promotions` pre-09N), related industries, scored related projects (up to `3` sharing category/service/industry tags), Prev/Next eligible project navigation, approved testimonials, and public film campaign badges. | Contextual CTA uses `/contact?project={slug}` (`intended_href`) with safe `mailto:info@visualvibemedia.in` fallback until Phase 09O activates `/contact`. |
