<?php

namespace App\Services\Seo;

use Illuminate\Support\Facades\Cache;

final class PublicCacheInvalidator
{
    public const string KEY_PUBLIC_SETTINGS = 'vvm:public_settings';

    public const string KEY_PUBLIC_NAVIGATION = 'vvm:public_navigation';

    public const string KEY_SITEMAP_XML = 'vvm:sitemap_xml';

    public const string KEY_SITEMAP_META = 'vvm:sitemap_meta';

    public const string KEY_REDIRECTS_MAP = 'vvm:redirects_map';

    public function forgetSettings(): void
    {
        Cache::forget(self::KEY_PUBLIC_SETTINGS);
    }

    public function forgetNavigation(): void
    {
        Cache::forget(self::KEY_PUBLIC_NAVIGATION);
    }

    public function forgetSitemap(): void
    {
        Cache::forget(self::KEY_SITEMAP_XML);
        Cache::forget(self::KEY_SITEMAP_META);
    }

    public function forgetRedirects(): void
    {
        Cache::forget(self::KEY_REDIRECTS_MAP);
    }

    public function forgetAllPublic(): void
    {
        $this->forgetSettings();
        $this->forgetNavigation();
        $this->forgetSitemap();
        $this->forgetRedirects();
    }
}
