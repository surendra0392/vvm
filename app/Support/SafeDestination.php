<?php

namespace App\Support;

final class SafeDestination
{
    public static function internal(?string $url): bool
    {
        if ($url === null || str_contains($url, chr(92)) || preg_match('/[\x00-\x20\x7f]/', $url) === 1
            || ! str_starts_with($url, '/') || str_starts_with($url, '//')) {
            return false;
        }

        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) && ! str_contains($path, '%')
            && preg_match('~(?:^|/)\.\.?(?:/|$)~', $path) !== 1;
    }

    public static function external(?string $url): bool
    {
        if ($url === null || filter_var($url, FILTER_VALIDATE_URL) === false
            || str_contains($url, chr(92))) {
            return false;
        }

        $parts = parse_url($url);

        return is_array($parts) && ($parts['scheme'] ?? null) === 'https'
            && isset($parts['host']) && ! isset($parts['user']) && ! isset($parts['pass']);
    }

    public static function canonical(string $url): bool
    {
        $site = parse_url(config()->string('site.canonical_url'));

        return self::external($url) && is_array($site)
            && parse_url($url, PHP_URL_HOST) === ($site['host'] ?? null)
            && parse_url($url, PHP_URL_PORT) === ($site['port'] ?? null)
            && parse_url($url, PHP_URL_USER) === null;
    }

    public static function path(string $url): string
    {
        return strtolower(rtrim((string) parse_url($url, PHP_URL_PATH), '/') ?: '/');
    }
}
