<?php

namespace Database\Seeders;

use App\Enums\MediaCollection;
use App\Enums\PageType;
use App\Enums\SectionItemType;
use App\Enums\SectionType;
use App\Enums\SitemapFrequency;
use App\Enums\Theme;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\MediaAssignment;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\PageSectionItem;
use App\Models\SeoMetadata;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Foundational idempotent homepage, catalog metadata, and canonical card-media seeder (Phase 09K).
 *
 * Guarantees:
 * - Never overwrites existing administrator-edited sections, service/industry descriptions, or SEO metadata.
 * - Never auto-publishes pages, catalog entities, or private media assets.
 * - Never assigns ambiguous 08B candidate imagery awaiting project-owner selection.
 */
class HomepageSeeder extends Seeder
{
    /** @var array<string, array{slot: string, asset_key: string, icon: string, description: string, alt: string}> */
    private const array SERVICE_DEFAULTS = [
        'digital-marketing' => [
            'slot' => '08E-01-service-card-digital-marketing',
            'asset_key' => '08e-service-cards-f33aa1950b0cb2c3',
            'icon' => 'megaphone',
            'description' => 'Integrated digital strategy, brand communication, social presence and audience growth designed for measurable brand visibility.',
            'alt' => 'Digital marketing strategy and creative planning editorial card',
        ],
        'influencer-marketing' => [
            'slot' => '08E-02-service-card-influencer-marketing',
            'asset_key' => '08e-service-cards-ae00843d48489d69',
            'icon' => 'users',
            'description' => 'Authentic creator partnerships, curated talent collaborations and community storytelling aligned with brand voice.',
            'alt' => 'Influencer marketing and creator collaboration editorial card',
        ],
        'film-entertainment-promotions' => [
            'slot' => '08E-03-service-card-film-entertainment-promotions',
            'asset_key' => '08e-service-cards-752aab5eb9533282',
            'icon' => 'film',
            'description' => 'Strategic film publicity, release-lifecycle campaigns, premiere visibility and entertainment audience engagement.',
            'alt' => 'Film and entertainment promotions editorial card',
        ],
        'video-production-content-creation' => [
            'slot' => '08E-04-service-card-video-production-content-creation',
            'asset_key' => '08e-service-cards-30ba652a0e4ca9d4',
            'icon' => 'video',
            'description' => 'Brand films, commercial shoots, short-form digital storytelling and high-craft visual production from concept to delivery.',
            'alt' => 'Video production and cinema camera editorial card',
        ],
        'creative-designing-branding' => [
            'slot' => '08E-05-service-card-creative-designing-branding',
            'asset_key' => '08e-service-cards-b1d75b945cb82ce1',
            'icon' => 'palette',
            'description' => 'Distinctive brand identities, visual language systems, campaign key art and cohesive creative direction.',
            'alt' => 'Creative designing and branding direction editorial card',
        ],
        'performance-marketing' => [
            'slot' => '08E-06-service-card-performance-marketing',
            'asset_key' => '08e-service-cards-35a0a01b8dc17b53',
            'icon' => 'trending-up',
            'description' => 'Audience-targeted paid media, funnel discipline and ongoing campaign optimization focused on qualified demand.',
            'alt' => 'Performance marketing analytics and media buying editorial card',
        ],
        'podcast-media-production' => [
            'slot' => '08E-07-service-card-podcast-media-production',
            'asset_key' => '08e-service-cards-0afe869da6b69b8c',
            'icon' => 'mic',
            'description' => 'End-to-end audio and video podcast production, studio recording, episode packaging and social distribution.',
            'alt' => 'Podcast and studio media production editorial card',
        ],
        'public-relations-promotions' => [
            'slot' => '08E-08-service-card-public-relations-promotions',
            'asset_key' => '08e-service-cards-8487daccef6fe42f',
            'icon' => 'radio',
            'description' => 'Editorial publicity, press relations, launch amplification and strategic narrative stewardship across media channels.',
            'alt' => 'Public relations and media promotions editorial card',
        ],
        'n-house-pr-public-relations' => [
            'slot' => '08E-09-service-card-n-house-pr-public-relations',
            'asset_key' => '08e-service-cards-bb970118f60ed345',
            'icon' => 'building-2',
            'description' => 'Dedicated ongoing brand reputation support, talent and executive communications and retained PR representation.',
            'alt' => 'N-HOUSE PR and public relations editorial card',
        ],
    ];

    /** @var array<string, array{slot: string, asset_key: string, icon: string, description: string, alt: string}> */
    private const array INDUSTRY_DEFAULTS = [
        'film-entertainment' => [
            'slot' => '08F-08-industry-card-film-entertainment',
            'asset_key' => '08f-industries-1dad9013c4c3ccc7',
            'icon' => 'film',
            'description' => 'Pre-release buzz, theatrical publicity, creator collaborations and entertainment storytelling across releases.',
            'alt' => 'Film and entertainment industry campaign spotlight',
        ],
        'real-estate' => [
            'slot' => '08F-09-industry-card-real-estate',
            'asset_key' => '08f-industries-b7e45d221f3841eb',
            'icon' => 'building-2',
            'description' => 'Architectural films, premium project positioning and digital demand generation for developers and properties.',
            'alt' => 'Real estate architectural brand presentation',
        ],
        'fashion-lifestyle' => [
            'slot' => '08F-10-industry-card-fashion-lifestyle',
            'asset_key' => '08f-industries-faeffb1b091792b2',
            'icon' => 'sparkles',
            'description' => 'Editorial campaign films, lookbooks, creator collaborations and aspirational brand storytelling.',
            'alt' => 'Fashion and lifestyle creative campaign direction',
        ],
        'food-hospitality' => [
            'slot' => '08F-11-industry-card-food-hospitality',
            'asset_key' => '08f-industries-e5f881589ab7eaeb',
            'icon' => 'utensils',
            'description' => 'Sensory food photography, venue launch films and local digital community engagement for hospitality brands.',
            'alt' => 'Food and hospitality brand media production',
        ],
        'corporate-business' => [
            'slot' => '08F-12-industry-card-corporate-business',
            'asset_key' => '08f-industries-b9f9582f02eb2d88',
            'icon' => 'briefcase',
            'description' => 'Executive communications, corporate brand films, digital authority and B2B visibility.',
            'alt' => 'Corporate and business brand communication',
        ],
        'consumer-brands' => [
            'slot' => '08F-13-industry-card-consumer-brands',
            'asset_key' => '08f-industries-17381f31dcb02a7a',
            'icon' => 'shopping-bag',
            'description' => 'Product launch storytelling, visual branding, creator advocacy and growth-focused digital campaigns.',
            'alt' => 'Consumer brands creative campaign showcase',
        ],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            /** @var Page|null $home */
            $home = Page::withTrashed()
                ->where('page_type', PageType::Home->value)
                ->first();

            if ($home !== null) {
                $this->seedHomepageSeo($home);

                if ($home->sections()->count() === 0) {
                    $this->seedHomepageSections($home);
                }
            }

            $this->seedServiceDefaults();
            $this->seedIndustryDefaults();
        });
    }

    private function seedHomepageSeo(Page $home): void
    {
        $existing = $home->seo()->first();
        if ($existing !== null) {
            return;
        }

        SeoMetadata::create([
            'seoable_type' => 'page',
            'seoable_id' => $home->id,
            'meta_title' => 'Visual Vibe Media | Digital Marketing, Creative Media & Film Promotions',
            'meta_description' => 'Visual Vibe Media is a multidisciplinary creative, digital marketing, media production and film promotions agency helping brands create, connect and stay visible.',
            'canonical_url' => rtrim(config()->string('site.canonical_url'), '/').'/',
            'og_title' => 'Visual Vibe Media — We Create. We Connect. We Make Brands Visible.',
            'og_description' => 'Strategic digital marketing, creative media production, brand design and film promotions brought together for memorable brand visibility.',
            'robots_index' => true,
            'robots_follow' => true,
            'include_in_sitemap' => true,
            'sitemap_priority' => 1.0,
            'sitemap_change_frequency' => SitemapFrequency::Weekly,
        ]);
    }

    private function seedHomepageSections(Page $home): void
    {
        // 01. Hero Slider (3 slides with Phase 08A imagery)
        $heroSection = $this->createSection($home, [
            'section_key' => 'hero-slider',
            'section_type' => SectionType::Hero,
            'internal_label' => 'Cinematic Hero Slider',
            'eyebrow' => 'CREATIVE. DIGITAL. ENTERTAINMENT.',
            'heading' => 'We Create. We Connect.',
            'description' => 'Strategic thinking, creative storytelling and digital expertise brought together to help brands connect with the audiences that matter.',
            'layout_variant' => 'cinematic-slider',
            'theme_variant' => Theme::Dark,
            'configuration' => [
                'surface_theme' => 'dark',
                'autoplay' => true,
                'interval_ms' => 5500,
                'highlighted_phrase' => 'We Make Brands Visible.',
            ],
            'sort_order' => 1,
        ]);

        $slides = [
            [
                'subtitle' => 'CREATIVE. DIGITAL. ENTERTAINMENT.',
                'title' => 'We Create. We Connect.',
                'description' => 'Strategic thinking, creative storytelling and digital expertise brought together to help brands connect with the audiences that matter.',
                'link_label' => 'Explore Our Services',
                'link_url' => '/services',
                'configuration' => [
                    'highlighted_phrase' => 'We Make Brands Visible.',
                    'secondary_cta_label' => 'Our Work',
                    'secondary_cta_url' => '/portfolio',
                    'focal_x' => 0.72,
                    'focal_y' => 0.5,
                ],
                'slot' => '08A-01-homepage-hero-digital-marketing',
                'asset_key' => '08a-homepage-94a61f58ef3820d3',
                'alt' => 'Digital marketing strategy and creative analytics workspace in warm obsidian and gold lighting',
            ],
            [
                'subtitle' => 'CREATIVE MEDIA & PRODUCTION',
                'title' => 'Powerful Stories.',
                'description' => 'From creative concepts to compelling visual content, we bring ideas to life through design, video and professional media production.',
                'link_label' => 'Explore Creative Media',
                'link_url' => '/services',
                'configuration' => [
                    'highlighted_phrase' => 'Unforgettable Visuals.',
                    'secondary_cta_label' => 'Discover Our Work',
                    'secondary_cta_url' => '/portfolio',
                    'focal_x' => 0.75,
                    'focal_y' => 0.5,
                ],
                'slot' => '08A-02-homepage-hero-video-production',
                'asset_key' => '08a-homepage-9ac6666fc599befb',
                'alt' => 'Cinema production camera rig, lighting, and director monitor in a moody studio',
            ],
            [
                'subtitle' => 'FILM & ENTERTAINMENT',
                'title' => 'Every Story Deserves',
                'description' => 'Strategic film promotions, creative campaigns and meaningful audience connections across the entertainment release lifecycle.',
                'link_label' => 'Explore Film Promotions',
                'link_url' => '/film-promotions',
                'configuration' => [
                    'highlighted_phrase' => 'an Audience.',
                    'secondary_cta_label' => 'Discuss Your Campaign',
                    'secondary_cta_url' => '/contact',
                    'focal_x' => 0.76,
                    'focal_y' => 0.5,
                ],
                'slot' => '08A-03-homepage-hero-film-promotions',
                'asset_key' => '08a-homepage-a48aa61fb546f13e',
                'alt' => 'Golden red-carpet film premiere spotlight with cinema reel and theatrical entrance',
            ],
        ];

        foreach ($slides as $idx => $slide) {
            $item = $heroSection->items()->create([
                'item_type' => SectionItemType::Slide,
                'title' => $slide['title'],
                'subtitle' => $slide['subtitle'],
                'description' => $slide['description'],
                'link_label' => $slide['link_label'],
                'link_url' => $slide['link_url'],
                'configuration' => $slide['configuration'],
                'sort_order' => $idx + 1,
                'is_enabled' => true,
            ]);

            $this->assignCanonicalMedia($item, MediaCollection::Hero, $slide['slot'], $slide['asset_key'], $slide['alt']);
        }

        // 02. Who We Are (08B remains unassigned pending project owner candidate choice)
        $whoWeAre = $this->createSection($home, [
            'section_key' => 'who-we-are',
            'section_type' => SectionType::Introduction,
            'internal_label' => 'Who We Are',
            'eyebrow' => 'WHO WE ARE',
            'heading' => 'More Than a Marketing Agency.',
            'description' => 'Visual Vibe Media brings strategy, creativity and media together to help brands communicate with clarity, build meaningful connections and create memorable experiences. From digital marketing and creative design to media production and film promotions, our approach connects ideas with execution through thoughtful storytelling and purposeful communication.',
            'layout_variant' => 'asymmetric',
            'theme_variant' => Theme::Light,
            'configuration' => [
                'surface_theme' => 'light',
                'highlighted_phrase' => 'Your Creative Growth Partners.',
            ],
            'sort_order' => 2,
        ]);

        $whoWeAre->items()->create([
            'item_type' => SectionItemType::Cta,
            'title' => 'Discover Our Story',
            'link_label' => 'Discover Our Story',
            'link_url' => '/about',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        // 03. Business Verticals (3 core positioning disciplines)
        $verticals = $this->createSection($home, [
            'section_key' => 'business-verticals',
            'section_type' => SectionType::BusinessVerticals,
            'internal_label' => 'Our Business Verticals',
            'eyebrow' => 'OUR BUSINESS VERTICALS',
            'heading' => 'Three Disciplines.',
            'description' => 'Bringing together digital strategy, creative production and entertainment marketing to deliver a connected approach to brand communication.',
            'layout_variant' => 'editorial-panels',
            'theme_variant' => Theme::Dark,
            'configuration' => [
                'surface_theme' => 'graphite',
                'highlighted_phrase' => 'One Creative Vision.',
            ],
            'sort_order' => 3,
        ]);

        $verticalItems = [
            [
                'subtitle' => '01',
                'title' => 'Digital Marketing',
                'description' => 'Digital strategy, audience communication, brand visibility, influencer marketing and performance campaigns designed to build sustained brand recall.',
                'icon_key' => 'megaphone',
                'link_label' => 'Explore Digital Marketing',
                'link_url' => '/services',
                'configuration' => [
                    'related_service_slugs' => [
                        'digital-marketing',
                        'influencer-marketing',
                        'performance-marketing',
                        'public-relations-promotions',
                        'n-house-pr-public-relations',
                    ],
                ],
            ],
            [
                'subtitle' => '02',
                'title' => 'Creative Media',
                'description' => 'Creative designing, visual branding, video production, editorial content creation and studio podcast production crafted for lasting impression.',
                'icon_key' => 'clapperboard',
                'link_label' => 'Explore Creative Media',
                'link_url' => '/services',
                'configuration' => [
                    'related_service_slugs' => [
                        'creative-designing-branding',
                        'video-production-content-creation',
                        'podcast-media-production',
                    ],
                ],
            ],
            [
                'subtitle' => '03',
                'title' => 'Film & Entertainment',
                'description' => 'Strategic film promotions, entertainment publicity, celebrity and creator collaborations, press coordination and complete release lifecycle communication.',
                'icon_key' => 'film',
                'link_label' => 'Explore Film Promotions',
                'link_url' => '/film-promotions',
                'configuration' => [
                    'related_service_slugs' => [
                        'film-entertainment-promotions',
                    ],
                ],
            ],
        ];

        foreach ($verticalItems as $idx => $vItem) {
            $verticals->items()->create([
                'item_type' => SectionItemType::Feature,
                'title' => $vItem['title'],
                'subtitle' => $vItem['subtitle'],
                'description' => $vItem['description'],
                'icon_key' => $vItem['icon_key'],
                'link_label' => $vItem['link_label'],
                'link_url' => $vItem['link_url'],
                'configuration' => $vItem['configuration'],
                'sort_order' => $idx + 1,
                'is_enabled' => true,
            ]);
        }

        // 04. Our Services (9 approved catalog services resolved dynamically)
        $servicesSection = $this->createSection($home, [
            'section_key' => 'our-services',
            'section_type' => SectionType::ServicesGrid,
            'internal_label' => 'Our Services',
            'eyebrow' => 'WHAT WE DO',
            'heading' => 'Creative Solutions.',
            'description' => 'An integrated range of creative, digital and media services designed to help brands communicate effectively, build visibility and connect with their audiences.',
            'layout_variant' => 'three-col',
            'theme_variant' => Theme::Light,
            'configuration' => [
                'surface_theme' => 'light',
                'highlighted_phrase' => 'Meaningful Impact.',
            ],
            'sort_order' => 4,
        ]);

        $servicesSection->items()->create([
            'item_type' => SectionItemType::Cta,
            'title' => 'View All Services',
            'link_label' => 'View All Services',
            'link_url' => '/services',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        // 05. Selected Work (renders ONLY when genuine non-demo published projects exist)
        $selectedWork = $this->createSection($home, [
            'section_key' => 'selected-work',
            'section_type' => SectionType::PortfolioShowcase,
            'internal_label' => 'Selected Work',
            'eyebrow' => 'SELECTED WORK',
            'heading' => 'Creativity',
            'description' => 'Explore selected projects that bring together creative strategy, visual production and brand communication.',
            'layout_variant' => 'portfolio-two',
            'theme_variant' => Theme::Dark,
            'configuration' => [
                'surface_theme' => 'dark',
                'max_items' => 4,
                'highlighted_phrase' => 'in Action.',
            ],
            'sort_order' => 5,
        ]);

        $selectedWork->items()->create([
            'item_type' => SectionItemType::Cta,
            'title' => 'Explore Our Work',
            'link_label' => 'Explore Our Work',
            'link_url' => '/portfolio',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        // 06. Film Promotions Spotlight
        $filmSpotlight = $this->createSection($home, [
            'section_key' => 'film-promotions-spotlight',
            'section_type' => SectionType::FilmPromotionLifecycle,
            'internal_label' => 'Film Promotions Spotlight',
            'eyebrow' => 'FILM & ENTERTAINMENT PROMOTIONS',
            'heading' => 'Strategic Publicity',
            'description' => 'Visual Vibe Media supports film and entertainment releases with structured promotional communication across every phase of the audience journey.',
            'layout_variant' => 'cinematic-spotlight',
            'theme_variant' => Theme::Dark,
            'configuration' => [
                'surface_theme' => 'media',
                'highlighted_phrase' => 'for Cinema & Entertainment.',
            ],
            'sort_order' => 6,
        ]);

        $this->assignCanonicalMedia(
            $filmSpotlight,
            MediaCollection::Hero,
            '08G-01-film-promotions-hero',
            '08g-film-promotions-30a6b21ec77a692f',
            'Golden red-carpet film premiere spotlight',
        );

        $filmStages = [
            [
                'title' => 'Pre-Release Buzz',
                'icon_key' => 'sparkles',
                'description' => 'Teaser and trailer momentum, digital storytelling, creator collaborations and early audience anticipation ahead of launch.',
            ],
            [
                'title' => 'Theatrical Momentum',
                'icon_key' => 'film',
                'description' => 'Premiere night visibility, press and media coordination, release-week campaigns and active audience engagement.',
            ],
            [
                'title' => 'Post-Release Sustenance',
                'icon_key' => 'trending-up',
                'description' => 'Word-of-mouth amplification, audience reaction highlights and sustained digital presence beyond opening week.',
            ],
        ];

        foreach ($filmStages as $idx => $stage) {
            $filmSpotlight->items()->create([
                'item_type' => SectionItemType::Step,
                'title' => $stage['title'],
                'subtitle' => sprintf('0%d', $idx + 1),
                'description' => $stage['description'],
                'icon_key' => $stage['icon_key'],
                'sort_order' => $idx + 1,
                'is_enabled' => true,
            ]);
        }

        $filmSpotlight->items()->create([
            'item_type' => SectionItemType::Cta,
            'title' => 'Explore Film Promotions',
            'link_label' => 'Explore Film Promotions',
            'link_url' => '/film-promotions',
            'sort_order' => 4,
            'is_enabled' => true,
        ]);

        // 07. Industries We Serve (6 approved catalog industries resolved dynamically)
        $industriesSection = $this->createSection($home, [
            'section_key' => 'industries-we-serve',
            'section_type' => SectionType::IndustriesGrid,
            'internal_label' => 'Industries We Serve',
            'eyebrow' => 'INDUSTRIES WE SERVE',
            'heading' => 'Tailored Solutions Across',
            'description' => 'Every industry speaks to a different audience. We adapt strategy, storytelling and media formats to match the expectations of each sector.',
            'layout_variant' => 'three-col-overlay',
            'theme_variant' => Theme::Light,
            'configuration' => [
                'surface_theme' => 'light',
                'highlighted_phrase' => 'Diverse Industries.',
            ],
            'sort_order' => 7,
        ]);

        $industriesSection->items()->create([
            'item_type' => SectionItemType::Cta,
            'title' => 'Explore All Industries',
            'link_label' => 'Explore All Industries',
            'link_url' => '/industries',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        // 08. Our Process (5 collaborative workflow stages)
        $processSection = $this->createSection($home, [
            'section_key' => 'our-process',
            'section_type' => SectionType::WorkingProcess,
            'internal_label' => 'Our Process',
            'eyebrow' => 'OUR PROCESS',
            'heading' => 'From Clarity',
            'description' => 'A structured, collaborative workflow connecting brand clarity with creative craft and disciplined execution.',
            'layout_variant' => 'five-step-flow',
            'theme_variant' => Theme::Dark,
            'configuration' => [
                'surface_theme' => 'graphite',
                'highlighted_phrase' => 'to Meaningful Execution.',
            ],
            'sort_order' => 8,
        ]);

        $processSteps = [
            ['Understanding Your Brand', 'search', 'Immersion in your objectives, audience nuances, category landscape and communication priorities.'],
            ['Strategy & Planning', 'compass', 'Channel architecture, narrative positioning, production scope and campaign milestones aligned before launch.'],
            ['Creative Development', 'palette', 'Visual identity, copy direction, video production and promotional assets crafted with intentional detail.'],
            ['Campaign Execution', 'rocket', 'Coordinated rollout across digital media, creators, publicity touchpoints and live campaign moments.'],
            ['Monitoring & Optimization', 'bar-chart-3', 'Ongoing performance review, audience response insights and iterative refinement through delivery.'],
        ];

        foreach ($processSteps as $idx => [$title, $iconKey, $desc]) {
            $processSection->items()->create([
                'item_type' => SectionItemType::Step,
                'title' => $title,
                'subtitle' => sprintf('0%d', $idx + 1),
                'description' => $desc,
                'icon_key' => $iconKey,
                'sort_order' => $idx + 1,
                'is_enabled' => true,
            ]);
        }

        // 09. Why Choose Us (6 factual differentiators, no unsupported guarantees)
        $whyChooseUs = $this->createSection($home, [
            'section_key' => 'why-choose-us',
            'section_type' => SectionType::WhyChooseUs,
            'internal_label' => 'Why Choose Us',
            'eyebrow' => 'WHY CHOOSE US',
            'heading' => 'Why Brands Choose',
            'description' => 'Creative clarity, multidisciplinary production and thoughtful execution brought together under one accountable team.',
            'layout_variant' => 'numbered',
            'theme_variant' => Theme::Light,
            'configuration' => [
                'surface_theme' => 'light',
                'highlighted_phrase' => 'Visual Vibe Media.',
            ],
            'sort_order' => 9,
        ]);

        $differentiators = [
            ['Creative & Strategic Thinking', 'lightbulb', 'Ideas anchored in brand positioning and audience understanding rather than fleeting trends.'],
            ['Multidisciplinary Capabilities', 'layers', 'Digital marketing, branding, video, podcasts and PR coordinated cleanly under one creative vision.'],
            ['Dedicated Film & Entertainment Focus', 'film', 'Specialized understanding of release windows, trailer buzz, media coordination and audience sentiment.'],
            ['Integrated Media Production', 'video', 'Concept development and visual production aligned seamlessly with campaign distribution channels.'],
            ['Audience-Focused Storytelling', 'target', 'Purposeful messaging shaped around how real viewers discover, trust and remember brands.'],
            ['Collaborative Execution', 'handshake', 'Transparent communication, responsive creative iteration and accountable day-to-day partnership.'],
        ];

        foreach ($differentiators as $idx => [$title, $iconKey, $desc]) {
            $whyChooseUs->items()->create([
                'item_type' => SectionItemType::Feature,
                'title' => $title,
                'subtitle' => sprintf('0%d', $idx + 1),
                'description' => $desc,
                'icon_key' => $iconKey,
                'sort_order' => $idx + 1,
                'is_enabled' => true,
            ]);
        }

        // 10. Partnerships & Social Proof (renders ONLY when approved clients, partners or testimonials exist)
        $this->createSection($home, [
            'section_key' => 'partnerships-social-proof',
            'section_type' => SectionType::ClientLogos,
            'internal_label' => 'Partnerships & Social Proof',
            'eyebrow' => 'PARTNERSHIPS & SOCIAL PROOF',
            'heading' => 'Collaborations',
            'description' => 'Genuine partnerships and approved client perspectives shared with explicit permission.',
            'layout_variant' => 'editorial-proof',
            'theme_variant' => Theme::Light,
            'configuration' => [
                'surface_theme' => 'light',
                'highlighted_phrase' => 'Built on Trust.',
            ],
            'sort_order' => 10,
        ]);

        // 11. Final Project Enquiry CTA
        $enquiryCta = $this->createSection($home, [
            'section_key' => 'project-enquiry-cta',
            'section_type' => SectionType::Cta,
            'internal_label' => 'Project Enquiry CTA',
            'eyebrow' => 'START A CONVERSATION',
            'heading' => "Let's Create",
            'description' => 'Planning a brand campaign, media production or film promotion? Share your brief with Visual Vibe Media and let us explore how we can bring your vision to life.',
            'layout_variant' => 'champagne-split',
            'theme_variant' => Theme::Light,
            'configuration' => [
                'surface_theme' => 'champagne',
                'highlighted_phrase' => 'Something Memorable.',
            ],
            'sort_order' => 11,
        ]);

        $this->assignCanonicalMedia(
            $enquiryCta,
            MediaCollection::Featured,
            '08J-03-bg-champagne-satin',
            '08j-section-backgrounds-c5b2229e8ed07072',
            'Soft champagne gold subtle satin architectural texture',
        );

        $enquiryCta->items()->create([
            'item_type' => SectionItemType::Cta,
            'title' => 'Start Your Project',
            'link_label' => 'Start Your Project',
            'link_url' => '/contact',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        $enquiryCta->items()->create([
            'item_type' => SectionItemType::Cta,
            'title' => 'Explore Services',
            'link_label' => 'Explore Services',
            'link_url' => '/services',
            'sort_order' => 2,
            'is_enabled' => true,
        ]);
    }

    /** @param array<string, mixed> $attributes */
    private function createSection(Page $home, array $attributes): PageSection
    {
        return $home->sections()->create($attributes + ['is_enabled' => true]);
    }

    private function seedServiceDefaults(): void
    {
        foreach (self::SERVICE_DEFAULTS as $slug => $defaults) {
            /** @var Service|null $service */
            $service = Service::withTrashed()->where('slug', $slug)->first();
            if ($service === null) {
                continue;
            }

            $updates = [];
            if (! is_string($service->short_description) || trim($service->short_description) === '') {
                $updates['short_description'] = $defaults['description'];
            }
            if (! is_string($service->icon_key) || trim($service->icon_key) === '') {
                $updates['icon_key'] = $defaults['icon'];
            }
            if ($updates !== []) {
                $service->forceFill($updates)->save();
            }

            if (! $service->mediaAssignments()->where('collection_key', MediaCollection::Card->value)->exists()) {
                $this->assignCanonicalMedia($service, MediaCollection::Card, $defaults['slot'], $defaults['asset_key'], $defaults['alt']);
            }
        }
    }

    private function seedIndustryDefaults(): void
    {
        foreach (self::INDUSTRY_DEFAULTS as $slug => $defaults) {
            /** @var Industry|null $industry */
            $industry = Industry::withTrashed()->where('slug', $slug)->first();
            if ($industry === null) {
                continue;
            }

            $updates = [];
            if (! is_string($industry->short_description) || trim($industry->short_description) === '') {
                $updates['short_description'] = $defaults['description'];
            }
            if (! is_string($industry->icon_key) || trim($industry->icon_key) === '') {
                $updates['icon_key'] = $defaults['icon'];
            }
            if ($updates !== []) {
                $industry->forceFill($updates)->save();
            }

            if (! $industry->mediaAssignments()->where('collection_key', MediaCollection::Card->value)->exists()) {
                $this->assignCanonicalMedia($industry, MediaCollection::Card, $defaults['slot'], $defaults['asset_key'], $defaults['alt']);
            }
        }
    }

    private function assignCanonicalMedia(
        Page|PageSection|PageSectionItem|Service|Industry $owner,
        MediaCollection $collection,
        string $canonicalSlot,
        string $fallbackAssetKey,
        string $altText,
    ): void {
        /** @var MediaAsset|null $asset */
        $asset = MediaAsset::query()
            ->where('canonical_slot', $canonicalSlot)
            ->orWhere('asset_key', $fallbackAssetKey)
            ->first();

        if ($asset === null) {
            return;
        }

        if (! is_string($asset->alt_text) || trim($asset->alt_text) === '') {
            $asset->forceFill(['alt_text' => $altText])->save();
        }

        $alias = match (true) {
            $owner instanceof Page => 'page',
            $owner instanceof PageSection => 'page-section',
            $owner instanceof PageSectionItem => 'page-section-item',
            $owner instanceof Service => 'service',
            $owner instanceof Industry => 'industry',
        };

        MediaAssignment::firstOrCreate(
            [
                'assignable_type' => $alias,
                'assignable_id' => $owner->getKey(),
                'collection_key' => $collection->value,
                'media_asset_id' => $asset->id,
            ],
            [
                'sort_order' => 0,
                'alt_text_override' => $altText,
            ],
        );
    }
}
