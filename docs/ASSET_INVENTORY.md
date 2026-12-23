# Asset inventory

The supplied source folder is `E:\Visual Vibe Media\assests images`. All **64 PNG source files** across ten categories match their recorded SHA-256 checksums in `storage/app/design-assets/website/manifest.json` (`0` missing, `0` checksum mismatches) and have been **physically imported into private storage** (`local` disk) with WebP `thumb`, `card`, and `hero` derivatives verified via `php artisan media:verify-storage`.

| Target folder under `design-assets/website/` | Planned Slots | Source Files Found | Physically Imported | WebP Derivatives Ready | Canonical Mapped | Alternative Candidates (Owner Review) |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| `08a-homepage/` | 3 | 3 | 3 | 3 | 3 | 0 |
| `08b-about/` | 4 | 5 | 5 | 5 | 0 | 5 |
| `08c-services/` | 1 | 1 | 1 | 1 | 1 | 0 |
| `08d-service-heroes/` | 8 | 15 | 15 | 15 | 0 | 15 |
| `08e-service-cards/` | 9 | 9 | 9 | 9 | 9 | 0 |
| `08f-industries/` | 13 | 13 | 13 | 13 | 13 | 0 |
| `08g-film-promotions/` | 6 | 6 | 6 | 6 | 6 | 0 |
| `08h-portfolio-contact/` | 2 | 2 | 2 | 2 | 2 | 0 |
| `08i-brand-graphics/` | 6 | 6 | 6 | 6 | 6 | 0 |
| `08j-section-backgrounds/` | 4 | 4 | 4 | 4 | 4 | 0 |
| **Total** | **56** | **64** | **64** | **64** | **44** | **20** |

All 64 assets remain **Private by default** (`0` leaked to `public_delivery`) until an authorized administrator approves and promotes individual placements to `Public` via `/admin/media/{id}` before publishing public pages. `HomepageSeeder` links canonical `08A-01..03`, `08E-01..09`, `08F-08..13`, `08G-01`, and `08J-03` slots non-destructively (leaving `08B` unassigned pending owner selection); see [Homepage Asset Mapping](HOMEPAGE_ASSET_MAPPING.md). `PublicCatalogSeeder` links non-destructively curated draft hero/supporting slots from `08B`, `08C`, `08D`, and `08F-01..06` for Phase 09L draft previews while leaving `08b-about-0f93c7b76d690eee` and remaining `08D` candidates unassigned and keeping unapproved assets strictly `Private`; see [Public Catalog Asset Mapping](PUBLIC_CATALOG_ASSET_MAPPING.md). Phase 08G film illustrations are classified as general site imagery and carry no genuine client-work attribution. `PortfolioPageSeeder` maps conceptual `08H-01-portfolio-hero` (`asset_id = 54`, `08h-portfolio-contact-281ef4a8585b868a`, strictly `Private`) exclusively to the `portfolio-hero` draft slot and `08J-03-bg-champagne-satin` (`asset_id = 61`, `Public`) to `portfolio-cta`, preserving `08H-02-contact-hero` (`id = 53`) exclusively for Phase 09O (`/contact`); see [Portfolio Asset Mapping](PORTFOLIO_ASSET_MAPPING.md). `FilmPromotionsPageSeeder` maps canonical `08G-01` (`asset_id = 52`, `Public`) to `film-promotions-hero`, `08G-02`..`08G-06` (`asset_ids = 48, 50, 51, 47, 49`, strictly `Private` pending approval) across Pre-Release, Theatrical Release, Post-Release, Collaborations, and Publicity sections, and `08J-03` (`asset_id = 61`, `Public`) to `film-campaign-cta`; see [Film Promotions Asset Mapping](FILM_PROMOTIONS_ASSET_MAPPING.md).

## Alternative Candidates Preserved for Project Owner Selection (20 Files -> 12 Slots)
No candidate was guessed or deleted. All 20 files are imported, searchable in `/admin/media?view=inventory`, and await project owner slot selection:

### `08b-about` (5 candidates for 4 planned slots)
- `Cinematic Creative Production Workspace-5.png` (1672×941)
- `Cinematic Creative Studio Workspace-2.png` (1672×941)
- `Cinematic Film Studio Gear in Golden Light-3.png` (1672×941)
- `Creative Studio Stories_ Team, Craft, Vision-1.png` (1448×1086)
- `Golden Premiere Night Red Carpet-4.png` (1672×941)

### `08d-service-heroes` (15 candidates for 8 planned individual service hero slots)
- `Behind the Scenes_ Cinematic Beauty Shoot-6.png` (1672×941)
- `Cinematic Creative Services Collage.png` (1536×1024)
- `Cinematic Podcast Studio in Warm Shadows-9.png` (1672×941)
- `Cinematic PR Press Conference Spotlight.png` (1672×941)
- `Cinematic PR_ Press and Strategy.png` (1672×941)
- `Creative Team Content Planning-2.png` (1672×941)
- `Golden Glow Influencer Studio-4.png` (1672×941)
- `Luxury Branding Design Studio-7.png` (1672×941)
- `Moody Performance Marketing Analytics Workspace-8.png` (1672×941)
- `PR in the Spotlight.png` (1672×941)
- `Press Conference Spotlight - 2.png` (1672×941)
- `Press Conference Spotlight.png` (1672×941)
- `video production & content creation.png` (1672×941)
- `Warm Beauty Studio Product Review-5.png` (1672×941)
- `Warm Creative Content Planning Meeting-1.png` (1672×941)

## Separate Unsupplied Brand Assets
The supplied folder contained **no approved vector logo artwork, favicon, or Montserrat/Poppins `.woff2` font files**. These are tracked in the External Dependency Register in [PUBLIC_FRONTEND_READINESS.md](PUBLIC_FRONTEND_READINESS.md).

## Import & Integrity Commands
- `php artisan media:import-website-assets [--dry-run] [--source=...]` — Idempotent SHA-256 verified import into private `local` disk with non-upscaling WebP `thumb`/`card`/`hero` conversions.
- `php artisan media:verify-storage` — Audits physical originals, SHA-256 checksums, WebP conversions, zero private-to-public leaks, `public/storage` link, and S3/R2 readiness.
