# Film Campaign Public Showcase, Multimedia & Verified Outcomes

## Reusable Campaign Presentation (`FilmCampaignShowcase.tsx`)
`resources/js/components/public/film-promotions/FilmCampaignShowcase.tsx` provides the showcase card and inline/preview expansion panel on `GET /film-promotions` and `GET /admin/film-campaigns/{campaign}/preview`:
- **Poster Framing**: Automatically detects portrait aspect ratios (`aspect_ratio < 1.05`) and renders `aspect-[3/4]` with `objectFit="contain"` on dark `#0B0B0B` framing so theatrical poster typography and billing blocks are never cropped or stretched.
- **Canonical Destination Behavior**:
  - When a genuine linked public `PortfolioProject` exists (`portfolio_href`), renders `View Full Case Study` / `View Project Details` -> `/portfolio/{slug}`.
  - When no standalone portfolio project exists, visitors expand `Inspect Campaign Details` directly on `/film-promotions` to inspect promotional stages, overview, gallery stills, video, and verified metrics — avoiding duplicate campaign routes or fake portfolio pages.
- **Multimedia Reuse (Phase 09M Components)**:
  - `ProjectLightbox`: Accessible keyboard-trapped lightbox (`ArrowLeft` / `ArrowRight` / `Escape` with focus restoration).
  - `VideoPresentation`: Supports managed uploaded videos or validated `youtube` / `vimeo` links (`PublicContentResolver::isApprovedVideoUrl()`) with click-to-play and zero autoplay audio.
  - `StatisticsBand`: Displays ONLY `verified` + `is_public` `FilmCampaignMetric` rows (`source_description` stripped).
- **Empty State Behavior**: When `0` genuine eligible film campaigns and `0` related film portfolio projects exist, `FeaturedFilmCampaigns.tsx` returns `null` so no fake campaign grid, stock poster, or unverified number appears.

---

## Collaborations & Media Coverage Differentiation
- **Approved Collaborations (`FilmCollaborationsSection.tsx`)**: Renders only public `CelebrityCollaboration` / `InfluencerCollaboration` campaign activities alongside approved campaign portraits.
- **Media Coverage (`FilmPublicitySection.tsx`)**: Renders only public `PressMeet` (`Press Coverage`), `MediaInterview` (`Media Interview`), and `PremiereEvent` (`Promotional Event Coverage`) records with explicit coverage-kind badges so promotional events are never disguised as independent earned journalism.
