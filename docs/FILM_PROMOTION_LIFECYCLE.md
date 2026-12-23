# Film Promotion Three-Stage Lifecycle Architecture

## Alignment With Database Enum & Campaign Stages
Visual Vibe Media models promotional progression strictly around `App\Enums\CampaignStage`:
1. `pre_release` (`Pre-Release Marketing`)
2. `theatrical_release` (`Theatrical Release Promotions`)
3. `post_release` (`Post-Release Marketing`)

No competing stage vocabulary or parallel status system exists on the public page.

---

## Navigation & Anchor Flow
- **`FilmLifecycleOverview.tsx`** (`section_key = 'film-lifecycle-overview'`) renders an accessible ordered list (`<nav aria-label="Film promotion lifecycle stages"><ol>`) of the three stages:
  - **Stage `01` — Pre-Release Marketing**: Targets `#stage-pre-release`.
  - **Stage `02` — Theatrical Release Promotions**: Targets `#stage-theatrical-release`.
  - **Stage `03` — Post-Release Marketing**: Targets `#stage-post-release`.
- Each target section includes `scroll-mt-24` so sticky header navigation never obscures the section heading after anchor jumps.
- On desktop (`md` / `1440px`), stages display horizontally with subtle gold horizontal connectors (`bg-gold/45`); on mobile (`390px`), stages stack cleanly vertically with zero horizontal overflow.

---

## Stage Composition Differentiation (`FilmPromotionStageSection.tsx`)
To avoid monotonous repeating card grids across 12 sections, each stage uses a tailored layout:
- **`pre-release` (`theme="graphite"`)**: Two-column layout placing `08G-02` on the left above an obsidian `Pre-Release Deliverables` checklist card, paired with a compact 2-column capability grid on the right.
- **`theatrical` (`theme="dark"`)**: Wide `aspect-[21/9]` cinematic banner (`08G-03`) spanning above a 3-column release-week activity grid.
- **`post-release` (`theme="light"`)**: Editorial light ivory asymmetric composition pairing a clean hairline-divided list on the left with `08G-04` photography and an anchored `Post-Release Campaign Reporting` box on the right.
