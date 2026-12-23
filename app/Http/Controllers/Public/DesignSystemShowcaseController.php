<?php

namespace App\Http\Controllers\Public;

use App\Services\RichText\RichTextSanitizer;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Development-only component showcase controller (/dev/design-system).
 *
 * Uses clearly labeled illustrative fixtures only—never leaks confidential database
 * content, never exposes private media originals, and is blocked (404) outside local/testing.
 */
final class DesignSystemShowcaseController
{
    public function __construct(
        private readonly RichTextSanitizer $richText,
    ) {}

    public function __invoke(): Response
    {
        $canonicalBase = rtrim(config()->string('site.canonical_url'), '/');

        $illustrativeServices = [
            [
                'id' => 1,
                'name' => 'Digital Marketing',
                'slug' => 'digital-marketing',
                'short_description' => 'Full-funnel strategy, organic reach, and integrated digital storytelling.',
                'icon_key' => 'megaphone',
                'destination_type' => 'detail',
                'href' => '/services/digital-marketing',
                'is_featured' => true,
                'card_media' => null,
            ],
            [
                'id' => 2,
                'name' => 'Influencer Marketing',
                'slug' => 'influencer-marketing',
                'short_description' => 'Curated creator partnerships and high-trust cultural collaborations.',
                'icon_key' => 'users',
                'destination_type' => 'detail',
                'href' => '/services/influencer-marketing',
                'is_featured' => true,
                'card_media' => null,
            ],
            [
                'id' => 3,
                'name' => 'Film & Entertainment Promotions',
                'slug' => 'film-entertainment-promotions',
                'short_description' => 'End-to-end pre-release, theatrical launch, and post-release cinema buzz.',
                'icon_key' => 'clapperboard',
                'destination_type' => 'dedicated_page',
                'href' => '/film-promotions',
                'is_featured' => true,
                'card_media' => null,
            ],
            [
                'id' => 4,
                'name' => 'Video Production & Content Creation',
                'slug' => 'video-production-content-creation',
                'short_description' => 'Commercial films, brand narratives, and cinema-grade visual production.',
                'icon_key' => 'video',
                'destination_type' => 'detail',
                'href' => '/services/video-production-content-creation',
                'is_featured' => true,
                'card_media' => null,
            ],
            [
                'id' => 5,
                'name' => 'Creative Designing & Branding',
                'slug' => 'creative-designing-branding',
                'short_description' => 'Distinctive brand identities, visual systems, and campaign art direction.',
                'icon_key' => 'layers',
                'destination_type' => 'detail',
                'href' => '/services/creative-designing-branding',
                'is_featured' => false,
                'card_media' => null,
            ],
            [
                'id' => 6,
                'name' => 'Performance Marketing',
                'slug' => 'performance-marketing',
                'short_description' => 'Data-disciplined paid acquisition designed for measurable growth.',
                'icon_key' => 'trending-up',
                'destination_type' => 'detail',
                'href' => '/services/performance-marketing',
                'is_featured' => false,
                'card_media' => null,
            ],
            [
                'id' => 7,
                'name' => 'Podcast & Media Production',
                'slug' => 'podcast-media-production',
                'short_description' => 'Studio-grade audio-visual podcasts, show packaging, and distribution.',
                'icon_key' => 'mic',
                'destination_type' => 'detail',
                'href' => '/services/podcast-media-production',
                'is_featured' => false,
                'card_media' => null,
            ],
            [
                'id' => 8,
                'name' => 'Public Relations & Promotions',
                'slug' => 'public-relations-promotions',
                'short_description' => 'Editorial press coverage, event visibility, and reputation stewardship.',
                'icon_key' => 'radio',
                'destination_type' => 'detail',
                'href' => '/services/public-relations-promotions',
                'is_featured' => false,
                'card_media' => null,
            ],
            [
                'id' => 9,
                'name' => 'N-HOUSE PR & PUBLIC RELATIONS',
                'slug' => 'n-house-pr-public-relations',
                'short_description' => 'Embedded communications desk, talent publicity, and rapid press coordination.',
                'icon_key' => 'sparkles',
                'destination_type' => 'detail',
                'href' => '/services/n-house-pr-public-relations',
                'is_featured' => false,
                'card_media' => null,
            ],
        ];

        $illustrativeIndustries = [
            ['id' => 1, 'name' => 'Film & Entertainment', 'slug' => 'film-entertainment', 'short_description' => 'Theatrical campaigns, teaser launches, and audience momentum.', 'icon_key' => 'clapperboard', 'href' => '/industries/film-entertainment', 'is_featured' => true, 'card_media' => null],
            ['id' => 2, 'name' => 'Real Estate', 'slug' => 'real-estate', 'short_description' => 'Luxury property launches, spatial storytelling, and qualified lead pipelines.', 'icon_key' => 'building-2', 'href' => '/industries/real-estate', 'is_featured' => true, 'card_media' => null],
            ['id' => 3, 'name' => 'Fashion & Lifestyle', 'slug' => 'fashion-lifestyle', 'short_description' => 'Editorial lookbooks, creator campaigns, and aspirational brand positioning.', 'icon_key' => 'shopping-bag', 'href' => '/industries/fashion-lifestyle', 'is_featured' => true, 'card_media' => null],
            ['id' => 4, 'name' => 'Food & Hospitality', 'slug' => 'food-hospitality', 'short_description' => 'Culinary visuals, destination storytelling, and local discovery.', 'icon_key' => 'utensils', 'href' => '/industries/food-hospitality', 'is_featured' => false, 'card_media' => null],
            ['id' => 5, 'name' => 'Corporate & Business', 'slug' => 'corporate-business', 'short_description' => 'Executive positioning, corporate films, and stakeholder communications.', 'icon_key' => 'briefcase', 'href' => '/industries/corporate-business', 'is_featured' => false, 'card_media' => null],
            ['id' => 6, 'name' => 'Consumer Brands', 'slug' => 'consumer-brands', 'short_description' => 'Go-to-market creative systems, product films, and digital scale.', 'icon_key' => 'package', 'href' => '/industries/consumer-brands', 'is_featured' => false, 'card_media' => null],
        ];

        $richTextSample = $this->richText->toAst(
            '<h2>Editorial Rich Text Specimen</h2>'.
            '<p>This paragraph demonstrates the <strong>Phase 09J public AST renderer</strong> built on the sanitized Phase 09E.1 pipeline with zero <code>dangerouslySetInnerHTML</code>.</p>'.
            '<blockquote>Cinematic storytelling paired with strategic discipline turns attention into lasting brand equity.</blockquote>'.
            '<ul><li>Semantic typography in Montserrat and Poppins</li><li>Safe validated internal and external hyperlinks such as <a href="https://visualvibemedia.in/" target="_blank">Visual Vibe Media</a></li><li>Strict separation from the administration TipTap editor bundle</li></ul>'
        );

        return Inertia::render('public/dev/design-system', [
            'seo' => [
                'title' => 'Public Design System Showcase (Dev Only) — '.config()->string('app.name'),
                'description' => 'Development-only Visual Vibe Media public component showcase.',
                'canonical' => $canonicalBase.'/dev/design-system',
                'robots_index' => false,
                'robots_follow' => false,
            ],
            'illustrativeNotice' => 'Development-only component showcase. Sample portfolio cards, film cards, metrics, and quotes below are clearly labeled illustrative fixtures and are never persisted to the database or shown on production pages.',
            'fixtures' => [
                'services' => $illustrativeServices,
                'industries' => $illustrativeIndustries,
                'richTextNodes' => $richTextSample,
                'processSteps' => [
                    ['step' => '01', 'title' => 'Understanding Your Brand', 'description' => 'Deep discovery across audience behavior, brand voice, and commercial goals.', 'icon_key' => 'search'],
                    ['step' => '02', 'title' => 'Strategy & Planning', 'description' => 'Channel architecture, narrative pillars, and milestone scheduling.', 'icon_key' => 'compass'],
                    ['step' => '03', 'title' => 'Creative Development', 'description' => 'Art direction, film scripts, design systems, and campaign assets.', 'icon_key' => 'pen-tool'],
                    ['step' => '04', 'title' => 'Campaign Execution', 'description' => 'Synchronized rollout across digital, media, press, and experiential touchpoints.', 'icon_key' => 'rocket'],
                    ['step' => '05', 'title' => 'Monitoring & Optimization', 'description' => 'Continuous performance tracking, creative iteration, and clear reporting.', 'icon_key' => 'bar-chart-3'],
                ],
                'faqs' => [
                    [
                        'id' => 1,
                        'question' => 'How does Visual Vibe Media structure an integrated brand or film campaign?',
                        'answer_nodes' => $this->richText->toAst('<p>Every engagement begins with brand and audience alignment, followed by creative direction, multi-channel production, and structured rollout milestones tailored to your launch window.</p>'),
                    ],
                    [
                        'id' => 2,
                        'question' => 'Can you handle both digital marketing and physical film or media production?',
                        'answer_nodes' => $this->richText->toAst('<p>Yes. Our teams integrate creative strategy, video and podcast production, influencer collaborations, performance media, and public relations under one unified creative direction.</p>'),
                    ],
                    [
                        'id' => 3,
                        'question' => 'How do confidential or pre-release film campaigns stay protected?',
                        'answer_nodes' => $this->richText->toAst('<p>Pre-release assets, embargoed schedules, and campaign documentation are maintained in private access-controlled workflows and are never published without explicit approval.</p>'),
                    ],
                ],
                'sampleLogoAsset' => is_file(public_path('images/brand/vvm-logo-light.png'))
                    ? [
                        'id' => 0,
                        'src' => '/images/brand/vvm-logo-light.png',
                        'variants' => ['card' => '/images/brand/vvm-logo-light.png'],
                        'srcset' => [['url' => '/images/brand/vvm-logo-light.png', 'width' => 640]],
                        'width' => 640,
                        'height' => 388,
                        'aspect_ratio' => 1.6495,
                        'alt' => 'Visual Vibe Media primary brand lockup on light surface',
                        'is_decorative' => false,
                        'caption' => 'Approved owner-supplied light-surface brand artwork (640×388 lossless web copy).',
                        'focal_point' => ['x' => 0.5, 'y' => 0.5],
                    ]
                    : null,
            ],
        ]);
    }
}
