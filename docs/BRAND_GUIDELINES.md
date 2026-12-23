# Brand guidelines

| Color | Hex | Tailwind token |
| --- | --- | --- |
| Signature Gold | `#D9B978` | `gold` |
| Obsidian Black | `#0E0E0E` | `obsidian` |
| Ivory White | `#FAF8F3` | `ivory` |
| Graphite | `#242424` | `graphite` |
| Neutral Silver | `#A6A6A6` | `silver` |
| Soft Champagne | `#E9D8B4` | `champagne` |

The public foundation uses `.theme-public` on an Obsidian (`#0E0E0E`) background with Signature Gold (`#D9B978`) primary actions, plus explicit `.public-surface-light` (Ivory `#FAF8F3` with Bronze-Gold `#71511D` links/accents and `#59554D` muted copy for WCAG AA contrast) and `.public-surface-champagne` (Champagne Satin `#E9D8B4`/`#D9B978` with Obsidian `#0E0E0E` ink) section scopes. The light admin foundation preserves `:root` Ivory styling intact. Text or an icon always accompanies color to distinguish validation states.

Owner-supplied transparent light-surface logo master `E:\Visual Vibe Media\VVM - Logo Main_2@4x.png` (`4394×2661`) is archived under `storage/app/design-assets/logo/VVM-Logo-Main_2@4x.png` and resampled to `public/images/brand/vvm-logo-light.png` (`640×388`) for light surfaces (`BrandLogo surface="light"`). Dark-surface vector/PNG artwork from `Logo VVM Main.ai` and approved favicon assets remain pending owner delivery; `BrandLogo surface="dark"` renders the Montserrat typographic lockup as an explicit fallback.

Use Montserrat with `font-display` for headings and Poppins with `font-sans` for body and UI. The approved WOFF2 files are awaiting import. CSS declares the approved families, fluid `clamp()` typography helpers (`.public-type-display` through `.public-type-lead`), and motion tokens (`--motion-micro`, `--motion-nav`, `--motion-reveal`), using browser system font fallbacks when WOFF2 files are unavailable. Keep original WOFF2 files and licenses under `design-assets/fonts/`. After import, place licensed runtime files under `resources/fonts/` and add local `@font-face` declarations with `font-display: swap`.

Use Tailwind's spacing, container, breakpoint and shadow scales alongside `.public-container-*`, `PublicSection`, and `PublicGrid`. See [Public Website Design System](PUBLIC_DESIGN_SYSTEM.md) and [Public Component Library](PUBLIC_COMPONENT_LIBRARY.md).
