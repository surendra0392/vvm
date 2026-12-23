# Film Promotions Canonical Asset Mapping (`08G-01` through `08G-06`)

## Seeded Physical Media Verification
All six canonical Film & Entertainment Promotions assets (`08G-01`..`08G-06`) under `design-assets/website/08g-film-promotions/` are imported cleanly in `media_assets` with WebP `thumb`, `card`, and `hero` conversions (`conversion_status = 'ready'`).

| Canonical Slot | Asset ID | `asset_key` | Source Filename | Dimensions | Seeded Page Section (`section_key`) | Default Visibility |
|---|---:|---|---|---|---|---|
| `08G-01` | `52` | `08g-film-promotions-30a6b21ec77a692f` | `Golden Red-Carpet Premiere Night-1.png` | `1672×941` | `film-promotions-hero` (`hero`) | `public` |
| `08G-02` | `48` | `08g-film-promotions-c60d1691dc33647a` | `Cinematic Creative Team Brainstorming Session-2.png` | `1448×1086` | `stage-pre-release` (`featured`) | `private` |
| `08G-03` | `50` | `08g-film-promotions-1b475f1c3ecd6806` | `Cinematic Premiere Night Crowd-3.png` | `1448×1086` | `stage-theatrical-release` (`featured`) | `private` |
| `08G-04` | `51` | `08g-film-promotions-e56f7cf09d550043` | `Cinematic Street Interview at Night-4.png` | `1448×1086` | `stage-post-release` (`featured`) | `private` |
| `08G-05` | `47` | `08g-film-promotions-a690b6c31fbf3464` | `Behind-the-Scenes South Asian Celebration-5.png` | `1448×1086` | `celebrity-influencer-collaborations` (`featured`) | `private` |
| `08G-06` | `49` | `08g-film-promotions-6a2d44b8b706076a` | `Cinematic Film Press Conference-6.png` | `1448×1086` | `film-media-publicity` (`featured`) | `private` |
| `08J-03` | `61` | `08j-section-backgrounds-c5b2229e8ed07072` | `Champagne Gold Satin Texture-3.png` | `1672×941` | `film-campaign-cta` (`featured`) | `public` |

---

## Privacy & Preview Guarantees
1. **Production Baseline Isolation**: `08G-02` through `08G-06` remain `visibility = 'private'` until an administrator explicitly publishes the `film-promotions` page and approves those assets; `PublicationValidator` prevents publishing any section referencing private media.
2. **Admin Preview Access**: Inside `/admin/pages/6/preview`, `PublicFilmPromotionsResolver::resolveAdminPreview()` uses `MediaService::canAdminAccessAsset()` to serve `08G-02`..`08G-06` safely through authenticated `/admin/media/{id}/file?variant=...` routes without creating public disk files.
3. **No Genuine Attribution Claims**: `08G-01`..`08G-06` are conceptual agency illustrations depicting promotional service disciplines — never real films, events organized by Visual Vibe Media, or endorsed celebrities.
