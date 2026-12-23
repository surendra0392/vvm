# Visual Vibe Media

Laravel 13, React 19, Inertia 3, TypeScript, and Tailwind CSS v4 corporate website and custom administration CMS/CRM monolith for Visual Vibe Media.

## Local development

Install PHP 8.4, Composer 2, Node.js 24 LTS, npm, and MySQL 8.4 LTS. From PowerShell:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
# Set the dedicated MySQL 8.4 credentials in .env before migrating.
php artisan migrate
php artisan db:seed
php artisan storage:link
php artisan media:import-website-assets
npm ci
npm run dev
```

Run `php artisan serve` in a separate terminal (and `php artisan inertia:start-ssr` after `npm run build:ssr` to verify SSR). Run `npm test` for Vitest frontend component checks and `php artisan test` for Pest feature/integration checks. Provision an administrator explicitly via `php artisan admin:provision`. See [environment setup](docs/ENVIRONMENT_SETUP.md) for scheduler, queue worker, storage, and QA checks.

## Project documentation

- [Phase 10A Complete Application Audit, Gap Closure & Production Readiness Report](docs/PHASE_10A_REPORT.md)
- [Production Readiness Checklist](docs/PRODUCTION_READINESS_CHECKLIST.md), [Application Gap Register](docs/APPLICATION_GAP_REGISTER.md), [Security Audit](docs/SECURITY_AUDIT_REPORT.md), [Performance Audit](docs/PERFORMANCE_AUDIT_REPORT.md), [Accessibility Audit](docs/ACCESSIBILITY_AUDIT_REPORT.md), [SEO Audit](docs/SEO_AUDIT_REPORT.md), [Content Readiness](docs/CONTENT_READINESS_REPORT.md), [UAT Checklist](docs/UAT_CHECKLIST.md), and [Production Environment Requirements](docs/PRODUCTION_ENVIRONMENT_REQUIREMENTS.md)
- [Phase 09R Database Seeders, Integrity & Final Verification Report](docs/PHASE_09R_REPORT.md)
- [Phase 09R Populated Demo Admin Browser QA Report](docs/PHASE_09R_BROWSER_TEST_REPORT.md)
- [Three-Layer Seeding Architecture](docs/SEEDING_ARCHITECTURE.md), [Database Integrity Audit](docs/DATABASE_INTEGRITY_AUDIT.md), [Testing Architecture](docs/TESTING_ARCHITECTURE.md), [Final Development Audit & Defect Register](docs/FINAL_DEVELOPMENT_AUDIT.md), and [Phase 10 Readiness Checklist](docs/PHASE_10_READINESS_CHECKLIST.md)
- [Phase 09Q Motion, Accessibility & Performance Report](docs/PHASE_09Q_REPORT.md)
- [Phase 09P SEO, Global Settings, Navigation & Legal Report](docs/PHASE_09P_REPORT.md)
- [Phase 09P Browser & Technical SEO QA Report](docs/PHASE_09P_BROWSER_TEST_REPORT.md)
- [SEO Management Architecture](docs/SEO_MANAGEMENT_ARCHITECTURE.md), [XML Sitemap Architecture](docs/XML_SITEMAP_ARCHITECTURE.md), [Indexing & Robots Policy](docs/INDEXING_AND_ROBOTS_POLICY.md), and [URL Redirect Management](docs/URL_REDIRECT_MANAGEMENT.md)
- [Global Settings Architecture](docs/GLOBAL_SETTINGS_ARCHITECTURE.md), [Navigation Management](docs/NAVIGATION_MANAGEMENT.md), [Consent Management](docs/CONSENT_MANAGEMENT.md), [Legal Page Architecture](docs/LEGAL_PAGE_ARCHITECTURE.md), and [Production Configuration Checklist](docs/PRODUCTION_CONFIGURATION_CHECKLIST.md)
- [Phase 09O Contact Page & Public Enquiry CRM Integration Report](docs/PHASE_09O_REPORT.md)
- [Phase 09O Browser & Visual QA Test Report](docs/PHASE_09O_BROWSER_TEST_REPORT.md)
- [Contact Public Architecture](docs/CONTACT_PUBLIC_ARCHITECTURE.md), [Public Enquiry Architecture](docs/PUBLIC_ENQUIRY_ARCHITECTURE.md), [Enquiry Email Notifications](docs/ENQUIRY_EMAIL_NOTIFICATIONS.md), and [Public to CRM Integration](docs/PUBLIC_TO_CRM_INTEGRATION.md)
- [Phase 09N Dedicated Film Promotions Implementation Report](docs/PHASE_09N_REPORT.md)
- [Phase 09N Browser & Visual QA Test Report](docs/FILM_PROMOTIONS_BROWSER_TEST_REPORT.md)
- [Film Promotions Architecture](docs/FILM_PROMOTIONS_PUBLIC_ARCHITECTURE.md), [Promotional Lifecycle](docs/FILM_PROMOTION_LIFECYCLE.md), [Film Campaign Eligibility](docs/FILM_CAMPAIGN_PUBLIC_ELIGIBILITY.md), and [Film Campaign Showcase](docs/FILM_CAMPAIGN_PUBLIC_SHOWCASE.md)
- [Phase 09M Public Portfolio & Case Studies Report](docs/PHASE_09M_REPORT.md)
- [Phase 09M Desktop, Tablet & Mobile Browser Test Report](docs/PHASE_09M_BROWSER_TEST_REPORT.md)
- [Portfolio Public Architecture](docs/PORTFOLIO_PUBLIC_ARCHITECTURE.md), [Portfolio Filtering Architecture](docs/PORTFOLIO_FILTERING_ARCHITECTURE.md), and [Portfolio Public Eligibility](docs/PORTFOLIO_PUBLIC_ELIGIBILITY.md)
- [Project Detail Template](docs/PROJECT_DETAIL_TEMPLATE.md), [Case Study Renderer](docs/CASE_STUDY_PUBLIC_RENDERER.md), [Gallery & Lightbox Architecture](docs/PROJECT_GALLERY_ARCHITECTURE.md), and [Public Project Metrics](docs/PUBLIC_PROJECT_METRICS.md)
- [Phase 09L Public Catalog Implementation Report](docs/PHASE_09L_REPORT.md)
- [Phase 09L Desktop & Mobile Browser Test Report](docs/PHASE_09L_BROWSER_TEST_REPORT.md)
- [About, Services & Industries Architecture](docs/ABOUT_PAGE_ARCHITECTURE.md), [Services Public Architecture](docs/SERVICES_PUBLIC_ARCHITECTURE.md), and [Industries Public Architecture](docs/INDUSTRIES_PUBLIC_ARCHITECTURE.md)
- [Service & Industry Public Relationships](docs/SERVICE_INDUSTRY_PUBLIC_RELATIONSHIPS.md), [Catalog Asset Mapping](docs/PUBLIC_CATALOG_ASSET_MAPPING.md), and [Contextual Enquiry Links](docs/CONTEXTUAL_ENQUIRY_LINKS.md)
- [Phase 09K Homepage Implementation Report](docs/PHASE_09K_REPORT.md)
- [Homepage Architecture, Motion & Performance](docs/HOMEPAGE_ARCHITECTURE.md)
- [Homepage CMS Integration & Admin Preview](docs/HOMEPAGE_CMS_INTEGRATION.md)
- [Homepage Asset Mapping & Content Inventory](docs/HOMEPAGE_ASSET_MAPPING.md)
- [Homepage SSR & Browser Verification Report](docs/HOMEPAGE_BROWSER_TEST_REPORT.md)
- [Phase 09J Design System Implementation Report](docs/PHASE_09J_REPORT.md)
- [Public Website Design System](docs/PUBLIC_DESIGN_SYSTEM.md)
- [Authoritative Public Component Library Reference](docs/PUBLIC_COMPONENT_LIBRARY.md)
- [Phase 09E.1 Final Report](docs/PHASE_09E1_REPORT.md)
- [Public Frontend Implementation Contracts (Phases 09J–09O)](docs/PUBLIC_FRONTEND_CONTRACTS.md)
- [Public Frontend Readiness & External Dependency Register](docs/PUBLIC_FRONTEND_READINESS.md)
- [Administration Feature Matrix](docs/ADMIN_FEATURE_MATRIX.md)
- [Administration Security Audit](docs/ADMIN_SECURITY_AUDIT.md)
- [Administration Integration Audit](docs/ADMIN_INTEGRATION_AUDIT.md)
- [Database Integrity Report](docs/DATABASE_INTEGRITY_REPORT.md)
- [Administration Browser Test Report](docs/ADMIN_BROWSER_TEST_REPORT.md)
- [Publication & Editorial Workflow Architecture](docs/PUBLICATION_WORKFLOW.md)
- [Asset Inventory & Candidate Review List](docs/ASSET_INVENTORY.md)
- [Project overview](docs/PROJECT_OVERVIEW.md)
- [Technology stack and exact versions](docs/TECH_STACK.md)
- [Architecture](docs/ARCHITECTURE.md)
- [Database architecture](docs/DATABASE_ARCHITECTURE.md)
- [Schema and constraints](docs/DATABASE_SCHEMA.md)
- [Brand guidelines](docs/BRAND_GUIDELINES.md)
- [Route conventions](docs/ROUTE_CONVENTIONS.md)
- [Development roadmap](docs/DEVELOPMENT_ROADMAP.md)
- [Administrator provisioning](docs/ADMIN_PROVISIONING.md)
- [Implementation conventions](AGENTS.md)
