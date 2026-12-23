<?php

namespace App\Services\Editorial;

use App\Enums\ApprovalStatus;
use App\Enums\Confidentiality;
use App\Enums\ServiceDestination;
use App\Models\CaseStudy;
use App\Models\ContentRevision;
use App\Models\Faq;
use App\Models\FilmCampaign;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\ReusableBlock;
use App\Models\Service;
use App\Models\Testimonial;
use App\Services\RichText\RichTextSanitizer;
use App\Support\SafeDestination;
use Illuminate\Database\Eloquent\Model;

final class PublicationValidator
{
    public function __construct(
        private readonly ContentGraphService $graph,
        private readonly RichTextSanitizer $richText,
    ) {}

    /** @return list<array{field: string, section: ?string, message: string}> */
    public function validate(Model $entity, ?ContentRevision $revision = null): array
    {
        $errors = [];

        if (method_exists($entity, 'trashed') && $entity->trashed()) {
            $errors[] = ['field' => 'status', 'section' => null, 'message' => 'Soft-deleted content cannot be published.'];

            return $errors;
        }

        $snapshot = $revision !== null ? $revision->snapshot : $this->graph->captureSnapshot($entity);
        $attrs = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];

        // 1. Entity-specific required identity, confidentiality, and approval rules.
        if ($entity instanceof Page) {
            $this->requireField($attrs, 'title', 'Page title is required before publication.', $errors);
            $this->requireField($attrs, 'slug', 'Page slug is required before publication.', $errors);
        } elseif ($entity instanceof Service) {
            $this->requireField($attrs, 'name', 'Service name is required.', $errors);
            $this->requireField($attrs, 'slug', 'Service slug is required.', $errors);
            if (($attrs['slug'] ?? $entity->slug) === 'film-entertainment-promotions'
                && (($attrs['destination_type'] ?? $entity->destination_type->value) !== ServiceDestination::DedicatedPage->value
                    || ($attrs['destination_url'] ?? $entity->destination_url) !== '/film-promotions')) {
                $errors[] = ['field' => 'destination_url', 'section' => null, 'message' => 'Film & Entertainment Promotions must use canonical path /film-promotions.'];
            }
        } elseif ($entity instanceof Industry) {
            $this->requireField($attrs, 'name', 'Industry name is required.', $errors);
            $this->requireField($attrs, 'slug', 'Industry slug is required.', $errors);
        } elseif ($entity instanceof PortfolioProject) {
            $this->requireField($attrs, 'title', 'Portfolio project title is required.', $errors);
            $this->requireField($attrs, 'slug', 'Portfolio project slug is required.', $errors);
            // Current database confidentiality & demo status ALWAYS override historical revisions!
            if ($entity->is_demo) {
                $errors[] = ['field' => 'is_demo', 'section' => null, 'message' => 'Demo projects cannot be published as genuine client work.'];
            }
            if ($entity->confidentiality_level !== Confidentiality::Public) {
                $errors[] = ['field' => 'confidentiality_level', 'section' => null, 'message' => 'Only projects marked public confidentiality may be published.'];
            }
            if (! empty($attrs['external_project_url']) && ! SafeDestination::external((string) $attrs['external_project_url'])) {
                $errors[] = ['field' => 'external_project_url', 'section' => null, 'message' => 'External project URL must be a valid HTTPS URL.'];
            }
        } elseif ($entity instanceof CaseStudy) {
            $project = $entity->portfolioProject;
            if ($project === null || $project->trashed() || $project->is_demo || $project->confidentiality_level !== Confidentiality::Public) {
                $errors[] = ['field' => 'portfolio_project_id', 'section' => null, 'message' => 'Case study requires an active, non-demo, public parent portfolio project.'];
            }
        } elseif ($entity instanceof FilmCampaign) {
            $this->requireField($attrs, 'title', 'Campaign title is required.', $errors);
            $this->requireField($attrs, 'film_title', 'Film title is required.', $errors);
            if ($entity->is_demo) {
                $errors[] = ['field' => 'is_demo', 'section' => null, 'message' => 'Demo film campaigns cannot be published publicly.'];
            }
            if ($entity->portfolio_project_id !== null) {
                $project = $entity->portfolioProject;
                if ($project === null || $project->trashed() || $project->is_demo || $project->confidentiality_level !== Confidentiality::Public) {
                    $errors[] = ['field' => 'portfolio_project_id', 'section' => null, 'message' => 'Linked portfolio project is not publicly eligible.'];
                }
            }
        } elseif ($entity instanceof ReusableBlock) {
            $this->requireField($attrs, 'name', 'Reusable block name is required.', $errors);
            $this->requireField($attrs, 'block_key', 'Reusable block key is required.', $errors);
        } elseif ($entity instanceof Faq) {
            $this->requireField($attrs, 'question', 'FAQ question is required.', $errors);
            $this->requireField($attrs, 'answer', 'FAQ answer is required.', $errors);
        } elseif ($entity instanceof Testimonial) {
            $this->requireField($attrs, 'author_name', 'Testimonial author name is required.', $errors);
            $this->requireField($attrs, 'testimonial', 'Testimonial content is required.', $errors);
            // Current consent & approval ALWAYS override historical snapshots!
            if ($entity->approval_status !== ApprovalStatus::Approved || $entity->publication_permission_at === null || $entity->publication_permission_at->isFuture()) {
                $errors[] = ['field' => 'approval_status', 'section' => null, 'message' => 'Testimonial requires approved status and an active publication permission timestamp.'];
            }
            if ($entity->client_id !== null && ! $entity->client()->publiclyVisible()->exists()) {
                $errors[] = ['field' => 'client_id', 'section' => null, 'message' => 'Linked client is not approved for public display.'];
            }
            if ($entity->portfolio_project_id !== null && ! $entity->portfolioProject()->published()->exists()) {
                $errors[] = ['field' => 'portfolio_project_id', 'section' => null, 'message' => 'Linked portfolio project is not publicly eligible.'];
            }
        }

        // 2. Validate rich text fields on parent record.
        foreach (['description', 'body', 'overview', 'campaign_overview', 'answer', 'challenge', 'objectives', 'strategy', 'execution', 'outcomes', 'conclusion'] as $field) {
            if (isset($attrs[$field]) && is_string($attrs[$field]) && $attrs[$field] !== '') {
                foreach ($this->richText->validateSafe($attrs[$field]) as $msg) {
                    $errors[] = ['field' => $field, 'section' => null, 'message' => $msg];
                }
            }
        }

        // 3. Validate sections, items, CTAs, and section rich text.
        $sections = is_array($snapshot['sections'] ?? null) ? $snapshot['sections'] : [];
        foreach ($sections as $section) {
            if (! is_array($section)) {
                continue;
            }
            $secKey = (string) ($section['section_key'] ?? 'section');
            if (! ($section['is_enabled'] ?? true)) {
                continue;
            }
            if (isset($section['body']) && is_string($section['body']) && $section['body'] !== '') {
                foreach ($this->richText->validateSafe($section['body']) as $msg) {
                    $errors[] = ['field' => 'body', 'section' => $secKey, 'message' => $msg];
                }
            }
            $this->validateMediaList(is_array($section['media_assignments'] ?? null) ? $section['media_assignments'] : [], $secKey, $errors);

            foreach (is_array($section['items'] ?? null) ? $section['items'] : [] as $itemIdx => $item) {
                if (! is_array($item) || ! ($item['is_enabled'] ?? true)) {
                    continue;
                }
                if (! empty($item['link_url'])) {
                    $url = (string) $item['link_url'];
                    if (! $this->richText->isSafeHref($url)) {
                        $errors[] = [
                            'field' => "items.{$itemIdx}.link_url",
                            'section' => $secKey,
                            'message' => "Item #{$itemIdx} has an invalid CTA destination URL.",
                        ];
                    }
                }
                if (isset($item['body']) && is_string($item['body']) && $item['body'] !== '') {
                    foreach ($this->richText->validateSafe($item['body']) as $msg) {
                        $errors[] = ['field' => "items.{$itemIdx}.body", 'section' => $secKey, 'message' => $msg];
                    }
                }
                $this->validateMediaList(is_array($item['media_assignments'] ?? null) ? $item['media_assignments'] : [], $secKey, $errors);
            }
        }

        // 4. Validate parent media assignments against LIVE media availability & visibility.
        $this->validateMediaList(
            is_array($snapshot['media_assignments'] ?? null) ? $snapshot['media_assignments'] : [],
            null,
            $errors
        );

        // 5. Validate SEO canonical URL & public SEO images.
        $seo = is_array($snapshot['seo'] ?? null) ? $snapshot['seo'] : null;
        if ($seo !== null) {
            if (! empty($seo['canonical_url']) && ! SafeDestination::canonical((string) $seo['canonical_url'])) {
                $errors[] = ['field' => 'seo.canonical_url', 'section' => null, 'message' => 'Canonical URL must match the approved production site domain.'];
            }
            foreach (['og_image_media_asset_id', 'twitter_image_media_asset_id'] as $seoImg) {
                if (! empty($seo[$seoImg])) {
                    $asset = MediaAsset::query()->find((int) $seo[$seoImg]);
                    if ($asset === null || ! $asset->isPubliclyDeliverable()) {
                        $errors[] = ['field' => "seo.{$seoImg}", 'section' => null, 'message' => "SEO image asset #{$seo[$seoImg]} is missing, inactive, or private."];
                    }
                }
            }
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $attrs
     * @param  list<array{field: string, section: ?string, message: string}>  $errors
     */
    private function requireField(array $attrs, string $field, string $message, array &$errors): void
    {
        $val = $attrs[$field] ?? null;
        if (! is_string($val) || trim($val) === '') {
            $errors[] = ['field' => $field, 'section' => null, 'message' => $message];
        }
    }

    /**
     * @param  array<mixed>  $assignments
     * @param  list<array{field: string, section: ?string, message: string}>  $errors
     */
    private function validateMediaList(array $assignments, ?string $sectionKey, array &$errors): void
    {
        foreach ($assignments as $row) {
            $assetId = isset($row['media_asset_id']) ? (int) $row['media_asset_id'] : 0;
            $collection = (string) ($row['collection_key'] ?? 'media');
            $asset = MediaAsset::query()->find($assetId);

            if ($asset === null) {
                $errors[] = [
                    'field' => "media.{$collection}",
                    'section' => $sectionKey,
                    'message' => "Assigned media asset #{$assetId} ({$collection}) no longer exists.",
                ];

                continue;
            }

            if (! $asset->isPubliclyDeliverable()) {
                $errors[] = [
                    'field' => "media.{$collection}",
                    'section' => $sectionKey,
                    'message' => "Assigned media asset \"{$asset->title}\" ({$collection}) is private, pending import, or archived and cannot be published publicly.",
                ];
            }
        }
    }
}
