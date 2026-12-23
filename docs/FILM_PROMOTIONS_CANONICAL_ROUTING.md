# Film Promotions Canonical Routing & Service vs Industry Separation

## Canonical Route & Legacy Service Redirect
- **Dedicated Public Route**: `GET /film-promotions` (`public.film-promotions`) -> `App\Http\Controllers\Public\FilmPromotionsPublicController`.
- **Canonical Service Record**: `services` `id = 3` (`name = 'Film & Entertainment Promotions'`, `slug = 'film-entertainment-promotions'`, `destination_type = 'dedicated_page'`, `destination_url = '/film-promotions'`).
- **Preventing Duplicate Service Pages**:
  - `ServicePublicController::show('film-entertainment-promotions')` intercepts `destination_type = 'dedicated_page'` and issues a **permanent HTTP `301` redirect** directly to `/film-promotions` cleanly without redirect loops or a competing service detail template.
  - All Service cards, navigation menus, and project/campaign service lists resolve `Film & Entertainment Promotions` directly to `/film-promotions` (`available = true`).
  - Inside the `/film-promotions` "Integrated Film Marketing Services" section, `film-entertainment-promotions` is excluded so the page showcases the remaining 8 published services (including verbatim `N-HOUSE PR & PUBLIC RELATIONS`).

---

## Separating Film Promotions Service vs Film & Entertainment Industry

| Dimension | Film Promotions (`/film-promotions`) | Film & Entertainment Industry (`/industries/film-entertainment`) |
|---|---|---|
| **Entity** | Service + Dedicated CMS Page (`PageType::FilmPromotions`) | Industry Sector (`Industry` slug `film-entertainment`) |
| **Primary Focus** | Three-stage film promotional lifecycle, teaser/trailer & meme marketing, celebrity/creator collaborations, press publicity, and genuine `FilmCampaign` showcases | Entertainment industry communication landscape, audience challenges, and multidisciplinary agency capability mapping |
| **Active Navigation** | Highlights **`Film Promotions`** (`isActiveNavPath` for `/film-promotions`) | Highlights **`Industries`** (`public.industries.show`) |
| **Cross-Linking** | Section 02 & Section 09 include direct links to `/industries/film-entertainment` | Linked published services & related portfolio projects link cleanly to `/film-promotions` and `/portfolio/{slug}` |
