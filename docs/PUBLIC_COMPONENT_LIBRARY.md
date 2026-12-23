# Visual Vibe Media — Authoritative Public Component Library Reference

**Applies to:** Phases `09K` through `09O` (Homepage, About, Services, Industries, Portfolio, Film Promotions, Contact, Legal, Custom CMS pages).  
**Rule:** Reuse these production primitives directly; do not create duplicate page-specific buttons, cards, headers, heroes, image components, or form fields.

---

## Quick Component Inventory

| Component | File Path | Category | Theme Support | SSR-Safe |
| --- | --- | --- | --- | --- |
| `PublicLayout` | `resources/js/layouts/public/public-layout.tsx` | Layout | Dark Obsidian canvas | Yes |
| `SkipLink` | `resources/js/components/shared/skip-link.tsx` | Accessibility | Primary accent | Yes |
| `PageHead` | `resources/js/components/public/page-head.tsx` | SEO Metadata & JSON-LD | N/A (`<Head>`) | Yes |
| `ConsentBanner` | `resources/js/components/public/privacy/ConsentBanner.tsx` | Privacy Consent | Dark Obsidian / Gold | Yes (post-hydration) |
| `PrivacyPreferencesModal` | `resources/js/components/public/privacy/PrivacyPreferencesModal.tsx` | Privacy Consent | Dark Obsidian / Ivory | Yes |
| `LegalPageComposition` | `resources/js/components/public/legal/LegalPageComposition.tsx` | Legal & Custom CMS | Dark Hero + Ivory Body | Yes |
| `BrandLogo` | `resources/js/components/public/brand/brand-logo.tsx` | Brand | `dark`, `light` | Yes |
| `PublicHeader` | `resources/js/components/public/navigation/public-header.tsx` | Navigation | `transparent`, `solid`, `light` | Yes |
| `ServicesMegaMenu` | `resources/js/components/public/navigation/services-mega-menu.tsx` | Navigation | Dark Obsidian | Yes |
| `IndustriesDropdown` | `resources/js/components/public/navigation/industries-dropdown.tsx` | Navigation | Dark Obsidian | Yes |
| `MobileNavDrawer` | `resources/js/components/public/navigation/mobile-nav-drawer.tsx` | Navigation | Dark Obsidian | Yes |
| `Breadcrumbs` | `resources/js/components/public/navigation/breadcrumbs.tsx` | Navigation | `dark`, `light` | Yes |
| `PublicFooter` | `resources/js/components/public/navigation/public-footer.tsx` | Footer | Dark Obsidian | Yes |
| `PublicContainer` | `resources/js/components/public/layout/container.tsx` | Layout | Inherited | Yes |
| `PublicGrid` | `resources/js/components/public/layout/public-grid.tsx` | Layout | Inherited | Yes |
| `PublicSection` | `resources/js/components/public/layout/public-section.tsx` | Layout | `dark`, `light`, `graphite`, `champagne`, `media` | Yes |
| Typography Primitives (11 exports) | `resources/js/components/public/typography/typography.tsx` | Typography | `dark`, `light` tones | Yes |
| `PublicLink` | `resources/js/components/public/buttons/public-link.tsx` | Actions | Inherited | Yes |
| `PublicButton` | `resources/js/components/public/buttons/public-button.tsx` | Actions | `dark`, `light`, `champagne` | Yes |
| `SectionHeading` | `resources/js/components/public/sections/section-heading.tsx` | Sections | `dark`, `light` | Yes |
| `CtaSection` | `resources/js/components/public/sections/cta-section.tsx` | Sections | `dark`, `light`, `champagne`, `media` | Yes |
| `CmsSectionRenderer` | `resources/js/components/public/sections/cms-section-renderer.tsx` | Sections | `dark`, `light`, `graphite`, `champagne`, `media` | Yes |
| `CinematicHero` | `resources/js/components/public/heroes/cinematic-hero.tsx` | Heroes | Dark cinematic (`overlay` presets) | Yes |
| `HeroSlider` | `resources/js/components/public/heroes/hero-slider.tsx` | Heroes | Dark cinematic | Yes |
| `ServiceCard` | `resources/js/components/public/cards/service-card.tsx` | Cards | `dark`, `light` | Yes |
| `IndustryCard` | `resources/js/components/public/cards/industry-card.tsx` | Cards | Dark Obsidian | Yes |
| `PortfolioCard` | `resources/js/components/public/cards/portfolio-card.tsx` | Cards | Dark Obsidian | Yes |
| `FilmCampaignCard` | `resources/js/components/public/cards/film-campaign-card.tsx` | Cards | Dark Obsidian | Yes |
| `EditorialTextImage` | `resources/js/components/public/content/editorial-text-image.tsx` | Content | `dark`, `light` | Yes |
| `FeatureGrid` | `resources/js/components/public/content/feature-grid.tsx` | Content | `dark`, `light` | Yes |
| `ProcessSteps` | `resources/js/components/public/content/process-steps.tsx` | Content | `dark`, `light` | Yes |
| `StatisticsBand` | `resources/js/components/public/content/statistics-band.tsx` | Content | `dark`, `light` | Yes |
| `FaqAccordion` | `resources/js/components/public/content/faq-accordion.tsx` | Content | `dark`, `light` | Yes |
| `TestimonialCard` | `resources/js/components/public/content/testimonial-card.tsx` | Content | `dark`, `light` | Yes |
| `LogoShowcase` | `resources/js/components/public/content/logo-showcase.tsx` | Content | `dark`, `light` | Yes |
| `RichTextRenderer` | `resources/js/components/shared/rich-text-renderer.tsx` | Content | `auto`, `dark`, `light` | Yes |
| `ResponsiveImage` | `resources/js/components/public/media/responsive-image.tsx` | Media | `dark`, `light` fallbacks | Yes |
| `BackgroundMedia` | `resources/js/components/public/media/background-media.tsx` | Media | Dark overlays + textures | Yes |
| `VideoPresentation` | `resources/js/components/public/media/video-presentation.tsx` | Media | Dark Obsidian / Modal | Yes |
| Form Primitives (7 exports) | `resources/js/components/public/forms/form-primitives.tsx` | Forms | `dark`, `light` | Yes |
| Feedback & States (3 exports) | `resources/js/components/public/feedback/public-states.tsx` | Feedback | `dark`, `light` | Yes |
| Motion Primitives (7 exports) | `resources/js/components/public/motion/` | Motion | Reduced-motion aware | Yes |

---

## Detailed Component Specifications

### 1. Layout, Navigation & Metadata

#### `PublicLayout` (`resources/js/layouts/public/public-layout.tsx`)
- **Purpose:** Global Inertia page shell wrapping `SkipLink`, `PublicHeader`, `<main id="main-content">`, and `PublicFooter` while reading shared `publicSite` props with safe fallbacks.
- **Props:** `{ headerVariant?: 'transparent' | 'solid' | 'light'; siteOverride?: PublicSiteData; previewMode?: boolean; children?: ReactNode }`.
- **Responsive & Accessibility:** Landmark structure (`banner`, `main`, `contentinfo`), keyboard Skip Link (`z-50`), zero admin state imports. Reads page prop `headerVariant` automatically when provided (activated with `'transparent'` on the published Phase 09K homepage).

#### `PublicHeader` (`resources/js/components/public/navigation/public-header.tsx`)
- **Purpose:** Sticky/fixed single-row desktop header with transparent-to-solid scroll transition, `ServicesMegaMenu`, `IndustriesDropdown`, enquiry CTA, and mobile drawer trigger.
- **Props:** `{ site: PublicSiteData; variant?: 'transparent' | 'solid' | 'light'; previewMode?: boolean; contained?: boolean; forceScrolled?: boolean }`.
- **Accessibility:** Click/Enter/Space disclosure toggles (`aria-expanded`, `aria-controls`), `Escape` returns focus to trigger button, outside-click dismissal, Inertia `navigate` dismissal, `aria-current="page"` via `isActiveNavPath()`.
- **Navigation Strategy:** Renders only destinations where `item.available === true` outside `previewMode`, eliminating broken 404 clicks until inner routes are built in Phases 09L–09O.

#### `ServicesMegaMenu` & `IndustriesDropdown`
- **Files:** `services-mega-menu.tsx`, `industries-dropdown.tsx`.
- **Purpose:** Server-driven dropdown panels populated from published `Service` (9 offerings including `N-HOUSE PR & PUBLIC RELATIONS` and `/film-promotions`) and `Industry` (6 sectors) records via `publicSite.navigation`.
- **Accessibility:** Semantic lists inside `role="region"` landmarks; avoids heavy image grids inside nav panels.

#### `MobileNavDrawer` (`resources/js/components/public/navigation/mobile-nav-drawer.tsx`)
- **Purpose:** Off-canvas Obsidian mobile drawer below `lg` with expandable `Services` and `Industries` sublists, CTA, confirmed email, and verified social links.
- **Accessibility:** Modal `role="dialog"`, `aria-modal="true"`, `useFocusTrap()` keyboard cycling, `Escape` dismissal, body scroll locking cleanly restored on close/route change. Verified down to `320px`.

#### `PublicFooter` (`resources/js/components/public/navigation/public-footer.tsx`)
- **Purpose:** Four-column Obsidian editorial footer (`Brand`, `Explore`, `Services & Industries`, `Get in Touch`) plus legal copyright bar.
- **Constraints:** Renders `site.brand.tagline`, `site.contact.email`, verified social URLs only, optional confirmed phone/address/hours when supplied, and published legal links only. Never invents contact info or placeholder links (`#`).

#### `Breadcrumbs` (`resources/js/components/public/navigation/breadcrumbs.tsx`)
- **Purpose:** Inner-page breadcrumb trail highlighting current page with `aria-current="page"`. Prepared for Schema.org `BreadcrumbList` injection in Phase 09P.

#### `PageHead` (`resources/js/components/public/page-head.tsx`)
- **Purpose:** Unified Inertia `<Head>` manager setting single `head-key="robots"`, canonical `<link>`, Open Graph tags, Twitter card metadata, and server-constructed `jsonLd` `<script type="application/ld+json">` blocks cleanly without duplicates during client navigation.

#### `PublicContainer`, `PublicGrid` & `PublicSection`
- **Purpose:** Structural spacing, grid, and themed section boundaries (`dark`, `light`, `graphite`, `champagne`, `media`). Rejects arbitrary CMS CSS strings by mapping strictly to allowlisted variant keys.

---

### 2. Brand, Typography, Buttons & Links

#### `BrandLogo` (`resources/js/components/public/brand/brand-logo.tsx`)
- **Props:** `{ surface?: 'dark' | 'light'; size?: 'sm' | 'md' | 'lg'; imageSrc?: string | null; lightSurfaceAsset?: string | null; brandName?: string; showTagline?: boolean; className?: string }`.
- **Behavior:** Renders `vvm-logo-light.png` (`640×388`) on light backgrounds and configured Media Library logo if present; falls back to Montserrat `VISUAL VIBE / MEDIA` wordmark on Obsidian until dark-surface artwork from `Logo VVM Main.ai` is delivered.

#### Typography Exports (`resources/js/components/public/typography/typography.tsx`)
- **Exports:** `DisplayHeading`, `HeroHeading`, `PageHeading`, `SectionHeadingText`, `SubsectionHeading`, `CardHeading`, `LeadText`, `BodyText`, `SupportingText`, `EyebrowLabel`, `StatValue`.
- **Usage Rule:** Use the `as` prop so visual size never forces extra `<h1>` tags on a single page.
- **Limitation:** Uses system sans fallback while self-hosted Montserrat & Poppins `.woff2` files remain pending.

#### `PublicLink` & `PublicButton`
- **Props (`PublicButton`):** `{ variant?: 'primary' | 'secondary' | 'outline' | 'text' | 'icon'; size?: 'sm' | 'md' | 'lg'; surface?: 'dark' | 'light' | 'champagne'; fullWidth?: boolean; loading?: boolean; showArrow?: boolean; href?: string; available?: boolean; external?: boolean }`.
- **Semantics & Responsive Wrapping:** Renders `<Link>` / `<a>` when `href` is supplied, `<button>` otherwise. Automatically disables or neutralizes unavailable routes and unsafe URLs via `isSafePublicHref()`. Wraps long CTA labels cleanly on mobile (`<640px` `whitespace-normal max-w-full leading-snug`) while preserving single-line `sm:whitespace-nowrap` layout on larger viewports.

---

### 3. Heroes, Sections & Cards

#### `CinematicHero` (`resources/js/components/public/heroes/cinematic-hero.tsx`)
- **Props:** `{ eyebrow?; heading; highlightedPhrase?; description?; primaryCta?; secondaryCta?; desktopMedia?; mobileMedia?; overlay?; height?: 'full' | 'standard' | 'compact' | 'media'; align?; breadcrumbs?; showScrollCue?; headingTag?; priorityMedia?; withTransparentHeaderOffset? }`.
- **Visual Rules:** Default `editorial-left` overlay leaves hero compositions visible toward the right; sets `priorityMedia = true` for LCP preload/eager fetch on slide/banner hero media.

#### `HeroSlider` (`resources/js/components/public/heroes/hero-slider.tsx`)
- **Props:** `{ slides: HeroSlide[]; autoplay?: boolean; intervalMs?: number; headingTag?: 'h1' | 'h2'; headerOffset?: boolean; ariaLabel?: string }`.
- **Accessibility & Responsive Layout:** `aria-roledescription="carousel"`, keyboard `ArrowLeft`/`ArrowRight` navigation, touch swipe support, `01 / 03` counter, explicit `Pause`/`Play` toggle synced post-mount with `prefers-reduced-motion`, hover/focus/`visibilitychange` auto-pause, `hidden` inactive slides, eager image loading limited to slide 0, and responsive top-cinema mobile layout collapsing cleanly below `768px`.

#### Modular Homepage Section Suite (`resources/js/components/public/home/` — Phase 09K)
- **Components:** `HomeComposition`, `HomeHero`, `HomeIntroduction`, `HomeBusinessVerticals`, `HomeServices`, `HomeSelectedWork`, `HomeFilmPromotions`, `HomeIndustries`, `HomeProcess`, `HomeDifferentiators`, `HomeSocialProof`, `HomeProjectEnquiry`.
- **Purpose:** Orchestrates ordered CMS homepage sections with distinct dark/ivory/graphite/media/champagne rhythm while reusing core cards, headings, layouts, and omitting empty optional collections cleanly. See [Homepage Architecture](HOMEPAGE_ARCHITECTURE.md).

#### Modular Public Catalog Compositions (`resources/js/components/public/{about,services,industries}/` — Phase 09L)
- **Components:** `AboutComposition`, `ServicesIndexComposition`, `ServiceDetailComposition`, `IndustriesIndexComposition`, `IndustryDetailComposition`.
- **Purpose:** Render published or previewed CMS sections, `template_key`-varied section compositions (including service discipline filters across the 9 services, editorial storytelling split sections, challenge/opportunity comparisons, deliverables lists, process rails, related entity grids, and safe empty-collection omissions) across `/about`, `/services`, `/services/{slug}`, `/industries`, `/industries/{slug}`, and `/admin/.../preview`. See [Service Detail Template](SERVICE_DETAIL_TEMPLATE.md) and [Industry Detail Template](INDUSTRY_DETAIL_TEMPLATE.md).

#### `SectionHeading`, `CtaSection` & `CmsSectionRenderer`
- **`SectionHeading`:** Structured `eyebrow`, `sectionNumber`, `heading`, `highlightedPhrase`, `description`, `left | center | split` alignments.
- **`CtaSection`:** `dark`, `light`, `champagne` (satin), `media` theme variants.
- **`CmsSectionRenderer`:** Maps `App\Enums\SectionType` entries (`hero`, `introduction`, `services_grid`, `industries_grid`, `portfolio_showcase`, `working_process`, `film_promotion_lifecycle`, `statistics`, `faqs`, `testimonials`, `client_logos`, `video`, `cta`, `custom_structured`, etc.) without dynamic eval or arbitrary component resolution.

#### `ServiceCard`, `IndustryCard`, `PortfolioCard` & `FilmCampaignCard`
- **`ServiceCard`:** `image-led`, `overlay`, `compact` variants; automatically routes `dedicated_page` services (Film & Entertainment Promotions) to `/film-promotions`.
- **`IndustryCard`:** `editorial` (split image + detail) and `overlay` variants; sized cleanly for 3-col desktop / 2-col tablet / 1-col mobile grids.
- **`PortfolioCard`:** Displays project thumbnail, category badge, approved client attribution (never shows `is_demo` or `confidentiality_level !== 'public'`).
- **`FilmCampaignCard`:** Defaults to `3:4` `poster` framing (or `16:10` `landscape`) and approved stage badge so cinema posters never deform.

---

### 4. Editorial Content, Media, Forms, Feedback & Motion

- **`EditorialTextImage`:** `image-left`, `image-right`, `asymmetric` (5/7), `stacked` layouts integrating `ResponsiveImage` + AST `RichTextRenderer`.
- **`FeatureGrid`:** `dividers`, `bordered`, `numbered` variants across `2`, `3`, or `4` columns.
- **`ProcessSteps`:** Ordered `<ol>` steps (responsive horizontal connectors on `lg`, vertical rail on `< lg`).
- **`StatisticsBand`:** Renders only verified CMS/metric records (`[]` returns `null`).
- **`FaqAccordion`:** Native `<button aria-expanded aria-controls>` + AST answer rendering (`allowMultiple` toggle).
- **`TestimonialCard` & `LogoShowcase`:** Enforce consent-approved quotes and natural logo aspect ratios (`object-contain`); both omit cleanly on empty arrays.
- **`RichTextRenderer` (`resources/js/components/shared/rich-text-renderer.tsx`):** Consumes `RichTextSanitizer::toAst()` JSON nodes across `auto`, `dark`, and `light` themes with zero `dangerouslySetInnerHTML`.
- **`ResponsiveImage` & `BackgroundMedia`:** Build `srcSet` solely from existing `variants`/`srcset`, apply `focal_point` CSS `objectPosition`, and show intentional surface fallbacks when `media` is null or unapproved.
- **`VideoPresentation`:** Supports `inline` and focus-trapped `modal` modes for managed video paths or strictly parsed `youtube-nocookie.com` / `player.vimeo.com` embeds; rejects arbitrary HTML/untrusted hosts.
- **Form Primitives (`form-primitives.tsx`):** `PublicField`, `PublicInput`, `PublicSelect`, `PublicMultiSelect` (`aria-pressed`), `PublicTextarea`, `PublicCheckbox`, `PublicRadioGroup`, and `PublicFormAlert` (`dark` and `light` themes, full `aria-invalid` / `aria-describedby` / `role="alert"` wiring). Wired to live `POST /enquiries` submission in Phase 09O.
- **Feedback (`public-states.tsx`):** `PublicSkeletonCard`, `PublicEmptyState`, `PublicErrorState`.
- **Motion (`components/public/motion/` + `hooks/motion/` + `lib/motion/`):** `ScrollReveal`, `StaggerGroup`, `StaggerItem`, `ImageReveal`, `ParallaxMedia`, `CinematicHeading`, `AnimatedCounter`, `PageTransition`, `useCinematicScene` — progressive-enhancement SSR-safe wrappers honoring `prefers-reduced-motion` and post-mount dynamic GSAP loading. See [Motion Design System](MOTION_DESIGN_SYSTEM.md).

#### `PortfolioIndexComposition` & `PortfolioProjectDetailComposition` (`resources/js/components/public/portfolio/` — Phase 09M)
- **Components**: `PortfolioFilters`, `FeaturedProjects`, `PortfolioGrid`, `PortfolioIndexComposition`, `ProjectHero`, `ProjectInformation`, `ProjectLightbox` (paired with ref-stabilized `useFocusTrap`), `ProjectGallery`, `CaseStudyRenderer`, `ProjectDeliverables`, `ProjectResults`, `RelatedProjects`, `PortfolioProjectDetailComposition`.
- **Purpose**: Render the live `/portfolio` multi-filter exhibition, pagination controls, featured case studies, and `/portfolio/{slug}` deep case-study storytelling (6-chapter `CaseStudy` narrative, portrait-aware `contain` gallery framing, focus-trapped accessible lightbox, click-to-play video/showreel, verified metrics, approved testimonials, and scored related projects) while keeping empty baselines honest (`0` fake projects). See [Portfolio Public Architecture](PORTFOLIO_PUBLIC_ARCHITECTURE.md), [Project Detail Template](PROJECT_DETAIL_TEMPLATE.md), and [Project Gallery Architecture](PROJECT_GALLERY_ARCHITECTURE.md).

#### `FilmPromotionsComposition` & `FilmCampaignShowcase` (`resources/js/components/public/film-promotions/` — Phase 09N)
- **Components**: `FilmPromotionsHero`, `FilmPromotionsIntroduction`, `FilmLifecycleOverview`, `FilmPromotionStageSection` (`pre-release` graphite split + deliverables box, `theatrical` widescreen banner + grid, `post-release` light ivory asymmetric composition), `FilmCollaborationsSection` (including dedicated Meme Marketing block and conditional approved collaborations), `FilmPublicitySection`, `FilmMarketingServices`, `FeaturedFilmCampaigns`, `FilmCampaignShowcase` (reusing `ProjectLightbox`, `VideoPresentation`, and `StatisticsBand`), `FilmPromotionFAQs`, `FilmCampaignCTA`, `FilmPromotionsComposition`.
- **Purpose**: Render the live dedicated `/film-promotions` entertainment marketing experience, three-stage release lifecycle, and verified film campaign showcases cleanly while omitting empty campaign grids on zero-campaign baselines (`is_published = false` fallback also supported). See [Film Promotions Public Architecture](FILM_PROMOTIONS_PUBLIC_ARCHITECTURE.md) and [Film Campaign Showcase](FILM_CAMPAIGN_PUBLIC_SHOWCASE.md).

#### `ContactComposition`, `EnquiryForm` & `EnquirySuccess` (`resources/js/components/public/contact/` — Phase 09O)
- **Components**: `ContactHero` (including `'compact'` `hero_variant` support), `ContactIntroduction`, `EnquiryTypeSelector`, `ContactDetailsFields`, `ServiceSelection`, `IndustrySelection`, `ProjectBudgetSelection`, `ProjectTimelineSelection`, `GeneralEnquiryFields`, `ProjectEnquiryFields`, `FilmEnquiryFields`, `PartnershipEnquiryFields`, `PrivacyAcknowledgement`, `EnquiryForm` (`preserveScroll: false`, client + server validation summary, HMAC submission/idempotency tokens, honeypot), `ContactInformation`, `ContactProcess`, `ContactFAQs`, `ContactComposition`, and `EnquirySuccess` (Copy Reference + next steps on `/contact/thank-you`).
- **Purpose**: Render the live `/contact` multi-type enquiry workflow, contextual query-parameter preselection (`?type=`, `?service=`, `?industry=`, `?project=`, `?campaign=`, `utm_*`), draft-aware admin preview, and session-authorized Thank You confirmation while keeping `08H-02` private and optional channels omitted until confirmed. See [Contact Public Architecture](CONTACT_PUBLIC_ARCHITECTURE.md) and [Enquiry Form Contracts](ENQUIRY_FORM_CONTRACTS.md).

```tsx
// Example reusable usage for Phase 09K–09O pages
import { PublicSection } from '@/components/public/layout/public-section';
import { SectionHeading } from '@/components/public/sections/section-heading';
import { ServiceCard } from '@/components/public/cards/service-card';

<PublicSection theme="dark" borderTop>
    <SectionHeading
        eyebrow="What We Do"
        heading="End-to-End"
        highlightedPhrase="Media Capabilities."
    />
    <PublicGrid variant="three-col">
        {services.map((service) => (
            <ServiceCard key={service.slug} service={service} />
        ))}
    </PublicGrid>
</PublicSection>
```
