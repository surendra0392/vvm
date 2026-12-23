<?php

namespace Database\Seeders;

use App\Enums\AssetStatus;
use App\Enums\MediaCollection;
use App\Enums\PublicationStatus;
use App\Enums\Visibility;
use App\Models\Faq;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\MediaAssignment;
use App\Models\Page;
use App\Models\Service;
use App\Services\Editorial\ContentGraphService;
use App\Services\Media\MediaService;
use App\Services\Seo\PublicCacheInvalidator;
use App\Support\ContentTargets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * Idempotently imports physical website media (when available on disk), exposes
 * only the approved live public assets, wires exact canonical + owner-selected
 * media assignments, and publishes the core public website pages, services,
 * industries, and FAQs with ContentRevision snapshots.
 *
 * Strictly preserves:
 * - Legal drafts (`privacy-policy`, `terms-and-conditions`) in `draft`.
 * - Unused/candidate/brand-graphic/background assets (17) in `private`.
 * - Existing administrator edits, media swaps, and published revisions on reruns.
 * - Zero fake admins, clients, portfolio projects, film campaigns, or enquiries.
 */
class LiveWebsiteSeeder extends Seeder
{
    /** @var list<string> */
    private const array PUBLIC_ASSET_KEYS = [
        // 08A — Homepage hero slides (3)
        '08a-homepage-94a61f58ef3820d3',
        '08a-homepage-9ac6666fc599befb',
        '08a-homepage-a48aa61fb546f13e',
        // 08B — About Us selected imagery (4)
        '08b-about-0256e1f5f1f8cd51',
        '08b-about-87037f0c602573f1',
        '08b-about-8a1b942e051cfa9f',
        '08b-about-f821c65e047900cc',
        // 08C — Services overview hero (1)
        '08c-services-9c662709a50fd9fd',
        // 08D — Individual service hero selections (8)
        '08d-service-heroes-0e89df25a14b47f1',
        '08d-service-heroes-2e28a9396a9fb9c5',
        '08d-service-heroes-89e179b946112079',
        '08d-service-heroes-9e137b6805d2beb1',
        '08d-service-heroes-d2c8c57d7f81b115',
        '08d-service-heroes-da536b09aa8b0550',
        '08d-service-heroes-e200aff5b988ab8c',
        '08d-service-heroes-e30dc59f8df62b61',
        // 08E — Service cards (9)
        '08e-service-cards-0afe869da6b69b8c',
        '08e-service-cards-30ba652a0e4ca9d4',
        '08e-service-cards-35a0a01b8dc17b53',
        '08e-service-cards-752aab5eb9533282',
        '08e-service-cards-8487daccef6fe42f',
        '08e-service-cards-ae00843d48489d69',
        '08e-service-cards-b1d75b945cb82ce1',
        '08e-service-cards-bb970118f60ed345',
        '08e-service-cards-f33aa1950b0cb2c3',
        // 08F — Industries overview, heroes & cards (13)
        '08f-industries-17381f31dcb02a7a',
        '08f-industries-1dad9013c4c3ccc7',
        '08f-industries-255aac48537c9825',
        '08f-industries-2850031edc59973a',
        '08f-industries-56aeb5f7adc99779',
        '08f-industries-7686b378da82c26f',
        '08f-industries-95896a5005147b38',
        '08f-industries-b7e45d221f3841eb',
        '08f-industries-b9f9582f02eb2d88',
        '08f-industries-cce3438126c54001',
        '08f-industries-e5f881589ab7eaeb',
        '08f-industries-faeffb1b091792b2',
        '08f-industries-fd4a2a4e9f69ed04',
        // 08G — Film promotions imagery (6)
        '08g-film-promotions-1b475f1c3ecd6806',
        '08g-film-promotions-30a6b21ec77a692f',
        '08g-film-promotions-6a2d44b8b706076a',
        '08g-film-promotions-a690b6c31fbf3464',
        '08g-film-promotions-c60d1691dc33647a',
        '08g-film-promotions-e56f7cf09d550043',
        // 08H — Portfolio & Contact heroes (2)
        '08h-portfolio-contact-0a5ada425e1b820f',
        '08h-portfolio-contact-281ef4a8585b868a',
        // 08J — Champagne satin CTA background (1)
        '08j-section-backgrounds-c5b2229e8ed07072',
    ];

    /** @var list<string> */
    private const array PUBLISHED_PAGE_SLUGS = [
        'home',
        'about',
        'services',
        'industries',
        'portfolio',
        'film-promotions',
        'contact',
    ];

    /** @var array<int, array{0: string, 1: string}> */
    private const array HERO_SLIDE_ASSIGNMENTS = [
        1 => ['08a-homepage-94a61f58ef3820d3', 'Digital marketing strategy and creative analytics workspace in warm obsidian and gold lighting'],
        2 => ['08a-homepage-9ac6666fc599befb', 'Cinema production camera rig, lighting, and director monitor in a moody studio'],
        3 => ['08a-homepage-a48aa61fb546f13e', 'Golden red-carpet film premiere spotlight with cinema reel and theatrical entrance'],
    ];

    /** @var list<array{0: string, 1: string, 2: string, 3: string, 4: string, 5: int}> */
    private const array PAGE_SECTION_ASSIGNMENTS = [
        ['home', 'film-promotions-spotlight', 'hero', '08g-film-promotions-30a6b21ec77a692f', 'Golden red-carpet film premiere spotlight', 0],
        ['home', 'project-enquiry-cta', 'featured', '08j-section-backgrounds-c5b2229e8ed07072', 'Soft champagne gold subtle satin architectural texture', 0],
        ['about', 'about-hero', 'hero', '08b-about-0256e1f5f1f8cd51', 'Cinematic creative studio workspace at Visual Vibe Media', 0],
        ['about', 'company-introduction', 'featured', '08b-about-87037f0c602573f1', 'Creative studio direction, craft and collaborative planning', 0],
        ['about', 'our-story', 'featured', '08b-about-8a1b942e051cfa9f', 'Cinematic film studio camera and lighting gear in golden light', 0],
        ['about', 'creative-capabilities', 'featured', '08b-about-f821c65e047900cc', 'Creative production editing suite in warm ambient lighting', 0],
        ['about', 'about-cta', 'featured', '08j-section-backgrounds-c5b2229e8ed07072', 'Champagne gold satin texture background', 0],
        ['services', 'services-hero', 'hero', '08c-services-9c662709a50fd9fd', 'Visual Vibe Media creative services studio', 0],
        ['services', 'services-cta', 'featured', '08j-section-backgrounds-c5b2229e8ed07072', 'Champagne gold satin texture background', 0],
        ['industries', 'industries-hero', 'hero', '08f-industries-56aeb5f7adc99779', 'Luxury architectural boulevard at blue hour', 0],
        ['industries', 'industries-cta', 'featured', '08j-section-backgrounds-c5b2229e8ed07072', 'Champagne gold satin texture background', 0],
        ['portfolio', 'portfolio-hero', 'hero', '08h-portfolio-contact-281ef4a8585b868a', 'Curated golden exhibition frames showcasing creative strategy and visual media', 1],
        ['portfolio', 'portfolio-cta', 'featured', '08j-section-backgrounds-c5b2229e8ed07072', 'Champagne gold satin background texture', 1],
        ['film-promotions', 'film-promotions-hero', 'hero', '08g-film-promotions-30a6b21ec77a692f', 'Golden red-carpet cinema premiere visual communicating film promotion campaigns', 1],
        ['film-promotions', 'stage-pre-release', 'featured', '08g-film-promotions-c60d1691dc33647a', 'Creative team planning film pre-release campaign strategy and storyboards', 1],
        ['film-promotions', 'stage-theatrical-release', 'featured', '08g-film-promotions-1b475f1c3ecd6806', 'Illustrative premiere night audience lighting depicting theatrical release visibility', 1],
        ['film-promotions', 'stage-post-release', 'featured', '08g-film-promotions-e56f7cf09d550043', 'Evening camera crew capturing post-release cinema audience conversation', 1],
        ['film-promotions', 'celebrity-influencer-collaborations', 'featured', '08g-film-promotions-a690b6c31fbf3464', 'Celebratory behind-the-scenes production moment illustrating creator and cast collaborations', 1],
        ['film-promotions', 'film-media-publicity', 'featured', '08g-film-promotions-6a2d44b8b706076a', 'Film press conference stage setup representing coordinated media publicity', 1],
        ['film-promotions', 'film-campaign-cta', 'featured', '08j-section-backgrounds-c5b2229e8ed07072', 'Champagne gold satin texture background', 1],
        ['contact', 'contact-hero', 'hero', '08h-portfolio-contact-0a5ada425e1b820f', 'Architectural studio lounge welcoming prospective clients and film production teams to Visual Vibe Media', 1],
    ];

    /** @var array<string, array{card?: array{0: string, 1: string}, hero?: array{0: string, 1: string}}> */
    private const array SERVICE_ASSIGNMENTS = [
        'digital-marketing' => [
            'card' => ['08e-service-cards-f33aa1950b0cb2c3', 'Digital marketing strategy and creative planning editorial card'],
            'hero' => ['08d-service-heroes-2e28a9396a9fb9c5', 'Warm creative content planning meeting for organic digital marketing strategy'],
        ],
        'influencer-marketing' => [
            'card' => ['08e-service-cards-ae00843d48489d69', 'Influencer marketing and creator collaboration editorial card'],
            'hero' => ['08d-service-heroes-e30dc59f8df62b61', 'Golden glow creator studio representing authentic influencer collaborations'],
        ],
        'film-entertainment-promotions' => [
            'card' => ['08e-service-cards-752aab5eb9533282', 'Film and entertainment promotions editorial card'],
        ],
        'video-production-content-creation' => [
            'card' => ['08e-service-cards-30ba652a0e4ca9d4', 'Video production and cinema camera editorial card'],
            'hero' => ['08d-service-heroes-9e137b6805d2beb1', 'Cinematic camera and lighting production set for video content creation'],
        ],
        'creative-designing-branding' => [
            'card' => ['08e-service-cards-b1d75b945cb82ce1', 'Creative designing and branding direction editorial card'],
            'hero' => ['08d-service-heroes-89e179b946112079', 'Luxury branding and identity design workspace with tactile palette materials'],
        ],
        'performance-marketing' => [
            'card' => ['08e-service-cards-35a0a01b8dc17b53', 'Performance marketing analytics and media buying editorial card'],
            'hero' => ['08d-service-heroes-e200aff5b988ab8c', 'Dark editorial performance marketing analytics and paid campaign workspace'],
        ],
        'podcast-media-production' => [
            'card' => ['08e-service-cards-0afe869da6b69b8c', 'Podcast and studio media production editorial card'],
            'hero' => ['08d-service-heroes-d2c8c57d7f81b115', 'Moody warm-lit podcast recording studio with broadcast microphones'],
        ],
        'public-relations-promotions' => [
            'card' => ['08e-service-cards-8487daccef6fe42f', 'Public relations and media promotions editorial card'],
            'hero' => ['08d-service-heroes-da536b09aa8b0550', 'Cinematic press conference spotlight representing external PR and media promotions'],
        ],
        'n-house-pr-public-relations' => [
            'card' => ['08e-service-cards-bb970118f60ed345', 'N-HOUSE PR and public relations editorial card'],
            'hero' => ['08d-service-heroes-0e89df25a14b47f1', 'Executive communications strategy table for N-HOUSE PR and brand voice coordination'],
        ],
    ];

    /** @var array<string, array{card: array{0: string, 1: string}, hero: array{0: string, 1: string}}> */
    private const array INDUSTRY_ASSIGNMENTS = [
        'film-entertainment' => [
            'card' => ['08f-industries-1dad9013c4c3ccc7', 'Film and entertainment industry campaign spotlight'],
            'hero' => ['08f-industries-255aac48537c9825', 'Immersive cinema screening theater glowing in warm gold and obsidian light'],
        ],
        'real-estate' => [
            'card' => ['08f-industries-b7e45d221f3841eb', 'Real estate architectural brand presentation'],
            'hero' => ['08f-industries-cce3438126c54001', 'Golden-hour luxury architectural residence courtyard for real estate marketing'],
        ],
        'fashion-lifestyle' => [
            'card' => ['08f-industries-faeffb1b091792b2', 'Fashion and lifestyle creative campaign direction'],
            'hero' => ['08f-industries-95896a5005147b38', 'Moody luxury archway editorial frame for fashion and lifestyle storytelling'],
        ],
        'food-hospitality' => [
            'card' => ['08f-industries-e5f881589ab7eaeb', 'Food and hospitality brand media production'],
            'hero' => ['08f-industries-2850031edc59973a', 'Candlelit gourmet hospitality table in warm golden atmosphere'],
        ],
        'corporate-business' => [
            'card' => ['08f-industries-b9f9582f02eb2d88', 'Corporate and business brand communication'],
            'hero' => ['08f-industries-7686b378da82c26f', 'Sunset boardroom executive strategy space for corporate communication solutions'],
        ],
        'consumer-brands' => [
            'card' => ['08f-industries-17381f31dcb02a7a', 'Consumer brands creative campaign showcase'],
            'hero' => ['08f-industries-fd4a2a4e9f69ed04', 'Warm-lit luxury consumer product still life representing brand recognition'],
        ],
    ];

    public function run(
        MediaService $mediaService,
        ContentGraphService $graph,
        PublicCacheInvalidator $cacheInvalidator,
    ): void {
        $this->importMissingPhysicalAssets();
        $this->publishApprovedMediaAssets($mediaService);
        $this->ensureMediaAssignments();
        $this->publishInitialLiveContent($graph);
        $cacheInvalidator->forgetAllPublic();
    }

    private function importMissingPhysicalAssets(): void
    {
        $hasMissingPublicOriginals = MediaAsset::query()
            ->whereIn('asset_key', self::PUBLIC_ASSET_KEYS)
            ->get()
            ->contains(function (MediaAsset $asset): bool {
                $original = $asset->getFirstMedia('original');

                return $original === null || ! is_file($original->getPath());
            });

        $hasMissingAnyOriginals = $hasMissingPublicOriginals || MediaAsset::query()
            ->get()
            ->contains(function (MediaAsset $asset): bool {
                $original = $asset->getFirstMedia('original');

                return $original === null || ! is_file($original->getPath());
            });

        if (! $hasMissingAnyOriginals) {
            return;
        }

        Artisan::call('media:import-website-assets', ['--no-interaction' => true]);
    }

    private function publishApprovedMediaAssets(MediaService $mediaService): void
    {
        $privateDisk = (string) config('site.private_media_disk', 'local');
        $bundledWebpDir = storage_path('app/design-assets/website-webp');

        $assets = MediaAsset::query()
            ->whereIn('asset_key', self::PUBLIC_ASSET_KEYS)
            ->get();

        $total = $assets->count();
        $index = 0;

        foreach ($assets as $asset) {
            $index++;
            $original = $asset->getFirstMedia('original');
            $hasOriginalFile = $original !== null && is_file($original->getPath());

            if (! $hasOriginalFile) {
                $bundledPath = $bundledWebpDir.DIRECTORY_SEPARATOR.$asset->asset_key.'.webp';
                if (! is_file($bundledPath)) {
                    continue;
                }

                try {
                    if ($this->command !== null) {
                        $this->command->getOutput()->writeln("  [{$index}/{$total}] Importing {$asset->asset_key}");
                    }
                    $dimensions = @getimagesize($bundledPath);
                    $asset->clearMediaCollection('original');
                    MediaAsset::$skipOriginalConversions = true;
                    try {
                        $asset->addMedia($bundledPath)
                            ->preservingOriginal()
                            ->usingFileName($asset->asset_key.'.webp')
                            ->toMediaCollection('original', $privateDisk);
                    } finally {
                        MediaAsset::$skipOriginalConversions = false;
                    }

                    $asset->update([
                        'mime_type' => 'image/webp',
                        'width' => is_array($dimensions) ? $dimensions[0] : $asset->width,
                        'height' => is_array($dimensions) ? $dimensions[1] : $asset->height,
                        'file_size' => (int) filesize($bundledPath),
                        'checksum' => (string) hash_file('sha256', $bundledPath),
                        'visibility' => Visibility::Public,
                        'asset_status' => AssetStatus::Active,
                        'conversion_status' => 'ready',
                        'conversion_error' => null,
                    ]);

                    $asset->unsetRelation('media');
                    $mediaService->publishDeliveryCopy($asset);
                } catch (Throwable $e) {
                    $asset->update([
                        'conversion_status' => 'failed',
                        'conversion_error' => substr($e->getMessage(), 0, 500),
                    ]);
                    if ($this->command !== null) {
                        $this->command->warn("Failed importing bundled WebP for {$asset->asset_key}: {$e->getMessage()}");
                    }
                }

                continue;
            }

            if ($asset->visibility !== Visibility::Public || $asset->asset_status !== AssetStatus::Active) {
                $asset->update([
                    'visibility' => Visibility::Public,
                    'asset_status' => AssetStatus::Active,
                ]);
            }

            $delivery = $asset->getFirstMedia('public_delivery');
            if ($delivery === null || ! is_file($delivery->getPath())) {
                if ($this->command !== null) {
                    $this->command->getOutput()->writeln("  [{$index}/{$total}] Publishing {$asset->asset_key}");
                }
                $mediaService->publishDeliveryCopy($asset);
            }
        }
    }

    private function ensureMediaAssignments(): void
    {
        /** @var array<string, int> $assetIds */
        $assetIds = MediaAsset::query()
            ->whereIn('asset_key', self::PUBLIC_ASSET_KEYS)
            ->pluck('id', 'asset_key')
            ->all();

        // Homepage hero slider items (1..3)
        $homePage = Page::query()->where('slug', 'home')->first();
        if ($homePage !== null) {
            $heroSlider = $homePage->sections()
                ->where('section_key', 'hero-slider')
                ->first();

            if ($heroSlider !== null) {
                $items = $heroSlider->items()->get()->keyBy('sort_order');
                foreach (self::HERO_SLIDE_ASSIGNMENTS as $sortOrder => [$assetKey, $altText]) {
                    $item = $items->get($sortOrder);
                    if ($item !== null && isset($assetIds[$assetKey])) {
                        $this->assignIfEmpty($item, MediaCollection::Hero, $assetIds[$assetKey], $altText, 0);
                    }
                }
            }
        }

        // Page sections
        $pagesBySlug = Page::query()->whereIn('slug', self::PUBLISHED_PAGE_SLUGS)->get()->keyBy('slug');
        foreach (self::PAGE_SECTION_ASSIGNMENTS as [$pageSlug, $sectionKey, $collectionKey, $assetKey, $altText, $sortOrder]) {
            $page = $pagesBySlug->get($pageSlug);
            if ($page === null || ! isset($assetIds[$assetKey])) {
                continue;
            }

            $section = $page->sections()
                ->where('section_key', $sectionKey)
                ->first();

            if ($section !== null) {
                $this->assignIfEmpty($section, MediaCollection::from($collectionKey), $assetIds[$assetKey], $altText, $sortOrder);
            }
        }

        // Services (9 cards + 8 heroes)
        $servicesBySlug = Service::query()->whereIn('slug', array_keys(self::SERVICE_ASSIGNMENTS))->get()->keyBy('slug');
        foreach (self::SERVICE_ASSIGNMENTS as $slug => $slots) {
            $service = $servicesBySlug->get($slug);
            if ($service === null) {
                continue;
            }

            foreach ($slots as $collectionKey => [$assetKey, $altText]) {
                if (isset($assetIds[$assetKey])) {
                    $this->assignIfEmpty($service, MediaCollection::from($collectionKey), $assetIds[$assetKey], $altText, 0);
                }
            }
        }

        // Industries (6 cards + 6 heroes)
        $industriesBySlug = Industry::query()->whereIn('slug', array_keys(self::INDUSTRY_ASSIGNMENTS))->get()->keyBy('slug');
        foreach (self::INDUSTRY_ASSIGNMENTS as $slug => $slots) {
            $industry = $industriesBySlug->get($slug);
            if ($industry === null) {
                continue;
            }

            foreach ($slots as $collectionKey => [$assetKey, $altText]) {
                if (isset($assetIds[$assetKey])) {
                    $this->assignIfEmpty($industry, MediaCollection::from($collectionKey), $assetIds[$assetKey], $altText, 0);
                }
            }
        }
    }

    private function assignIfEmpty(Model $owner, MediaCollection $collection, int $mediaAssetId, string $altText, int $sortOrder): void
    {
        $alias = ContentTargets::aliasFor($owner);

        $exists = MediaAssignment::query()
            ->where('assignable_type', $alias)
            ->where('assignable_id', (int) $owner->getKey())
            ->where('collection_key', $collection->value)
            ->exists();

        if ($exists) {
            return;
        }

        MediaAssignment::create([
            'media_asset_id' => $mediaAssetId,
            'assignable_type' => $alias,
            'assignable_id' => (int) $owner->getKey(),
            'collection_key' => $collection,
            'sort_order' => $sortOrder,
            'alt_text_override' => $altText,
        ]);
    }

    private function publishInitialLiveContent(ContentGraphService $graph): void
    {
        $pages = Page::query()->whereIn('slug', self::PUBLISHED_PAGE_SLUGS)->get();
        foreach ($pages as $page) {
            $this->publishDraftIfNeeded($page, $graph);
        }

        foreach (Service::query()->whereIn('slug', array_keys(ServiceSeeder::SERVICES))->get() as $service) {
            $this->publishDraftIfNeeded($service, $graph);
        }

        foreach (Industry::query()->whereIn('slug', array_keys(self::INDUSTRY_ASSIGNMENTS))->get() as $industry) {
            $this->publishDraftIfNeeded($industry, $graph);
        }

        foreach (Faq::query()->where('status', PublicationStatus::Draft)->get() as $faq) {
            $this->publishDraftIfNeeded($faq, $graph);
        }
    }

    private function publishDraftIfNeeded(Model $entity, ContentGraphService $graph): void
    {
        $status = $entity->getAttribute('status');
        $publishedRevisionId = $entity->getAttribute('published_revision_id');

        if ($status === PublicationStatus::Archived || ($status === PublicationStatus::Published && $publishedRevisionId !== null)) {
            return;
        }

        if ($status !== PublicationStatus::Draft && $status !== PublicationStatus::Published) {
            return;
        }

        $revision = $graph->createRevision($entity, null, 'Initial live website seed snapshot');

        $entity->forceFill([
            'status' => PublicationStatus::Published,
            'published_at' => $entity->getAttribute('published_at') ?? now(),
            'published_revision_id' => $revision->getKey(),
            'has_unpublished_changes' => false,
        ])->save();
    }
}
