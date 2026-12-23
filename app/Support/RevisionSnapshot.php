<?php

namespace App\Support;

use Illuminate\Support\Arr;

final class RevisionSnapshot
{
    public const int CURRENT_SCHEMA_VERSION = 2;

    /** @var list<string> */
    private const array V1_CONTENT_FIELDS = [
        'name', 'title', 'slug', 'internal_name', 'page_type', 'template_key', 'excerpt',
        'status', 'publication_status', 'published_at', 'short_description', 'introduction',
        'description', 'eyebrow', 'hero_heading', 'hero_description', 'icon_key',
        'destination_type', 'destination_url', 'is_featured', 'sort_order', 'overview',
        'project_type', 'film_title', 'campaign_overview', 'campaign_objectives',
        'block_key', 'block_type', 'heading', 'body',
    ];

    /** @var list<string> */
    private const array V2_EXTRA_FIELDS = [
        'display_client_name', 'location', 'project_date', 'started_at', 'completed_at',
        'external_project_url', 'confidentiality_level', 'is_demo', 'production_house',
        'language', 'genre', 'release_date', 'campaign_start_date', 'campaign_end_date',
        'challenge', 'objectives', 'strategy', 'execution', 'outcomes', 'conclusion',
        'question', 'answer', 'faq_category_id', 'author_name', 'author_designation',
        'organization_name', 'testimonial', 'rating', 'source_url', 'approval_status',
        'client_id', 'portfolio_project_id', 'content', 'configuration',
    ];

    /** @var list<string> */
    private const array SECTION_FIELDS = [
        'id', 'section_key', 'section_type', 'internal_label', 'eyebrow', 'heading',
        'subheading', 'description', 'body', 'layout_variant', 'theme_variant',
        'content', 'configuration', 'sort_order', 'is_enabled',
    ];

    /** @var list<string> */
    private const array SECTION_ITEM_FIELDS = [
        'id', 'item_type', 'title', 'subtitle', 'description', 'body', 'icon_key',
        'link_label', 'link_url', 'content', 'configuration', 'sort_order', 'is_enabled',
    ];

    /** @var list<string> */
    private const array MEDIA_ASSIGNMENT_FIELDS = [
        'media_asset_id', 'collection_key', 'sort_order',
        'alt_text_override', 'caption_override', 'configuration',
    ];

    /** @var list<string> */
    private const array SEO_FIELDS = [
        'meta_title', 'meta_description', 'canonical_url', 'og_title', 'og_description',
        'og_image_media_asset_id', 'twitter_title', 'twitter_description',
        'twitter_image_media_asset_id', 'robots_index', 'robots_follow',
        'include_in_sitemap', 'sitemap_priority', 'sitemap_change_frequency',
    ];

    /**
     * @param  array<mixed>  $snapshot
     * @return array<string, mixed>
     */
    public static function filter(array $snapshot): array
    {
        $schemaVersion = isset($snapshot['schema_version']) && is_int($snapshot['schema_version'])
            ? $snapshot['schema_version']
            : 1;

        if ($schemaVersion < 2) {
            $attributes = $snapshot['attributes'] ?? [];

            return [
                'schema_version' => 1,
                'attributes' => is_array($attributes)
                    ? array_filter(
                        Arr::only($attributes, self::V1_CONTENT_FIELDS),
                        fn (mixed $value): bool => is_scalar($value) || $value === null
                    )
                    : [],
            ];
        }

        $allowedAttrs = [...self::V1_CONTENT_FIELDS, ...self::V2_EXTRA_FIELDS];
        $rawAttrs = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];
        $attributes = [];
        foreach (Arr::only($rawAttrs, $allowedAttrs) as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $attributes[$key] = $value;
            } elseif (in_array($key, ['content', 'configuration'], true) && is_array($value)) {
                $attributes[$key] = self::sanitizeNestedArray($value, 6);
            }
        }

        $sections = [];
        if (is_array($snapshot['sections'] ?? null)) {
            foreach ($snapshot['sections'] as $section) {
                if (! is_array($section)) {
                    continue;
                }
                $filtered = self::filterRecord($section, self::SECTION_FIELDS);
                $filtered['items'] = [];
                if (is_array($section['items'] ?? null)) {
                    foreach ($section['items'] as $item) {
                        if (! is_array($item)) {
                            continue;
                        }
                        $itemFiltered = self::filterRecord($item, self::SECTION_ITEM_FIELDS);
                        $itemFiltered['media_assignments'] = self::filterMediaAssignments($item['media_assignments'] ?? null);
                        $filtered['items'][] = $itemFiltered;
                    }
                }
                $filtered['reusable_block_ids'] = self::filterIntList($section['reusable_block_ids'] ?? null);
                $filtered['media_assignments'] = self::filterMediaAssignments($section['media_assignments'] ?? null);
                $sections[] = $filtered;
            }
        }

        $relationships = [];
        if (is_array($snapshot['relationships'] ?? null)) {
            foreach (['industry_ids', 'service_ids', 'related_service_ids', 'category_ids', 'faq_ids', 'testimonial_ids'] as $relKey) {
                if (array_key_exists($relKey, $snapshot['relationships'])) {
                    $relationships[$relKey] = self::filterIntList($snapshot['relationships'][$relKey]);
                }
            }
        }

        $seo = null;
        if (is_array($snapshot['seo'] ?? null)) {
            $seo = self::filterRecord($snapshot['seo'], self::SEO_FIELDS);
        }

        return [
            'schema_version' => self::CURRENT_SCHEMA_VERSION,
            'attributes' => $attributes,
            'sections' => $sections,
            'media_assignments' => self::filterMediaAssignments($snapshot['media_assignments'] ?? null),
            'relationships' => $relationships,
            'seo' => $seo,
        ];
    }

    /**
     * @param  array<mixed>  $record
     * @param  list<string>  $allowedFields
     * @return array<string, mixed>
     */
    private static function filterRecord(array $record, array $allowedFields): array
    {
        $filtered = [];
        foreach (Arr::only($record, $allowedFields) as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $filtered[$key] = $value;
            } elseif (in_array($key, ['content', 'configuration'], true) && is_array($value)) {
                $filtered[$key] = self::sanitizeNestedArray($value, 6);
            }
        }

        return $filtered;
    }

    /** @return list<array<string, mixed>> */
    private static function filterMediaAssignments(mixed $assignments): array
    {
        if (! is_array($assignments)) {
            return [];
        }

        $result = [];
        foreach ($assignments as $assignment) {
            if (! is_array($assignment)) {
                continue;
            }
            $result[] = self::filterRecord($assignment, self::MEDIA_ASSIGNMENT_FIELDS);
        }

        return $result;
    }

    /** @return list<int> */
    private static function filterIntList(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        return array_values(array_map('intval', array_filter($values, fn (mixed $v): bool => is_numeric($v))));
    }

    /**
     * @param  array<mixed>  $data
     * @return array<string|int, mixed>
     */
    private static function sanitizeNestedArray(array $data, int $depth): array
    {
        if ($depth <= 0) {
            return [];
        }

        $clean = [];
        foreach ($data as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $clean[$key] = $value;
            } elseif (is_array($value)) {
                $clean[$key] = self::sanitizeNestedArray($value, $depth - 1);
            }
        }

        return $clean;
    }
}
