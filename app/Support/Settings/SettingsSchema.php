<?php

namespace App\Support\Settings;

use App\Enums\Priority;
use App\Enums\SettingGroup;
use App\Enums\SettingType;

/**
 * Authoritative registry of supported grouped global website settings.
 * Prevents arbitrary unvalidated setting keys or secret exposure to public bundles.
 */
final class SettingsSchema
{
    /**
     * @return array<string, array<string, array{
     *   type: SettingType,
     *   public: bool,
     *   permission: string,
     *   sensitive?: bool,
     *   description: string,
     *   editable?: bool
     * }>>
     */
    public static function definitions(): array
    {
        return [
            SettingGroup::Company->value => [
                'name' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Primary brand display name'],
                'legal_name' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Confirmed legal entity name when approved'],
                'tagline' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Brand tagline displayed across headers and footers'],
                'description' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Concise approved agency summary'],
                'website_url' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'sensitive' => true, 'description' => 'Canonical HTTPS website URL'],
                'primary_email' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Primary public contact email'],
                'phone_number' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Confirmed public telephone number'],
                'whatsapp_number' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Confirmed WhatsApp Business telephone number'],
                'whatsapp_default_message' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Optional generic greeting prefill for WhatsApp links'],
                'office_address' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Confirmed studio/office street address'],
                'country' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Confirmed country'],
                'state' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Confirmed state/region'],
                'city' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Confirmed city'],
                'postal_code' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Confirmed postal code'],
                'business_hours' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Confirmed business operating hours'],
                'map_url' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Verified HTTPS map link'],
            ],
            SettingGroup::Branding->value => [
                'primary_logo' => ['type' => SettingType::MediaAsset, 'public' => true, 'permission' => 'settings.branding.update', 'description' => 'Primary dark-surface logo asset'],
                'alternate_logo' => ['type' => SettingType::MediaAsset, 'public' => true, 'permission' => 'settings.branding.update', 'description' => 'Alternate light-surface logo asset'],
                'dark_logo' => ['type' => SettingType::MediaAsset, 'public' => true, 'permission' => 'settings.branding.update', 'description' => 'Explicit dark logo variant'],
                'horizontal_logo' => ['type' => SettingType::MediaAsset, 'public' => true, 'permission' => 'settings.branding.update', 'description' => 'Wide header logo variant'],
                'brand_symbol' => ['type' => SettingType::MediaAsset, 'public' => true, 'permission' => 'settings.branding.update', 'description' => 'Monogram or brand emblem'],
                'footer_logo' => ['type' => SettingType::MediaAsset, 'public' => true, 'permission' => 'settings.branding.update', 'description' => 'Footer logo asset'],
                'email_logo' => ['type' => SettingType::MediaAsset, 'public' => true, 'permission' => 'settings.branding.update', 'description' => 'Transactional email header logo'],
                'favicon' => ['type' => SettingType::MediaAsset, 'public' => true, 'permission' => 'settings.branding.update', 'description' => 'Browser favicon asset'],
                'default_social_image' => ['type' => SettingType::MediaAsset, 'public' => true, 'permission' => 'settings.branding.update', 'description' => 'Global fallback Open Graph / social sharing image'],
                'colors' => ['type' => SettingType::Object, 'public' => true, 'permission' => 'settings.branding.update', 'editable' => false, 'description' => 'Approved locked brand palette tokens'],
                'typography' => ['type' => SettingType::Object, 'public' => true, 'permission' => 'settings.branding.update', 'editable' => false, 'description' => 'Approved Montserrat & Poppins typography tokens'],
            ],
            SettingGroup::SocialMedia->value => [
                'instagram' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Verified Instagram profile URL'],
                'facebook' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Verified Facebook page URL'],
                'linkedin' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Verified LinkedIn company URL'],
                'youtube' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Verified YouTube channel URL'],
                'x' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Verified X / Twitter profile URL'],
            ],
            SettingGroup::Website->value => [
                'footer_brand_statement' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Short positioning copy displayed beneath the footer logo'],
                'footer_copyright' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Custom footer copyright notice'],
                'footer_cta_label' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Footer primary CTA button label'],
                'footer_cta_url' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.update', 'description' => 'Footer CTA internal destination'],
                'footer_section_order' => ['type' => SettingType::Array, 'public' => true, 'permission' => 'settings.update', 'description' => 'Ordered list of footer columns (brand, explore, services, contact)'],
                'default_page_configuration' => ['type' => SettingType::Object, 'public' => false, 'permission' => 'settings.update', 'description' => 'Default CMS layout configuration'],
                'cta_defaults' => ['type' => SettingType::Object, 'public' => false, 'permission' => 'settings.update', 'description' => 'Default public CTA settings'],
                'maintenance_presentation' => ['type' => SettingType::Object, 'public' => false, 'permission' => 'settings.system.update', 'description' => 'Safe maintenance banner/state metadata'],
                'general_display' => ['type' => SettingType::Object, 'public' => false, 'permission' => 'settings.update', 'description' => 'General display defaults'],
            ],
            SettingGroup::Seo->value => [
                'default_title' => ['type' => SettingType::String, 'public' => true, 'permission' => 'seo.update', 'description' => 'Global fallback meta title'],
                'default_description' => ['type' => SettingType::String, 'public' => true, 'permission' => 'seo.update', 'description' => 'Global fallback meta description'],
                'brand_name' => ['type' => SettingType::String, 'public' => true, 'permission' => 'seo.update', 'description' => 'Brand suffix used in title templates'],
                'title_separator' => ['type' => SettingType::String, 'public' => true, 'permission' => 'seo.update', 'description' => 'Separator between content title and brand name'],
                'title_templates' => ['type' => SettingType::Object, 'public' => false, 'permission' => 'seo.update', 'description' => 'Controlled title template patterns using safe placeholders'],
                'default_social_metadata' => ['type' => SettingType::Object, 'public' => true, 'permission' => 'seo.update', 'description' => 'Global Open Graph / Twitter card defaults'],
                'allow_indexing' => ['type' => SettingType::Boolean, 'public' => false, 'permission' => 'seo.indexing.manage', 'sensitive' => true, 'description' => 'Master production search engine indexing release gate'],
                'organization_structured_data' => ['type' => SettingType::Object, 'public' => false, 'permission' => 'seo.update', 'description' => 'Typed Schema.org JSON-LD eligibility toggles'],
                'google_site_verification' => ['type' => SettingType::String, 'public' => true, 'permission' => 'seo.update', 'sensitive' => true, 'description' => 'Google Search Console verification token'],
                'bing_site_verification' => ['type' => SettingType::String, 'public' => true, 'permission' => 'seo.update', 'sensitive' => true, 'description' => 'Bing Webmaster Tools verification token'],
                'robots_custom_rules' => ['type' => SettingType::String, 'public' => false, 'permission' => 'seo.indexing.manage', 'sensitive' => true, 'description' => 'Optional controlled robots.txt Allow/Disallow lines for production'],
            ],
            SettingGroup::Enquiries->value => [
                'recipient_email' => ['type' => SettingType::String, 'public' => false, 'permission' => 'settings.notifications.update', 'sensitive' => true, 'description' => 'Internal enquiry notification routing email'],
                'sender_name' => ['type' => SettingType::String, 'public' => false, 'permission' => 'settings.notifications.update', 'description' => 'Approved outbound email sender display name'],
                'sender_email' => ['type' => SettingType::String, 'public' => false, 'permission' => 'settings.notifications.update', 'sensitive' => true, 'description' => 'Approved outbound email identity'],
                'reply_to_email' => ['type' => SettingType::String, 'public' => false, 'permission' => 'settings.notifications.update', 'description' => 'Public Reply-To email address'],
                'customer_acknowledgement_enabled' => ['type' => SettingType::Boolean, 'public' => false, 'permission' => 'settings.notifications.update', 'description' => 'Whether queued acknowledgement emails are sent to prospective customers'],
                'admin_alert_enabled' => ['type' => SettingType::Boolean, 'public' => false, 'permission' => 'settings.notifications.update', 'description' => 'Whether queued email alerts are sent to internal recipients'],
                'notification_preferences' => ['type' => SettingType::Object, 'public' => false, 'permission' => 'settings.notifications.update', 'description' => 'Per-event notification toggles'],
                'default_priority' => ['type' => SettingType::String, 'public' => false, 'permission' => 'settings.update', 'description' => 'Initial internal lead priority assignment'],
                'public_form_configuration' => ['type' => SettingType::Object, 'public' => false, 'permission' => 'settings.update', 'description' => 'Controlled Contact form labels, enabled types, budgets and timelines'],
                'consent_version' => ['type' => SettingType::String, 'public' => false, 'permission' => 'settings.privacy.update', 'description' => 'Fallback consent version identifier when Privacy Policy is draft'],
            ],
            SettingGroup::Analytics->value => [
                'enabled' => ['type' => SettingType::Boolean, 'public' => false, 'permission' => 'settings.analytics.update', 'sensitive' => true, 'description' => 'Master toggle enabling optional client-side analytics'],
                'require_consent' => ['type' => SettingType::Boolean, 'public' => false, 'permission' => 'settings.analytics.update', 'sensitive' => true, 'description' => 'Enforce visitor consent before initializing analytics providers'],
                'google_analytics_measurement_id' => ['type' => SettingType::String, 'public' => false, 'permission' => 'settings.analytics.update', 'sensitive' => true, 'description' => 'GA4 Measurement ID (G-XXXXXXXXXX)'],
                'google_tag_manager_container_id' => ['type' => SettingType::String, 'public' => false, 'permission' => 'settings.analytics.update', 'sensitive' => true, 'description' => 'Google Tag Manager Container ID (GTM-XXXXXXX; Super Admin only)'],
                'meta_pixel_id' => ['type' => SettingType::String, 'public' => false, 'permission' => 'settings.analytics.update', 'sensitive' => true, 'description' => 'Numeric Meta Pixel ID when authorized'],
                'allowed_events' => ['type' => SettingType::Array, 'public' => false, 'permission' => 'settings.analytics.update', 'description' => 'Allowlisted privacy-safe public analytics events'],
            ],
            SettingGroup::Privacy->value => [
                'consent_banner_enabled' => ['type' => SettingType::Boolean, 'public' => true, 'permission' => 'settings.privacy.update', 'description' => 'Show accessible consent banner when optional tracking/preferences are enabled'],
                'consent_version' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.privacy.update', 'description' => 'Consent policy configuration version stored alongside user preferences'],
                'require_published_privacy_policy_in_production' => ['type' => SettingType::Boolean, 'public' => false, 'permission' => 'settings.privacy.update', 'sensitive' => true, 'description' => 'Block public enquiry submission in production if Privacy Policy is not published'],
                'banner_heading' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.privacy.update', 'description' => 'Consent banner heading'],
                'banner_description' => ['type' => SettingType::String, 'public' => true, 'permission' => 'settings.privacy.update', 'description' => 'Consent banner concise explanation'],
                'categories' => ['type' => SettingType::Object, 'public' => true, 'permission' => 'settings.privacy.update', 'description' => 'Preference category definitions (necessary, preferences, analytics, marketing)'],
            ],
            SettingGroup::System->value => [
                'maintenance_notice_enabled' => ['type' => SettingType::Boolean, 'public' => false, 'permission' => 'settings.system.update', 'sensitive' => true, 'description' => 'Optional maintenance notice banner flag'],
                'sitemap_auto_regenerate' => ['type' => SettingType::Boolean, 'public' => false, 'permission' => 'settings.system.update', 'description' => 'Invalidate cached sitemap immediately on publication changes'],
            ],
        ];
    }

    public static function has(string $group, string $key): bool
    {
        return isset(self::definitions()[$group][$key]);
    }

    /**
     * @return array{
     *   type: SettingType,
     *   public: bool,
     *   permission: string,
     *   sensitive?: bool,
     *   description: string,
     *   editable?: bool
     * }|null
     */
    public static function definition(string $group, string $key): ?array
    {
        return self::definitions()[$group][$key] ?? null;
    }

    /** @return list<string> */
    public static function allowedPriorityValues(): array
    {
        return array_map(static fn (Priority $p): string => $p->value, Priority::cases());
    }
}
