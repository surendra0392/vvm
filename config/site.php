<?php

return [
    'canonical_url' => env('SITE_CANONICAL_URL', 'https://visualvibemedia.in'),
    'presentation_timezone' => 'Asia/Kolkata',
    'email' => 'info@visualvibemedia.in',
    'tagline' => 'We Create. We Connect. We Make Brands Visible.',
    'source_assets_path' => env('VVM_SOURCE_ASSETS_PATH'),
    'enable_design_showcase' => (bool) env('VVM_DESIGN_SHOWCASE', true),
    'seed_live_website' => (bool) env('VVM_SEED_LIVE_WEBSITE', true),
    'allow_demo_seed' => (bool) env('VVM_ALLOW_DEMO_SEED', false),
    'trusted_hosts' => env('TRUSTED_HOSTS', ''),
    'trusted_proxies' => env('TRUSTED_PROXIES', ''),
    'private_media_disk' => env('MEDIA_PRIVATE_DISK', 'local'),
    'public_media_disk' => env('MEDIA_PUBLIC_DISK', env('MEDIA_DISK', 'public')),
    'security_headers' => [
        'csp_enabled' => (bool) env('SECURITY_CSP_ENABLED', true),
        'csp_report_only' => (bool) env('SECURITY_CSP_REPORT_ONLY', false),
        'hsts_enabled' => (bool) env('SECURITY_HSTS_ENABLED', true),
    ],
    'enquiry_limits' => [
        'per_minute' => (int) env('VVM_ENQUIRY_RATE_PER_MINUTE', 5),
        'per_hour' => (int) env('VVM_ENQUIRY_RATE_PER_HOUR', 20),
        'cooldown_seconds' => (int) env('VVM_ENQUIRY_COOLDOWN_SECONDS', 10),
    ],
    'enquiry_captcha_provider' => env('VVM_ENQUIRY_CAPTCHA_PROVIDER'),
];
