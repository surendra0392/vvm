# Published Slug Change & Automatic Redirect Workflow

**Integration:** `App\Services\Editorial\PublicationService::publish()` -> `App\Services\Seo\RedirectService::recordPublishedSlugChange()`

## Lifecycle Guarantees
1. **Working-Draft Isolation:** Editing an entity's slug in a working draft NEVER creates a public redirect (`RedirectService::recordPublishedSlugChange()` is only invoked inside `PublicationService::publish()`).
2. **Published Slug Comparison:** During atomic publication, `PublicationService` compares the previous published revision snapshot's `attributes.slug` (mapping paths via `CanonicalUrlResolver::pathForSlug()`) against the newly published revision's canonical path.
3. **Automatic `301` Creation:** When a previously published entity (`Page`, `Service`, `Industry`, or `PortfolioProject`) changes slug on publication:
   - Any inverse loop (`newPath -> oldPath`) is automatically cleaned up.
   - An active `301` redirect `oldPath -> newPath` is created or updated with audit entry `AuditEvent::RecordUpdated` / `RecordCreated`.
   - Sitemap and redirect caches invalidate post-commit.
4. **Canonical Protection:** Reserved paths (`/`, `/admin`, `/film-promotions`, etc.) are guarded against unsafe overrides.
