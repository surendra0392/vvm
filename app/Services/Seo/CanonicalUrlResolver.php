<?php

namespace App\Services\Seo;

use App\Enums\PageType;
use App\Enums\ServiceDestination;
use App\Models\Industry;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\Service;
use App\Support\SafeDestination;
use Illuminate\Database\Eloquent\Model;

/**
 * Authoritative canonical URL resolver anchored strictly to config('site.canonical_url'),
 * completely independent of untrusted HTTP Host headers or query tracking parameters.
 */
final class CanonicalUrlResolver
{
    public function baseUrl(): string
    {
        return rtrim(config()->string('site.canonical_url', 'https://visualvibemedia.in'), '/');
    }

    public function normalizePath(string $path): string
    {
        $cleanPath = parse_url($path, PHP_URL_PATH);
        $raw = is_string($cleanPath) ? $cleanPath : $path;
        $trimmed = trim($raw, '/');

        return $trimmed === '' ? '/' : '/'.strtolower($trimmed);
    }

    public function forPath(string $path, ?int $page = null): string
    {
        $normalized = $this->normalizePath($path);
        $base = $this->baseUrl();
        $url = $normalized === '/' ? $base.'/' : $base.$normalized;

        if ($page !== null && $page >= 2) {
            return $url.'?page='.$page;
        }

        return $url;
    }

    public function pathForEntity(Model $entity): string
    {
        if ($entity instanceof Page) {
            return match ($entity->page_type) {
                PageType::Home => '/',
                PageType::Custom => '/pages/'.$entity->slug,
                default => '/'.$entity->slug,
            };
        }

        if ($entity instanceof Service) {
            return $entity->destination_type === ServiceDestination::DedicatedPage
                ? $this->normalizePath((string) ($entity->destination_url ?: '/film-promotions'))
                : '/services/'.$entity->slug;
        }

        if ($entity instanceof Industry) {
            return '/industries/'.$entity->slug;
        }

        if ($entity instanceof PortfolioProject) {
            return '/portfolio/'.$entity->slug;
        }

        return '/';
    }

    public function forEntity(Model $entity): string
    {
        return $this->forPath($this->pathForEntity($entity));
    }

    public function validateOverride(?string $overrideUrl, string $selfPath, bool $allowCrossDomain = false): ?string
    {
        if ($overrideUrl === null || trim($overrideUrl) === '') {
            return null;
        }

        $trimmed = trim($overrideUrl);
        if (! SafeDestination::external($trimmed)) {
            throw new \InvalidArgumentException('Canonical URL must be an absolute HTTPS URL.');
        }

        if (! $allowCrossDomain && ! SafeDestination::canonical($trimmed)) {
            throw new \InvalidArgumentException('Canonical overrides default strictly to the approved website domain.');
        }

        $targetPath = $this->normalizePath($trimmed);
        $normalizedSelf = $this->normalizePath($selfPath);

        // Prevent pointing away into private admin/system paths.
        foreach (['/admin', '/enquiries', '/dev', '/sitemap.xml', '/robots.txt'] as $reserved) {
            if ($targetPath === $reserved || str_starts_with($targetPath, $reserved.'/')) {
                throw new \InvalidArgumentException('Canonical URL cannot reference a private or reserved route.');
            }
        }

        if (! $allowCrossDomain && $targetPath === $normalizedSelf) {
            return $this->forPath($normalizedSelf);
        }

        return rtrim($trimmed, '/') === $this->baseUrl() ? $this->baseUrl().'/' : rtrim($trimmed, '/');
    }
}
