<?php

namespace App\Services\Editorial;

use App\Models\ContentRevision;
use App\Models\MediaAsset;
use App\Services\RichText\RichTextSanitizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class RevisionDiffService
{
    public function __construct(
        private readonly ContentGraphService $graph,
        private readonly RichTextSanitizer $richText,
    ) {}

    /** @return array<string, mixed> */
    public function compareRevisions(ContentRevision $from, ContentRevision $to): array
    {
        return $this->compareSnapshots(
            $from->snapshot,
            $to->snapshot,
            "v{$from->version_number}",
            "v{$to->version_number}",
        );
    }

    /** @return array<string, mixed> */
    public function compareRevisionWithDraft(ContentRevision $base, Model $entity): array
    {
        return $this->compareSnapshots(
            $base->snapshot,
            $this->graph->captureSnapshot($entity),
            "v{$base->version_number}",
            'Working Draft',
        );
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array<string, mixed>
     */
    public function compareSnapshots(array $before, array $after, string $fromLabel, string $toLabel): array
    {
        $attrChanges = $this->diffKeyValueMap(
            is_array($before['attributes'] ?? null) ? $before['attributes'] : [],
            is_array($after['attributes'] ?? null) ? $after['attributes'] : [],
            ['status', 'publication_status', 'published_at'],
        );

        $sectionChanges = $this->diffSections(
            is_array($before['sections'] ?? null) ? $before['sections'] : [],
            is_array($after['sections'] ?? null) ? $after['sections'] : [],
        );

        $mediaChanges = $this->diffMediaAssignments(
            is_array($before['media_assignments'] ?? null) ? $before['media_assignments'] : [],
            is_array($after['media_assignments'] ?? null) ? $after['media_assignments'] : [],
        );

        $relationshipChanges = $this->diffRelationships(
            is_array($before['relationships'] ?? null) ? $before['relationships'] : [],
            is_array($after['relationships'] ?? null) ? $after['relationships'] : [],
        );

        $seoChanges = $this->diffKeyValueMap(
            is_array($before['seo'] ?? null) ? $before['seo'] : [],
            is_array($after['seo'] ?? null) ? $after['seo'] : [],
        );

        return [
            'from_label' => $fromLabel,
            'to_label' => $toLabel,
            'from_schema_version' => (int) ($before['schema_version'] ?? 1),
            'to_schema_version' => (int) ($after['schema_version'] ?? 1),
            'summary' => [
                'attribute_changes' => count($attrChanges),
                'section_changes' => count($sectionChanges),
                'media_changes' => count($mediaChanges),
                'relationship_changes' => count($relationshipChanges),
                'seo_changes' => count($seoChanges),
                'total_changes' => count($attrChanges) + count($sectionChanges) + count($mediaChanges) + count($relationshipChanges) + count($seoChanges),
            ],
            'attributes' => $attrChanges,
            'sections' => $sectionChanges,
            'media' => $mediaChanges,
            'relationships' => $relationshipChanges,
            'seo' => $seoChanges,
        ];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @param  list<string>  $ignore
     * @return list<array<string, mixed>>
     */
    private function diffKeyValueMap(array $before, array $after, array $ignore = []): array
    {
        $keys = array_values(array_unique([...array_keys($before), ...array_keys($after)]));
        $changes = [];

        foreach ($keys as $key) {
            if (in_array($key, $ignore, true)) {
                continue;
            }

            $old = $before[$key] ?? null;
            $new = $after[$key] ?? null;

            if ($old === $new) {
                continue;
            }

            $status = match (true) {
                $old === null || $old === '' => 'added',
                $new === null || $new === '' => 'removed',
                default => 'modified',
            };

            $isRichText = in_array($key, ['body', 'description', 'overview', 'campaign_overview', 'answer', 'challenge', 'objectives', 'strategy', 'execution', 'outcomes', 'conclusion'], true);

            $changes[] = [
                'field' => $key,
                'label' => Str::headline($key),
                'status' => $status,
                'is_rich_text' => $isRichText,
                'before' => $this->formatDiffValue($old, $isRichText),
                'after' => $this->formatDiffValue($new, $isRichText),
            ];
        }

        return $changes;
    }

    /**
     * @param  array<mixed>  $beforeSections
     * @param  array<mixed>  $afterSections
     * @return list<array<string, mixed>>
     */
    private function diffSections(array $beforeSections, array $afterSections): array
    {
        $beforeByKey = [];
        foreach ($beforeSections as $idx => $sec) {
            $key = (string) ($sec['section_key'] ?? "idx-{$idx}");
            $beforeByKey[$key] = $sec + ['_order' => $idx];
        }

        $afterByKey = [];
        foreach ($afterSections as $idx => $sec) {
            $key = (string) ($sec['section_key'] ?? "idx-{$idx}");
            $afterByKey[$key] = $sec + ['_order' => $idx];
        }

        $allKeys = array_values(array_unique([...array_keys($beforeByKey), ...array_keys($afterByKey)]));
        $diffs = [];

        foreach ($allKeys as $key) {
            $old = $beforeByKey[$key] ?? null;
            $new = $afterByKey[$key] ?? null;

            if ($old === null && $new !== null) {
                $diffs[] = [
                    'section_key' => $key,
                    'label' => (string) ($new['heading'] ?? $new['internal_label'] ?? $key),
                    'status' => 'added',
                    'reordered' => false,
                    'visibility_changed' => false,
                    'before_order' => null,
                    'after_order' => $new['_order'],
                    'field_changes' => [],
                    'item_changes' => [],
                    'media_changes' => $this->diffMediaAssignments([], is_array($new['media_assignments'] ?? null) ? $new['media_assignments'] : []),
                ];

                continue;
            }

            if ($old !== null && $new === null) {
                $diffs[] = [
                    'section_key' => $key,
                    'label' => (string) ($old['heading'] ?? $old['internal_label'] ?? $key),
                    'status' => 'removed',
                    'reordered' => false,
                    'visibility_changed' => false,
                    'before_order' => $old['_order'],
                    'after_order' => null,
                    'field_changes' => [],
                    'item_changes' => [],
                    'media_changes' => $this->diffMediaAssignments(is_array($old['media_assignments'] ?? null) ? $old['media_assignments'] : [], []),
                ];

                continue;
            }

            if ($old === null) {
                continue;
            }

            $fieldChanges = $this->diffKeyValueMap($old, $new, ['id', '_order', 'sort_order', 'items', 'media_assignments', 'reusable_block_ids']);
            $reordered = $old['_order'] !== $new['_order'];
            $visibilityChanged = (bool) ($old['is_enabled'] ?? true) !== (bool) ($new['is_enabled'] ?? true);
            $itemChanges = $this->diffSectionItems(
                is_array($old['items'] ?? null) ? $old['items'] : [],
                is_array($new['items'] ?? null) ? $new['items'] : [],
            );
            $mediaChanges = $this->diffMediaAssignments(
                is_array($old['media_assignments'] ?? null) ? $old['media_assignments'] : [],
                is_array($new['media_assignments'] ?? null) ? $new['media_assignments'] : [],
            );

            if ($fieldChanges === [] && ! $reordered && ! $visibilityChanged && $itemChanges === [] && $mediaChanges === []) {
                continue;
            }

            $status = match (true) {
                $fieldChanges !== [] || $itemChanges !== [] || $mediaChanges !== [] => 'modified',
                $visibilityChanged => 'visibility_changed',
                default => 'reordered',
            };

            $diffs[] = [
                'section_key' => $key,
                'label' => (string) ($new['heading'] ?? $new['internal_label'] ?? $key),
                'status' => $status,
                'reordered' => $reordered,
                'visibility_changed' => $visibilityChanged,
                'before_order' => $old['_order'],
                'after_order' => $new['_order'],
                'before_enabled' => (bool) ($old['is_enabled'] ?? true),
                'after_enabled' => (bool) ($new['is_enabled'] ?? true),
                'field_changes' => $fieldChanges,
                'item_changes' => $itemChanges,
                'media_changes' => $mediaChanges,
            ];
        }

        return $diffs;
    }

    /**
     * @param  array<mixed>  $beforeItems
     * @param  array<mixed>  $afterItems
     * @return list<array<string, mixed>>
     */
    private function diffSectionItems(array $beforeItems, array $afterItems): array
    {
        $max = max(count($beforeItems), count($afterItems));
        $changes = [];

        for ($i = 0; $i < $max; $i++) {
            $old = $beforeItems[$i] ?? null;
            $new = $afterItems[$i] ?? null;

            if ($old === null && $new !== null) {
                $changes[] = [
                    'index' => $i,
                    'status' => 'added',
                    'label' => (string) ($new['title'] ?? $new['item_type'] ?? 'Item #'.($i + 1)),
                    'field_changes' => [],
                ];
            } elseif ($old !== null && $new === null) {
                $changes[] = [
                    'index' => $i,
                    'status' => 'removed',
                    'label' => (string) ($old['title'] ?? $old['item_type'] ?? 'Item #'.($i + 1)),
                    'field_changes' => [],
                ];
            } elseif ($old !== null) {
                /** @var array<string, mixed> $new */
                $fields = $this->diffKeyValueMap($old, $new, ['id', 'media_assignments']);
                $media = $this->diffMediaAssignments(
                    is_array($old['media_assignments'] ?? null) ? $old['media_assignments'] : [],
                    is_array($new['media_assignments'] ?? null) ? $new['media_assignments'] : [],
                );
                if ($fields !== [] || $media !== []) {
                    $changes[] = [
                        'index' => $i,
                        'status' => 'modified',
                        'label' => (string) ($new['title'] ?? $old['title'] ?? 'Item #'.($i + 1)),
                        'field_changes' => $fields,
                        'media_changes' => $media,
                    ];
                }
            }
        }

        return $changes;
    }

    /**
     * @param  array<mixed>  $before
     * @param  array<mixed>  $after
     * @return list<array<string, mixed>>
     */
    private function diffMediaAssignments(array $before, array $after): array
    {
        $group = function (array $rows): array {
            $grouped = [];
            foreach ($rows as $row) {
                $col = (string) ($row['collection_key'] ?? 'gallery');
                $grouped[$col][] = (int) ($row['media_asset_id'] ?? 0);
            }

            return $grouped;
        };

        $oldMap = $group($before);
        $newMap = $group($after);
        $collections = array_values(array_unique([...array_keys($oldMap), ...array_keys($newMap)]));

        $allIds = [];
        foreach ($collections as $col) {
            $allIds = [...$allIds, ...($oldMap[$col] ?? []), ...($newMap[$col] ?? [])];
        }
        $assets = MediaAsset::withTrashed()->whereKey(array_values(array_unique($allIds)))->get()->keyBy('id');

        $describe = function (array $ids) use ($assets): array {
            return array_values(array_map(function (int $id) use ($assets): array {
                /** @var MediaAsset|null $asset */
                $asset = $assets->get($id);

                return [
                    'id' => $id,
                    'title' => $asset->title ?? "Missing asset #{$id}",
                    'filename' => $asset->original_filename ?? 'unavailable',
                    'thumbnail_url' => $asset !== null ? ($asset->publicUrl('thumb') ?? '/admin/media/'.$asset->id.'/file?variant=thumb') : null,
                    'visibility' => $asset !== null ? $asset->visibility->value : 'unknown',
                ];
            }, $ids));
        };

        $changes = [];
        foreach ($collections as $col) {
            $oldIds = $oldMap[$col] ?? [];
            $newIds = $newMap[$col] ?? [];
            if ($oldIds === $newIds) {
                continue;
            }

            $status = match (true) {
                $oldIds === [] => 'added',
                $newIds === [] => 'removed',
                default => 'replaced',
            };

            $changes[] = [
                'collection_key' => $col,
                'label' => Str::headline($col),
                'status' => $status,
                'before' => $describe($oldIds),
                'after' => $describe($newIds),
            ];
        }

        return $changes;
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return list<array<string, mixed>>
     */
    private function diffRelationships(array $before, array $after): array
    {
        $keys = array_values(array_unique([...array_keys($before), ...array_keys($after)]));
        $changes = [];

        foreach ($keys as $key) {
            $old = is_array($before[$key] ?? null) ? array_map('intval', $before[$key]) : [];
            $new = is_array($after[$key] ?? null) ? array_map('intval', $after[$key]) : [];
            if ($old === $new) {
                continue;
            }

            $changes[] = [
                'relation' => $key,
                'label' => Str::headline(str_replace('_ids', '', $key)),
                'added_ids' => array_values(array_diff($new, $old)),
                'removed_ids' => array_values(array_diff($old, $new)),
                'before_ids' => $old,
                'after_ids' => $new,
            ];
        }

        return $changes;
    }

    private function formatDiffValue(mixed $value, bool $isRichText): string
    {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }
        if (is_array($value)) {
            return (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        $str = (string) $value;

        return $isRichText ? $this->richText->toPlainText($str) : $str;
    }
}
