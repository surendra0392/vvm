<?php

namespace App\Http\Controllers\Public;

use App\Enums\SettingGroup;
use App\Services\Seo\CanonicalUrlResolver;
use App\Services\Settings\SettingsService;
use Illuminate\Http\Response;

final class RobotsTxtController
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly CanonicalUrlResolver $canonical,
    ) {}

    public function __invoke(): Response
    {
        $allowIndexing = app()->isProduction() && (bool) $this->settings->get(SettingGroup::Seo->value, 'allow_indexing', false);
        $customRules = trim((string) ($this->settings->get(SettingGroup::Seo->value, 'robots_custom_rules', '') ?? ''));

        if (! $allowIndexing) {
            $body = implode("\n", [
                '# Visual Vibe Media — Non-production or indexing release gate locked',
                'User-agent: *',
                'Disallow: /',
                '',
            ]);

            return response($body, 200, [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'X-Robots-Tag' => 'noindex, nofollow',
                'Cache-Control' => 'public, max-age=300',
            ]);
        }

        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin/',
            'Disallow: /enquiries',
            'Disallow: /contact/thank-you',
            'Disallow: /dev/',
        ];

        if ($customRules !== '') {
            foreach (preg_split('/\R+/', $customRules) ?: [] as $rule) {
                $trimmed = trim($rule);
                if ($trimmed !== '' && preg_match('/^(Allow|Disallow):\s*\/[^\s]*$/i', $trimmed) === 1) {
                    $lines[] = $trimmed;
                }
            }
        }

        $lines[] = 'Sitemap: '.$this->canonical->baseUrl().'/sitemap.xml';
        $lines[] = '';

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
