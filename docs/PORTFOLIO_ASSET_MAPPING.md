# Portfolio Asset Mapping

## Approved Brand & Conceptual Imagery Rules
1. **Do Not Invent Client Work**: Conceptual website artwork (`08A`–`08J`) must **never** be presented as genuine Visual Vibe Media client portfolio projects, case study screenshots, or approved client logos.
2. **Preserve Media Visibility Isolation**: Unapproved or conceptual assets (`visibility = private`) remain strictly non-public until explicitly reviewed and published by an authorized administrator.
3. **Preserve Canonical Phase Allocations**: `08H-02-contact-hero` (`id=53`, `Contact - Luxurious Moody Hotel Lobby-2.png`) remains reserved exclusively for Phase 09O (`/contact`).

---

## Seeded Portfolio Page Asset Assignments (`PortfolioPageSeeder`)

| Section Key | Collection Slot | Canonical Asset Key | Asset ID | Filename | Default Visibility | Public vs Preview Behavior |
|---|---|---|---|---|---|---|
| `portfolio-hero` | `hero` | `08h-portfolio-contact-281ef4a8585b868a` (`08H-01-portfolio-hero`) | `54` | `Portfolio - Cinematic Gallery of Golden Portraits-1.png` (`1672×941`) | `private` | Served in `/admin/pages/5/preview` via authenticated `/admin/media/54/file?variant=hero` / `?variant=card`; omitted publicly until made `public` + page `published` |
| `portfolio-cta` | `featured` | `08j-section-backgrounds-c5b2229e8ed07072` (`08J-03-bg-champagne-satin`) | `61` | Approved Phase 08J background asset | `public` | Renders as controlled champagne CTA backdrop on portfolio & detail pages |

---

## Dynamic Portfolio Project Media Slots (`admin/portfolio/show.tsx`)
Individual `PortfolioProject` records support the following `MediaAssignment` collections through `MediaAssignmentPicker` and safe public resolution (`PublicContentResolver::resolveMediaDescriptor()`):
- **`Hero`** (`MediaCollection::Hero`): Primary project detail backdrop; automatically switches `ProjectHero` to a balanced `split` layout when natural aspect ratio is square/portrait (`height > width` or near-1:1) to prevent destructive cropping.
- **`Card`** (`MediaCollection::Card`): Card thumbnail across `/portfolio`, `/` Selected Work, `/services/{slug}`, and `/industries/{slug}` (falls back gracefully to `Featured`/`Hero` public derivative if unset).
- **`Gallery`** (`MediaCollection::Gallery`): Multi-image exhibition items rendered inside `ProjectGallery` with automatic portrait `contain` framing detection and `ProjectLightbox` full-resolution viewing (`original` / `hero` WebP derivatives).
- **`Video` & `VideoPoster`** (`MediaCollection::Video`, `MediaCollection::VideoPoster`): Optional self-hosted uploaded video or approved video poster paired with validated external video links via `PublicContentResolver::isApprovedVideoUrl()`.
- **Media Metadata Fields**: Every resolved `PublicMediaDescriptor` includes `mime_type` and `credit` alongside responsive WebP variants (`thumb`, `card`, `hero`, `original`), `width`, `height`, and `alt`.
