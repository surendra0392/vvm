# Legal Page Architecture

**Routes (`routes/public.php`):** `GET /privacy-policy` (`public.privacy-policy`), `GET /terms-and-conditions` (`public.terms-and-conditions`), `GET /pages/{slug}` (`public.pages.show`)  
**Resolver:** `App\Services\PublicContent\PublicLegalResolver`  
**Controllers:** `LegalPublicController`, `CustomPagePublicController`, `PagePreviewController::legalPreview()`  
**Frontend:** `resources/js/pages/public/legal/show.tsx`, `custom/show.tsx`, `resources/js/components/public/legal/LegalPageComposition.tsx`

## Strict Publication & Approval Isolation
- `Phase09pSettingsAndLegalSeeder` populates structured draft sections for `privacy-policy` (`page_type = legal`, 5 draft sections) and `terms-and-conditions` (`page_type = legal`, 3 draft sections) marked clearly for legal review and keeps **both strictly in `draft`** (`published_revision_id = null`).
- Until published through approved editorial workflow (`PublicationService`), `GET /privacy-policy` and `GET /terms-and-conditions` return HTTP `404` and stay excluded from `publicSite.navigation.footer_legal` availability and `/sitemap.xml`.
- Authorized administrators inspect drafts cleanly via `GET /admin/pages/{page}/preview` (`noindex, nofollow`).
- `LegalPageComposition` renders dark editorial hero (`h1`, Asia/Kolkata published date, immutable revision tag), narrow container Table of Contents anchor links, AST-sanitized `RichTextRenderer` sections, confirmed email CTA, and single `<PublicLayout>` shell.
