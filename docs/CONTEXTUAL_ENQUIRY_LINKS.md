# Contextual Enquiry Links & Website-Wide CTA Activation (Phase 09O)

Now that `GET /contact` (`public.contact.show`) is registered, all previously staged `intended_href` enquiry destinations across Visual Vibe Media have transitioned automatically from Phase 09K–09N `mailto:info@visualvibemedia.in` fallbacks to live contextual `/contact?...` links (`is_external = false`, `available = true`).

## Live Public Entry Points
| Originating Surface | Link / Query Pattern | Preselected Behavior on `/contact` |
| --- | --- | --- |
| **Header & Mobile Drawer (`Start a Project`) / Nav (`Contact Us`) / Footer** | `/contact` | General Enquiry (visitor may select any type) |
| **Homepage Final CTA & About Us CTA** | `/contact` | General Enquiry |
| **Homepage Film Promotions Spotlight / Dedicated Film Promotions Page** | `/contact?type=film_promotion&service=film-entertainment-promotions` | Automatically activates **Film Promotion Enquiry** with Film & Entertainment service & Film industry preselected |
| **Service Detail Pages (8 ordinary services)** | `/contact?service={service-slug}` | Activates **Project / Service Enquiry** with that published service preselected (preserving `N-HOUSE PR & PUBLIC RELATIONS`) |
| **Industry Detail Pages (6 sectors)** | `/contact?industry={industry-slug}` | Activates **Project / Service Enquiry** with that published industry preselected |
| **Industry Detail Service Links** | `/contact?service={service-slug}&industry={industry-slug}` | Activates **Project / Service Enquiry** with both published service and industry preselected |
| **Portfolio Overview CTA** | `/contact` | General Enquiry |
| **Portfolio Project & Case Study (`Discuss a Similar Project`)** | `/contact?project={project-slug}` (plus optional `&service=...&industry=...`) | Activates **Project / Service Enquiry**, displays approved project title context notice, suggests related published services/industry, and seeds helpful starter prompt without exposing confidential project details or past budgets |

## Context Separation & Non-Disclosure Rules
- `PublicContactResolver::resolveValidatedContext()` queries strictly `Service::published()`, `Industry::published()`, `PortfolioProject::published()` (which excludes confidential/demo/draft projects), and `FilmCampaign::published()`.
- An invalid, draft, confidential, or archived `?project=`, `?service=`, `?industry=`, or `?campaign=` slug never returns a 404 or discloses existence — it silently falls back to un-contextualized defaults.
- When a visitor overrides a preselected service or industry before submitting, the CRM records their actual chosen `service_ids` / `industry_id` while preserving the original validated entry context in `enquiries.initial_context` (`context_service`, `context_industry`, `context_project`, `context_campaign`, `source_page`).
