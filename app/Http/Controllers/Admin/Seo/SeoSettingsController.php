<?php

namespace App\Http\Controllers\Admin\Seo;

use App\Enums\AssetStatus;
use App\Enums\SettingGroup;
use App\Enums\Visibility;
use App\Models\Admin;
use App\Models\MediaAsset;
use App\Services\Seo\CanonicalUrlResolver;
use App\Services\Seo\SeoAuditService;
use App\Services\Seo\SitemapGeneratorService;
use App\Services\Seo\StructuredDataBuilder;
use App\Services\Settings\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class SeoSettingsController
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly StructuredDataBuilder $structuredData,
        private readonly SitemapGeneratorService $sitemap,
        private readonly SeoAuditService $audit,
        private readonly CanonicalUrlResolver $canonical,
    ) {}

    public function defaults(): Response
    {
        return Inertia::render('admin/seo/defaults', [
            'seoSettings' => $this->settings->groupForAdmin(SettingGroup::Seo->value),
            'brandingSocialImage' => $this->settings->groupForAdmin(SettingGroup::Branding->value)['default_social_image'] ?? null,
            'pickerAssets' => $this->publicAssets(),
        ]);
    }

    public function updateDefaults(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('seo.update'), 403);

        $payload = $request->only([
            'default_title',
            'default_description',
            'brand_name',
            'title_separator',
            'title_templates',
            'default_social_metadata',
            'google_site_verification',
            'bing_site_verification',
        ]);

        $this->settings->updateGroup(SettingGroup::Seo->value, $payload, $admin);

        if ($request->exists('default_social_image') && $admin->hasPermission('settings.branding.update')) {
            $this->settings->updateGroup(SettingGroup::Branding->value, [
                'default_social_image' => $request->input('default_social_image'),
            ], $admin);
        }

        return back()->with('admin_status', 'Global SEO defaults and verification settings updated.');
    }

    public function structuredData(): Response
    {
        $seoSettings = $this->settings->groupForAdmin(SettingGroup::Seo->value);
        $sampleSeo = [
            'title' => (string) ($seoSettings['default_title']['value'] ?? 'Visual Vibe Media'),
            'description' => (string) ($seoSettings['default_description']['value'] ?? ''),
            'canonical' => $this->canonical->baseUrl().'/',
        ];

        $previewGraphs = array_values(array_filter([
            $this->structuredData->organization(),
            $this->structuredData->website(),
            $this->structuredData->webPage('WebPage', $sampleSeo, '/'),
            $this->structuredData->breadcrumbs([
                ['label' => 'Home', 'href' => '/'],
                ['label' => 'Services', 'href' => '/services'],
            ]),
        ]));

        return Inertia::render('admin/seo/structured-data', [
            'flags' => $this->structuredData->schemaFlags(),
            'previewGraphs' => $previewGraphs,
        ]);
    }

    public function updateStructuredData(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('seo.update'), 403);

        $data = $request->validate([
            'enable_organization' => ['required', 'boolean'],
            'enable_website' => ['required', 'boolean'],
            'enable_breadcrumbs' => ['required', 'boolean'],
            'enable_services' => ['required', 'boolean'],
            'enable_creative_work' => ['required', 'boolean'],
            'enable_video' => ['required', 'boolean'],
            'enable_faq' => ['required', 'boolean'],
            'include_phone' => ['required', 'boolean'],
            'include_address' => ['required', 'boolean'],
        ]);

        $this->settings->updateGroup(SettingGroup::Seo->value, [
            'organization_structured_data' => $data,
        ], $admin);

        return back()->with('admin_status', 'Structured data configuration saved.');
    }

    public function sitemapRobots(): Response
    {
        $sitemapMeta = $this->sitemap->inspect();
        $seoSettings = $this->settings->groupForAdmin(SettingGroup::Seo->value);
        $allowIndexing = (bool) ($seoSettings['allow_indexing']['value'] ?? false);
        $customRules = (string) ($seoSettings['robots_custom_rules']['value'] ?? '');

        $effectiveRobots = (app()->isProduction() && $allowIndexing)
            ? implode("\n", array_filter([
                'User-agent: *',
                'Allow: /',
                'Disallow: /admin/',
                'Disallow: /enquiries',
                'Disallow: /dev/',
                $customRules !== '' ? $customRules : null,
                'Sitemap: '.$this->canonical->baseUrl().'/sitemap.xml',
            ]))
            : implode("\n", [
                '# Non-production or indexing release gate locked',
                'User-agent: *',
                'Disallow: /',
            ]);

        return Inertia::render('admin/seo/sitemap-robots', [
            'sitemap' => $sitemapMeta,
            'sitemapXmlPreview' => $this->sitemap->xml(),
            'robots' => [
                'allow_indexing' => $allowIndexing,
                'robots_custom_rules' => $customRules,
                'environment' => app()->environment(),
                'is_production' => app()->isProduction(),
                'effective_robots_txt' => $effectiveRobots,
            ],
        ]);
    }

    public function regenerateSitemap(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('seo.sitemap.manage'), 403);

        $meta = $this->sitemap->regenerate($admin);

        return back()->with('admin_status', "XML sitemap regenerated cleanly ({$meta['url_count']} eligible URL(s)).");
    }

    public function updateRobots(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('seo.indexing.manage'), 403);

        $data = $request->validate([
            'allow_indexing' => ['required', 'boolean'],
            'robots_custom_rules' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->settings->updateGroup(SettingGroup::Seo->value, $data, $admin);

        return back()->with('admin_status', 'Search indexing release gate and robots policy updated.');
    }

    public function issues(): Response
    {
        $report = $this->audit->audit();

        return Inertia::render('admin/seo/issues', [
            'overview' => $report['overview'],
            'issues' => $report['issues'],
            'brokenLinks' => $report['broken_links'],
        ]);
    }

    /** @return list<array<string, mixed>> */
    private function publicAssets(): array
    {
        return array_map(
            static fn (MediaAsset $a): array => [
                'id' => $a->id,
                'title' => $a->title,
                'url' => $a->publicUrl('card') ?? $a->publicUrl(),
                'alt' => $a->alt_text ?? $a->title,
            ],
            array_values(MediaAsset::query()
                ->where('visibility', Visibility::Public)
                ->where('asset_status', AssetStatus::Active)
                ->with('media')
                ->orderBy('title')
                ->get()
                ->all()),
        );
    }
}
