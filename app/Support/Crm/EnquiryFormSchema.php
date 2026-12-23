<?php

namespace App\Support\Crm;

use App\Enums\CampaignStage;
use App\Enums\EnquiryType;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Authoritative controlled option catalogs, budget qualification bounds,
 * and enquiry type mappings shared across public form delivery, server validation, and CRM presentation.
 */
final class EnquiryFormSchema
{
    /** @var list<string> */
    public const array VISITOR_TYPE_KEYS = [
        'general',
        'service',
        'film_promotion',
        'business_partnership',
    ];

    /** @return array<string, mixed> */
    public static function defaultStoredConfiguration(): array
    {
        return [
            'enabled' => true,
            'visible_enquiry_types' => self::VISITOR_TYPE_KEYS,
            'default_type' => 'general',
            'allow_multiple_services' => true,
            'section_heading' => 'Start Your Project Enquiry',
            'section_intro' => 'Select your enquiry category and share the details below so our team can respond thoughtfully.',
        ];
    }

    /** @return list<array{value: string, label: string, description: string}> */
    public static function enquiryTypes(): array
    {
        return [
            [
                'value' => EnquiryType::General->value,
                'label' => 'General Enquiry',
                'description' => 'Questions about Visual Vibe Media or its services.',
            ],
            [
                'value' => EnquiryType::Service->value,
                'label' => 'Project / Service Enquiry',
                'description' => 'Discuss a digital marketing, creative, branding, media or business project.',
            ],
            [
                'value' => EnquiryType::FilmPromotion->value,
                'label' => 'Film Promotion Enquiry',
                'description' => 'Discuss pre-release, theatrical release or post-release marketing.',
            ],
            [
                'value' => EnquiryType::BusinessPartnership->value,
                'label' => 'Business / Partnership Enquiry',
                'description' => 'Discuss professional collaborations and business opportunities.',
            ],
        ];
    }

    public static function normalizeType(?string $raw): ?EnquiryType
    {
        if ($raw === null) {
            return null;
        }

        $normalized = strtolower(trim($raw));

        return match ($normalized) {
            'general' => EnquiryType::General,
            'service', 'project', 'project-enquiry', 'service-enquiry' => EnquiryType::Service,
            'film_promotion', 'film-promotion', 'film_promotions', 'film-promotions' => EnquiryType::FilmPromotion,
            'business_partnership', 'business-partnership', 'partnership' => EnquiryType::BusinessPartnership,
            default => EnquiryType::tryFrom($normalized),
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function generalSubjects(): array
    {
        return self::configuredOptionList('general_subjects', [
            ['value' => 'general_business', 'label' => 'General Business Enquiry'],
            ['value' => 'service_information', 'label' => 'Service Information'],
            ['value' => 'media_enquiry', 'label' => 'Media Enquiry'],
            ['value' => 'other', 'label' => 'Other'],
        ]);
    }

    /** @return list<array{value: string, label: string}> */
    public static function projectObjectives(): array
    {
        return self::configuredOptionList('project_objectives', [
            ['value' => 'build_brand_awareness', 'label' => 'Build Brand Awareness'],
            ['value' => 'generate_enquiries', 'label' => 'Generate Business Enquiries'],
            ['value' => 'develop_brand_identity', 'label' => 'Develop a Brand Identity'],
            ['value' => 'create_promotional_content', 'label' => 'Create Promotional Content'],
            ['value' => 'launch_product_service', 'label' => 'Launch a Product or Service'],
            ['value' => 'improve_digital_presence', 'label' => 'Improve Digital Presence'],
            ['value' => 'plan_advertising_campaign', 'label' => 'Plan an Advertising Campaign'],
            ['value' => 'produce_video_media', 'label' => 'Produce Video or Media Content'],
            ['value' => 'promote_event', 'label' => 'Promote an Event'],
            ['value' => 'other', 'label' => 'Other'],
        ]);
    }

    /** @return list<array{value: string, label: string, min: ?float, max: ?float, currency: string}> */
    public static function projectBudgetRanges(): array
    {
        return [
            ['value' => 'under_25k', 'label' => 'Under ₹25,000', 'min' => 0.0, 'max' => 24999.99, 'currency' => 'INR'],
            ['value' => '25k_50k', 'label' => '₹25,000 to under ₹50,000', 'min' => 25000.0, 'max' => 49999.99, 'currency' => 'INR'],
            ['value' => '50k_100k', 'label' => '₹50,000 to under ₹1,00,000', 'min' => 50000.0, 'max' => 99999.99, 'currency' => 'INR'],
            ['value' => '100k_250k', 'label' => '₹1,00,000 to under ₹2,50,000', 'min' => 100000.0, 'max' => 249999.99, 'currency' => 'INR'],
            ['value' => '250k_500k', 'label' => '₹2,50,000 to under ₹5,00,000', 'min' => 250000.0, 'max' => 499999.99, 'currency' => 'INR'],
            ['value' => '500k_plus', 'label' => '₹5,00,000 and above', 'min' => 500000.0, 'max' => null, 'currency' => 'INR'],
            ['value' => 'not_decided', 'label' => 'Not Decided / Discuss With Us', 'min' => null, 'max' => null, 'currency' => 'INR'],
        ];
    }

    /** @return list<array{value: string, label: string, min: ?float, max: ?float, currency: string}> */
    public static function filmBudgetRanges(): array
    {
        return [
            ['value' => 'under_50k', 'label' => 'Under ₹50,000', 'min' => 0.0, 'max' => 49999.99, 'currency' => 'INR'],
            ['value' => '50k_100k', 'label' => '₹50,000 to under ₹1,00,000', 'min' => 50000.0, 'max' => 99999.99, 'currency' => 'INR'],
            ['value' => '100k_250k', 'label' => '₹1,00,000 to under ₹2,50,000', 'min' => 100000.0, 'max' => 249999.99, 'currency' => 'INR'],
            ['value' => '250k_500k', 'label' => '₹2,50,000 to under ₹5,00,000', 'min' => 250000.0, 'max' => 499999.99, 'currency' => 'INR'],
            ['value' => '500k_1000k', 'label' => '₹5,00,000 to under ₹10,00,000', 'min' => 500000.0, 'max' => 999999.99, 'currency' => 'INR'],
            ['value' => '1000k_plus', 'label' => '₹10,00,000 and above', 'min' => 1000000.0, 'max' => null, 'currency' => 'INR'],
            ['value' => 'not_decided', 'label' => 'Not Decided / Discuss With Us', 'min' => null, 'max' => null, 'currency' => 'INR'],
        ];
    }

    /** @return list<array{value: string, label: string}> */
    public static function projectTimelines(): array
    {
        return self::configuredOptionList('project_timelines', [
            ['value' => 'asap', 'label' => 'As Soon As Possible'],
            ['value' => 'within_1_month', 'label' => 'Within One Month'],
            ['value' => '1_to_3_months', 'label' => 'Within One to Three Months'],
            ['value' => '3_to_6_months', 'label' => 'Within Three to Six Months'],
            ['value' => 'flexible', 'label' => 'Flexible / Not Decided'],
        ]);
    }

    /** @return list<array{value: string, label: string}> */
    public static function contactMethods(): array
    {
        return [
            ['value' => 'email', 'label' => 'Email'],
            ['value' => 'phone', 'label' => 'Telephone'],
            ['value' => 'whatsapp', 'label' => 'WhatsApp'],
        ];
    }

    /** @return list<array{value: string, label: string}> */
    public static function industryFallbacks(): array
    {
        return [
            ['value' => 'other', 'label' => 'Other'],
            ['value' => 'not_sure', 'label' => 'Not Sure Yet'],
        ];
    }

    /** @return list<array{value: string, label: string}> */
    public static function filmLanguages(): array
    {
        return self::configuredOptionList('film_languages', [
            ['value' => 'telugu', 'label' => 'Telugu'],
            ['value' => 'hindi', 'label' => 'Hindi'],
            ['value' => 'tamil', 'label' => 'Tamil'],
            ['value' => 'kannada', 'label' => 'Kannada'],
            ['value' => 'malayalam', 'label' => 'Malayalam'],
            ['value' => 'english', 'label' => 'English'],
            ['value' => 'multiple_languages', 'label' => 'Multiple Languages'],
            ['value' => 'other', 'label' => 'Other'],
            ['value' => 'not_decided', 'label' => 'Not Decided'],
        ]);
    }

    /** @return list<array{value: string, label: string}> */
    public static function filmGenres(): array
    {
        return [
            ['value' => 'action', 'label' => 'Action'],
            ['value' => 'drama', 'label' => 'Drama'],
            ['value' => 'comedy', 'label' => 'Comedy'],
            ['value' => 'romance', 'label' => 'Romance'],
            ['value' => 'thriller', 'label' => 'Thriller'],
            ['value' => 'horror', 'label' => 'Horror'],
            ['value' => 'family', 'label' => 'Family'],
            ['value' => 'documentary', 'label' => 'Documentary'],
            ['value' => 'animation', 'label' => 'Animation'],
            ['value' => 'other', 'label' => 'Other'],
            ['value' => 'not_disclosed', 'label' => 'Not Disclosed'],
        ];
    }

    /** @return list<array{value: string, label: string}> */
    public static function filmStatuses(): array
    {
        return [
            ['value' => 'pre_production', 'label' => 'Pre-Production'],
            ['value' => 'in_production', 'label' => 'In Production'],
            ['value' => 'post_production', 'label' => 'Post-Production'],
            ['value' => 'ready_for_release', 'label' => 'Ready for Release'],
            ['value' => 'released', 'label' => 'Released'],
            ['value' => 'not_disclosed', 'label' => 'Not Disclosed'],
        ];
    }

    /** @return list<array{value: string, label: string}> */
    public static function filmReleaseTypes(): array
    {
        return [
            ['value' => 'theatrical_release', 'label' => 'Theatrical Release'],
            ['value' => 'streaming_ott', 'label' => 'Streaming / OTT Release'],
            ['value' => 'festival_release', 'label' => 'Festival Release'],
            ['value' => 'multiple_channels', 'label' => 'Multiple Release Channels'],
            ['value' => 'not_decided', 'label' => 'Not Decided'],
            ['value' => 'other', 'label' => 'Other'],
        ];
    }

    /** @return list<array{value: string, label: string}> */
    public static function filmStages(): array
    {
        return [
            ['value' => CampaignStage::PreRelease->value, 'label' => 'Pre-Release Marketing'],
            ['value' => CampaignStage::TheatricalRelease->value, 'label' => 'Theatrical Release Promotions'],
            ['value' => CampaignStage::PostRelease->value, 'label' => 'Post-Release Marketing'],
            ['value' => 'full_lifecycle', 'label' => 'Complete Promotional Lifecycle'],
            ['value' => 'not_sure', 'label' => 'Not Sure Yet'],
        ];
    }

    /** @return array<string, list<array{value: string, label: string}>> */
    public static function filmRequirementsByGroup(): array
    {
        return [
            'pre_release' => [
                ['value' => 'film_promotion_strategy', 'label' => 'Film promotion strategy'],
                ['value' => 'first_look_promotions', 'label' => 'First-look promotions'],
                ['value' => 'poster_promotions', 'label' => 'Poster promotions'],
                ['value' => 'teaser_promotions', 'label' => 'Teaser promotions'],
                ['value' => 'trailer_promotions', 'label' => 'Trailer promotions'],
                ['value' => 'promotional_content_creation', 'label' => 'Promotional content creation'],
                ['value' => 'movie_digital_promotions', 'label' => 'Movie digital promotions'],
                ['value' => 'pre_release_publicity', 'label' => 'Pre-release publicity'],
                ['value' => 'influencer_campaign_planning', 'label' => 'Influencer campaign planning'],
            ],
            'theatrical_release' => [
                ['value' => 'theatrical_release_campaigns', 'label' => 'Theatrical release campaigns'],
                ['value' => 'release_day_digital_promotions', 'label' => 'Release-day digital promotions'],
                ['value' => 'audience_engagement', 'label' => 'Audience engagement'],
                ['value' => 'fan_engagement_activities', 'label' => 'Fan engagement activities'],
                ['value' => 'promotional_event_communication', 'label' => 'Promotional event communication'],
                ['value' => 'celebrity_promotions', 'label' => 'Celebrity promotions'],
                ['value' => 'influencer_collaborations', 'label' => 'Influencer collaborations'],
                ['value' => 'media_publicity', 'label' => 'Media publicity'],
            ],
            'post_release' => [
                ['value' => 'continued_digital_promotions', 'label' => 'Continued digital promotions'],
                ['value' => 'approved_audience_response_content', 'label' => 'Approved audience response content'],
                ['value' => 'promotional_interviews', 'label' => 'Promotional interviews'],
                ['value' => 'media_coverage_amplification', 'label' => 'Media coverage amplification'],
                ['value' => 'campaign_recap_content', 'label' => 'Campaign recap content'],
                ['value' => 'campaign_reporting', 'label' => 'Campaign reporting'],
            ],
            'cross_stage' => [
                ['value' => 'meme_marketing', 'label' => 'Meme Marketing'],
                ['value' => 'creative_designing_branding', 'label' => 'Creative Designing & Branding'],
                ['value' => 'video_production_content', 'label' => 'Video Production & Content Creation'],
                ['value' => 'public_relations_promotions', 'label' => 'Public Relations & Promotions'],
                ['value' => 'performance_marketing', 'label' => 'Performance Marketing'],
                ['value' => 'social_media_communication', 'label' => 'Social Media Communication'],
                ['value' => 'other_requirements', 'label' => 'Other Requirements'],
            ],
        ];
    }

    /** @return list<array{value: string, label: string}> */
    public static function collaborationTypes(): array
    {
        return self::configuredOptionList('collaboration_types', [
            ['value' => 'business_partnership', 'label' => 'Business Partnership'],
            ['value' => 'creative_collaboration', 'label' => 'Creative Collaboration'],
            ['value' => 'media_partnership', 'label' => 'Media Partnership'],
            ['value' => 'production_collaboration', 'label' => 'Production Collaboration'],
            ['value' => 'influencer_collaboration', 'label' => 'Influencer / Creator Collaboration'],
            ['value' => 'entertainment_collaboration', 'label' => 'Entertainment Industry Collaboration'],
            ['value' => 'other', 'label' => 'Other'],
        ]);
    }

    /** @return array{min: ?float, max: ?float, currency: string, label: ?string}|null */
    public static function resolveBudgetBounds(EnquiryType $type, ?string $rangeKey): ?array
    {
        if ($rangeKey === null || trim($rangeKey) === '') {
            return null;
        }

        $ranges = $type === EnquiryType::FilmPromotion
            ? self::filmBudgetRanges()
            : self::projectBudgetRanges();

        foreach ($ranges as $item) {
            if ($item['value'] === $rangeKey) {
                return [
                    'min' => $item['min'],
                    'max' => $item['max'],
                    'currency' => $item['currency'],
                    'label' => $item['label'],
                ];
            }
        }

        return null;
    }

    /** @return list<string> */
    public static function allFilmRequirementKeys(): array
    {
        $keys = [];
        foreach (self::filmRequirementsByGroup() as $items) {
            foreach ($items as $item) {
                $keys[] = $item['value'];
            }
        }

        return $keys;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<string>
     */
    public static function optionValues(array $items): array
    {
        return array_map(static fn (array $item): string => (string) $item['value'], $items);
    }

    /** @return array<string, mixed> */
    public static function forPublicFrontend(): array
    {
        $visibleTypes = self::enquiryTypes();
        $configuredVisible = self::loadPublicFormConfig()['visible_enquiry_types'] ?? null;
        if (is_array($configuredVisible) && $configuredVisible !== []) {
            $filtered = array_values(array_filter(
                $visibleTypes,
                static fn (array $t): bool => in_array($t['value'], $configuredVisible, true),
            ));
            if ($filtered !== []) {
                $visibleTypes = $filtered;
            }
        }

        return [
            'enquiry_types' => $visibleTypes,
            'general_subjects' => self::generalSubjects(),
            'project_objectives' => self::projectObjectives(),
            'project_budget_ranges' => array_map(
                static fn (array $b): array => ['value' => $b['value'], 'label' => $b['label']],
                self::projectBudgetRanges(),
            ),
            'film_budget_ranges' => array_map(
                static fn (array $b): array => ['value' => $b['value'], 'label' => $b['label']],
                self::filmBudgetRanges(),
            ),
            'project_timelines' => self::projectTimelines(),
            'contact_methods' => self::contactMethods(),
            'industry_fallbacks' => self::industryFallbacks(),
            'film_languages' => self::filmLanguages(),
            'film_genres' => self::filmGenres(),
            'film_statuses' => self::filmStatuses(),
            'film_release_types' => self::filmReleaseTypes(),
            'film_stages' => self::filmStages(),
            'film_requirements' => self::filmRequirementsByGroup(),
            'collaboration_types' => self::collaborationTypes(),
            'default_phone_country' => 'IN',
        ];
    }

    /**
     * @param  list<array{value: string, label: string}>  $defaults
     * @return list<array{value: string, label: string}>
     */
    private static function configuredOptionList(string $configKey, array $defaults): array
    {
        $configured = self::loadPublicFormConfig()[$configKey] ?? null;
        if (! is_array($configured) || $configured === []) {
            return $defaults;
        }

        $clean = [];
        foreach ($configured as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $value = is_string($entry['value'] ?? null) ? trim($entry['value']) : '';
            $label = is_string($entry['label'] ?? null) ? trim($entry['label']) : '';
            if ($value !== '' && $label !== '' && preg_match('/^[a-z0-9_]+$/', $value) === 1) {
                $clean[] = ['value' => $value, 'label' => $label];
            }
        }

        return $clean !== [] ? $clean : $defaults;
    }

    /** @return array<string, mixed> */
    private static function loadPublicFormConfig(): array
    {
        try {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            $setting = Setting::query()
                ->where('group', 'enquiries')
                ->where('key', 'public_form_configuration')
                ->first();

            return is_array($setting?->value) ? $setting->value : [];
        } catch (Throwable) {
            return [];
        }
    }
}
