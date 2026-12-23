# Project Detail Template Architecture (`/portfolio/{slug}`)

**Entry Page:** `resources/js/pages/public/portfolio/show.tsx`  
**Orchestrator:** `resources/js/components/public/portfolio/PortfolioProjectDetailComposition.tsx`

---

## 1. Reusable Section Sequence
All sections gracefully omit themselves when underlying published records or arrays are empty — zero placeholder panels or fabricated results appear:
1. **`ProjectHero` (`ProjectHero.tsx`):**
   - `cinematic` variant for widescreen photography (`aspect_ratio >= 1.2`) using `CinematicHero` with `priority` hero preload.
   - Automatic `split` / `editorial` fallback when `aspect_ratio < 1.2` (portrait film posters or square artwork) using `objectFit="contain"` so critical poster/brand details are never cropped.
2. **`ProjectInformation` (`ProjectInformation.tsx`):** Approved client logo + link, client attribution, category, industries, services, year, timeline duration (`started_at — completed_at`), location, and validated HTTPS reference link.
3. **`ProjectOverview`:** Safe AST rich text overview (`RichTextRenderer`).
4. **`CaseStudyRenderer` (`CaseStudyRenderer.tsx`):** Narrative chapters (`The Challenge`, `Project Objectives`, `The Strategy`, `The Execution`, `Outcomes`, `Closing Perspective`) + allowlisted `CaseStudy` sections.
5. **`ProjectDeliverables` (`ProjectDeliverables.tsx`):** Curated deliverable cards without raw editable source downloads.
6. **`ProjectGallery` + `ProjectLightbox` (`ProjectGallery.tsx`, `ProjectLightbox.tsx`):** Multi-layout gallery and full-screen accessible keyboard/touch viewer.
7. **`VideoPresentation`:** Click-to-play managed or validated YouTube/Vimeo embeds.
8. **`ProjectResults` (`ProjectResults.tsx`):** Verified public metrics band (`StatisticsBand`).
9. **Associated `FilmCampaign`s & Approved `TestimonialCard`s.**
10. **Cross-Navigation:** `RelatedServices` (`ServiceCard`s preserving `N-HOUSE PR & PUBLIC RELATIONS` and `/film-promotions`), `RelatedIndustries` (`IndustryCard`s), `RelatedProjects` (up to 3 peers + Previous/Next project nav).
11. **Contextual Enquiry `CtaSection`:** Carries `/contact?project={slug}` `intended_href` with `mailto:` fallback until Phase 09O.
