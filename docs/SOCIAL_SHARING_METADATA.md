# Social Sharing Metadata (Open Graph & Twitter Cards)

**Resolver:** `App\Services\Seo\SeoMetadataResolver`  
**Defaults:** `seo.default_social_metadata`, `branding.default_social_image`  
**Preview Components:** `resources/js/components/admin/seo/{SearchResultPreview,SocialSharePreview}.tsx`

## Per-Entity & Global Fields
- Per-entity overrides in `seo_metadata`: `og_title`, `og_description`, `og_image_media_asset_id`, `twitter_card_type` (`summary` or `summary_large_image`), `twitter_title`, `twitter_description`, `twitter_image_media_asset_id`.
- Global defaults on `/admin/seo/defaults`: `default_share_title`, `default_share_description`, `og_locale` (`en_IN`), `twitter_card_type`, optional `twitter_site`, and `branding.default_social_image` chosen via MediaPicker.
- **Asset Eligibility:** `SeoMetadataController::update()` and `SeoMetadataResolver::resolvePublicShareImage()` reject private, pending, or archived assets so confidential/source files can never leak as Open Graph images.
- **Live Admin Previews:** Metadata Editor (`edit.tsx`) and SEO Defaults (`defaults.tsx`) render Google SERP and Open Graph / Twitter Card previews using effective precedence while clarifying draft vs published status.
