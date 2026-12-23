# Film Campaign Public Eligibility, Embargoes & Confidentiality Policy

## Mandatory Public Eligibility Gates
Every `FilmCampaign` exposed via `GET /film-promotions` (`PublicFilmPromotionsResolver`), `GET /` (`PublicHomepageResolver`), or `GET /portfolio/{slug}` (`PublicPortfolioResolver`) MUST satisfy **all** server-side checks enforced by `FilmCampaign::scopePublished()`, `PublicationValidator`, and `PublicContentResolver::projectFilmCampaign()`:

1. **Publication & Embargo Window**:
   - `publication_status = 'published'` AND `published_at IS NOT NULL AND published_at <= now()`.
   - Future `published_at` dates enforce publicity embargoes cleanly (preventing premature disclosure in HTML props, JSON-LD, related lists, or campaign media).
2. **Genuine Non-Demo Classification**:
   - `is_demo = false` MUST hold in live database state (`scopePublished()` / `constrainPublic()`), even if an immutable `ContentRevision` snapshot predated flagging `is_demo = true`.
3. **Operational vs Publication Separation**:
   - Operational `campaign_status` (`planned`, `in_progress`, `completed`, `cancelled`, `archived`) NEVER automatically publishes an unpublished campaign, and completing or updating an operational stage never breaks or silently alters an approved public revision.
4. **Confidential Linked Portfolio & Client Rules**:
   - If `portfolio_project_id` is set, the linked `PortfolioProject` must remain active, `is_demo = false`, `confidentiality_level = 'public'`, and published (`constrainPublic()`).
   - If `client_id` is set, `production_house` and `client` attribution are emitted **only** when the `Client` is `active`, `is_public = true`, and `logo_publication_approved_at <= now()`.

---

## Internal Field Stripping & Withdrawal Behavior
- **Stripped Internal Columns**: `distribution_notes`, unapproved `campaign_objectives`, internal budgets/agreements, private `FilmCampaignActivity` records (`is_public = false`), unverified `FilmCampaignMetric` rows (`verification_status !== 'verified' || verified_at > now() || !is_public`), and `FilmCampaignMetric::$source_description` never enter public Inertia props.
- **Immediate Live Withdrawal**: Flipping a campaign back to `draft`/`archived`, marking it `is_demo = true`, revoking linked `Client` public approval, or marking any attached `MediaAsset` `private` immediately removes the affected item or media descriptor on the very next request — even when an immutable `publishedRevision` still exists.
