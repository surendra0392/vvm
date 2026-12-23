# Film Promotions Content Inventory & Genuine Baseline Status

## Authentic Database Baseline (`visual_vibe_media`, Verified Post-QA)
- **CMS Page**: `pages` `id = 6` (`slug = 'film-promotions'`, `status = 'draft'`, `12` sections).
- **Proposed Draft FAQs**: `8` FAQs in `faq_categories.slug = 'film-promotions'`, all preserved in `status = 'draft'` until client approval.
- **Genuine Film Campaigns**: **`0`** (`FilmCampaign::count() === 0`; `FilmPromotionsPageSeeder` seeds zero fabricated films, posters, collaborations, coverage records, or metrics).
- **Eligible Public Film Campaigns**: `0`.
- **Approved Collaborations / Media Coverage / Verified Film Metrics**: `0`.

---

## Section-by-Section Inventory (`FilmPromotionsPageSeeder`)

| Order | `section_key` | `section_type` | Component | Assigned Media (`visibility`) | Missing Genuine Client Input / Approval | Browser QA Status |
|---:|---|---|---|---|---|---|
| 1 | `film-promotions-hero` | `hero` | `FilmPromotionsHero.tsx` | `08G-01` (`public`) | Page `status = draft` awaiting client publish sign-off | Verified (`Pass 1` preview, `Pass 2` `1440px`/`768px`/`390px`) |
| 2 | `film-marketing-introduction` | `introduction` | `FilmPromotionsIntroduction.tsx` | None | Proposed copy awaiting sign-off | Verified |
| 3 | `film-lifecycle-overview` | `film_promotion_lifecycle` | `FilmLifecycleOverview.tsx` | None | Proposed copy awaiting sign-off | Verified (anchor scroll `#stage-pre-release`) |
| 4 | `stage-pre-release` | `image_text` (`pre-release`) | `FilmPromotionStageSection.tsx` | `08G-02` (`private`) | Asset `08G-02` `private`; proposed scope awaiting sign-off | Verified |
| 5 | `stage-theatrical-release` | `image_text` (`theatrical`) | `FilmPromotionStageSection.tsx` | `08G-03` (`private`) | Asset `08G-03` `private`; proposed scope awaiting sign-off | Verified |
| 6 | `stage-post-release` | `image_text` (`post-release`) | `FilmPromotionStageSection.tsx` | `08G-04` (`private`) | Asset `08G-04` `private`; proposed scope awaiting sign-off | Verified |
| 7 | `celebrity-influencer-collaborations` | `capabilities` | `FilmCollaborationsSection.tsx` | `08G-05` (`private`) | Asset `08G-05` `private`; `0` genuine collaborations | Verified (with Meme panel + QA collab fixture in `Pass 2`) |
| 8 | `film-media-publicity` | `image_text` | `FilmPublicitySection.tsx` | `08G-06` (`private`) | Asset `08G-06` `private`; `0` genuine coverage items | Verified (with QA press fixture in `Pass 2`) |
| 9 | `integrated-film-services` | `services_grid` | `FilmMarketingServices.tsx` | Published `08E` cards (`public`) | None (`8` published services live) | Verified (`8` services + `N-HOUSE PR & PUBLIC RELATIONS`) |
| 10 | `featured-film-campaigns` | `portfolio_showcase` | `FeaturedFilmCampaigns.tsx` + `FilmCampaignShowcase.tsx` | N/A (`0` genuine campaigns) | Genuine film campaigns, posters, videos & verified metrics | Verified omitted cleanly on `0` campaigns; verified full showcase + lightbox + video + metrics in `Pass 2` |
| 11 | `film-promotion-faqs` | `faqs` | `FilmPromotionFAQs.tsx` | None | All `8` proposed FAQs remain `draft` | Verified omitted on draft; verified interactive expand in `Pass 2` |
| 12 | `film-campaign-cta` | `cta` | `FilmCampaignCTA.tsx` | `08J-03` (`public`) | Switches from `mailto:` to `/contact?...` in Phase 09O | Verified |
