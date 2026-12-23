# SEO Metadata Resolver

**Service:** `App\Services\Seo\SeoMetadataResolver::resolve()`  
**Head Component:** `resources/js/components/public/page-head.tsx`

## Precedence Hierarchy
For every public Inertia response and admin SEO preview, metadata resolves in this strict order:

1. **Explicit published revision snapshot metadata** (`$seoSnap`) — or explicit working metadata (`$liveSeo`) when computing admin previews.
2. **Approved entity-specific content title / excerpt / short description** (`$contentTitle`, `$contentDescription`).
3. **Controlled content-type title template** (`seo.title_templates` from settings) using allowlisted placeholders without duplicating `| Visual Vibe Media` when already present.
4. **Approved global SEO website defaults** (`seo.default_title`, `seo.default_description`, `branding.default_social_image`).
5. **Safe application-level fallback** (`app.name`, canonical base URL).

## Social Image & Robots Safety
- `resolvePublicShareImage()` only resolves a `MediaAsset` when `visibility === Public` and `asset_status === Active` (`isPubliclyDeliverable()`). Private/pending assets resolve to `null`.
- `robots_index` resolves `true` ONLY when `$forceNoindex === false`, `app()->isProduction() === true`, `seo.allow_indexing === true`, `$robotsMode !== RobotsMode::Noindex`, and `$recordAllowsIndex === true`.
- Emits Open Graph (`og:title`, `og:description`, `og:url`, `og:type`, `og:site_name`, `og:locale`, image dimensions/alt), Twitter Cards (`twitter:card`, `twitter:title`, `twitter:description`, optional `twitter:site`, image), Google/Bing verification meta tags, and XSS-safe escaped JSON-LD scripts (`<` escaped as `\u003c`).
