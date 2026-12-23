<?php

namespace App\Http\Controllers\Admin\Seo;

use App\Enums\AssetStatus;
use App\Enums\AuditEvent;
use App\Enums\PublicationStatus;
use App\Enums\RobotsMode;
use App\Enums\Visibility;
use App\Models\Admin;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\SeoMetadata;
use App\Models\Service;
use App\Services\Editorial\ContentGraphService;
use App\Services\Seo\CanonicalUrlResolver;
use App\Services\Seo\SeoMetadataResolver;
use App\Services\Seo\StructuredDataBuilder;
use App\Support\Admin\Audit;
use App\Support\SafeDestination;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

final class SeoMetadataController
{
    public function __construct(
        private readonly SeoMetadataResolver $metadataResolver,
        private readonly CanonicalUrlResolver $canonical,
        private readonly StructuredDataBuilder $structuredData,
        private readonly ContentGraphService $graph,
    ) {}

    public function edit(string $type, int $id): Response
    {
        $entity = $this->resolveEntity($type, $id);
        $path = $this->canonical->pathForEntity($entity);
        $title = $this->entityTitle($entity);
        $desc = $this->entityDescription($entity);
        $templateKey = $this->entityTemplateKey($entity, $type);

        $seo = $entity->seo()->with(['ogImageMediaAsset.media', 'twitterImageMediaAsset.media'])->first();
        $resolvedWorking = $this->metadataResolver->resolve(
            seoSnap: null,
            liveSeo: $seo,
            contentTitle: $title,
            contentDescription: $desc,
            path: $path,
            templateKey: $templateKey,
        );

        $publishedSnap = $entity->publishedRevision?->snapshot;
        $resolvedPublished = $entity->status === PublicationStatus::Published
            ? $this->metadataResolver->resolve(
                seoSnap: is_array($publishedSnap['seo'] ?? null) ? $publishedSnap['seo'] : null,
                liveSeo: $seo,
                contentTitle: $title,
                contentDescription: $desc,
                path: $path,
                templateKey: $templateKey,
            )
            : null;

        $jsonLdPreview = array_values(array_filter([
            $this->structuredData->organization(),
            $this->structuredData->website(),
            $this->structuredData->webPage('WebPage', $resolvedWorking, $path),
        ]));

        return Inertia::render('admin/seo/edit', [
            'entity' => [
                'type' => $type,
                'id' => $entity->getKey(),
                'title' => $title,
                'slug' => (string) $entity->getAttribute('slug'),
                'status' => $entity->status->value,
                'has_unpublished_changes' => (bool) $entity->getAttribute('has_unpublished_changes'),
                'canonical_path' => $path,
                'default_canonical' => $this->canonical->forEntity($entity),
                'content_edit_url' => match ($type) {
                    'page' => "/admin/pages/{$id}",
                    'service' => "/admin/services/{$id}",
                    'industry' => "/admin/industries/{$id}",
                    'portfolio-project' => "/admin/portfolio/{$id}",
                    default => '/admin/seo/inventory',
                },
            ],
            'seoRecord' => [
                'meta_title' => $seo !== null ? ($seo->meta_title ?? '') : '',
                'meta_description' => $seo !== null ? ($seo->meta_description ?? '') : '',
                'canonical_url' => $seo !== null ? ($seo->canonical_url ?? '') : '',
                'og_title' => $seo !== null ? ($seo->og_title ?? '') : '',
                'og_description' => $seo !== null ? ($seo->og_description ?? '') : '',
                'og_image_media_asset_id' => $seo?->og_image_media_asset_id,
                'og_image_preview' => $this->assetPreview($seo?->ogImageMediaAsset),
                'twitter_card_type' => $seo !== null ? ($seo->twitter_card_type ?? 'summary_large_image') : 'summary_large_image',
                'twitter_title' => $seo !== null ? ($seo->twitter_title ?? '') : '',
                'twitter_description' => $seo !== null ? ($seo->twitter_description ?? '') : '',
                'twitter_image_media_asset_id' => $seo?->twitter_image_media_asset_id,
                'twitter_image_preview' => $this->assetPreview($seo?->twitterImageMediaAsset),
                'robots_mode' => $seo?->robots_mode instanceof RobotsMode ? $seo->robots_mode->value : ($seo !== null ? ($seo->robots_mode ?? 'inherit') : 'inherit'),
                'robots_index' => (bool) ($seo !== null ? $seo->robots_index : true),
                'robots_follow' => (bool) ($seo !== null ? $seo->robots_follow : true),
                'include_in_sitemap' => (bool) ($seo !== null ? $seo->include_in_sitemap : true),
            ],
            'resolvedWorking' => $resolvedWorking,
            'resolvedPublished' => $resolvedPublished,
            'jsonLdPreview' => $jsonLdPreview,
            'pickerAssets' => array_map(
                static fn (MediaAsset $a): array => [
                    'id' => $a->id,
                    'title' => $a->title,
                    'url' => $a->publicUrl('card') ?? $a->publicUrl(),
                    'alt' => $a->alt_text ?? $a->title,
                ],
                MediaAsset::query()
                    ->where('visibility', Visibility::Public)
                    ->where('asset_status', AssetStatus::Active)
                    ->with('media')
                    ->orderBy('title')
                    ->get()
                    ->all(),
            ),
        ]);
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('seo.update'), 403);

        $entity = $this->resolveEntity($type, $id);
        $selfPath = $this->canonical->pathForEntity($entity);

        $data = $request->validate([
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'canonical_url' => ['nullable', 'string', 'max:2048'],
            'allow_cross_domain_canonical' => ['sometimes', 'boolean'],
            'og_title' => ['nullable', 'string', 'max:255'],
            'og_description' => ['nullable', 'string', 'max:500'],
            'og_image_media_asset_id' => ['nullable', 'integer', 'exists:media_assets,id'],
            'twitter_card_type' => ['nullable', Rule::in(['summary', 'summary_large_image'])],
            'twitter_title' => ['nullable', 'string', 'max:255'],
            'twitter_description' => ['nullable', 'string', 'max:500'],
            'twitter_image_media_asset_id' => ['nullable', 'integer', 'exists:media_assets,id'],
            'robots_mode' => ['required', Rule::enum(RobotsMode::class)],
            'robots_index' => ['required', 'boolean'],
            'robots_follow' => ['required', 'boolean'],
            'include_in_sitemap' => ['required', 'boolean'],
        ]);

        foreach (['og_image_media_asset_id', 'twitter_image_media_asset_id'] as $imgKey) {
            if (! empty($data[$imgKey])) {
                $asset = MediaAsset::query()->find((int) $data[$imgKey]);
                if ($asset === null || ! $asset->isPubliclyDeliverable()) {
                    throw ValidationException::withMessages([$imgKey => 'Social sharing images must use public, ready Media Library assets.']);
                }
            }
        }

        $allowCrossDomain = (bool) ($data['allow_cross_domain_canonical'] ?? false);
        $rawCanonical = isset($data['canonical_url']) ? trim((string) $data['canonical_url']) : null;
        if ($rawCanonical !== null && $rawCanonical !== '' && SafeDestination::external($rawCanonical) && ! SafeDestination::canonical($rawCanonical)) {
            if (! $allowCrossDomain || ! $admin->hasPermission('seo.indexing.manage')) {
                throw ValidationException::withMessages(['canonical_url' => 'Cross-domain canonical overrides require seo.indexing.manage privilege and explicit confirmation.']);
            }
        }

        try {
            $validatedCanonical = $this->canonical->validateOverride($rawCanonical, $selfPath, $allowCrossDomain);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['canonical_url' => $e->getMessage()]);
        }

        $robotsMode = RobotsMode::from((string) $data['robots_mode']);
        $robotsIndex = $robotsMode === RobotsMode::Noindex ? false : (bool) $data['robots_index'];

        try {
            if ($allowCrossDomain && $validatedCanonical !== null) {
                SeoMetadata::$allowCrossDomainCanonicalOverride = true;
            }

            DB::transaction(function () use ($entity, $type, $data, $validatedCanonical, $robotsMode, $robotsIndex, $admin): void {
                $seo = $entity->seo()->updateOrCreate([], [
                    'meta_title' => $this->nullableClean($data['meta_title'] ?? null),
                    'meta_description' => $this->nullableClean($data['meta_description'] ?? null),
                    'canonical_url' => $validatedCanonical,
                    'og_title' => $this->nullableClean($data['og_title'] ?? null),
                    'og_description' => $this->nullableClean($data['og_description'] ?? null),
                    'og_image_media_asset_id' => ! empty($data['og_image_media_asset_id']) ? (int) $data['og_image_media_asset_id'] : null,
                    'twitter_card_type' => $data['twitter_card_type'] ?? 'summary_large_image',
                    'twitter_title' => $this->nullableClean($data['twitter_title'] ?? null),
                    'twitter_description' => $this->nullableClean($data['twitter_description'] ?? null),
                    'twitter_image_media_asset_id' => ! empty($data['twitter_image_media_asset_id']) ? (int) $data['twitter_image_media_asset_id'] : null,
                    'robots_mode' => $robotsMode,
                    'robots_index' => $robotsIndex,
                    'robots_follow' => (bool) $data['robots_follow'],
                    'include_in_sitemap' => $robotsIndex && (bool) $data['include_in_sitemap'],
                ]);

                // Working-draft change marker so live published snapshot SEO stays isolated until published.
                $this->graph->touchWorkingDraft($entity, $admin);

                Audit::recordModel(
                    AuditEvent::SettingsUpdated,
                    'seo',
                    $admin,
                    $seo,
                    "Updated working SEO metadata for {$type} #{$entity->getKey()}",
                    null,
                    ['robots_mode' => $robotsMode->value, 'robots_index' => $robotsIndex, 'include_in_sitemap' => $seo->include_in_sitemap],
                );
            }, 3);
        } finally {
            SeoMetadata::$allowCrossDomainCanonicalOverride = false;
        }

        return back()->with('admin_status', 'Working SEO metadata saved. Publish the content record through the editorial workflow to update live public metadata.');
    }

    private function resolveEntity(string $type, int $id): Page|Service|Industry|PortfolioProject
    {
        return match ($type) {
            'page' => Page::query()->with('publishedRevision')->findOrFail($id),
            'service' => Service::query()->with('publishedRevision')->findOrFail($id),
            'industry' => Industry::query()->with('publishedRevision')->findOrFail($id),
            'portfolio-project' => PortfolioProject::query()->with('publishedRevision')->findOrFail($id),
            default => abort(404),
        };
    }

    private function entityTitle(Model $entity): string
    {
        if ($entity instanceof Service || $entity instanceof Industry) {
            return (string) $entity->name;
        }

        return (string) $entity->getAttribute('title');
    }

    private function entityDescription(Model $entity): ?string
    {
        return $entity instanceof Page
            ? ($entity->excerpt ?: null)
            : ($entity->getAttribute('short_description') ?: null);
    }

    private function entityTemplateKey(Model $entity, string $type): string
    {
        if ($entity instanceof Page) {
            return match ($entity->page_type->value) {
                'film-promotions' => 'film_promotions',
                'legal' => 'legal',
                default => 'page',
            };
        }

        return match ($type) {
            'service' => 'service',
            'industry' => 'industry',
            'portfolio-project' => 'portfolio',
            default => 'page',
        };
    }

    /** @return array<string, mixed>|null */
    private function assetPreview(?MediaAsset $asset): ?array
    {
        if ($asset === null) {
            return null;
        }

        return [
            'id' => $asset->id,
            'title' => $asset->title,
            'visibility' => $asset->visibility->value,
            'url' => $asset->isPubliclyDeliverable()
                ? ($asset->publicUrl('card') ?? $asset->publicUrl())
                : route('admin.media.file', $asset->id),
        ];
    }

    private function nullableClean(mixed $val): ?string
    {
        if (! is_string($val)) {
            return null;
        }
        $clean = trim(strip_tags($val));

        return $clean === '' ? null : $clean;
    }
}
