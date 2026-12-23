# Portfolio Public Eligibility & Privacy Policy

## Purpose
This document defines the server-side eligibility rules enforced across `PublicPortfolioResolver`, `PublicContentResolver`, `PublicHomepageResolver`, `PublicCatalogResolver`, and `PortfolioPublicController` so unpublished, confidential, private, archived, or non-genuine records never leak onto public routes.

---

## Mandatory Public Eligibility Gates

Every `PortfolioProject` exposed on `GET /portfolio`, `GET /portfolio/{slug}`, `/` (Selected Work), `GET /services/{slug}`, or `GET /industries/{slug}` MUST satisfy **all** of the following checks on the server:

1. **Published Status**: `status = published` (Draft, InReview, Approved, Scheduled, Unpublished, and Archived records are excluded).
2. **Immutable Published Revision**: Must reference a valid published `ContentRevision` (`published_revision_id`) whose snapshot serves as the sole source for public title, summary, relationships, deliverables, gallery, video, and SEO metadata. Mutable working-draft edits never alter public responses until published.
3. **Publication Window**: `published_at` must not be in the future.
4. **Public Visibility & Non-Confidentiality**:
   - `visibility = public` (`private` or `confidential` projects are excluded).
   - `is_confidential = false`.
5. **Genuine Work Classification**:
   - Synthetic, placeholder, demo, or test projects (`project_type` or classification gates excluding `demo`/`test`/non-genuine work) are excluded from all public projections.
6. **Direct Detail Route Enforcement**:
   - `GET /portfolio/{slug}` returns **HTTP 404** via the branded public error architecture whenever the slug does not exist or fails any eligibility gate.
   - Confidential or draft project existence is never disclosed in redirects, search results, filter facet counts, prev/next links, related projects, metadata, or `<link>` / JSON-LD tags.

---

## Linked Entity Isolation

- **Categories**: Only `PortfolioCategory` records with `is_active = true` (and `visibility = public` where applicable) appear in public filters.
- **Case Studies**: Only published `CaseStudy` records (`status = published`, valid published revision, `visibility = public`, `is_confidential = false`) are attached to a project detail page; child sections and gallery items are resolved from the published snapshot rather than live mutable drafts.
- **Clients & Testimonials**: Client identity (`approved` + public approval flag) and testimonials (`is_public = true`, `is_approved = true`) are omitted cleanly if not approved for public attribution.
- **Film Campaigns**: Only eligible public `FilmCampaign` summaries are included; internal `distribution_notes` are stripped from public payloads.
- **Media**: Only `MediaAsset` items with `visibility = public` are served on public routes (`MediaCollection::Hero`, `Card`, `Featured`, `Gallery`, `VideoPoster`, etc.). Private assets (such as conceptual `08H-01` prior to approval) remain restricted to `/admin/media/{asset}/file` behind authenticated admin permissions.
- **Previews**: Authorized draft previews live strictly on `/admin/pages/{page}/preview` (`PageType::Portfolio`) and `/admin/portfolio/{project}/preview` (`admin.portfolio.preview`) with `X-Robots-Tag: noindex, nofollow` and `Cache-Control: no-store, private`.
