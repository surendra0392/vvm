# Settings Schema Reference

Authoritative grouped settings keys registered in `App\Support\Settings\SettingsSchema`:

| Group | Keys & Types | Public (`Setting::PUBLIC_KEYS`) | Required Permission |
| --- | --- | --- | --- |
| `company` | `name`, `legal_name`, `tagline`, `description`, `website_url`, `primary_email`, `phone_number`, `whatsapp_number`, `whatsapp_default_message`, `office_address`, `country`, `state`, `city`, `postal_code`, `business_hours`, `map_url` (`string`) | Yes | `settings.update` |
| `branding` | `primary_logo`, `alternate_logo`, `dark_logo`, `horizontal_logo`, `brand_symbol`, `footer_logo`, `email_logo`, `favicon`, `default_social_image` (`media_asset`); `colors`, `typography` (`object`, read-only `editable: false`) | Yes | `settings.branding.update` |
| `social_media` | `instagram`, `facebook`, `linkedin`, `youtube`, `x` (`string`, verified HTTPS only) | Yes | `settings.update` |
| `website` | `footer_brand_statement`, `footer_copyright`, `footer_cta_label`, `footer_cta_url` (`string`), `footer_section_order` (`array`); internal `default_page_configuration`, `cta_defaults`, `maintenance_presentation`, `general_display` | Mixed (`footer_*` public) | `settings.update` / `settings.system.update` |
| `seo` | `default_title`, `default_description`, `brand_name`, `title_separator`, `google_site_verification`, `bing_site_verification`, `default_social_metadata`; internal `title_templates`, `allow_indexing`, `organization_structured_data`, `robots_custom_rules` | Split | `seo.update` / `seo.indexing.manage` |
| `enquiries` | `recipient_email`, `sender_name`, `sender_email`, `reply_to_email`, `customer_acknowledgement_enabled`, `admin_alert_enabled`, `notification_preferences`, `default_priority`, `public_form_configuration`, `consent_version` | **Private** (`consent_version` internal fallback) | `settings.notifications.update` / `settings.update` / `settings.privacy.update` |
| `analytics` | `enabled`, `require_consent`, `google_analytics_measurement_id`, `google_tag_manager_container_id`, `meta_pixel_id`, `allowed_events` | Controlled projection via `publicAnalyticsConfig()` | `settings.analytics.update` (GTM: Super Admin only) |
| `privacy` | `consent_banner_enabled`, `consent_version`, `banner_heading`, `banner_description`, `categories` (`object`); internal `require_published_privacy_policy_in_production` | Banner fields public; gate private | `settings.privacy.update` |
| `system` | `maintenance_notice_enabled`, `sitemap_auto_regenerate` (`boolean`) | **Private** | `settings.system.update` |
