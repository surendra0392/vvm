# SEO Title Templates

**Configuration Setting:** `seo.title_templates` (object, stored in `settings`, editable on `/admin/seo/defaults`)  
**Brand Separator & Suffix:** `seo.brand_name` (`Visual Vibe Media`), `seo.title_separator` (` | `)

## Supported Content-Type Templates & Placeholders
| Template Key | Default Pattern | Allowlisted Placeholders |
| --- | --- | --- |
| `page` | `{page_title} \| {brand_name}` | `{page_title}`, `{brand_name}` |
| `service` | `{service_name} \| {brand_name}` | `{service_name}`, `{brand_name}` |
| `industry` | `{industry_name} — Creative & Media Solutions \| {brand_name}` | `{industry_name}`, `{brand_name}` |
| `portfolio` | `{project_title} \| Our Work \| {brand_name}` | `{project_title}`, `{brand_name}` |
| `film_promotions` | `Film & Entertainment Promotions \| {brand_name}` | `{brand_name}` |
| `legal` | `{page_title} \| {brand_name}` | `{page_title}`, `{brand_name}` |

## Duplicate Brand Suffix Guard
Before and after placeholder substitution, `SeoMetadataResolver::applyTemplate()` checks whether the rendered string or base content title already contains `seo.brand_name` (case-insensitive). If present, trailing separator + brand tokens are collapsed rather than producing `About Visual Vibe Media | Visual Vibe Media`.
