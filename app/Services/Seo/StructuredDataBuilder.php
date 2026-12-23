<?php

namespace App\Services\Seo;

use App\Enums\SettingGroup;
use App\Services\Settings\SettingsService;
use App\Support\SafeDestination;

/**
 * Typed JSON-LD Schema.org builder.
 * Never accepts arbitrary admin-entered <script> or raw JSON-LD blobs, and omits
 * unconfirmed addresses, founding dates, awards, ratings, or SearchAction endpoints.
 */
final class StructuredDataBuilder
{
    public const string ORG_ID = 'https://visualvibemedia.in/#organization';

    public const string WEBSITE_ID = 'https://visualvibemedia.in/#website';

    public function __construct(
        private readonly SettingsService $settings,
        private readonly CanonicalUrlResolver $canonical,
    ) {}

    /** @return array<string, bool> */
    public function schemaFlags(): array
    {
        $raw = $this->settings->get(SettingGroup::Seo->value, 'organization_structured_data');
        $cfg = is_array($raw) ? $raw : [];

        return [
            'enable_organization' => (bool) ($cfg['enable_organization'] ?? true),
            'enable_website' => (bool) ($cfg['enable_website'] ?? true),
            'enable_breadcrumbs' => (bool) ($cfg['enable_breadcrumbs'] ?? true),
            'enable_services' => (bool) ($cfg['enable_services'] ?? true),
            'enable_creative_work' => (bool) ($cfg['enable_creative_work'] ?? true),
            'enable_video' => (bool) ($cfg['enable_video'] ?? true),
            'enable_faq' => (bool) ($cfg['enable_faq'] ?? true),
            'include_phone' => (bool) ($cfg['include_phone'] ?? false),
            'include_address' => (bool) ($cfg['include_address'] ?? false),
        ];
    }

    /** @return array<string, mixed>|null */
    public function organization(): ?array
    {
        $flags = $this->schemaFlags();
        if (! $flags['enable_organization']) {
            return null;
        }

        $company = $this->settings->group(SettingGroup::Company->value);
        $branding = $this->settings->group(SettingGroup::Branding->value);
        $social = $this->settings->group(SettingGroup::SocialMedia->value);

        $base = $this->canonical->baseUrl().'/';
        $name = $this->clean($company['name'] ?? null) ?? config()->string('app.name', 'Visual Vibe Media');
        $email = $this->clean($company['primary_email'] ?? null) ?? config()->string('site.email', 'info@visualvibemedia.in');
        $desc = $this->clean($company['description'] ?? null);
        $logoUrl = $this->absoluteAssetUrl($branding['primary_logo'] ?? null);

        $sameAs = [];
        foreach (['instagram', 'facebook', 'linkedin', 'youtube', 'x'] as $platform) {
            $url = $this->clean($social[$platform] ?? null);
            if ($url !== null && SafeDestination::external($url)) {
                $sameAs[] = $url;
            }
        }

        $org = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => self::ORG_ID,
            'name' => $name,
            'url' => $this->clean($company['website_url'] ?? null) ?? $base,
            'email' => $email,
        ];

        if ($desc !== null) {
            $org['description'] = $desc;
        }
        if ($logoUrl !== null) {
            $org['logo'] = [
                '@type' => 'ImageObject',
                'url' => $logoUrl,
            ];
        }
        if ($sameAs !== []) {
            $org['sameAs'] = $sameAs;
        }
        if ($flags['include_phone']) {
            $phone = $this->clean($company['phone_number'] ?? null);
            if ($phone !== null) {
                $org['telephone'] = $phone;
            }
        }
        if ($flags['include_address']) {
            $street = $this->clean($company['office_address'] ?? null);
            $city = $this->clean($company['city'] ?? null);
            $state = $this->clean($company['state'] ?? null);
            $postal = $this->clean($company['postal_code'] ?? null);
            $country = $this->clean($company['country'] ?? null);
            if ($street !== null || $city !== null || $country !== null) {
                $org['address'] = array_filter([
                    '@type' => 'PostalAddress',
                    'streetAddress' => $street,
                    'addressLocality' => $city,
                    'addressRegion' => $state,
                    'postalCode' => $postal,
                    'addressCountry' => $country,
                ]);
            }
        }

        return $org;
    }

    /** @return array<string, mixed>|null */
    public function website(): ?array
    {
        if (! $this->schemaFlags()['enable_website']) {
            return null;
        }

        $company = $this->settings->group(SettingGroup::Company->value);
        $name = $this->clean($company['name'] ?? null) ?? config()->string('app.name', 'Visual Vibe Media');

        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => self::WEBSITE_ID,
            'name' => $name,
            'url' => $this->canonical->baseUrl().'/',
            'publisher' => ['@id' => self::ORG_ID],
        ];
    }

    /**
     * @param  array<string, mixed>  $seo
     * @return array<string, mixed>
     */
    public function webPage(string $type, array $seo, string $path): array
    {
        $canonicalUrl = (string) ($seo['canonical'] ?? $this->canonical->forPath($path));

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => $type,
            '@id' => $canonicalUrl.'#webpage',
            'name' => (string) ($seo['title'] ?? config()->string('app.name', 'Visual Vibe Media')),
            'description' => $this->clean($seo['description'] ?? null),
            'url' => $canonicalUrl,
            'isPartOf' => ['@id' => self::WEBSITE_ID],
            'about' => ['@id' => self::ORG_ID],
        ], static fn (mixed $v): bool => $v !== null);
    }

    /**
     * @param  list<array{label: string, href: string, available?: bool}>  $breadcrumbs
     * @return array<string, mixed>|null
     */
    public function breadcrumbs(array $breadcrumbs): ?array
    {
        if (! $this->schemaFlags()['enable_breadcrumbs'] || $breadcrumbs === []) {
            return null;
        }

        $items = [];
        foreach ($breadcrumbs as $idx => $crumb) {
            $href = $crumb['href'];
            $items[] = [
                '@type' => 'ListItem',
                'position' => $idx + 1,
                'name' => $crumb['label'],
                'item' => $this->canonical->forPath($href),
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $items,
        ];
    }

    /**
     * @param  array<string, mixed>  $service
     * @param  array<string, mixed>  $seo
     * @return array<string, mixed>|null
     */
    public function service(array $service, array $seo): ?array
    {
        if (! $this->schemaFlags()['enable_services']) {
            return null;
        }

        $path = (string) ($service['canonical_path'] ?? ('/services/'.($service['slug'] ?? '')));
        $url = (string) ($seo['canonical'] ?? $this->canonical->forPath($path));
        $desc = $this->clean($service['short_description'] ?? $seo['description'] ?? null);

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => (string) ($service['name'] ?? $seo['title'] ?? ''),
            'serviceType' => (string) ($service['name'] ?? ''),
            'description' => $desc,
            'url' => $url,
            'provider' => ['@id' => self::ORG_ID],
        ], static fn (mixed $v): bool => $v !== null);
    }

    /**
     * @param  array<string, mixed>  $project
     * @param  array<string, mixed>  $seo
     * @return array<string, mixed>|null
     */
    public function creativeWork(array $project, array $seo): ?array
    {
        if (! $this->schemaFlags()['enable_creative_work']) {
            return null;
        }

        $url = (string) ($seo['canonical'] ?? $this->canonical->forPath('/portfolio/'.($project['slug'] ?? '')));
        $imageUrl = $this->absoluteAssetUrl($seo['og_image']['src'] ?? null);

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'CreativeWork',
            'name' => (string) ($project['title'] ?? ''),
            'description' => $this->clean($project['short_description'] ?? $seo['description'] ?? null),
            'url' => $url,
            'image' => $imageUrl,
            'datePublished' => is_string($project['project_date'] ?? null) ? $project['project_date'] : null,
            'creator' => ['@id' => self::ORG_ID],
        ], static fn (mixed $v): bool => $v !== null);
    }

    /**
     * @param  array<string, mixed>  $video
     * @return array<string, mixed>|null
     */
    public function videoObject(array $video): ?array
    {
        if (! $this->schemaFlags()['enable_video']) {
            return null;
        }

        $name = $this->clean($video['title'] ?? null);
        $url = $this->clean($video['embed_url'] ?? $video['src'] ?? null);
        if ($name === null || $url === null) {
            return null;
        }

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'VideoObject',
            'name' => $name,
            'description' => $this->clean($video['caption'] ?? $video['description'] ?? null) ?? $name,
            'thumbnailUrl' => $this->absoluteAssetUrl($video['poster']['src'] ?? null),
            'embedUrl' => str_starts_with($url, 'https://') ? $url : null,
            'contentUrl' => str_starts_with($url, '/') ? $this->canonical->baseUrl().$url : null,
            'publisher' => ['@id' => self::ORG_ID],
        ], static fn (mixed $v): bool => $v !== null);
    }

    /**
     * @param  list<array{question?: string, answer_nodes?: list<array<string, mixed>>, answer_text?: string}>  $faqs
     * @return array<string, mixed>|null
     */
    public function faqPage(array $faqs): ?array
    {
        if (! $this->schemaFlags()['enable_faq'] || $faqs === []) {
            return null;
        }

        $entities = [];
        foreach ($faqs as $faq) {
            $q = $this->clean($faq['question'] ?? null);
            $a = isset($faq['answer_text'])
                ? $this->clean($faq['answer_text'])
                : $this->extractNodesText(is_array($faq['answer_nodes'] ?? null) ? $faq['answer_nodes'] : []);

            if ($q !== null && $a !== null) {
                $entities[] = [
                    '@type' => 'Question',
                    'name' => $q,
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $a,
                    ],
                ];
            }
        }

        if ($entities === []) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entities,
        ];
    }

    private function absoluteAssetUrl(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }
        $trim = trim($value);
        if (SafeDestination::external($trim)) {
            return $trim;
        }
        if (str_starts_with($trim, '/')) {
            return $this->canonical->baseUrl().$trim;
        }

        return null;
    }

    /** @param list<mixed> $nodes */
    private function extractNodesText(array $nodes): ?string
    {
        $parts = [];
        $walk = function (mixed $node) use (&$parts, &$walk): void {
            if (! is_array($node)) {
                return;
            }
            if (is_string($node['text'] ?? null)) {
                $parts[] = $node['text'];
            }
            if (is_array($node['children'] ?? null)) {
                foreach ($node['children'] as $child) {
                    $walk($child);
                }
            }
        };
        foreach ($nodes as $n) {
            $walk($n);
        }

        return $this->clean(implode(' ', $parts));
    }

    private function clean(mixed $val): ?string
    {
        if (! is_string($val)) {
            return null;
        }
        $clean = trim(preg_replace('/\s+/', ' ', strip_tags($val)) ?? '');

        return $clean === '' ? null : $clean;
    }
}
