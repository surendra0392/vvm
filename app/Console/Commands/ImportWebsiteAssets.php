<?php

namespace App\Console\Commands;

use App\Enums\AssetSource;
use App\Enums\AssetStatus;
use App\Enums\Visibility;
use App\Models\MediaAsset;
use App\Models\MediaFolder;
use App\Services\Media\MediaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Throwable;

class ImportWebsiteAssets extends Command
{
    protected $signature = 'media:import-website-assets
        {--source= : Absolute path to source website assets folder (defaults to E:\\Visual Vibe Media\\assests images or storage/app/design-assets/website)}
        {--dry-run : Audit manifest and source files without modifying storage or database}
        {--public : Also generate public_delivery copies and mark imported website assets public}
        {--retry-failed : Retry conversions for assets marked failed or pending}';

    protected $description = 'Verify SHA-256 checksums, import physical website assets into private storage, generate derivatives, and reconcile canonical slots';

    /**
     * Exact canonical slot mapping for completely unambiguous Phase 08 assets.
     * Ambiguous alternative candidates (5 files for 4 About Us slots; 15 files for 8 Service Hero slots)
     * are preserved intact and explicitly flagged for project owner selection.
     *
     * @var array<string, string>
     */
    private const array UNAMBIGUOUS_CANONICAL_SLOTS = [
        '08a-homepage-94a61f58ef3820d3' => '08A-01-homepage-hero-digital-marketing',
        '08a-homepage-9ac6666fc599befb' => '08A-02-homepage-hero-video-production',
        '08a-homepage-a48aa61fb546f13e' => '08A-03-homepage-hero-film-promotions',
        '08c-services-9c662709a50fd9fd' => '08C-01-services-overview-hero',
        '08e-service-cards-f33aa1950b0cb2c3' => '08E-01-service-card-digital-marketing',
        '08e-service-cards-ae00843d48489d69' => '08E-02-service-card-influencer-marketing',
        '08e-service-cards-752aab5eb9533282' => '08E-03-service-card-film-entertainment-promotions',
        '08e-service-cards-30ba652a0e4ca9d4' => '08E-04-service-card-video-production-content-creation',
        '08e-service-cards-b1d75b945cb82ce1' => '08E-05-service-card-creative-designing-branding',
        '08e-service-cards-35a0a01b8dc17b53' => '08E-06-service-card-performance-marketing',
        '08e-service-cards-0afe869da6b69b8c' => '08E-07-service-card-podcast-media-production',
        '08e-service-cards-8487daccef6fe42f' => '08E-08-service-card-public-relations-promotions',
        '08e-service-cards-bb970118f60ed345' => '08E-09-service-card-n-house-pr-public-relations',
        '08f-industries-56aeb5f7adc99779' => '08F-01-industries-overview-hero',
        '08f-industries-255aac48537c9825' => '08F-02-industry-hero-film-entertainment',
        '08f-industries-cce3438126c54001' => '08F-03-industry-hero-real-estate',
        '08f-industries-95896a5005147b38' => '08F-04-industry-hero-fashion-lifestyle',
        '08f-industries-2850031edc59973a' => '08F-05-industry-hero-food-hospitality',
        '08f-industries-7686b378da82c26f' => '08F-06-industry-hero-corporate-business',
        '08f-industries-fd4a2a4e9f69ed04' => '08F-07-industry-hero-consumer-brands',
        '08f-industries-1dad9013c4c3ccc7' => '08F-08-industry-card-film-entertainment',
        '08f-industries-b7e45d221f3841eb' => '08F-09-industry-card-real-estate',
        '08f-industries-faeffb1b091792b2' => '08F-10-industry-card-fashion-lifestyle',
        '08f-industries-e5f881589ab7eaeb' => '08F-11-industry-card-food-hospitality',
        '08f-industries-b9f9582f02eb2d88' => '08F-12-industry-card-corporate-business',
        '08f-industries-17381f31dcb02a7a' => '08F-13-industry-card-consumer-brands',
        '08g-film-promotions-30a6b21ec77a692f' => '08G-01-film-promotions-hero',
        '08g-film-promotions-c60d1691dc33647a' => '08G-02-film-promotions-pre-release',
        '08g-film-promotions-1b475f1c3ecd6806' => '08G-03-film-promotions-theatrical',
        '08g-film-promotions-e56f7cf09d550043' => '08G-04-film-promotions-street-buzz',
        '08g-film-promotions-a690b6c31fbf3464' => '08G-05-film-promotions-celebration',
        '08g-film-promotions-6a2d44b8b706076a' => '08G-06-film-promotions-press-meet',
        '08h-portfolio-contact-281ef4a8585b868a' => '08H-01-portfolio-hero',
        '08h-portfolio-contact-0a5ada425e1b820f' => '08H-02-contact-hero',
        '08i-brand-graphics-98a463e0b8513d80' => '08I-01-brand-graphic-wing-geometry',
        '08i-brand-graphics-dc50cd677832d433' => '08I-02-brand-graphic-champagne-waves',
        '08i-brand-graphics-d56da3b1b250b4bc' => '08I-03-brand-graphic-charcoal-geometry',
        '08i-brand-graphics-1367d18827dee8ff' => '08I-04-brand-graphic-ivory-folds',
        '08i-brand-graphics-9065789ae3380af6' => '08I-05-brand-graphic-digital-network',
        '08i-brand-graphics-3007f1f8e21c039a' => '08I-06-brand-graphic-light-ribbons',
        '08j-section-backgrounds-40bbdab76beaf72f' => '08J-01-bg-charcoal-texture',
        '08j-section-backgrounds-eca4714cf779b4e8' => '08J-02-bg-ivory-paper',
        '08j-section-backgrounds-c5b2229e8ed07072' => '08J-03-bg-champagne-satin',
        '08j-section-backgrounds-0271ead4bd489b85' => '08J-04-bg-moody-spotlight',
    ];

    /** @var list<string> */
    private const array AMBIGUOUS_CANDIDATE_CATEGORIES = [
        '08b-about',
        '08d-service-heroes',
    ];

    public function handle(MediaService $mediaService): int
    {
        $manifestPath = storage_path('app/design-assets/website/manifest.json');
        if (! is_file($manifestPath)) {
            $this->error("Manifest file not found: {$manifestPath}");

            return self::FAILURE;
        }

        /** @var mixed $decoded */
        $decoded = json_decode((string) File::get($manifestPath), true);
        if (! is_array($decoded)) {
            $this->error('Manifest JSON could not be parsed.');

            return self::FAILURE;
        }

        $sourceRoot = $this->resolveSourceRoot();
        $this->info('Manifest entries: '.count($decoded));
        $this->info('Source root: '.($sourceRoot ?? 'NOT FOUND'));

        $stats = [
            'discovered' => 0,
            'missing' => 0,
            'checksum_mismatch' => 0,
            'imported' => 0,
            'already_imported' => 0,
            'failed' => 0,
            'canonical_mapped' => 0,
            'alternative_candidates' => 0,
        ];

        $folders = MediaFolder::query()->pluck('id', 'slug')->all();

        foreach ($decoded as $entry) {
            if (! is_array($entry) || ! isset($entry['asset_key'], $entry['relative_source'])) {
                continue;
            }

            $assetKey = (string) $entry['asset_key'];
            $category = (string) ($entry['asset_category'] ?? 'general-uploads');
            $relSource = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) $entry['relative_source']);
            $fullPath = $sourceRoot !== null ? $sourceRoot.DIRECTORY_SEPARATOR.$relSource : null;

            $canonicalSlot = self::UNAMBIGUOUS_CANONICAL_SLOTS[$assetKey] ?? null;
            $isAmbiguousCandidate = $canonicalSlot === null && in_array($category, self::AMBIGUOUS_CANDIDATE_CATEGORIES, true);

            if ($canonicalSlot !== null) {
                $stats['canonical_mapped']++;
            } elseif ($isAmbiguousCandidate) {
                $stats['alternative_candidates']++;
            }

            if ($fullPath === null || ! is_file($fullPath)) {
                $stats['missing']++;
                if (! $this->option('dry-run')) {
                    MediaAsset::query()->where('asset_key', $assetKey)->update([
                        'asset_status' => AssetStatus::PendingImport->value,
                        'media_folder_id' => $folders[$category] ?? null,
                        'is_canonical' => $canonicalSlot !== null,
                        'canonical_slot' => $canonicalSlot,
                        'is_alternative_candidate' => $isAmbiguousCandidate,
                    ]);
                }

                continue;
            }

            $stats['discovered']++;
            $actualChecksum = (string) hash_file('sha256', $fullPath);
            $expectedChecksum = (string) ($entry['checksum'] ?? '');

            if ($expectedChecksum !== '' && ! hash_equals($expectedChecksum, $actualChecksum)) {
                $stats['checksum_mismatch']++;
                $this->warn("Checksum mismatch for {$assetKey}: expected {$expectedChecksum}, got {$actualChecksum}");

                continue;
            }

            if ($this->option('dry-run')) {
                continue;
            }

            $asset = MediaAsset::query()->firstOrCreate(
                ['asset_key' => $assetKey],
                [
                    'title' => (string) ($entry['title'] ?? $assetKey),
                    'original_filename' => (string) ($entry['original_filename'] ?? basename($fullPath)),
                    'source_type' => AssetSource::Generated,
                    'asset_category' => $category,
                    'asset_status' => AssetStatus::PendingImport,
                    'mime_type' => (string) ($entry['mime_type'] ?? 'image/png'),
                    'width' => isset($entry['width']) ? (int) $entry['width'] : null,
                    'height' => isset($entry['height']) ? (int) $entry['height'] : null,
                    'file_size' => isset($entry['file_size']) ? (int) $entry['file_size'] : (int) filesize($fullPath),
                    'checksum' => $actualChecksum,
                    'visibility' => Visibility::Private,
                ]
            );

            $asset->update([
                'media_folder_id' => $folders[$category] ?? $asset->media_folder_id,
                'is_canonical' => $canonicalSlot !== null,
                'canonical_slot' => $canonicalSlot,
                'is_alternative_candidate' => $isAmbiguousCandidate,
            ]);

            $existingOriginal = $asset->getFirstMedia('original');
            $needsImport = $existingOriginal === null
                || ! is_file($existingOriginal->getPath())
                || ($this->option('retry-failed') && $asset->conversion_status !== 'ready');

            if (! $needsImport) {
                $stats['already_imported']++;
                if ($this->option('public') && $asset->visibility !== Visibility::Public) {
                    $asset->update(['visibility' => Visibility::Public, 'asset_status' => AssetStatus::Active]);
                    $mediaService->publishDeliveryCopy($asset);
                }

                continue;
            }

            try {
                $asset->clearMediaCollection('original');
                $asset->addMedia($fullPath)
                    ->preservingOriginal()
                    ->usingFileName(basename($fullPath))
                    ->toMediaCollection('original', 'local');

                $visibility = $this->option('public') ? Visibility::Public : $asset->visibility;
                $asset->update([
                    'asset_status' => AssetStatus::Active,
                    'visibility' => $visibility,
                    'conversion_status' => 'ready',
                    'conversion_error' => null,
                    'checksum' => $actualChecksum,
                ]);

                if ($visibility === Visibility::Public) {
                    $mediaService->publishDeliveryCopy($asset);
                }

                $stats['imported']++;
            } catch (Throwable $e) {
                $stats['failed']++;
                $asset->update([
                    'conversion_status' => 'failed',
                    'conversion_error' => substr($e->getMessage(), 0, 500),
                ]);
                $this->error("Failed importing {$assetKey}: {$e->getMessage()}");
            }
        }

        $this->table(
            ['Metric', 'Count'],
            [
                ['Manifest entries', count($decoded)],
                ['Source files discovered', $stats['discovered']],
                ['Missing source files', $stats['missing']],
                ['Checksum mismatches', $stats['checksum_mismatch']],
                ['Newly imported originals', $stats['imported']],
                ['Already imported', $stats['already_imported']],
                ['Failed imports/conversions', $stats['failed']],
                ['Unambiguous canonical slots mapped', $stats['canonical_mapped']],
                ['Alternative candidates flagged for owner review', $stats['alternative_candidates']],
            ]
        );

        return $stats['failed'] > 0 || $stats['checksum_mismatch'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function resolveSourceRoot(): ?string
    {
        $candidates = array_filter([
            is_string($this->option('source')) && $this->option('source') !== '' ? $this->option('source') : null,
            config('site.source_assets_path'),
            'E:\\Visual Vibe Media\\assests images',
            storage_path('app/design-assets/website'),
        ]);

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && is_dir($candidate)) {
                return rtrim($candidate, '/\\');
            }
        }

        return null;
    }
}
