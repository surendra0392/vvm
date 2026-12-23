<?php

namespace App\Services\PublicContent;

use App\Enums\SettingGroup;
use App\Models\Admin;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Services\Editorial\ContentGraphService;
use App\Services\RichText\RichTextSanitizer;
use App\Services\Seo\CanonicalUrlResolver;
use App\Services\Seo\SeoMetadataResolver;
use App\Services\Seo\StructuredDataBuilder;
use App\Services\Settings\SettingsService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * Resolves published legal pages (/privacy-policy, /terms-and-conditions), custom CMS pages (/pages/{slug}),
 * and authorized admin legal/custom previews with strict draft isolation.
 */
final class PublicLegalResolver
{
    public function __construct(
        private readonly PublicContentResolver $contentResolver,
        private readonly ContentGraphService $graph,
        private readonly RichTextSanitizer $richText,
        private readonly CanonicalUrlResolver $canonical,
        private readonly SeoMetadataResolver $seoResolver,
        private readonly StructuredDataBuilder $structuredData,
        private readonly SettingsService $settings,
    ) {}

    /** @return array<string, mixed>|null */
    public function resolvePublicLegal(string $slug): ?array
    {
        if (! Schema::hasTable('pages')) {
            return null;
        }

        $page = $this->contentResolver->resolvePage($slug);
        if ($page === null || ($page['page_type'] ?? null) !== 'legal') {
            return null;
        }

        return $this->assemble($page, '/'.$slug, false);
    }

    /** @return array<string, mixed>|null */
    public function resolvePublicCustomPage(string $slug): ?array
    {
        if (! Schema::hasTable('pages')) {
            return null;
        }

        $page = $this->contentResolver->resolvePage($slug);
        if ($page === null || ($page['page_type'] ?? null) !== 'custom') {
            return null;
        }

        return $this->assemble($page, '/pages/'.$slug, false);
    }

    /** @return array<string, mixed> */
    public function resolveAdminPreview(Page $page, Admin $admin, ?ContentRevision $revision = null): array
    {
        $snapshot = $revision !== null && ($revision->snapshot['schema_version'] ?? 1) >= 2
            ? $revision->snapshot
            : $this->graph->captureSnapshot($page);

        $attrs = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];
        $sectionsRaw = is_array($snapshot['sections'] ?? null) ? $snapshot['sections'] : [];
        $sections = [];

        foreach ($sectionsRaw as $sec) {
            if (! is_array($sec) || ! ($sec['is_enabled'] ?? true)) {
                continue;
            }
            $sections[] = [
                'section_key' => (string) ($sec['section_key'] ?? ''),
                'section_type' => (string) ($sec['section_type'] ?? 'custom_structured'),
                'eyebrow' => $sec['eyebrow'] ?? null,
                'heading' => $sec['heading'] ?? null,
                'subheading' => $sec['subheading'] ?? null,
                'description' => $sec['description'] ?? null,
                'body_nodes' => $this->richText->toAst(is_string($sec['body'] ?? null) ? $sec['body'] : null),
                'theme_variant' => (string) ($sec['theme_variant'] ?? 'light'),
                'items' => [],
            ];
        }

        $path = $this->canonical->pathForEntity($page);
        $title = (string) ($attrs['title'] ?? $page->title);
        $excerpt = is_string($attrs['excerpt'] ?? null) ? $attrs['excerpt'] : $page->excerpt;
        $seoSnap = is_array($snapshot['seo'] ?? null) ? $snapshot['seo'] : null;

        $pseudo = [
            'id' => $page->id,
            'title' => $title,
            'slug' => $page->slug,
            'page_type' => $page->page_type->value,
            'template_key' => (string) ($attrs['template_key'] ?? $page->template_key),
            'excerpt' => $excerpt,
            'published_at' => $page->published_at?->utc()->toIso8601String(),
            'sections' => $sections,
            'seo' => $this->seoResolver->resolve(
                seoSnap: $seoSnap,
                liveSeo: $page->seo,
                contentTitle: $title,
                contentDescription: $excerpt,
                path: $path,
                templateKey: $page->page_type->value === 'legal' ? 'legal' : 'page',
                forceNoindex: true,
            ),
        ];

        return $this->assemble($pseudo, $path, true, $revision?->version_number);
    }

    /**
     * @param  array<string, mixed>  $page
     * @return array<string, mixed>
     */
    private function assemble(array $page, string $path, bool $isPreview, ?int $revisionNumber = null): array
    {
        $title = (string) ($page['title'] ?? 'Document');
        $sections = is_array($page['sections'] ?? null) ? array_values($page['sections']) : [];
        $toc = [];
        foreach ($sections as $idx => $sec) {
            if (! is_array($sec)) {
                continue;
            }
            $heading = is_string($sec['heading'] ?? null) ? trim($sec['heading']) : '';
            $anchor = is_string($sec['section_key'] ?? null) && $sec['section_key'] !== ''
                ? $sec['section_key']
                : 'section-'.($idx + 1);
            if ($heading !== '') {
                $toc[] = ['id' => $anchor, 'label' => $heading];
            }
        }

        $breadcrumbs = [
            ['label' => 'Home', 'href' => '/', 'available' => true],
            ['label' => $title, 'href' => $path, 'available' => true],
        ];

        $seo = is_array($page['seo'] ?? null)
            ? $page['seo']
            : $this->seoResolver->resolve(null, null, $title, $page['excerpt'] ?? null, $path, 'legal', [], $isPreview);

        $contactEmail = (string) ($this->settings->get(SettingGroup::Company->value, 'primary_email') ?? config()->string('site.email', 'info@visualvibemedia.in'));
        $jsonLd = array_values(array_filter([
            $this->structuredData->organization(),
            $this->structuredData->website(),
            $this->structuredData->breadcrumbs($breadcrumbs),
            $this->structuredData->webPage('WebPage', $seo, $path),
        ]));

        return [
            'is_preview' => $isPreview,
            'page' => [
                'id' => $page['id'],
                'title' => $title,
                'slug' => $page['slug'],
                'page_type' => $page['page_type'],
                'excerpt' => $page['excerpt'] ?? null,
                'published_at' => $page['published_at'] ?? null,
                'revision_number' => $revisionNumber,
            ],
            'breadcrumbs' => $breadcrumbs,
            'toc' => $toc,
            'sections' => $sections,
            'contact_email' => $contactEmail,
            'contact_cta' => [
                'label' => 'Contact Our Team',
                'href' => Route::has('public.contact.show') ? '/contact' : 'mailto:'.$contactEmail,
                'available' => Route::has('public.contact.show'),
            ],
            'seo' => $seo,
            'json_ld' => $jsonLd,
        ];
    }
}
