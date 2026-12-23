<?php

namespace Database\Seeders;

use App\Enums\MediaCollection;
use App\Enums\PageType;
use App\Enums\SectionItemType;
use App\Enums\SectionType;
use App\Enums\SitemapFrequency;
use App\Enums\Theme;
use App\Models\MediaAsset;
use App\Models\MediaAssignment;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\PortfolioCategory;
use App\Models\SeoMetadata;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Idempotent foundational seeder for the Our Work / Portfolio CMS page (`pages.slug = portfolio`).
 *
 * Non-destructive guarantees:
 * - Preserves existing administrator edits, existing sections, published revisions, and categories.
 * - Keeps the `portfolio` page in `draft` status and keeps `08H-01-portfolio-hero` strictly `private`.
 * - Seeds ZERO fake portfolio projects, fake case studies, fake metrics, or fake client testimonials.
 */
class PortfolioPageSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $categories = [
                'digital-marketing' => 'Digital Marketing',
                'branding' => 'Branding',
                'video-production' => 'Video Production',
                'film-promotions' => 'Film Promotions',
                'influencer-campaigns' => 'Influencer Campaigns',
                'public-relations' => 'Public Relations',
                'performance-marketing' => 'Performance Marketing',
            ];

            $sort = 1;
            foreach ($categories as $slug => $name) {
                PortfolioCategory::firstOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $name,
                        'sort_order' => $sort++,
                        'is_active' => true,
                    ],
                );
            }

            /** @var Page $page */
            $page = Page::query()
                ->where('page_type', PageType::Portfolio->value)
                ->orWhere('slug', 'portfolio')
                ->first() ?? Page::create([
                    'title' => 'Our Work / Portfolio',
                    'slug' => 'portfolio',
                    'page_type' => PageType::Portfolio,
                    'template_key' => 'portfolio',
                    'excerpt' => 'Explore the intersection of strategy, creativity and media through our selected work and creative projects.',
                    'status' => 'draft',
                ]);

            if (! is_string($page->excerpt) || trim($page->excerpt) === '') {
                $page->forceFill([
                    'excerpt' => 'Explore the intersection of strategy, creativity and media through our selected work and creative projects.',
                ])->save();
            }

            if ($page->seo()->doesntExist()) {
                SeoMetadata::create([
                    'seoable_type' => 'page',
                    'seoable_id' => $page->id,
                    'meta_title' => 'Our Work — Portfolio & Case Studies | Visual Vibe Media',
                    'meta_description' => 'Explore selected creative projects, digital marketing campaigns, branding, media production and entertainment promotions by Visual Vibe Media.',
                    'canonical_url' => rtrim(config()->string('site.canonical_url'), '/').'/portfolio',
                    'og_title' => 'Our Work — Visual Vibe Media',
                    'og_description' => 'Selected work across creative design, digital marketing, media production and film promotions.',
                    'robots_index' => true,
                    'robots_follow' => true,
                    'include_in_sitemap' => true,
                    'sitemap_priority' => 0.85,
                    'sitemap_change_frequency' => SitemapFrequency::Weekly,
                ]);
            }

            $sections = [
                [
                    'section_key' => 'portfolio-hero',
                    'section_type' => SectionType::Hero,
                    'eyebrow' => 'OUR WORK',
                    'heading' => 'Ideas Brought to Life.',
                    'subheading' => 'Creativity Made Visible.',
                    'description' => 'Explore the intersection of strategy, creativity and media through our selected work and creative projects.',
                    'theme_variant' => Theme::Dark,
                    'configuration' => ['highlighted_phrase' => 'Creativity Made Visible.', 'hero_variant' => 'cinematic'],
                    'sort_order' => 1,
                    'items' => [
                        [
                            'item_type' => SectionItemType::Cta,
                            'title' => 'Explore Selected Work',
                            'link_label' => 'Explore Selected Work',
                            'link_url' => '/portfolio#portfolio-showcase',
                            'sort_order' => 1,
                        ],
                    ],
                    'media' => [
                        [
                            'collection' => MediaCollection::Hero,
                            'asset_key' => '08h-portfolio-contact-281ef4a8585b868a',
                            'alt' => 'Curated golden exhibition frames showcasing creative strategy and visual media',
                        ],
                    ],
                ],
                [
                    'section_key' => 'portfolio-introduction',
                    'section_type' => SectionType::Introduction,
                    'eyebrow' => 'CURATED EXHIBITION',
                    'heading' => 'Creative Thinking.',
                    'subheading' => 'Purposeful Execution.',
                    'description' => 'Every project begins with an idea, a requirement or a communication challenge. Our approach connects strategy with creative development and coordinated media execution to create work shaped around meaningful objectives.',
                    'theme_variant' => Theme::Light,
                    'configuration' => ['highlighted_phrase' => 'Purposeful Execution.'],
                    'sort_order' => 2,
                ],
                [
                    'section_key' => 'featured-projects',
                    'section_type' => SectionType::FeaturedProjects,
                    'eyebrow' => 'FEATURED EXHIBITION',
                    'heading' => 'Selected Highlights',
                    'description' => 'Featured engagements selected to illustrate strategic clarity, visual craft and coordinated execution.',
                    'theme_variant' => Theme::Dark,
                    'configuration' => ['max_items' => 4],
                    'sort_order' => 3,
                ],
                [
                    'section_key' => 'portfolio-showcase',
                    'section_type' => SectionType::PortfolioShowcase,
                    'eyebrow' => 'COMPLETE ARCHIVE',
                    'heading' => 'Explore Project Showcase',
                    'description' => 'Filter verified public work by portfolio category, service discipline or industry sector.',
                    'theme_variant' => Theme::Dark,
                    'configuration' => ['surface_theme' => 'graphite', 'show_filters' => true, 'show_search' => true, 'per_page' => 9],
                    'sort_order' => 4,
                ],
                [
                    'section_key' => 'featured-case-studies',
                    'section_type' => SectionType::PortfolioHighlights,
                    'eyebrow' => 'CASE STUDIES',
                    'heading' => 'Strategy Behind The Work',
                    'description' => 'In-depth project narratives detailing creative direction, deliverables and verified outcomes.',
                    'theme_variant' => Theme::Light,
                    'sort_order' => 5,
                ],
                [
                    'section_key' => 'agency-showreel',
                    'section_type' => SectionType::Video,
                    'eyebrow' => 'SHOWREEL',
                    'heading' => 'Visual Storytelling in Motion',
                    'description' => 'Selected moving-image reels curated from approved campaign and production work.',
                    'theme_variant' => Theme::Dark,
                    'sort_order' => 6,
                ],
                [
                    'section_key' => 'clients-partnerships',
                    'section_type' => SectionType::ClientLogos,
                    'eyebrow' => 'BRANDS & PARTNERS',
                    'heading' => 'Trusted Collaborations',
                    'description' => 'Approved clients and production collaborators across industries.',
                    'theme_variant' => Theme::Light,
                    'sort_order' => 7,
                ],
                [
                    'section_key' => 'portfolio-cta',
                    'section_type' => SectionType::Cta,
                    'eyebrow' => "LET'S CREATE TOGETHER",
                    'heading' => 'Your Next Creative Story',
                    'description' => "Tell us what you want to achieve, and let's explore how strategy, creativity and media can come together for your project.",
                    'theme_variant' => Theme::Light,
                    'configuration' => ['surface_theme' => 'champagne', 'highlighted_phrase' => 'Starts Here.'],
                    'sort_order' => 8,
                    'items' => [
                        [
                            'item_type' => SectionItemType::Cta,
                            'title' => 'Start a Project',
                            'link_label' => 'Start a Project',
                            'link_url' => '/contact',
                            'sort_order' => 1,
                        ],
                    ],
                    'media' => [
                        [
                            'collection' => MediaCollection::Featured,
                            'asset_key' => '08j-section-backgrounds-c5b2229e8ed07072',
                            'alt' => 'Champagne gold satin background texture',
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
                    'theme_variant' => $def['theme_variant'],
                    'configuration' => $def['configuration'] ?? null,
                    'sort_order' => $def['sort_order'],
                    'is_enabled' => true,
                ]);

                foreach ($def['items'] ?? [] as $itemDef) {
                    $section->items()->create([
                        'item_type' => $itemDef['item_type'],
                        'title' => $itemDef['title'],
                        'link_label' => $itemDef['link_label'],
                        'link_url' => $itemDef['link_url'],
                        'sort_order' => $itemDef['sort_order'],
                        'is_enabled' => true,
                    ]);
                }

                foreach ($def['media'] ?? [] as $idx => $mediaDef) {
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
        });
    }
}
