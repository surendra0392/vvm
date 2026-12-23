<?php

namespace Database\Seeders;

use App\Enums\PublicationStatus;
use App\Enums\RobotsMode;
use App\Enums\SectionType;
use App\Enums\Theme;
use App\Models\Page;
use App\Models\SeoMetadata;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class Phase09pSettingsAndLegalSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $settings = [
                'company' => [
                    'legal_name' => ['string', null, true],
                    'whatsapp_default_message' => ['string', null, true],
                    'country' => ['string', null, true],
                    'state' => ['string', null, true],
                    'city' => ['string', null, true],
                    'postal_code' => ['string', null, true],
                    'map_url' => ['string', null, true],
                ],
                'branding' => [
                    'dark_logo' => ['media_asset', null, true],
                    'horizontal_logo' => ['media_asset', null, true],
                    'brand_symbol' => ['media_asset', null, true],
                    'email_logo' => ['media_asset', null, true],
                ],
                'website' => [
                    'footer_brand_statement' => ['string', 'Multidisciplinary creative, digital marketing, media production, and film promotions agency.', true],
                    'footer_cta_label' => ['string', 'Start a Project', true],
                    'footer_cta_url' => ['string', '/contact', true],
                    'footer_section_order' => ['array', ['brand', 'explore', 'services', 'contact'], true],
                ],
                'seo' => [
                    'brand_name' => ['string', 'Visual Vibe Media', true],
                    'title_separator' => ['string', ' | ', true],
                    'default_social_metadata' => ['object', [
                        'twitter_card_type' => 'summary_large_image',
                        'twitter_site' => null,
                        'og_locale' => 'en_IN',
                        'default_share_title' => 'Visual Vibe Media | Digital Marketing, Creative Media & Film Promotions',
                        'default_share_description' => 'Visual Vibe Media brings digital marketing, creative branding, media production and film promotions together to help brands connect with their audiences.',
                    ], true],
                    'title_templates' => ['object', [
                        'page' => '{page_title} | {brand_name}',
                        'service' => '{service_name} | {brand_name}',
                        'industry' => '{industry_name} — Creative & Media Solutions | {brand_name}',
                        'portfolio' => '{project_title} | Our Work | {brand_name}',
                        'film_promotions' => 'Film & Entertainment Promotions | {brand_name}',
                        'legal' => '{page_title} | {brand_name}',
                    ], false],
                    'organization_structured_data' => ['object', [
                        'enable_organization' => true,
                        'enable_website' => true,
                        'enable_breadcrumbs' => true,
                        'enable_services' => true,
                        'enable_creative_work' => true,
                        'enable_video' => true,
                        'enable_faq' => true,
                        'include_phone' => false,
                        'include_address' => false,
                    ], false],
                    'google_site_verification' => ['string', null, true],
                    'bing_site_verification' => ['string', null, true],
                    'robots_custom_rules' => ['string', null, false],
                ],
                'enquiries' => [
                    'sender_name' => ['string', 'Visual Vibe Media', false],
                    'sender_email' => ['string', 'info@visualvibemedia.in', false],
                    'reply_to_email' => ['string', 'info@visualvibemedia.in', false],
                    'customer_acknowledgement_enabled' => ['boolean', true, false],
                    'admin_alert_enabled' => ['boolean', true, false],
                ],
                'analytics' => [
                    'enabled' => ['boolean', false, false],
                    'require_consent' => ['boolean', true, false],
                    'meta_pixel_id' => ['string', null, false],
                    'allowed_events' => ['array', [
                        'page_view',
                        'service_detail_view',
                        'industry_detail_view',
                        'portfolio_project_view',
                        'film_promotions_view',
                        'enquiry_cta_click',
                        'enquiry_form_start',
                        'enquiry_submission_success',
                        'contact_email_click',
                        'contact_phone_click',
                        'whatsapp_contact_click',
                    ], false],
                ],
                'privacy' => [
                    'consent_banner_enabled' => ['boolean', false, true],
                    'consent_version' => ['string', '2026-12-draft-v1', true],
                    'require_published_privacy_policy_in_production' => ['boolean', true, false],
                    'banner_heading' => ['string', 'Your Privacy & Cookie Preferences', true],
                    'banner_description' => ['string', 'We use strictly necessary storage to operate secure enquiry sessions. Optional analytics remain disabled unless you consent.', true],
                    'categories' => ['object', [
                        'necessary' => ['label' => 'Strictly Necessary', 'description' => 'Required for security tokens, session integrity, and enquiry forms.', 'locked' => true],
                        'preferences' => ['label' => 'Preferences', 'description' => 'Remembers interface choices across visits.', 'locked' => false],
                        'analytics' => ['label' => 'Analytics', 'description' => 'Privacy-conscious aggregate measurement when authorized and enabled.', 'locked' => false],
                        'marketing' => ['label' => 'Marketing', 'description' => 'Optional attribution pixels when explicitly authorized.', 'locked' => false],
                    ], true],
                ],
                'system' => [
                    'maintenance_notice_enabled' => ['boolean', false, false],
                    'sitemap_auto_regenerate' => ['boolean', true, false],
                ],
            ];

            foreach ($settings as $group => $entries) {
                foreach ($entries as $key => [$type, $value, $public]) {
                    Setting::firstOrCreate(
                        ['group' => $group, 'key' => $key],
                        [
                            'value_type' => $type,
                            'value' => $value,
                            'is_public' => $public,
                            'is_editable' => true,
                        ],
                    );
                }
            }

            // Preserve empty null defaults safely without overwriting admin edits.
            $seoDefaultTitle = Setting::query()->where('group', 'seo')->where('key', 'default_title')->first();
            if ($seoDefaultTitle !== null && $seoDefaultTitle->value === 'Visual Vibe Media' && $seoDefaultTitle->updated_by_admin_id === null) {
                $seoDefaultTitle->update(['value' => 'Visual Vibe Media | Digital Marketing, Creative Media & Film Promotions', 'is_public' => true]);
            }

            $seoDefaultDesc = Setting::query()->where('group', 'seo')->where('key', 'default_description')->first();
            if ($seoDefaultDesc !== null && $seoDefaultDesc->value === null && $seoDefaultDesc->updated_by_admin_id === null) {
                $seoDefaultDesc->update([
                    'value' => 'Visual Vibe Media brings digital marketing, creative branding, media production and film promotions together to help brands connect with their audiences.',
                    'is_public' => true,
                ]);
            }

            foreach (['default_title', 'default_description', 'default_social_metadata'] as $seoPublicKey) {
                Setting::query()->where('group', 'seo')->where('key', $seoPublicKey)->update(['is_public' => true]);
            }

            $this->seedDraftLegalSections();
            $this->normalizeLegacyPrePhase09pRobotsDefaults();
        });
    }

    /**
     * Upgrade pre-Phase 09P seeder rows (HomepageSeeder / PublicCatalogSeeder) that initialized
     * robots_index=false, robots_follow=false, include_in_sitemap=true, robots_mode=inherit before
     * the global seo.allow_indexing release gate and environment X-Robots-Tag existed.
     */
    private function normalizeLegacyPrePhase09pRobotsDefaults(): void
    {
        SeoMetadata::query()
            ->where('robots_mode', RobotsMode::Inherit->value)
            ->where('include_in_sitemap', true)
            ->where('robots_index', false)
            ->where('robots_follow', false)
            ->update([
                'robots_index' => true,
                'robots_follow' => true,
            ]);
    }

    private function seedDraftLegalSections(): void
    {
        $privacyPage = Page::query()->where('slug', 'privacy-policy')->first();
        if ($privacyPage !== null && $privacyPage->sections()->count() === 0) {
            $privacySections = [
                [
                    'section_key' => 'legal-overview',
                    'eyebrow' => 'Draft Legal Template — Requires Legal Review',
                    'heading' => '1. Business Identity & Notice Overview',
                    'description' => 'Visual Vibe Media (https://visualvibemedia.in/, contact: info@visualvibemedia.in).',
                    'body' => '<p><strong>Draft status notice:</strong> This document is a structured draft template prepared for legal review prior to public publication. Visual Vibe Media operates digital marketing, creative branding, media production, and film promotion services and can be reached at <a href="mailto:info@visualvibemedia.in">info@visualvibemedia.in</a>.</p>',
                ],
                [
                    'section_key' => 'information-collected',
                    'heading' => '2. Information Collected Through Enquiries',
                    'body' => '<p>When you submit a public enquiry on our website, we collect the contact details, project objectives, campaign specifications, and privacy acknowledgement timestamp you choose to provide so our team can evaluate and respond to your request.</p>',
                ],
                [
                    'section_key' => 'processing-and-crm',
                    'heading' => '3. Purposes, Legal Grounds & CRM Processing',
                    'body' => '<p>Enquiry records are processed in our internal Customer Relationship Management (CRM) system solely to respond to prospective client enquiries, prepare project proposals, coordinate follow-ups, and maintain communication history in accordance with applicable Indian data protection obligations.</p>',
                ],
                [
                    'section_key' => 'cookies-analytics-providers',
                    'heading' => '4. Cookies, Email Communications & Third-Party Service Providers',
                    'body' => '<p>Strictly necessary session cookies protect enquiry forms and CSRF security. Optional analytics or marketing scripts do not load without explicit visitor consent when enabled. Transactional acknowledgement emails are dispatched strictly for confirmed enquiries.</p>',
                ],
                [
                    'section_key' => 'retention-security-rights',
                    'heading' => '5. Data Retention, Security Practices, User Rights & Updates',
                    'body' => '<p>Access to CRM records and confidential project or film campaign briefs is restricted to authorized Visual Vibe Media personnel. You may request access, correction, or deletion review of your enquiry records by emailing <a href="mailto:info@visualvibemedia.in">info@visualvibemedia.in</a>. Retention durations and policy updates should be finalized with legal counsel before publication.</p>',
                ],
            ];

            $this->insertSections($privacyPage, $privacySections);

            SeoMetadata::firstOrCreate(
                ['seoable_type' => 'page', 'seoable_id' => $privacyPage->id],
                [
                    'meta_title' => 'Privacy Policy | Visual Vibe Media',
                    'meta_description' => 'Privacy practices and enquiry data handling information for Visual Vibe Media.',
                    'robots_index' => true,
                    'robots_follow' => true,
                    'robots_mode' => 'inherit',
                    'include_in_sitemap' => true,
                ],
            );
        }

        $termsPage = Page::query()->where('slug', 'terms-and-conditions')->first();
        if ($termsPage !== null && $termsPage->sections()->count() === 0) {
            $termsSections = [
                [
                    'section_key' => 'terms-usage',
                    'eyebrow' => 'Draft Legal Template — Requires Legal Review',
                    'heading' => '1. Website Usage & Intellectual Property',
                    'description' => 'General terms governing informational use of https://visualvibemedia.in/.',
                    'body' => '<p><strong>Draft status notice:</strong> This document is a structured draft template prepared for legal review prior to public publication. All website copy, visual assets, photography, and creative showcase materials displayed on visualvibemedia.in remain the intellectual property of Visual Vibe Media or its respective licensed partners unless explicitly stated otherwise.</p>',
                ],
                [
                    'section_key' => 'enquiries-and-proposals',
                    'heading' => '2. Enquiry Submissions, Commercial Proposals & Client Agreements',
                    'body' => '<p>Submitting an enquiry through this website or receiving an introductory response does not create a binding agency retainer, campaign guarantee, or commercial contract. All project deliverables, timelines, fees, and rights assignments are governed exclusively by separate written client service agreements executed by authorized signatories.</p>',
                ],
                [
                    'section_key' => 'links-limitations-contact',
                    'heading' => '3. Third-Party Links, Information Accuracy & Contact',
                    'body' => '<p>Website content is provided for general informational purposes and may reference third-party platforms outside our control. Applicable governing jurisdiction, liability limitations, and commercial clauses must be finalized by legal counsel prior to publication. Questions may be directed to <a href="mailto:info@visualvibemedia.in">info@visualvibemedia.in</a>.</p>',
                ],
            ];

            $this->insertSections($termsPage, $termsSections);

            SeoMetadata::firstOrCreate(
                ['seoable_type' => 'page', 'seoable_id' => $termsPage->id],
                [
                    'meta_title' => 'Terms & Conditions | Visual Vibe Media',
                    'meta_description' => 'General website terms of use for Visual Vibe Media.',
                    'robots_index' => true,
                    'robots_follow' => true,
                    'robots_mode' => 'inherit',
                    'include_in_sitemap' => true,
                ],
            );
        }

        // Preserve strict draft safety on unapproved legal pages.
        Page::query()
            ->whereIn('slug', ['privacy-policy', 'terms-and-conditions'])
            ->whereNull('published_revision_id')
            ->update(['status' => PublicationStatus::Draft->value]);
    }

    /** @param list<array<string, string>> $sections */
    private function insertSections(Page $page, array $sections): void
    {
        foreach ($sections as $idx => $sec) {
            $page->sections()->create([
                'section_key' => $sec['section_key'],
                'section_type' => SectionType::CustomStructured,
                'internal_label' => $sec['heading'],
                'eyebrow' => $sec['eyebrow'] ?? null,
                'heading' => $sec['heading'],
                'description' => $sec['description'] ?? null,
                'body' => $sec['body'],
                'layout_variant' => 'legal-section',
                'theme_variant' => Theme::Light,
                'sort_order' => $idx + 1,
                'is_enabled' => true,
            ]);
        }
    }
}
