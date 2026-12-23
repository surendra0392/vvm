<?php

namespace App\Services\PublicContent;

use App\Enums\MenuLocation;
use App\Models\Page;
use App\Services\Settings\NavigationService;
use App\Services\Settings\SettingsService;
use App\Support\SafeDestination;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Resolves the explicit, allowlisted shared layout payload for public Inertia requests.
 */
final class PublicSiteDataService
{
    /** @var array<string, array{label: string, path: string, route_name: string, dropdown: ?string}> */
    public const array PRIMARY_NAV_DEFINITIONS = [
        'home' => ['label' => 'Home', 'path' => '/', 'route_name' => 'public.home', 'dropdown' => null],
        'about' => ['label' => 'About Us', 'path' => '/about', 'route_name' => 'public.about', 'dropdown' => null],
        'services' => ['label' => 'Services', 'path' => '/services', 'route_name' => 'public.services.index', 'dropdown' => 'services'],
        'industries' => ['label' => 'Industries', 'path' => '/industries', 'route_name' => 'public.industries.index', 'dropdown' => 'industries'],
        'portfolio' => ['label' => 'Our Work', 'path' => '/portfolio', 'route_name' => 'public.portfolio.index', 'dropdown' => null],
        'film-promotions' => ['label' => 'Film Promotions', 'path' => '/film-promotions', 'route_name' => 'public.film-promotions', 'dropdown' => null],
        'contact' => ['label' => 'Contact', 'path' => '/contact', 'route_name' => 'public.contact.show', 'dropdown' => null],
    ];

    /** @var array<string, array{label: string, path: string, route_name: string}> */
    public const array LEGAL_NAV_DEFINITIONS = [
        'privacy-policy' => ['label' => 'Privacy Policy', 'path' => '/privacy-policy', 'route_name' => 'public.privacy-policy'],
        'terms-and-conditions' => ['label' => 'Terms & Conditions', 'path' => '/terms-and-conditions', 'route_name' => 'public.terms-and-conditions'],
    ];

    /** @var array<string, string> */
    private const array SOCIAL_LABELS = [
        'instagram' => 'Instagram',
        'facebook' => 'Facebook',
        'linkedin' => 'LinkedIn',
        'youtube' => 'YouTube',
        'x' => 'X',
    ];

    public function __construct(
        private readonly PublicContentResolver $contentResolver,
        private readonly SettingsService $settings,
        private readonly NavigationService $navigation,
    ) {}

    /** @return array<string, mixed> */
    public function resolve(Request $request): array
    {
        $bundle = $this->settings->publicBundle();
        $publicSettings = $bundle['values'];

        $companyName = $this->stringSetting($publicSettings, 'company.name') ?? config()->string('app.name');
        $tagline = $this->stringSetting($publicSettings, 'company.tagline') ?? config()->string('site.tagline');
        $email = $this->stringSetting($publicSettings, 'company.primary_email') ?? config()->string('site.email');
        $websiteUrl = $this->stringSetting($publicSettings, 'company.website_url') ?? rtrim(config()->string('site.canonical_url'), '/').'/';
        $copyright = $this->stringSetting($publicSettings, 'website.footer_copyright')
            ?? sprintf('© %d %s. All Rights Reserved.', (int) now()->format('Y'), $companyName);

        $whatsappRaw = $this->stringSetting($publicSettings, 'company.whatsapp_number');
        $whatsappMessage = $this->stringSetting($publicSettings, 'company.whatsapp_default_message');
        $whatsappUrl = $this->buildWhatsappUrl($whatsappRaw, $whatsappMessage);

        $contactRouteAvailable = Route::has('public.contact.show');
        $footerCtaLabel = $this->stringSetting($publicSettings, 'website.footer_cta_label') ?? 'Start a Project';
        $footerCtaUrl = $this->stringSetting($publicSettings, 'website.footer_cta_url');

        $menus = $this->navigation->resolvePublicMenus();
        $publishedServices = $this->resolveNavigationServices();
        $publishedIndustries = $this->resolveNavigationIndustries();

        $currentRouteName = $request->route()?->getName();
        $currentPath = '/'.ltrim($request->path(), '/');

        return [
            'brand' => [
                'name' => $companyName,
                'legal_name' => $this->stringSetting($publicSettings, 'company.legal_name'),
                'tagline' => $tagline,
                'description' => $this->stringSetting($publicSettings, 'company.description'),
                'website_url' => $websiteUrl,
                'copyright' => $copyright,
                'logos' => [
                    'primary' => $this->stringSetting($publicSettings, 'branding.primary_logo')
                        ?? (is_file(public_path('images/brand/vvm-logo-dark.png')) ? '/images/brand/vvm-logo-dark.png' : null),
                    'alternate' => $this->stringSetting($publicSettings, 'branding.alternate_logo'),
                    'dark' => $this->stringSetting($publicSettings, 'branding.dark_logo')
                        ?? (is_file(public_path('images/brand/vvm-logo-dark.png')) ? '/images/brand/vvm-logo-dark.png' : null),
                    'horizontal' => $this->stringSetting($publicSettings, 'branding.horizontal_logo')
                        ?? (is_file(public_path('images/brand/vvm-logo-dark.png')) ? '/images/brand/vvm-logo-dark.png' : null),
                    'symbol' => $this->stringSetting($publicSettings, 'branding.brand_symbol')
                        ?? (is_file(public_path('images/brand/vvm-symbol-gold.png')) ? '/images/brand/vvm-symbol-gold.png' : null),
                    'footer' => $this->stringSetting($publicSettings, 'branding.footer_logo')
                        ?? (is_file(public_path('images/brand/vvm-logo-dark.png')) ? '/images/brand/vvm-logo-dark.png' : null),
                    'light_surface_asset' => is_file(public_path('images/brand/vvm-logo-light.png'))
                        ? '/images/brand/vvm-logo-light.png'
                        : null,
                ],
                'favicon' => $this->stringSetting($publicSettings, 'branding.favicon'),
            ],
            'contact' => [
                'email' => $email,
                'phone' => $this->stringSetting($publicSettings, 'company.phone_number'),
                'whatsapp' => $whatsappRaw,
                'whatsapp_url' => $whatsappUrl,
                'address' => $this->composeAddress($publicSettings),
                'business_hours' => $this->stringSetting($publicSettings, 'company.business_hours'),
                'map_url' => $this->stringSetting($publicSettings, 'company.map_url'),
            ],
            'social' => $this->resolveVerifiedSocialLinks($publicSettings),
            'cta' => [
                'label' => $footerCtaLabel,
                'href' => $footerCtaUrl ?? ($contactRouteAvailable ? '/contact' : 'mailto:'.$email),
                'route_available' => $contactRouteAvailable || ($footerCtaUrl !== null),
                'is_external' => $footerCtaUrl !== null ? str_starts_with($footerCtaUrl, 'https://') : ! $contactRouteAvailable,
            ],
            'footer' => [
                'brand_statement' => $this->stringSetting($publicSettings, 'website.footer_brand_statement')
                    ?? 'Multidisciplinary creative, digital marketing, media production, and film promotions agency.',
                'section_order' => is_array($publicSettings['website.footer_section_order'] ?? null)
                    ? array_values($publicSettings['website.footer_section_order'])
                    : SettingsService::ALLOWED_FOOTER_SECTIONS,
            ],
            'navigation' => [
                'primary' => $this->resolvePrimaryNavigation($menus),
                'services' => $publishedServices,
                'industries' => $publishedIndustries,
                'footer_explore' => $this->resolveFooterExplore($menus),
                'footer_legal' => $this->resolveFooterLegal($menus),
                'routes_available' => [
                    'services_index' => Route::has('public.services.index'),
                    'industries_index' => Route::has('public.industries.index'),
                    'portfolio_index' => Route::has('public.portfolio.index'),
                    'film_promotions' => Route::has('public.film-promotions'),
                    'contact' => $contactRouteAvailable,
                    'privacy_policy' => $this->isLegalPublished('privacy-policy'),
                    'terms_and_conditions' => $this->isLegalPublished('terms-and-conditions'),
                ],
            ],
            'seo_defaults' => [
                'site_name' => $this->stringSetting($publicSettings, 'seo.brand_name') ?? $companyName,
                'canonical_base' => rtrim(config()->string('site.canonical_url'), '/'),
                'default_og_image' => $this->stringSetting($publicSettings, 'branding.default_social_image'),
            ],
            'verification' => [
                'google' => $this->stringSetting($publicSettings, 'seo.google_site_verification'),
                'bing' => $this->stringSetting($publicSettings, 'seo.bing_site_verification'),
            ],
            'analytics' => $this->settings->publicAnalyticsConfig(),
            'consent' => [
                'enabled' => (bool) ($publicSettings['privacy.consent_banner_enabled'] ?? false),
                'version' => $this->stringSetting($publicSettings, 'privacy.consent_version') ?? '2026-12-draft-v1',
                'heading' => $this->stringSetting($publicSettings, 'privacy.banner_heading') ?? 'Your Privacy & Cookie Preferences',
                'description' => $this->stringSetting($publicSettings, 'privacy.banner_description') ?? 'Strictly necessary session cookies keep enquiries secure. Optional analytics remain off unless you accept.',
                'categories' => is_array($publicSettings['privacy.categories'] ?? null) ? $publicSettings['privacy.categories'] : [],
                'privacy_policy_href' => $this->isLegalPublished('privacy-policy') ? '/privacy-policy' : null,
            ],
            'route' => [
                'current_name' => is_string($currentRouteName) ? $currentRouteName : null,
                'current_path' => $currentPath === '//' ? '/' : $currentPath,
            ],
            'showcase_available' => app()->environment(['local', 'testing']) && (bool) config('site.enable_design_showcase', false),
        ];
    }

    /** @param array<string, mixed> $settings */
    private function stringSetting(array $settings, string $key): ?string
    {
        $val = $settings[$key] ?? null;
        if (! is_string($val)) {
            return null;
        }

        $trimmed = trim($val);

        return $trimmed !== '' ? $trimmed : null;
    }

    /** @param array<string, mixed> $settings */
    private function composeAddress(array $settings): ?string
    {
        $parts = array_filter([
            $this->stringSetting($settings, 'company.office_address'),
            $this->stringSetting($settings, 'company.city'),
            $this->stringSetting($settings, 'company.state'),
            $this->stringSetting($settings, 'company.postal_code'),
            $this->stringSetting($settings, 'company.country'),
        ], static fn (?string $p): bool => $p !== null);

        return $parts !== [] ? implode(', ', $parts) : null;
    }

    private function buildWhatsappUrl(?string $rawNumber, ?string $defaultMessage): ?string
    {
        if ($rawNumber === null) {
            return null;
        }
        $digits = preg_replace('/[^0-9]/', '', $rawNumber) ?? '';
        if (strlen($digits) < 7) {
            return null;
        }

        $base = "https://wa.me/{$digits}";
        if ($defaultMessage !== null) {
            return $base.'?text='.rawurlencode($defaultMessage);
        }

        return $base;
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return list<array{platform: string, label: string, href: string}>
     */
    private function resolveVerifiedSocialLinks(array $settings): array
    {
        $links = [];
        foreach (self::SOCIAL_LABELS as $platform => $label) {
            $url = $this->stringSetting($settings, 'social_media.'.$platform);
            if ($url !== null && SafeDestination::external($url)) {
                $links[] = [
                    'platform' => $platform,
                    'label' => $label,
                    'href' => $url,
                ];
            }
        }

        return $links;
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $menus
     * @return list<array<string, mixed>>
     */
    private function resolvePrimaryNavigation(array $menus): array
    {
        $dbItems = $menus[MenuLocation::PrimaryHeader->value] ?? [];
        if ($dbItems !== []) {
            $items = [];
            foreach ($dbItems as $entry) {
                $key = (string) ($entry['key'] ?? '');
                $def = self::PRIMARY_NAV_DEFINITIONS[$key] ?? null;
                $items[] = [
                    'key' => $key,
                    'label' => (string) $entry['label'],
                    'href' => (string) $entry['href'],
                    'route_name' => (string) ($entry['route_name'] ?? 'public.pages.show'),
                    'available' => (bool) ($entry['available'] ?? true),
                    'dropdown' => $def['dropdown'] ?? null,
                    'target' => $entry['target'] ?? '_self',
                    'children' => $entry['children'] ?? [],
                ];
            }

            return $items;
        }

        $items = [];
        foreach (self::PRIMARY_NAV_DEFINITIONS as $key => $def) {
            $items[] = [
                'key' => $key,
                'label' => $def['label'],
                'href' => $def['path'],
                'route_name' => $def['route_name'],
                'available' => Route::has($def['route_name']),
                'dropdown' => $def['dropdown'],
                'children' => [],
            ];
        }

        return $items;
    }

    /** @return list<array<string, mixed>> */
    private function resolveNavigationServices(): array
    {
        try {
            if (! Schema::hasTable('services')) {
                return [];
            }
            $services = $this->contentResolver->resolveServices();
        } catch (Throwable) {
            return [];
        }

        $serviceRouteExists = Route::has('public.services.show');
        $filmRouteExists = Route::has('public.film-promotions');

        return array_map(
            static function (array $service) use ($serviceRouteExists, $filmRouteExists): array {
                $isFilm = ($service['destination_type'] ?? 'detail') === 'dedicated_page';

                return [
                    'id' => $service['id'],
                    'name' => $service['name'],
                    'slug' => $service['slug'],
                    'short_description' => $service['short_description'] ?? null,
                    'icon_key' => $service['icon_key'] ?? null,
                    'destination_type' => $service['destination_type'] ?? 'detail',
                    'href' => $service['href'],
                    'available' => $isFilm ? $filmRouteExists : $serviceRouteExists,
                ];
            },
            $services,
        );
    }

    /** @return list<array<string, mixed>> */
    private function resolveNavigationIndustries(): array
    {
        try {
            if (! Schema::hasTable('industries')) {
                return [];
            }
            $industries = $this->contentResolver->resolveIndustries();
        } catch (Throwable) {
            return [];
        }

        $industryRouteExists = Route::has('public.industries.show');

        return array_map(
            static fn (array $industry): array => [
                'id' => $industry['id'],
                'name' => $industry['name'],
                'slug' => $industry['slug'],
                'short_description' => $industry['short_description'] ?? null,
                'icon_key' => $industry['icon_key'] ?? null,
                'href' => $industry['href'],
                'available' => $industryRouteExists,
            ],
            $industries,
        );
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $menus
     * @return list<array<string, mixed>>
     */
    private function resolveFooterExplore(array $menus): array
    {
        $dbItems = $menus[MenuLocation::FooterCompany->value] ?? [];
        if ($dbItems !== []) {
            return array_map(static fn (array $entry): array => [
                'key' => (string) $entry['key'],
                'label' => (string) $entry['label'],
                'href' => (string) $entry['href'],
                'route_name' => (string) $entry['route_name'],
                'available' => (bool) $entry['available'],
                'target' => $entry['target'] ?? '_self',
            ], $dbItems);
        }

        $keys = ['home', 'about', 'portfolio', 'film-promotions', 'contact'];
        $items = [];

        foreach ($keys as $key) {
            $def = self::PRIMARY_NAV_DEFINITIONS[$key];
            $items[] = [
                'key' => $key,
                'label' => $def['label'],
                'href' => $def['path'],
                'route_name' => $def['route_name'],
                'available' => Route::has($def['route_name']),
            ];
        }

        return $items;
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $menus
     * @return list<array<string, mixed>>
     */
    private function resolveFooterLegal(array $menus): array
    {
        $dbItems = $menus[MenuLocation::FooterLegal->value] ?? [];
        if ($dbItems !== []) {
            return array_map(static fn (array $entry): array => [
                'key' => (string) $entry['key'],
                'label' => (string) $entry['label'],
                'href' => (string) $entry['href'],
                'route_name' => (string) $entry['route_name'],
                'available' => (bool) $entry['available'],
                'target' => $entry['target'] ?? '_self',
            ], $dbItems);
        }

        $items = [];
        foreach (self::LEGAL_NAV_DEFINITIONS as $slug => $def) {
            $items[] = [
                'key' => $slug,
                'label' => $def['label'],
                'href' => $def['path'],
                'route_name' => $def['route_name'],
                'available' => Route::has($def['route_name']) && $this->isLegalPublished($slug),
            ];
        }

        return $items;
    }

    private function isLegalPublished(string $slug): bool
    {
        try {
            return Schema::hasTable('pages')
                && Page::query()->published()->where('slug', $slug)->exists();
        } catch (Throwable) {
            return false;
        }
    }
}
