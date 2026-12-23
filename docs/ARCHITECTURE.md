# Architecture

Laravel owns routing, validation, domain logic, persistence, authorization, authentication, media, mail, jobs, CMS operations and SSR integration. React owns presentation, interaction and form UX. Inertia delivers page props and handles forms through Laravel web routes. The Vite-built Node worker supplies SSR HTML over loopback.

## Directory conventions

| Location | Responsibility |
| --- | --- |
| `app/Http/Controllers/{Public,Admin}/` | Area entry points |
| `app/Http/Requests/{Public,Admin}/` | Area validation and request authorization |
| `app/{Models,Policies,Enums}/` | Persistence, authorization and domain values |
| `app/{Actions,Services,Support}/` | Domain operations, integrations and shared implementation |
| `app/Providers/`, `app/Http/Middleware/` | Framework setup and request lifecycle |
| `app/{Jobs,Mail,Notifications}/` | Background work and delivery |
| `config/`, `routes/`, `database/{factories,migrations,seeders}/` | Configuration, routes and the persistence lifecycle |
| `resources/js/{components,layouts,pages}/` | Public, admin and shared presentation |
| `resources/js/components/ui/` | Starter kit shadcn/ui primitives |
| `resources/js/{hooks,lib,types}/` | Reusable behavior, utilities and types |
| `resources/views/errors/` | Error views independent of SSR |
| `tests/{Feature,Unit}/` | Feature contracts and focused unit tests |
| `docs/` | Phase records, architecture and setup |

Create directories with their first real implementation. Keep shared frontend configuration and utilities under `lib/` until a distinct grouping is needed.

## Public rendering, SEO and animation

`resources/js/app.tsx` is the shared React client and SSR source through the Inertia 3 Vite plugin. The plugin handles development SSR and builds `bootstrap/ssr/app.js`. The React entry selects layouts by page namespace (`PublicLayout` vs. `AdminProtectedLayout` / `AdminAuthLayout`).

Shared public layout configuration (`publicSite`) is resolved through `App\Services\PublicContent\PublicSiteDataService` in `HandleInertiaRequests` using allowlisted public settings and published navigation entries only, with route availability flags preventing premature 404 links during phased rollout. Reusable public design-system primitives live under `resources/js/components/public/` and map structured CMS sections deterministically through `CmsSectionRenderer` (see [Public Component Library](PUBLIC_COMPONENT_LIBRARY.md)). Development component inspection lives at `/dev/design-system` behind `EnsureDevelopmentShowcaseEnabled` (`local`/`testing` only, `noindex, nofollow`). Frontend component behavior is tested with Vitest (`npm test`).

Pass explicit SEO props from Laravel through `PageHead` via `App\Services\Seo\SeoMetadataResolver` and `StructuredDataBuilder`. Use absolute canonical URLs derived from site configuration or approved overrides (`CanonicalUrlResolver`). Supply approved public images for Open Graph/Twitter Cards when available. Global redirects execute cleanly via `HandleConfiguredRedirects`, dynamic XML sitemap via `SitemapGeneratorService` (`/sitemap.xml`), and environment/release-gate-aware robots policy via `RobotsTxtController` (`/robots.txt`) and `PreventAdminIndexing`. Client analytics initialize solely after explicit visitor consent via `ConsentBanner`, `PrivacyPreferencesModal`, and `analytics-tracker.ts`. See [SEO Management Architecture](SEO_MANAGEMENT_ARCHITECTURE.md) and [Global Settings Architecture](GLOBAL_SETTINGS_ARCHITECTURE.md).

Use Motion for component interactions. The root honors reduced-motion settings. Use `useCinematicScene` for scoped GSAP and ScrollTrigger work with responsive conditions and cleanup. Memoize a scene callback when its inputs are stable, defer browser work to lifecycle hooks, and keep initial content visible for SSR. Use one animation owner per element.

## Data, seeding and security

Use InnoDB, utf8mb4, matching foreign key types, explicit constraints and indexes that match access patterns. Store UTC timestamps and localize presentation to `site.presentation_timezone`. Laravel's framework migrations provide jobs, cache and sessions tables. Follow the three-layer seeding architecture ([Seeding Architecture](SEEDING_ARCHITECTURE.md)) separating idempotent `FoundationSeeder` (`vvm:seed:foundation`), strictly guarded `DevelopmentDemoSeeder` (`vvm:seed:demo`, `vvm:demo:purge`), and isolated test fixtures (`VvmTestScenarios` + `48` model factories), verified read-only via `php artisan vvm:integrity:check`.

Keep Laravel's middleware for CSRF, cookies and sessions. Keep sensitive data out of public props and logs. Use validated fields and explicit mass assignment rules. Escape output through React or Blade and sanitize approved rich text with a server-side allowlist. Authorize uploads, validate MIME type, size and dimensions, and generate safe storage names.

Fortify is installed with route registration disabled. The framework's default model remains for internal session guard resolution. Phase 09B provides the dedicated Admin model, role and permission storage, and the admin reset-token table. Phase 09C adds the provider, guard, reset broker, protected landing page, session registry, rate limits and role-gated two-factor authentication. See [administrator authentication](ADMIN_AUTHENTICATION.md). Rotate session IDs at sign-in, limit reset and authentication requests, enforce roles and permissions through policies, and audit privileged actions.

See [database architecture](DATABASE_ARCHITECTURE.md) for ownership, [publication](PUBLICATION_WORKFLOW.md) for public query rules, [contact public architecture](CONTACT_PUBLIC_ARCHITECTURE.md) and [public enquiry architecture](PUBLIC_ENQUIRY_ARCHITECTURE.md) for public lead capture, and [data retention](DATA_RETENTION.md) for purge boundaries.
