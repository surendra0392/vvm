# Structured Data (JSON-LD) Architecture

**Builder:** `App\Services\Seo\StructuredDataBuilder`  
**Admin Configuration:** `/admin/seo/structured-data` (`seo.organization_structured_data`)

## Supported Schema.org Types
1. **`Organization` (`#organization`) & `WebSite` (`#website`):** Emitted cleanly without unverified addresses, founding dates, awards, aggregate ratings, or fake `SearchAction` endpoints. `telephone` and `PostalAddress` are emitted ONLY when confirmed company fields exist and `include_phone` / `include_address` are enabled. Social `sameAs` links include only validated `https://` URLs.
2. **`BreadcrumbList`:** Emitted on detail/landing pages mirroring visible breadcrumb hierarchy.
3. **`Service` / `ProfessionalService`:** Linked to `@id: https://visualvibemedia.in/#organization` on published Service pages.
4. **`CreativeWork`:** Linked to public non-confidential Portfolio case studies.
5. **`VideoObject`:** Emitted strictly when safe embed/video URL, title, and public media thumbnail exist.
6. **`FAQPage`:** Emitted exclusively for visible published FAQ collections.

## Security & Escaping
Arbitrary raw HTML or admin-entered `<script>` tags are never accepted; `StructuredDataBuilder` returns typed PHP arrays serialized via `PageHead` (`resources/js/components/public/page-head.tsx`) with `<` escaped as `\u003c`.
