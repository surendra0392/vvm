# Homepage Canonical Asset Mapping & Editable Content Inventory

## 1. Canonical Media Mapping Summary (Phase 09K)
All 64 source PNG files from `storage/app/design-assets/website/manifest.json` remain verified in private storage (`php artisan media:verify-storage` -> `64/64` verified originals, `0` checksum mismatches, `64` WebP derivative sets `thumb`/`card`/`hero`, `0` private leaks onto `public_delivery`).

| Homepage Section / Catalog Group | Target Owner | Canonical Slot | Asset Key | Asset Dimensions | Visibility Status (Default) |
| --- | --- | --- | --- | --- | --- |
| Hero Slide 01 — Digital Marketing & Strategy | `page-section-item` (`hero`) | `08A-01-homepage-hero-digital-marketing` | `08a-homepage-94a61f58ef3820d3` | 1672×941 | `private` (requires explicit approval to publish) |
| Hero Slide 02 — Creative Media & Video | `page-section-item` (`hero`) | `08A-02-homepage-hero-video-production` | `08a-homepage-9ac6666fc599befb` | 1672×941 | `private` |
| Hero Slide 03 — Film & Entertainment | `page-section-item` (`hero`) | `08A-03-homepage-hero-film-promotions` | `08a-homepage-a48aa61fb546f13e` | 1672×941 | `private` |
| Who We Are (`who-we-are`) | `page-section` | *Unassigned (`08B` candidate review)* | — | — | **Pending owner choice among 5 `08b-about` candidates**; renders architectural Obsidian manifesto panel meanwhile |
| Our Services (9 cards) | `service` (`card`) | `08E-01` .. `08E-09` | `08e-service-cards-*` | 1448×1086 / 1672×941 | `private` |
| Film Promotions Spotlight (`film-promotions-spotlight`) | `page-section` (`hero`) | `08G-01-film-promotions-hero` | `08g-film-promotions-30a6b21ec77a692f` | 1672×941 | `private` |
| Industries We Serve (6 cards) | `industry` (`card`) | `08F-08` .. `08F-13` | `08f-industries-*` | 1448×1086 / 1672×941 | `private` |
| Final Project Enquiry CTA (`project-enquiry-cta`) | `page-section` (`featured`) | `08J-03-bg-champagne-satin` | `08j-section-backgrounds-c5b2229e8ed07072` | 1672×941 | `private` |

> **Ambiguous Candidate Rule Enforced:** None of the 5 `08b-about` alternative candidates (`is_alternative_candidate = true`) were arbitrarily auto-selected in `HomepageSeeder`. Project owners can pick their preferred studio composition directly from the Admin Media Picker (`/admin/pages/{home}/sections`).

---

## 2. Seeded Editable Draft Content Inventory

| Section (`section_key`) | Eyebrow | Heading (+ Gold Highlighted Phrase) | Structured Items Seeded |
| --- | --- | --- | --- |
| `hero-slider` | `CREATIVE. DIGITAL. ENTERTAINMENT.` | `We Create. We Connect.` + *`We Make Brands Visible.`* | 3 Slides: Slide 1 (`We Create. We Connect.`), Slide 2 (`Powerful Stories. Unforgettable Visuals.`), Slide 3 (`Every Story Deserves an Audience.`) |
| `who-we-are` | `WHO WE ARE` | `More Than a Marketing Agency.` + *`Your Creative Growth Partners.`* | 1 CTA (`Discover Our Story` -> `/about`) |
| `business-verticals` | `OUR BUSINESS VERTICALS` | `Three Disciplines.` + *`One Creative Vision.`* | 3 Feature Panels: `Digital Marketing`, `Creative Media`, `Film & Entertainment` |
| `our-services` | `WHAT WE DO` | `Creative Solutions.` + *`Meaningful Impact.`* | 1 CTA (`View All Services` -> `/services`) + 9 Catalog Services (`N-HOUSE PR & PUBLIC RELATIONS` preserved verbatim) |
| `selected-work` | `SELECTED WORK` | `Creativity` + *`in Action.`* | 1 CTA (`Explore Our Work` -> `/portfolio`); renders only genuine non-demo public projects |
| `film-promotions-spotlight` | `FILM & ENTERTAINMENT PROMOTIONS` | `Strategic Publicity` + *`for Cinema & Entertainment.`* | 3 Lifecycle Steps (`Pre-Release Buzz`, `Theatrical Momentum`, `Post-Release Sustenance`) + 1 CTA (`Explore Film Promotions`) |
| `industries-we-serve` | `INDUSTRIES WE SERVE` | `Tailored Solutions Across` + *`Diverse Industries.`* | 1 CTA (`Explore All Industries` -> `/industries`) + 6 Catalog Industries |
| `our-process` | `OUR PROCESS` | `From Clarity` + *`to Meaningful Execution.`* | 5 Process Steps: `Understanding Your Brand`, `Strategy & Planning`, `Creative Development`, `Campaign Execution`, `Monitoring & Optimization` |
| `why-choose-us` | `WHY CHOOSE US` | `Why Brands Choose` + *`Visual Vibe Media.`* | 6 Feature Differentiators (truthful capabilities; zero fabricated stats or guarantees) |
| `partnerships-social-proof` | `PARTNERSHIPS & SOCIAL PROOF` | `Collaborations` + *`Built on Trust.`* | Empty-safe optional band; displays approved clients/partners/testimonials only |
| `project-enquiry-cta` | `START A CONVERSATION` | `Let's Create` + *`Something Memorable.`* | 2 CTAs: `Start Your Project` (`/contact` / `mailto:info@visualvibemedia.in`) + `Explore Services` |
