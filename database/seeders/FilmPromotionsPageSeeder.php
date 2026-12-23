<?php

namespace Database\Seeders;

use App\Enums\MediaCollection;
use App\Enums\PageType;
use App\Enums\SectionItemType;
use App\Enums\SectionType;
use App\Enums\SitemapFrequency;
use App\Enums\Theme;
use App\Models\Faq;
use App\Models\FaqAssignment;
use App\Models\FaqCategory;
use App\Models\MediaAsset;
use App\Models\MediaAssignment;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\SeoMetadata;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Idempotent foundational seeder for the dedicated Film & Entertainment Promotions page
 * (`pages.slug = film-promotions`).
 *
 * Non-destructive guarantees:
 * - Preserves existing administrator edits, existing sections, published revisions, and FAQs.
 * - Keeps the `film-promotions` page in `draft` status and keeps `08G-02`..`08G-06` `private` (`08G-01` `public`).
 * - Seeds proposed FAQs as `draft` and assigns them cleanly to `pages.slug = film-promotions` and `services.slug = film-entertainment-promotions`.
 * - Seeds ZERO fake film campaigns, film posters, celebrity endorsements, or unverified metrics.
 */
class FilmPromotionsPageSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            /** @var Page $page */
            $page = Page::query()
                ->where('page_type', PageType::FilmPromotions->value)
                ->orWhere('slug', 'film-promotions')
                ->first() ?? Page::create([
                    'title' => 'Film Promotions',
                    'slug' => 'film-promotions',
                    'page_type' => PageType::FilmPromotions,
                    'template_key' => 'film-promotions',
                    'excerpt' => 'Strategic film promotions, three-stage release campaigns, influencer collaborations, meme marketing and film publicity from Visual Vibe Media.',
                    'status' => 'draft',
                ]);

            if (! is_string($page->excerpt) || trim($page->excerpt) === '') {
                $page->forceFill([
                    'excerpt' => 'Strategic film promotions, three-stage release campaigns, influencer collaborations, meme marketing and film publicity from Visual Vibe Media.',
                ])->save();
            }

            if ($page->seo()->doesntExist()) {
                SeoMetadata::create([
                    'seoable_type' => 'page',
                    'seoable_id' => $page->id,
                    'meta_title' => 'Film & Entertainment Promotions | Visual Vibe Media',
                    'meta_description' => 'Explore film promotion services from Visual Vibe Media, including pre-release marketing, theatrical release campaigns, influencer collaborations, movie digital promotions and film publicity.',
                    'canonical_url' => rtrim(config()->string('site.canonical_url'), '/').'/film-promotions',
                    'og_title' => 'Film & Entertainment Promotions | Visual Vibe Media',
                    'og_description' => 'Strategic film promotion campaigns across pre-release, theatrical release and post-release communication.',
                    'robots_index' => true,
                    'robots_follow' => true,
                    'include_in_sitemap' => true,
                    'sitemap_priority' => 0.90,
                    'sitemap_change_frequency' => SitemapFrequency::Weekly,
                ]);
            }

            /** @var list<array<string, mixed>> $sections */
            $sections = [
                [
                    'section_key' => 'film-promotions-hero',
                    'section_type' => SectionType::Hero,
                    'eyebrow' => 'FILM & ENTERTAINMENT PROMOTIONS',
                    'heading' => 'Every Story Deserves',
                    'subheading' => 'PRE-RELEASE · THEATRICAL RELEASE · POST-RELEASE',
                    'description' => 'From the first announcement to the final audience response, we bring creative campaigns, digital communication and media publicity together to support every stage of a film\'s promotional journey.',
                    'theme_variant' => Theme::Dark,
                    'configuration' => [
                        'highlighted_phrase' => 'an Audience.',
                        'hero_variant' => 'cinematic',
                        'secondary_cta_label' => 'Explore Our Approach',
                        'secondary_cta_url' => '/film-promotions#film-lifecycle-overview',
                    ],
                    'sort_order' => 1,
                    'items' => [
                        [
                            'item_type' => SectionItemType::Cta,
                            'title' => 'Discuss Your Film Campaign',
                            'link_label' => 'Discuss Your Film Campaign',
                            'link_url' => '/contact?type=film_promotion&service=film-entertainment-promotions',
                            'sort_order' => 1,
                        ],
                    ],
                    'media' => [
                        [
                            'collection' => MediaCollection::Hero,
                            'asset_key' => '08g-film-promotions-30a6b21ec77a692f',
                            'alt' => 'Golden red-carpet cinema premiere visual communicating film promotion campaigns',
                        ],
                    ],
                ],
                [
                    'section_key' => 'film-marketing-introduction',
                    'section_type' => SectionType::Introduction,
                    'eyebrow' => 'ENTERTAINMENT MARKETING',
                    'heading' => 'Beyond the Screen.',
                    'description' => 'A film\'s promotional journey begins before its release and continues beyond opening day. Visual Vibe Media brings together creative storytelling, digital campaigns, influencer collaborations and media communication to support that journey. Our approach is built around understanding the film, identifying its audience and developing promotional communication suited to each stage of the campaign.',
                    'theme_variant' => Theme::Light,
                    'configuration' => ['highlighted_phrase' => 'Into the Conversation.'],
                    'sort_order' => 2,
                    'items' => [
                        [
                            'item_type' => SectionItemType::Link,
                            'title' => 'Film & Entertainment Sector Overview',
                            'link_label' => 'Explore Entertainment Sector Perspective',
                            'link_url' => '/industries/film-entertainment',
                            'sort_order' => 1,
                        ],
                    ],
                ],
                [
                    'section_key' => 'film-lifecycle-overview',
                    'section_type' => SectionType::FilmPromotionLifecycle,
                    'eyebrow' => 'PROMOTIONAL LIFECYCLE',
                    'heading' => 'Three Stages.',
                    'description' => 'Structured campaign planning aligned with the established pre-release, theatrical release and post-release stages of film promotion.',
                    'theme_variant' => Theme::Dark,
                    'configuration' => ['highlighted_phrase' => 'One Connected Campaign.'],
                    'sort_order' => 3,
                    'items' => [
                        [
                            'item_type' => SectionItemType::Step,
                            'title' => 'Pre-Release Marketing',
                            'subtitle' => '01',
                            'description' => 'Build anticipation and establish the film\'s promotional identity ahead of release.',
                            'icon_key' => 'compass',
                            'link_label' => 'Explore Pre-Release',
                            'link_url' => '/film-promotions#stage-pre-release',
                            'configuration' => ['stage_key' => 'pre_release', 'stage_number' => '01'],
                            'sort_order' => 1,
                        ],
                        [
                            'item_type' => SectionItemType::Step,
                            'title' => 'Theatrical Release Promotions',
                            'subtitle' => '02',
                            'description' => 'Support visibility and audience engagement around the theatrical release.',
                            'icon_key' => 'clapperboard',
                            'link_label' => 'Explore Theatrical Release',
                            'link_url' => '/film-promotions#stage-theatrical-release',
                            'configuration' => ['stage_key' => 'theatrical_release', 'stage_number' => '02'],
                            'sort_order' => 2,
                        ],
                        [
                            'item_type' => SectionItemType::Step,
                            'title' => 'Post-Release Marketing',
                            'subtitle' => '03',
                            'description' => 'Maintain relevant communication and support continued audience interest after release.',
                            'icon_key' => 'trending-up',
                            'link_label' => 'Explore Post-Release',
                            'link_url' => '/film-promotions#stage-post-release',
                            'configuration' => ['stage_key' => 'post_release', 'stage_number' => '03'],
                            'sort_order' => 3,
                        ],
                    ],
                ],
                [
                    'section_key' => 'stage-pre-release',
                    'section_type' => SectionType::ImageText,
                    'eyebrow' => 'STAGE 01 — PRE-RELEASE',
                    'heading' => 'Build Anticipation.',
                    'subheading' => 'Pre-Release Strategy & Rollout',
                    'description' => 'Establish a coordinated promotional direction before release through creative communication, digital campaigns, promotional content and audience-focused marketing.',
                    'layout_variant' => 'pre-release',
                    'theme_variant' => Theme::Dark,
                    'configuration' => [
                        'surface_theme' => 'graphite',
                        'highlighted_phrase' => 'Start the Conversation.',
                        'stage_key' => 'pre_release',
                        'stage_number' => '01',
                    ],
                    'sort_order' => 4,
                    'items' => [
                        ['item_type' => SectionItemType::Feature, 'title' => 'Film campaign strategy', 'subtitle' => 'Capability', 'icon_key' => 'compass', 'sort_order' => 1],
                        ['item_type' => SectionItemType::Feature, 'title' => 'Audience identification & positioning', 'subtitle' => 'Capability', 'icon_key' => 'target', 'sort_order' => 2],
                        ['item_type' => SectionItemType::Feature, 'title' => 'First-look, poster & motion poster promotions', 'subtitle' => 'Capability', 'icon_key' => 'sparkles', 'sort_order' => 3],
                        ['item_type' => SectionItemType::Feature, 'title' => 'Teaser, trailer & song promotional rollouts', 'subtitle' => 'Capability', 'icon_key' => 'video', 'sort_order' => 4],
                        ['item_type' => SectionItemType::Feature, 'title' => 'Movie digital & social media campaigns', 'subtitle' => 'Capability', 'icon_key' => 'megaphone', 'sort_order' => 5],
                        ['item_type' => SectionItemType::Feature, 'title' => 'Influencer & meme marketing', 'subtitle' => 'Capability', 'icon_key' => 'users', 'sort_order' => 6],
                        ['item_type' => SectionItemType::Feature, 'title' => 'Celebrity promotional coordination & press prep', 'subtitle' => 'Capability', 'icon_key' => 'radio', 'sort_order' => 7],
                        ['item_type' => SectionItemType::Feature, 'title' => 'Pre-release event promotional support', 'subtitle' => 'Capability', 'icon_key' => 'film', 'sort_order' => 8],
                        ['item_type' => SectionItemType::Text, 'title' => 'Promotional strategy & communication calendar', 'subtitle' => 'Deliverable', 'sort_order' => 9],
                        ['item_type' => SectionItemType::Text, 'title' => 'Creative campaign concepts & social promotional artwork', 'subtitle' => 'Deliverable', 'sort_order' => 10],
                        ['item_type' => SectionItemType::Text, 'title' => 'Teaser & trailer promotional plans', 'subtitle' => 'Deliverable', 'sort_order' => 11],
                        ['item_type' => SectionItemType::Text, 'title' => 'Creator collaboration briefs & approved press materials', 'subtitle' => 'Deliverable', 'sort_order' => 12],
                    ],
                    'media' => [
                        [
                            'collection' => MediaCollection::Featured,
                            'asset_key' => '08g-film-promotions-c60d1691dc33647a',
                            'alt' => 'Creative team planning film pre-release campaign strategy and storyboards',
                        ],
                    ],
                ],
                [
                    'section_key' => 'stage-theatrical-release',
                    'section_type' => SectionType::ImageText,
                    'eyebrow' => 'STAGE 02 — THEATRICAL RELEASE',
                    'heading' => 'Amplify Visibility.',
                    'subheading' => 'Release-Week Coordination & Digital Momentum',
                    'description' => 'Bring promotional communication, digital activity, creative content and audience engagement together during the film\'s theatrical release period.',
                    'layout_variant' => 'theatrical',
                    'theme_variant' => Theme::Dark,
                    'configuration' => [
                        'highlighted_phrase' => 'Connect With Audiences.',
                        'stage_key' => 'theatrical_release',
                        'stage_number' => '02',
                    ],
                    'sort_order' => 5,
                    'items' => [
                        ['item_type' => SectionItemType::Feature, 'title' => 'Release-day digital promotions & countdown communication', 'subtitle' => 'Release Activity', 'icon_key' => 'zap', 'sort_order' => 1],
                        ['item_type' => SectionItemType::Feature, 'title' => 'Theatrical campaign visual storytelling & video cutdowns', 'subtitle' => 'Release Activity', 'icon_key' => 'clapperboard', 'sort_order' => 2],
                        ['item_type' => SectionItemType::Feature, 'title' => 'Approved fan engagement & creator collaborations', 'subtitle' => 'Release Activity', 'icon_key' => 'users', 'sort_order' => 3],
                        ['item_type' => SectionItemType::Feature, 'title' => 'Celebrity promotional activities & media publicity coordination', 'subtitle' => 'Release Activity', 'icon_key' => 'radio', 'sort_order' => 4],
                        ['item_type' => SectionItemType::Feature, 'title' => 'Premiere & screening promotional communication where offered', 'subtitle' => 'Release Activity', 'icon_key' => 'film', 'sort_order' => 5],
                        ['item_type' => SectionItemType::Feature, 'title' => 'Paid digital campaigns & structured campaign reporting', 'subtitle' => 'Release Activity', 'icon_key' => 'bar-chart-3', 'sort_order' => 6],
                    ],
                    'media' => [
                        [
                            'collection' => MediaCollection::Featured,
                            'asset_key' => '08g-film-promotions-1b475f1c3ecd6806',
                            'alt' => 'Illustrative premiere night audience lighting depicting theatrical release visibility',
                        ],
                    ],
                ],
                [
                    'section_key' => 'stage-post-release',
                    'section_type' => SectionType::ImageText,
                    'eyebrow' => 'STAGE 03 — POST-RELEASE',
                    'heading' => 'Sustain the Momentum.',
                    'subheading' => 'Post-Release Communication & Campaign Recap',
                    'description' => 'Continue relevant audience communication after release through approved media content, campaign highlights, interviews and ongoing promotional activities.',
                    'layout_variant' => 'post-release',
                    'theme_variant' => Theme::Light,
                    'configuration' => [
                        'highlighted_phrase' => 'Keep the Story Visible.',
                        'stage_key' => 'post_release',
                        'stage_number' => '03',
                    ],
                    'sort_order' => 6,
                    'items' => [
                        ['item_type' => SectionItemType::Feature, 'title' => 'Continued movie digital promotions & social highlights', 'subtitle' => 'Sustained Promotion', 'icon_key' => 'megaphone', 'sort_order' => 1],
                        ['item_type' => SectionItemType::Feature, 'title' => 'Approved audience feedback & promotional video recaps', 'subtitle' => 'Sustained Promotion', 'icon_key' => 'video', 'sort_order' => 2],
                        ['item_type' => SectionItemType::Feature, 'title' => 'Media interviews, press amplification & editorial features', 'subtitle' => 'Sustained Promotion', 'icon_key' => 'camera', 'sort_order' => 3],
                        ['item_type' => SectionItemType::Feature, 'title' => 'Creator content, meme communication & streaming release support where offered', 'subtitle' => 'Sustained Promotion', 'icon_key' => 'globe', 'sort_order' => 4],
                        ['item_type' => SectionItemType::Text, 'title' => 'Campaign reach, impressions, engagement & video views', 'subtitle' => 'Reporting Scope', 'sort_order' => 5],
                        ['item_type' => SectionItemType::Text, 'title' => 'Media coverage, content deliverables & creator activity summaries', 'subtitle' => 'Reporting Scope', 'sort_order' => 6],
                    ],
                    'media' => [
                        [
                            'collection' => MediaCollection::Featured,
                            'asset_key' => '08g-film-promotions-e56f7cf09d550043',
                            'alt' => 'Evening camera crew capturing post-release cinema audience conversation',
                        ],
                    ],
                ],
                [
                    'section_key' => 'celebrity-influencer-collaborations',
                    'section_type' => SectionType::Capabilities,
                    'eyebrow' => 'CELEBRITY, CREATORS & MEME MARKETING',
                    'heading' => 'The Right Voices.',
                    'description' => 'Connect promotional communication with relevant creators, influencers and talent-led content through coordinated campaign planning and approved collaborations.',
                    'theme_variant' => Theme::Dark,
                    'configuration' => [
                        'surface_theme' => 'graphite',
                        'highlighted_phrase' => 'Meaningful Audience Connections.',
                    ],
                    'sort_order' => 7,
                    'items' => [
                        ['item_type' => SectionItemType::Feature, 'title' => 'Celebrity promotional planning & appearance coordination', 'subtitle' => 'Talent & Creators', 'icon_key' => 'award', 'sort_order' => 1],
                        ['item_type' => SectionItemType::Feature, 'title' => 'Influencer identification & creator relevance assessment', 'subtitle' => 'Talent & Creators', 'icon_key' => 'users', 'sort_order' => 2],
                        ['item_type' => SectionItemType::Feature, 'title' => 'Influencer campaign briefs, branded entertainment & creator videos', 'subtitle' => 'Talent & Creators', 'icon_key' => 'video', 'sort_order' => 3],
                        ['item_type' => SectionItemType::Feature, 'title' => 'Promotional interviews, content approval & deliverable tracking', 'subtitle' => 'Talent & Creators', 'icon_key' => 'megaphone', 'sort_order' => 4],
                        ['item_type' => SectionItemType::Feature, 'title' => 'Film-related meme concepts & culturally relevant storytelling', 'subtitle' => 'Meme Marketing', 'description' => 'Platform-appropriate creative communication built around approved film references, editorial review and authentic creator collaboration.', 'icon_key' => 'sparkles', 'sort_order' => 5],
                        ['item_type' => SectionItemType::Feature, 'title' => 'Shareable digital formats without artificial engagement', 'subtitle' => 'Meme Marketing', 'description' => 'Structured approval workflows preserving intellectual property and genuine audience conversation.', 'icon_key' => 'lightbulb', 'sort_order' => 6],
                    ],
                    'media' => [
                        [
                            'collection' => MediaCollection::Featured,
                            'asset_key' => '08g-film-promotions-a690b6c31fbf3464',
                            'alt' => 'Celebratory behind-the-scenes production moment illustrating creator and cast collaborations',
                        ],
                    ],
                ],
                [
                    'section_key' => 'film-media-publicity',
                    'section_type' => SectionType::ImageText,
                    'eyebrow' => 'FILM MEDIA & PUBLICITY',
                    'heading' => 'Stories That Travel',
                    'subheading' => 'Press Meets, Interviews & Coordinated Publicity',
                    'description' => 'Support film communication through coordinated media outreach, press materials, interviews, promotional events and approved publicity activities.',
                    'theme_variant' => Theme::Dark,
                    'configuration' => ['highlighted_phrase' => 'Beyond the Screen.'],
                    'sort_order' => 8,
                    'items' => [
                        ['item_type' => SectionItemType::Feature, 'title' => 'Film public relations planning & entertainment announcements', 'subtitle' => 'Publicity', 'icon_key' => 'radio', 'sort_order' => 1],
                        ['item_type' => SectionItemType::Feature, 'title' => 'Press release preparation & approved media kit distribution', 'subtitle' => 'Publicity', 'icon_key' => 'layers', 'sort_order' => 2],
                        ['item_type' => SectionItemType::Feature, 'title' => 'Media outreach coordination, press meets & event publicity', 'subtitle' => 'Publicity', 'icon_key' => 'camera', 'sort_order' => 3],
                        ['item_type' => SectionItemType::Feature, 'title' => 'Film interviews, promotional features & transparent coverage monitoring', 'subtitle' => 'Publicity', 'icon_key' => 'mic', 'sort_order' => 4],
                    ],
                    'media' => [
                        [
                            'collection' => MediaCollection::Featured,
                            'asset_key' => '08g-film-promotions-6a2d44b8b706076a',
                            'alt' => 'Film press conference stage setup representing coordinated media publicity',
                        ],
                    ],
                ],
                [
                    'section_key' => 'integrated-film-services',
                    'section_type' => SectionType::ServicesGrid,
                    'eyebrow' => 'INTEGRATED FILM MARKETING',
                    'heading' => 'Strategy. Creativity. Media.',
                    'description' => 'A connected approach to entertainment promotion, bringing digital strategy, creative production, influencer communication and publicity together around the requirements of each film campaign.',
                    'theme_variant' => Theme::Light,
                    'configuration' => ['highlighted_phrase' => 'Working Together.', 'max_items' => 8],
                    'sort_order' => 9,
                ],
                [
                    'section_key' => 'featured-film-campaigns',
                    'section_type' => SectionType::PortfolioShowcase,
                    'eyebrow' => 'FEATURED FILM CAMPAIGNS',
                    'heading' => 'Campaigns Built for',
                    'description' => 'Published film promotional campaigns and associated case studies approved for public presentation.',
                    'theme_variant' => Theme::Dark,
                    'configuration' => ['highlighted_phrase' => 'Audience Connection.', 'max_items' => 6],
                    'sort_order' => 10,
                ],
                [
                    'section_key' => 'film-promotion-faqs',
                    'section_type' => SectionType::Faqs,
                    'eyebrow' => 'FILM PROMOTION FAQS',
                    'heading' => 'Questions Around',
                    'description' => 'Practical answers regarding campaign planning, promotional stages, collaborations, and commercial scoping.',
                    'theme_variant' => Theme::Light,
                    'configuration' => ['highlighted_phrase' => 'Film Campaigns.'],
                    'sort_order' => 11,
                ],
                [
                    'section_key' => 'film-campaign-cta',
                    'section_type' => SectionType::Cta,
                    'eyebrow' => 'LET\'S PROMOTE YOUR NEXT FILM',
                    'heading' => 'Your Film. Your Story.',
                    'description' => 'Whether you are planning a first-look announcement, preparing for theatrical release or developing a continued promotional campaign, tell us about your film and the audience you want to reach.',
                    'theme_variant' => Theme::Light,
                    'configuration' => [
                        'surface_theme' => 'champagne',
                        'highlighted_phrase' => 'Let\'s Make It Visible.',
                        'secondary_cta_label' => 'Get in Touch',
                        'secondary_cta_url' => '/contact',
                    ],
                    'sort_order' => 12,
                    'items' => [
                        [
                            'item_type' => SectionItemType::Cta,
                            'title' => 'Discuss Your Film Campaign',
                            'link_label' => 'Discuss Your Film Campaign',
                            'link_url' => '/contact?type=film_promotion&service=film-entertainment-promotions',
                            'sort_order' => 1,
                        ],
                    ],
                    'media' => [
                        [
                            'collection' => MediaCollection::Featured,
                            'asset_key' => '08j-section-backgrounds-c5b2229e8ed07072',
                            'alt' => 'Champagne gold satin texture background',
                        ],
                    ],
                ],
            ];

            foreach ($sections as $def) {
                $existing = $page->sections()->where('section_key', $def['section_key'])->first();
                if ($existing !== null) {
                    continue;
                }

                $section = PageSection::create([
                    'page_id' => $page->id,
                    'section_key' => $def['section_key'],
                    'section_type' => $def['section_type'],
                    'internal_label' => $def['heading'],
                    'eyebrow' => $def['eyebrow'],
                    'heading' => $def['heading'],
                    'subheading' => $def['subheading'] ?? null,
                    'description' => $def['description'],
                    'layout_variant' => $def['layout_variant'] ?? null,
                    'theme_variant' => $def['theme_variant'],
                    'configuration' => $def['configuration'] ?? null,
                    'sort_order' => $def['sort_order'],
                    'is_enabled' => true,
                ]);

                /** @var list<array<string, mixed>> $itemsDef */
                $itemsDef = is_array($def['items'] ?? null) ? array_values($def['items']) : [];
                foreach ($itemsDef as $itemDef) {
                    $section->items()->create([
                        'item_type' => $itemDef['item_type'],
                        'title' => $itemDef['title'],
                        'subtitle' => $itemDef['subtitle'] ?? null,
                        'description' => $itemDef['description'] ?? null,
                        'icon_key' => $itemDef['icon_key'] ?? null,
                        'link_label' => $itemDef['link_label'] ?? null,
                        'link_url' => $itemDef['link_url'] ?? null,
                        'configuration' => $itemDef['configuration'] ?? null,
                        'sort_order' => $itemDef['sort_order'],
                        'is_enabled' => true,
                    ]);
                }

                /** @var list<array<string, mixed>> $mediaDefList */
                $mediaDefList = is_array($def['media'] ?? null) ? array_values($def['media']) : [];
                foreach ($mediaDefList as $idx => $mediaDef) {
                    $asset = MediaAsset::query()->where('asset_key', $mediaDef['asset_key'])->first();
                    if ($asset !== null) {
                        MediaAssignment::firstOrCreate(
                            [
                                'assignable_type' => 'page-section',
                                'assignable_id' => $section->id,
                                'media_asset_id' => $asset->id,
                                'collection_key' => $mediaDef['collection']->value,
                            ],
                            [
                                'sort_order' => $idx + 1,
                                'alt_text_override' => $mediaDef['alt'],
                            ],
                        );
                    }
                }
            }

            /** @var FaqCategory|null $faqCategory */
            $faqCategory = FaqCategory::query()->where('slug', 'film-promotions')->first();
            $filmService = Service::query()->where('slug', 'film-entertainment-promotions')->first();

            if ($faqCategory !== null) {
                $proposedFaqs = [
                    [
                        'question' => 'What stages of film promotion can Visual Vibe Media support?',
                        'answer' => '<p>The promotional approach can include pre-release communication, theatrical release campaigns and post-release marketing, depending on the film\'s requirements and agreed scope.</p>',
                    ],
                    [
                        'question' => 'Can you support teaser and trailer promotions?',
                        'answer' => '<p>Promotional planning may include teaser and trailer campaign communication, creative content, digital promotions and relevant influencer collaborations.</p>',
                    ],
                    [
                        'question' => 'Do you coordinate celebrity and influencer promotions?',
                        'answer' => '<p>Celebrity and influencer promotional activities may be coordinated according to campaign requirements, approved talent participation and available collaboration arrangements.</p>',
                    ],
                    [
                        'question' => 'Can you handle meme marketing for films?',
                        'answer' => '<p>Meme marketing may form part of a film\'s digital promotional strategy, using approved creative concepts and audience-relevant communication.</p>',
                    ],
                    [
                        'question' => 'Can you promote films in different languages?',
                        'answer' => '<p>Campaign requirements, target audiences and language preferences should be discussed during project planning to determine an appropriate promotional approach.</p>',
                    ],
                    [
                        'question' => 'How early should we start film promotion planning?',
                        'answer' => '<p>The appropriate starting point depends on the release plan, campaign scope, available promotional materials and required activities.</p>',
                    ],
                    [
                        'question' => 'How much does a film promotion campaign cost?',
                        'answer' => '<p>Campaign requirements, deliverables, promotional channels, collaboration scope and production needs determine the commercial proposal.</p>',
                    ],
                    [
                        'question' => 'Can you guarantee ticket sales or box-office success?',
                        'answer' => '<p>Promotional activities are designed around agreed communication and campaign objectives. Commercial film outcomes depend on multiple factors and cannot be guaranteed through marketing alone.</p>',
                    ],
                ];

                foreach ($proposedFaqs as $idx => $faqDef) {
                    $faq = Faq::query()->firstOrCreate(
                        ['question' => $faqDef['question']],
                        [
                            'faq_category_id' => $faqCategory->id,
                            'answer' => $faqDef['answer'],
                            'status' => 'draft',
                            'sort_order' => $idx + 1,
                        ],
                    );

                    FaqAssignment::query()->firstOrCreate(
                        [
                            'faq_id' => $faq->id,
                            'assignable_type' => 'page',
                            'assignable_id' => $page->id,
                        ],
                        ['sort_order' => $idx + 1],
                    );

                    if ($filmService !== null) {
                        FaqAssignment::query()->firstOrCreate(
                            [
                                'faq_id' => $faq->id,
                                'assignable_type' => 'service',
                                'assignable_id' => $filmService->id,
                            ],
                            ['sort_order' => $idx + 1],
                        );
                    }
                }
            }
        });
    }
}
