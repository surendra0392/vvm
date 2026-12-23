# Public Project Metrics Architecture

## Overview
Visual Vibe Media enforces strict separation between internal/unverified project performance notes and verified public project metrics rendered on `GET /portfolio/{slug}` (`public.portfolio.show`).

---

## Eligibility Rules

1. **Dual Boolean Gate**: Only `ProjectMetric` records where both `is_public = true` and `verified = true` are eligible for public serialization and rendering.
2. **Internal Field Stripping**: `source_description` is internal verification provenance (e.g., analytics export note or client sign-off reference) and is **never** serialized into public project props (`PublicContentResolver::resolvePortfolioProject()`) or admin-simulated public projections.
3. **Zero Fabricated Metrics**:
   - The seeded production/local `visual_vibe_media` database currently contains `0` `ProjectMetric` records (`METRICS=0` verified post-cleanup).
   - When a genuine project has no verified public metrics, the `ProjectResults` section on `/portfolio/{slug}` is omitted cleanly rather than displaying empty KPI cards or placeholder numbers.

---

## Public Contract & Presentation

- Serialized metric DTO (`PublicProjectMetric` in `resources/js/types/portfolio.ts`):
  - `id`: integer primary key
  - `label`: metric label (Poppins body/metadata)
  - `value`: formatted result value (Montserrat bold numeral/figure)
  - `unit`: optional unit suffix
  - `period`: optional measurement timeframe (e.g., campaign window)
  - `notes`: optional public context note (excludes `source_description`)
- UI Component: `resources/js/components/public/portfolio/ProjectResults.tsx` renders verified metrics inside a restrained architectural band paired optionally with approved public client testimonials (`is_public = true`, `is_approved = true`).
