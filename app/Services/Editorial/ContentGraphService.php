<?php

namespace App\Services\Editorial;

use App\Enums\AuditEvent;
use App\Enums\PublicationStatus;
use App\Models\Admin;
use App\Models\CaseStudy;
use App\Models\ContentRevision;
use App\Models\Faq;
use App\Models\FilmCampaign;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\MediaAssignment;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\PageSectionItem;
use App\Models\PortfolioProject;
use App\Models\ReusableBlock;
use App\Models\SeoMetadata;
use App\Models\Service;
use App\Models\Testimonial;
use App\Support\Admin\Audit;
use App\Support\ContentTargets;
use App\Support\RevisionSnapshot;
use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class ContentGraphService
{
    /** @return array<string, mixed> */
    public function captureSnapshot(Model $entity): array
    {
        $attributes = [];
        foreach ($entity->getAttributes() as $key => $raw) {
            if (in_array($key, ['id', 'created_at', 'updated_at', 'deleted_at', 'singleton_page_type', 'lock_version', 'has_unpublished_changes', 'published_revision_id', 'published_by_admin_id', 'created_by_admin_id', 'updated_by_admin_id'], true)) {
                continue;
            }
            $value = $entity->getAttribute($key);
            if ($value instanceof BackedEnum) {
                $attributes[$key] = $value->value;
            } elseif ($value instanceof CarbonInterface) {
                $attributes[$key] = $value->toIso8601String();
            } else {
                $attributes[$key] = $value;
            }
        }

        $sections = [];
        if (method_exists($entity, 'sections')) {
            /** @var Collection<int, PageSection> $loadedSections */
            $loadedSections = $entity->sections()->with(['items.mediaAssignments', 'reusableBlocks', 'mediaAssignments'])->get();
            foreach ($loadedSections as $section) {
                $items = [];
                foreach ($section->items as $item) {
                    $items[] = [
                        'id' => $item->id,
                        'item_type' => $item->item_type->value,
                        'title' => $item->title,
                        'subtitle' => $item->subtitle,
                        'description' => $item->description,
                        'body' => $item->body,
                        'icon_key' => $item->icon_key,
                        'link_label' => $item->link_label,
                        'link_url' => $item->link_url,
                        'content' => $item->content,
                        'configuration' => $item->configuration,
                        'sort_order' => $item->sort_order,
                        'is_enabled' => (bool) $item->is_enabled,
                        'media_assignments' => $this->serializeMediaAssignments($item->mediaAssignments),
                    ];
                }

                $sections[] = [
                    'id' => $section->id,
                    'section_key' => $section->section_key,
                    'section_type' => $section->section_type->value,
                    'internal_label' => $section->internal_label,
                    'eyebrow' => $section->eyebrow,
                    'heading' => $section->heading,
                    'subheading' => $section->subheading,
                    'description' => $section->description,
                    'body' => $section->body,
                    'layout_variant' => $section->layout_variant,
                    'theme_variant' => $section->theme_variant->value,
                    'content' => $section->content,
                    'configuration' => $section->configuration,
                    'sort_order' => $section->sort_order,
                    'is_enabled' => (bool) $section->is_enabled,
                    'items' => $items,
                    'reusable_block_ids' => $section->reusableBlocks->pluck('id')->map(fn (mixed $id): int => (int) $id)->values()->all(),
                    'media_assignments' => $this->serializeMediaAssignments($section->mediaAssignments),
                ];
            }
        }

        $mediaAssignments = method_exists($entity, 'mediaAssignments')
            ? $this->serializeMediaAssignments($entity->mediaAssignments()->get())
            : [];

        $relationships = $this->captureRelationships($entity);

        $seo = null;
        if (method_exists($entity, 'seo')) {
            $seoModel = $entity->seo()->first();
            if ($seoModel instanceof SeoMetadata) {
                $seo = [
                    'meta_title' => $seoModel->meta_title,
                    'meta_description' => $seoModel->meta_description,
                    'canonical_url' => $seoModel->canonical_url,
                    'og_title' => $seoModel->og_title,
                    'og_description' => $seoModel->og_description,
                    'og_image_media_asset_id' => $seoModel->og_image_media_asset_id,
                    'twitter_title' => $seoModel->twitter_title,
                    'twitter_description' => $seoModel->twitter_description,
                    'twitter_card_type' => $seoModel->twitter_card_type,
                    'twitter_image_media_asset_id' => $seoModel->twitter_image_media_asset_id,
                    'robots_index' => (bool) $seoModel->robots_index,
                    'robots_follow' => (bool) $seoModel->robots_follow,
                    'robots_mode' => $seoModel->robots_mode->value,
                    'include_in_sitemap' => (bool) $seoModel->include_in_sitemap,
                    'structured_data' => $seoModel->structured_data,
                    'sitemap_priority' => $seoModel->sitemap_priority,
                    'sitemap_change_frequency' => $seoModel->sitemap_change_frequency instanceof BackedEnum ? $seoModel->sitemap_change_frequency->value : $seoModel->sitemap_change_frequency,
                ];
            }
        }

        return RevisionSnapshot::filter([
            'schema_version' => RevisionSnapshot::CURRENT_SCHEMA_VERSION,
            'attributes' => $attributes,
            'sections' => $sections,
            'media_assignments' => $mediaAssignments,
            'relationships' => $relationships,
            'seo' => $seo,
        ]);
    }

    public function createRevision(Model $entity, ?Admin $actor = null, ?string $changeSummary = null): ContentRevision
    {
        return DB::transaction(function () use ($entity, $actor, $changeSummary): ContentRevision {
            $alias = ContentTargets::aliasFor($entity);
            $entityId = (int) $entity->getKey();
            $entity->newQuery()->whereKey($entityId)->lockForUpdate()->firstOrFail();

            $latestVersion = (int) ContentRevision::query()
                ->where('revisionable_type', $alias)
                ->where('revisionable_id', $entityId)
                ->lockForUpdate()
                ->max('version_number');

            return ContentRevision::create([
                'revisionable_type' => $alias,
                'revisionable_id' => $entityId,
                'version_number' => $latestVersion + 1,
                'snapshot' => $this->captureSnapshot($entity->fresh() ?? $entity),
                'change_summary' => $changeSummary,
                'created_by_admin_id' => $actor?->getKey(),
            ]);
        }, 3);
    }

    public function assertLockVersion(Model $entity, ?int $expectedLockVersion): void
    {
        if ($expectedLockVersion === null) {
            return;
        }

        $current = (int) ($entity->getAttribute('lock_version') ?? 1);
        if ($current !== $expectedLockVersion) {
            throw new ConflictHttpException(
                'This content was updated by another administrator while you were editing. Reload the latest version to compare and merge your changes.'
            );
        }
    }

    public function touchWorkingDraft(Model $entity, ?Admin $actor = null): void
    {
        $updates = [
            'lock_version' => (int) ($entity->getAttribute('lock_version') ?? 1) + 1,
        ];

        $pubColumn = $entity instanceof FilmCampaign ? 'publication_status' : 'status';
        $currentStatus = $entity->getAttribute($pubColumn);
        $isPublished = $currentStatus === PublicationStatus::Published || $currentStatus === 'published';

        if (array_key_exists('has_unpublished_changes', $entity->getAttributes())) {
            $updates['has_unpublished_changes'] = $isPublished;
        }

        if ($actor !== null && in_array('updated_by_admin_id', $entity->getFillable(), true)) {
            $updates['updated_by_admin_id'] = $actor->getKey();
        }

        $entity->forceFill($updates)->save();
    }

    public function workingDraftDiffersFromRevision(Model $entity, ContentRevision $revision): bool
    {
        $current = $this->captureSnapshot($entity);
        $target = $revision->snapshot;

        $normalize = function (array $snap): array {
            $attrs = is_array($snap['attributes'] ?? null) ? $snap['attributes'] : [];
            unset($attrs['status'], $attrs['publication_status'], $attrs['published_at']);

            return [
                'attributes' => $attrs,
                'sections' => $snap['sections'] ?? [],
                'media_assignments' => $snap['media_assignments'] ?? [],
                'relationships' => $snap['relationships'] ?? [],
                'seo' => $snap['seo'] ?? null,
            ];
        };

        return json_encode($normalize($current)) !== json_encode($normalize($target));
    }

    /**
     * @return array{revision: ContentRevision, warnings: list<string>}
     */
    public function restoreRevision(Model $entity, ContentRevision $revision, Admin $actor, ?int $expectedLockVersion = null): array
    {
        $alias = ContentTargets::aliasFor($entity);

        if ($revision->revisionable_type !== $alias || $revision->revisionable_id !== (int) $entity->getKey()) {
            throw new InvalidArgumentException('The selected revision does not belong to this content record.');
        }

        return DB::transaction(function () use ($entity, $revision, $actor, $expectedLockVersion, $alias): array {
            /** @var Model $locked */
            $locked = $entity->newQuery()->whereKey($entity->getKey())->lockForUpdate()->firstOrFail();
            $this->assertLockVersion($locked, $expectedLockVersion);

            $warnings = [];

            // Preserve the pre-restoration working draft as an immutable historical revision.
            $this->createRevision($locked, $actor, "Snapshot before restoring v{$revision->version_number}");

            $snapshot = $revision->snapshot;
            $attributes = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];

            // Never mutate live publication status or published_at/published_revision_id during restoration!
            $protected = ['status', 'publication_status', 'published_at', 'published_revision_id', 'published_by_admin_id', 'page_type', 'singleton_page_type'];
            $restorableAttrs = array_diff_key($attributes, array_flip($protected));
            $fillable = $locked->getFillable();
            $filteredAttrs = array_intersect_key($restorableAttrs, array_flip($fillable));

            if ($filteredAttrs !== []) {
                $locked->fill($filteredAttrs);
            }

            if ($locked instanceof Testimonial) {
                // Restoring historical testimonial content must not silently keep unreviewed approval.
                $locked->setAttribute('approval_status', 'pending');
                $locked->setAttribute('publication_permission_at', null);
                $warnings[] = 'Testimonial approval status was reset to pending for re-verification.';
            }

            $locked->save();

            // Restore sections & items when v2 snapshot includes them.
            if (($snapshot['schema_version'] ?? 1) >= 2 && method_exists($locked, 'sections') && is_array($snapshot['sections'] ?? null)) {
                $this->restoreSections($locked, $snapshot['sections'], $warnings);
            }

            // Restore parent media assignments safely (never restoring deleted/missing or private-into-public silently).
            if (($snapshot['schema_version'] ?? 1) >= 2 && method_exists($locked, 'mediaAssignments') && is_array($snapshot['media_assignments'] ?? null)) {
                $this->restoreMediaAssignments($locked, $snapshot['media_assignments'], $warnings);
            }

            // Restore relationships when present.
            if (($snapshot['schema_version'] ?? 1) >= 2 && is_array($snapshot['relationships'] ?? null)) {
                $this->restoreRelationships($locked, $snapshot['relationships'], $warnings);
            }

            // Restore SEO when present.
            if (($snapshot['schema_version'] ?? 1) >= 2 && method_exists($locked, 'seo') && is_array($snapshot['seo'] ?? null)) {
                $this->restoreSeo($locked, $snapshot['seo'], $warnings);
            }

            $this->touchWorkingDraft($locked, $actor);

            $restoredRevision = $this->createRevision(
                $locked->fresh() ?? $locked,
                $actor,
                "Restored working draft from revision v{$revision->version_number}"
            );

            Audit::recordModel(
                AuditEvent::ContentRevisionRestored,
                $alias,
                $actor,
                $locked,
                "Restored working draft from v{$revision->version_number} into v{$restoredRevision->version_number}",
                ['version_number' => $revision->version_number],
                ['revision_id' => $restoredRevision->id, 'version_number' => $restoredRevision->version_number]
            );

            return [
                'revision' => $restoredRevision,
                'warnings' => array_values(array_unique($warnings)),
            ];
        }, 3);
    }

    /**
     * @param  iterable<int, MediaAssignment>  $assignments
     * @return list<array<string, mixed>>
     */
    private function serializeMediaAssignments(iterable $assignments): array
    {
        $rows = [];
        foreach ($assignments as $assignment) {
            $rows[] = [
                'media_asset_id' => $assignment->media_asset_id,
                'collection_key' => $assignment->collection_key->value,
                'sort_order' => $assignment->sort_order,
                'alt_text_override' => $assignment->alt_text_override,
                'caption_override' => $assignment->caption_override,
                'configuration' => $assignment->configuration,
            ];
        }

        return $rows;
    }

    /** @return array<string, list<int>> */
    private function captureRelationships(Model $entity): array
    {
        /** @var array<string, list<int>> $relationships */
        $relationships = [];

        if ($entity instanceof Service) {
            $relationships['industry_ids'] = array_values($entity->industries()->pluck('industries.id')->map(fn (mixed $v): int => (int) $v)->all());
            $relationships['related_service_ids'] = array_values($entity->relatedServices()->pluck('services.id')->map(fn (mixed $v): int => (int) $v)->all());
            $relationships['faq_ids'] = array_values($entity->faqAssignments()->pluck('faq_id')->map(fn (mixed $v): int => (int) $v)->all());
            $relationships['testimonial_ids'] = array_values($entity->testimonialAssignments()->pluck('testimonial_id')->map(fn (mixed $v): int => (int) $v)->all());
        } elseif ($entity instanceof Industry) {
            $relationships['service_ids'] = array_values($entity->services()->pluck('services.id')->map(fn (mixed $v): int => (int) $v)->all());
            $relationships['faq_ids'] = array_values($entity->faqAssignments()->pluck('faq_id')->map(fn (mixed $v): int => (int) $v)->all());
            $relationships['testimonial_ids'] = array_values($entity->testimonialAssignments()->pluck('testimonial_id')->map(fn (mixed $v): int => (int) $v)->all());
        } elseif ($entity instanceof PortfolioProject) {
            $relationships['category_ids'] = array_values($entity->categories()->pluck('portfolio_categories.id')->map(fn (mixed $v): int => (int) $v)->all());
            $relationships['service_ids'] = array_values($entity->services()->pluck('services.id')->map(fn (mixed $v): int => (int) $v)->all());
            $relationships['industry_ids'] = array_values($entity->industries()->pluck('industries.id')->map(fn (mixed $v): int => (int) $v)->all());
        } elseif ($entity instanceof FilmCampaign) {
            $relationships['service_ids'] = array_values($entity->services()->pluck('services.id')->map(fn (mixed $v): int => (int) $v)->all());
            $relationships['faq_ids'] = array_values($entity->faqAssignments()->pluck('faq_id')->map(fn (mixed $v): int => (int) $v)->all());
        } elseif ($entity instanceof Page) {
            $relationships['faq_ids'] = array_values($entity->faqAssignments()->pluck('faq_id')->map(fn (mixed $v): int => (int) $v)->all());
            $relationships['testimonial_ids'] = array_values($entity->testimonialAssignments()->pluck('testimonial_id')->map(fn (mixed $v): int => (int) $v)->all());
        }

        return $relationships;
    }

    /**
     * @param  array<mixed>  $sections
     * @param  list<string>  $warnings
     */
    private function restoreSections(Model $entity, array $sections, array &$warnings): void
    {
        if (! ($entity instanceof Page || $entity instanceof Service || $entity instanceof Industry || $entity instanceof CaseStudy)) {
            return;
        }

        // Remove existing sections & their media assignments cleanly before recreating from snapshot.
        foreach ($entity->sections()->with('items')->get() as $existing) {
            foreach ($existing->items as $existingItem) {
                $existingItem->mediaAssignments()->delete();
            }
            $existing->mediaAssignments()->delete();
            $existing->reusableBlocks()->detach();
            $existing->delete();
        }

        foreach ($sections as $index => $secData) {
            $section = $entity->sections()->create([
                'section_key' => (string) ($secData['section_key'] ?? 'section-'.($index + 1)),
                'section_type' => (string) ($secData['section_type'] ?? 'custom_structured'),
                'internal_label' => (string) ($secData['internal_label'] ?? $secData['section_key'] ?? 'Restored Section'),
                'eyebrow' => $secData['eyebrow'] ?? null,
                'heading' => $secData['heading'] ?? null,
                'subheading' => $secData['subheading'] ?? null,
                'description' => $secData['description'] ?? null,
                'body' => $secData['body'] ?? null,
                'layout_variant' => $secData['layout_variant'] ?? null,
                'theme_variant' => (string) ($secData['theme_variant'] ?? 'default'),
                'content' => is_array($secData['content'] ?? null) ? $secData['content'] : null,
                'configuration' => is_array($secData['configuration'] ?? null) ? $secData['configuration'] : null,
                'sort_order' => (int) ($secData['sort_order'] ?? $index),
                'is_enabled' => (bool) ($secData['is_enabled'] ?? true),
            ]);

            if (is_array($secData['reusable_block_ids'] ?? null)) {
                $validBlocks = ReusableBlock::query()->whereKey($secData['reusable_block_ids'])->pluck('id')->all();
                foreach ($validBlocks as $bIdx => $blockId) {
                    $section->reusableBlocks()->attach($blockId, ['sort_order' => $bIdx]);
                }
            }

            if (is_array($secData['media_assignments'] ?? null)) {
                $this->restoreMediaAssignments($section, $secData['media_assignments'], $warnings);
            }

            if (is_array($secData['items'] ?? null)) {
                foreach ($secData['items'] as $itemIdx => $itemData) {
                    /** @var PageSectionItem $item */
                    $item = $section->items()->create([
                        'item_type' => (string) ($itemData['item_type'] ?? 'text'),
                        'title' => $itemData['title'] ?? null,
                        'subtitle' => $itemData['subtitle'] ?? null,
                        'description' => $itemData['description'] ?? null,
                        'body' => $itemData['body'] ?? null,
                        'icon_key' => $itemData['icon_key'] ?? null,
                        'link_label' => $itemData['link_label'] ?? null,
                        'link_url' => $itemData['link_url'] ?? null,
                        'content' => is_array($itemData['content'] ?? null) ? $itemData['content'] : null,
                        'configuration' => is_array($itemData['configuration'] ?? null) ? $itemData['configuration'] : null,
                        'sort_order' => (int) ($itemData['sort_order'] ?? $itemIdx),
                        'is_enabled' => (bool) ($itemData['is_enabled'] ?? true),
                    ]);

                    if (is_array($itemData['media_assignments'] ?? null)) {
                        $this->restoreMediaAssignments($item, $itemData['media_assignments'], $warnings);
                    }
                }
            }
        }
    }

    /**
     * @param  array<mixed>  $assignments
     * @param  list<string>  $warnings
     */
    private function restoreMediaAssignments(Model $owner, array $assignments, array &$warnings): void
    {
        if (! method_exists($owner, 'mediaAssignments')) {
            return;
        }

        $owner->mediaAssignments()->delete();

        foreach ($assignments as $index => $row) {
            $assetId = isset($row['media_asset_id']) ? (int) $row['media_asset_id'] : 0;
            $collection = (string) ($row['collection_key'] ?? 'gallery');
            $asset = MediaAsset::query()->find($assetId);

            if ($asset === null) {
                $warnings[] = "Media asset #{$assetId} ({$collection}) no longer exists and was skipped during restoration.";

                continue;
            }

            if (! $asset->isPubliclyDeliverable()) {
                $warnings[] = "Media asset \"{$asset->title}\" (#{$asset->id}) is currently private or inactive; verify its visibility before publishing.";
            }

            $owner->mediaAssignments()->create([
                'media_asset_id' => $asset->id,
                'collection_key' => $collection,
                'sort_order' => (int) ($row['sort_order'] ?? $index),
                'alt_text_override' => $row['alt_text_override'] ?? null,
                'caption_override' => $row['caption_override'] ?? null,
                'configuration' => is_array($row['configuration'] ?? null) ? $row['configuration'] : null,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $relationships
     * @param  list<string>  $warnings
     */
    private function restoreRelationships(Model $entity, array $relationships, array &$warnings): void
    {
        if ($entity instanceof Service) {
            if (is_array($relationships['industry_ids'] ?? null)) {
                $entity->industries()->sync(Industry::query()->whereKey($relationships['industry_ids'])->pluck('id')->all());
            }
            if (is_array($relationships['related_service_ids'] ?? null)) {
                $valid = Service::query()->whereKey($relationships['related_service_ids'])->whereKeyNot($entity->id)->pluck('id')->all();
                $entity->relatedServices()->sync($valid);
            }
            if (is_array($relationships['faq_ids'] ?? null)) {
                $this->syncFaqAssignments($entity, $relationships['faq_ids']);
            }
        } elseif ($entity instanceof Industry) {
            if (is_array($relationships['service_ids'] ?? null)) {
                $entity->services()->sync(Service::query()->whereKey($relationships['service_ids'])->pluck('id')->all());
            }
            if (is_array($relationships['faq_ids'] ?? null)) {
                $this->syncFaqAssignments($entity, $relationships['faq_ids']);
            }
        } elseif ($entity instanceof Page) {
            if (is_array($relationships['faq_ids'] ?? null)) {
                $this->syncFaqAssignments($entity, $relationships['faq_ids']);
            }
        }
    }

    /** @param array<mixed> $faqIds */
    private function syncFaqAssignments(Page|Service|Industry|FilmCampaign $entity, array $faqIds): void
    {
        $valid = Faq::query()->whereKey(array_values(array_unique(array_map('intval', $faqIds))))->pluck('id')->all();
        $entity->faqAssignments()->delete();
        foreach ($valid as $idx => $faqId) {
            $entity->faqAssignments()->create(['faq_id' => $faqId, 'sort_order' => $idx]);
        }
    }

    /**
     * @param  array<string, mixed>  $seo
     * @param  list<string>  $warnings
     */
    private function restoreSeo(Model $entity, array $seo, array &$warnings): void
    {
        if (! method_exists($entity, 'seo')) {
            return;
        }

        foreach (['og_image_media_asset_id', 'twitter_image_media_asset_id'] as $imgKey) {
            if (! empty($seo[$imgKey]) && ! MediaAsset::query()->whereKey((int) $seo[$imgKey])->exists()) {
                $warnings[] = "SEO image asset #{$seo[$imgKey]} no longer exists and was cleared.";
                $seo[$imgKey] = null;
            }
        }

        $entity->seo()->updateOrCreate([], $seo);
    }
}
