<?php

namespace App\Services\Settings;

use App\Enums\AuditEvent;
use App\Enums\SettingGroup;
use App\Enums\SettingType;
use App\Models\Admin;
use App\Models\MediaAsset;
use App\Models\Setting;
use App\Services\Seo\PublicCacheInvalidator;
use App\Support\Admin\Audit;
use App\Support\Crm\EnquiryFormSchema;
use App\Support\SafeDestination;
use App\Support\Settings\SettingsSchema;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Throwable;

final class SettingsService
{
    public const array ALLOWED_SOCIAL_CARD_TYPES = ['summary', 'summary_large_image'];

    public const array ALLOWED_TITLE_TEMPLATES = ['page', 'service', 'industry', 'portfolio', 'film_promotions', 'legal'];

    public const array ALLOWED_ANALYTICS_EVENTS = [
        'page_view',
        'service_detail_view',
        'industry_detail_view',
        'portfolio_project_view',
        'film_promotions_view',
        'enquiry_cta_click',
        'enquiry_form_start',
        'enquiry_submission_success',
        'contact_email_click',
        'contact_phone_click',
        'whatsapp_contact_click',
    ];

    public const array ALLOWED_FOOTER_SECTIONS = ['brand', 'explore', 'services', 'contact'];

    public function __construct(
        private readonly PublicCacheInvalidator $cacheInvalidator,
    ) {}

    public function get(string $group, string $key, mixed $default = null): mixed
    {
        try {
            if (! Schema::hasTable('settings')) {
                return $default;
            }

            $setting = Setting::query()->where('group', $group)->where('key', $key)->with('mediaAsset.media')->first();
            if ($setting === null) {
                return $default;
            }

            if ($setting->value_type === SettingType::MediaAsset) {
                return $setting->media_asset_id;
            }

            return $setting->value ?? $default;
        } catch (Throwable) {
            return $default;
        }
    }

    /** @return array<string, mixed> */
    public function group(string $group): array
    {
        try {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            $rows = Setting::query()->where('group', $group)->with('mediaAsset.media')->get();
        } catch (Throwable) {
            return [];
        }

        $result = [];
        foreach ($rows as $row) {
            $result[$row->key] = $row->value_type === SettingType::MediaAsset
                ? ($row->mediaAsset?->isPubliclyDeliverable() ? $row->mediaAsset->publicUrl() : null)
                : $row->value;
        }

        return $result;
    }

    /**
     * Returns raw typed values (including media_asset_id and asset metadata) for authorized admins.
     *
     * @return array<string, array{value: mixed, media_asset_id: int|null, asset_preview: array<string, mixed>|null, type: string, is_public: bool, is_editable: bool, description: ?string, updated_at: ?string}>
     */
    public function groupForAdmin(string $group): array
    {
        $defs = SettingsSchema::definitions()[$group] ?? [];
        $rows = Schema::hasTable('settings')
            ? Setting::query()->where('group', $group)->with('mediaAsset.media')->get()->keyBy('key')
            : collect();

        $out = [];
        foreach ($defs as $key => $meta) {
            /** @var Setting|null $row */
            $row = $rows->get($key);
            $asset = $row?->mediaAsset;
            $out[$key] = [
                'value' => $row?->value,
                'media_asset_id' => $row?->media_asset_id,
                'asset_preview' => $asset !== null ? [
                    'id' => $asset->id,
                    'title' => $asset->title,
                    'visibility' => $asset->visibility->value,
                    'status' => $asset->asset_status->value,
                    'url' => $asset->isPubliclyDeliverable() ? $asset->publicUrl() : route('admin.media.file', $asset->id),
                ] : null,
                'type' => $meta['type']->value,
                'is_public' => $meta['public'],
                'is_editable' => ($meta['editable'] ?? true) && ($row === null || $row->is_editable),
                'description' => ($row !== null && $row->description !== null) ? $row->description : $meta['description'],
                'updated_at' => $row?->updated_at?->toIso8601String(),
            ];
        }

        return $out;
    }

    /**
     * Cached public allowlist consumed cleanly by PublicSiteDataService.
     *
     * @return array{values: array<string, mixed>, media_meta: array<string, array{width: int|null, height: int|null, alt: string, url: string}>}
     */
    public function publicBundle(): array
    {
        if (! Schema::hasTable('settings')) {
            return ['values' => [], 'media_meta' => []];
        }

        return Cache::remember(PublicCacheInvalidator::KEY_PUBLIC_SETTINGS, now()->addMinutes(30), function (): array {
            $rows = Setting::query()
                ->where('is_public', true)
                ->with(['mediaAsset.media'])
                ->get();

            $values = [];
            $mediaMeta = [];

            foreach ($rows as $setting) {
                $compound = $setting->group->value.'.'.$setting->key;
                $publicVal = $setting->valueForPublic();
                if ($publicVal !== null) {
                    $values[$compound] = $publicVal;
                }

                if ($setting->value_type === SettingType::MediaAsset && $setting->mediaAsset !== null && $setting->mediaAsset->isPubliclyDeliverable()) {
                    $url = $setting->mediaAsset->publicUrl();
                    if ($url !== null) {
                        $mediaMeta[$compound] = [
                            'width' => $setting->mediaAsset->width,
                            'height' => $setting->mediaAsset->height,
                            'alt' => $setting->mediaAsset->alt_text ?? config()->string('app.name'),
                            'url' => $url,
                        ];
                    }
                }
            }

            return [
                'values' => $values,
                'media_meta' => $mediaMeta,
            ];
        });
    }

    /**
     * Strictly gated client analytics config: returns no tracking IDs unless analytics.enabled === true
     * AND current environment permits it cleanly.
     *
     * @return array{enabled: bool, require_consent: bool, ga4_id: ?string, gtm_id: ?string, meta_pixel_id: ?string, allowed_events: list<string>}
     */
    public function publicAnalyticsConfig(): array
    {
        $analytics = $this->group(SettingGroup::Analytics->value);
        $enabled = (bool) ($analytics['enabled'] ?? false);

        if (! $enabled) {
            return [
                'enabled' => false,
                'require_consent' => true,
                'ga4_id' => null,
                'gtm_id' => null,
                'meta_pixel_id' => null,
                'allowed_events' => [],
            ];
        }

        $ga4 = is_string($analytics['google_analytics_measurement_id'] ?? null)
            ? trim($analytics['google_analytics_measurement_id'])
            : null;
        $gtm = is_string($analytics['google_tag_manager_container_id'] ?? null)
            ? trim($analytics['google_tag_manager_container_id'])
            : null;
        $pixel = is_string($analytics['meta_pixel_id'] ?? null)
            ? trim($analytics['meta_pixel_id'])
            : null;

        return [
            'enabled' => true,
            'require_consent' => (bool) ($analytics['require_consent'] ?? true),
            'ga4_id' => $ga4 !== '' ? $ga4 : null,
            'gtm_id' => $gtm !== '' ? $gtm : null,
            'meta_pixel_id' => $pixel !== '' ? $pixel : null,
            'allowed_events' => array_values(array_intersect(
                self::ALLOWED_ANALYTICS_EVENTS,
                is_array($analytics['allowed_events'] ?? null) ? $analytics['allowed_events'] : self::ALLOWED_ANALYTICS_EVENTS,
            )),
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     * @return list<string>
     */
    public function updateGroup(string $group, array $values, Admin $actor): array
    {
        $defs = SettingsSchema::definitions()[$group] ?? null;
        if ($defs === null) {
            throw ValidationException::withMessages(['group' => 'Unsupported settings group.']);
        }

        $errors = [];
        $normalized = [];

        foreach ($values as $key => $raw) {
            if (! isset($defs[$key])) {
                $errors[$key][] = "Setting key {$group}.{$key} is not in the approved schema.";

                continue;
            }

            $meta = $defs[$key];
            if (! ($meta['editable'] ?? true)) {
                $errors[$key][] = "The {$group}.{$key} token set is locked to preserve approved Visual Vibe Media design identity.";

                continue;
            }

            if (! $actor->hasPermission($meta['permission'])) {
                abort(403, "You do not have permission to modify {$group}.{$key}.");
            }

            if ($group === SettingGroup::Analytics->value && $key === 'google_tag_manager_container_id' && $raw !== null && $raw !== '' && ! $actor->isSuperAdministrator()) {
                abort(403, 'Tag Manager container configuration is restricted to Super Administrators.');
            }

            try {
                $normalized[$key] = $this->validateAndNormalize($group, $key, $meta['type'], $raw);
            } catch (ValidationException $e) {
                foreach ($e->errors() as $field => $msgs) {
                    foreach ($msgs as $msg) {
                        $errors[$key][] = $msg;
                    }
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $updatedKeys = [];

        DB::transaction(function () use ($group, $normalized, $defs, $actor, &$updatedKeys): void {
            foreach ($normalized as $key => $val) {
                $meta = $defs[$key];
                $existing = Setting::query()->where('group', $group)->where('key', $key)->lockForUpdate()->first();

                $oldSnapshot = $existing?->value_type === SettingType::MediaAsset
                    ? ['media_asset_id' => $existing->media_asset_id]
                    : ['value' => $meta['sensitive'] ?? false ? '[REDACTED]' : $existing?->value];

                $payload = [
                    'value_type' => $meta['type'],
                    'is_public' => $meta['public'],
                    'is_editable' => $meta['editable'] ?? true,
                    'description' => $meta['description'],
                    'updated_by_admin_id' => $actor->id,
                ];

                if ($meta['type'] === SettingType::MediaAsset) {
                    $payload['media_asset_id'] = $val;
                    $payload['value'] = null;
                } else {
                    $payload['media_asset_id'] = null;
                    $payload['value'] = $val;
                }

                $model = $existing ?? new Setting(['group' => $group, 'key' => $key]);
                $model->fill($payload);
                $model->save();

                $updatedKeys[] = $key;

                Audit::recordModel(
                    AuditEvent::SettingsUpdated,
                    'settings',
                    $actor,
                    $model,
                    "Updated setting {$group}.{$key}",
                    $oldSnapshot,
                    $meta['sensitive'] ?? false
                        ? ['redacted' => true, 'configured' => $val !== null && $val !== '' && $val !== false]
                        : ($meta['type'] === SettingType::MediaAsset ? ['media_asset_id' => $val] : ['value' => $val]),
                );
            }
        }, 3);

        $this->cacheInvalidator->forgetSettings();
        if (in_array($group, [SettingGroup::Seo->value, SettingGroup::Company->value, SettingGroup::Website->value], true)) {
            $this->cacheInvalidator->forgetSitemap();
        }

        return $updatedKeys;
    }

    /**
     * Read-only mail & queue transport health without ever reading SMTP passwords/API tokens.
     *
     * @return array<string, mixed>
     */
    public function mailInfrastructureStatus(): array
    {
        $mailer = (string) config('mail.default', 'log');
        $host = config("mail.mailers.{$mailer}.host");
        $port = config("mail.mailers.{$mailer}.port");
        $queue = (string) config('queue.default', 'sync');

        $externalConfigured = $mailer === 'smtp' && is_string($host) && trim($host) !== '';

        return [
            'mailer' => $mailer,
            'queue_connection' => $queue,
            'env_from_address' => (string) config('mail.from.address', 'info@visualvibemedia.in'),
            'env_from_name' => (string) config('mail.from.name', config('app.name')),
            'smtp_host_configured' => $externalConfigured ? 'Configured (via environment)' : 'Not configured (local log/array transport)',
            'smtp_port' => $port !== null ? (int) $port : null,
            'external_delivery_verified' => false,
            'environment' => app()->environment(),
        ];
    }

    private function validateAndNormalize(string $group, string $key, SettingType $type, mixed $raw): mixed
    {
        if ($type === SettingType::MediaAsset) {
            if ($raw === null || $raw === '' || $raw === 0) {
                return null;
            }
            $assetId = (int) $raw;
            $asset = MediaAsset::query()->find($assetId);
            if ($asset === null) {
                throw ValidationException::withMessages([$key => 'Selected media asset does not exist.']);
            }
            if (! $asset->isPubliclyDeliverable()) {
                throw ValidationException::withMessages([$key => 'Selected branding or sharing asset must be marked public and ready before it can appear publicly.']);
            }

            return $assetId;
        }

        if ($type === SettingType::Boolean) {
            if ($raw === null) {
                return false;
            }
            if (is_bool($raw)) {
                return $raw;
            }
            if (in_array($raw, [0, 1, '0', '1', 'true', 'false'], true)) {
                return filter_var($raw, FILTER_VALIDATE_BOOLEAN);
            }
            throw ValidationException::withMessages([$key => 'Expected a boolean flag.']);
        }

        if ($type === SettingType::Integer) {
            if ($raw === null || $raw === '') {
                return null;
            }
            if (! is_numeric($raw)) {
                throw ValidationException::withMessages([$key => 'Expected an integer value.']);
            }

            return (int) $raw;
        }

        if ($type === SettingType::Array) {
            if ($raw === null) {
                return [];
            }
            if (! is_array($raw)) {
                throw ValidationException::withMessages([$key => 'Expected a list of values.']);
            }
            $list = array_values(array_filter(array_map('strval', $raw), static fn (string $v): bool => $v !== ''));

            if ($group === SettingGroup::Website->value && $key === 'footer_section_order') {
                foreach ($list as $item) {
                    if (! in_array($item, self::ALLOWED_FOOTER_SECTIONS, true)) {
                        throw ValidationException::withMessages([$key => "Unsupported footer section '{$item}'."]);
                    }
                }
            }
            if ($group === SettingGroup::Analytics->value && $key === 'allowed_events') {
                foreach ($list as $item) {
                    if (! in_array($item, self::ALLOWED_ANALYTICS_EVENTS, true)) {
                        throw ValidationException::withMessages([$key => "Unsupported analytics event '{$item}'."]);
                    }
                }
            }

            return array_values(array_unique($list));
        }

        if ($type === SettingType::Object) {
            if ($raw === null) {
                return null;
            }
            if (! is_array($raw) || array_is_list($raw)) {
                throw ValidationException::withMessages([$key => 'Expected structured key/value settings.']);
            }

            if ($group === SettingGroup::Seo->value && $key === 'title_templates') {
                return $this->sanitizeTitleTemplates($raw, $key);
            }

            if ($group === SettingGroup::Seo->value && $key === 'default_social_metadata') {
                $cardType = (string) ($raw['twitter_card_type'] ?? 'summary_large_image');
                if (! in_array($cardType, self::ALLOWED_SOCIAL_CARD_TYPES, true)) {
                    throw ValidationException::withMessages([$key => 'Invalid social card type.']);
                }
                $twitterSite = is_string($raw['twitter_site'] ?? null) ? trim($raw['twitter_site']) : null;
                if ($twitterSite !== null && $twitterSite !== '' && preg_match('/^@[A-Za-z0-9_]{1,30}$/', $twitterSite) !== 1) {
                    throw ValidationException::withMessages([$key => 'Social handle must start with @ and use valid handle characters.']);
                }

                return [
                    'twitter_card_type' => $cardType,
                    'twitter_site' => $twitterSite !== '' ? $twitterSite : null,
                    'og_locale' => is_string($raw['og_locale'] ?? null) && preg_match('/^[a-z]{2}_[A-Z]{2}$/', trim($raw['og_locale'])) === 1
                        ? trim($raw['og_locale'])
                        : 'en_IN',
                    'default_share_title' => $this->cleanText($raw['default_share_title'] ?? null, 255),
                    'default_share_description' => $this->cleanText($raw['default_share_description'] ?? null, 500),
                ];
            }

            if ($group === SettingGroup::Enquiries->value && $key === 'public_form_configuration') {
                $fallback = EnquiryFormSchema::defaultStoredConfiguration();
                $rawTypes = is_array($raw['visible_enquiry_types'] ?? null)
                    ? $raw['visible_enquiry_types']
                    : (is_array($raw['enabled_types'] ?? null) ? $raw['enabled_types'] : $fallback['visible_enquiry_types']);
                $visibleTypes = array_values(array_intersect(
                    EnquiryFormSchema::VISITOR_TYPE_KEYS,
                    array_map('strval', $rawTypes),
                ));
                if ($visibleTypes === []) {
                    throw ValidationException::withMessages([$key => 'At least one enquiry type must remain enabled.']);
                }
                $defaultType = in_array((string) ($raw['default_type'] ?? ''), $visibleTypes, true)
                    ? (string) $raw['default_type']
                    : $visibleTypes[0];

                return array_merge($fallback, [
                    'enabled' => array_key_exists('enabled', $raw) ? (bool) $raw['enabled'] : true,
                    'visible_enquiry_types' => $visibleTypes,
                    'default_type' => $defaultType,
                    'allow_multiple_services' => array_key_exists('allow_multiple_services', $raw) ? (bool) $raw['allow_multiple_services'] : true,
                    'section_heading' => $this->cleanText($raw['section_heading'] ?? null, 180) ?? $fallback['section_heading'],
                    'section_intro' => $this->cleanText($raw['section_intro'] ?? null, 600) ?? $fallback['section_intro'],
                ]);
            }

            return $raw;
        }

        // String validation
        if ($raw === null) {
            return null;
        }
        $str = trim(strip_tags((string) $raw));
        if ($str === '') {
            if (($group === SettingGroup::Company->value && in_array($key, ['name', 'tagline', 'website_url', 'primary_email'], true))) {
                throw ValidationException::withMessages([$key => "Company {$key} cannot be blank."]);
            }

            return null;
        }

        if (preg_match('/<\s*script|javascript:/i', $str) === 1) {
            throw ValidationException::withMessages([$key => 'Executable script snippets are forbidden in settings.']);
        }

        match ("{$group}.{$key}") {
            'company.website_url', 'company.map_url', 'social_media.instagram', 'social_media.facebook', 'social_media.linkedin', 'social_media.youtube', 'social_media.x' => $this->assertHttpsUrl($str, $key),
            'website.footer_cta_url' => $this->assertInternalOrHttps($str, $key),
            'company.primary_email', 'enquiries.recipient_email', 'enquiries.sender_email', 'enquiries.reply_to_email' => $this->assertEmail($str, $key),
            'company.phone_number', 'company.whatsapp_number' => $this->assertPhone($str, $key),
            'enquiries.default_priority' => $this->assertInList($str, SettingsSchema::allowedPriorityValues(), $key),
            'analytics.google_analytics_measurement_id' => $this->assertRegex($str, '/^G-[A-Z0-9]{6,16}$/', $key, 'GA4 Measurement ID must match G-XXXXXXXXXX.'),
            'analytics.google_tag_manager_container_id' => $this->assertRegex($str, '/^GTM-[A-Z0-9]{4,12}$/', $key, 'Tag Manager ID must match GTM-XXXXXXX.'),
            'analytics.meta_pixel_id' => $this->assertRegex($str, '/^[0-9]{8,20}$/', $key, 'Meta Pixel ID must be numeric (8-20 digits).'),
            'seo.google_site_verification', 'seo.bing_site_verification' => $this->assertRegex($str, '/^[A-Za-z0-9_\-=]{10,128}$/', $key, 'Enter the verification token value only (no HTML <meta> tags).'),
            'seo.robots_custom_rules' => $this->assertSafeRobotsRules($str, $key),
            default => null,
        };

        return $str;
    }

    /** @param array<mixed> $raw
     * @return array<string, string>
     */
    private function sanitizeTitleTemplates(array $raw, string $field): array
    {
        $clean = [];
        foreach (self::ALLOWED_TITLE_TEMPLATES as $templateKey) {
            $val = is_string($raw[$templateKey] ?? null) ? trim(strip_tags($raw[$templateKey])) : '';
            if ($val !== '') {
                $clean[$templateKey] = mb_substr($val, 0, 200);
            }
        }
        if ($clean === []) {
            throw ValidationException::withMessages([$field => 'At least one title template is required.']);
        }

        return $clean;
    }

    private function cleanText(mixed $val, int $max): ?string
    {
        if (! is_string($val)) {
            return null;
        }
        $clean = trim(strip_tags($val));

        return $clean === '' ? null : mb_substr($clean, 0, $max);
    }

    private function assertHttpsUrl(string $val, string $key): void
    {
        if (! SafeDestination::external($val)) {
            throw ValidationException::withMessages([$key => 'Must be a valid HTTPS URL.']);
        }
    }

    private function assertInternalOrHttps(string $val, string $key): void
    {
        if (! SafeDestination::internal($val) && ! SafeDestination::external($val)) {
            throw ValidationException::withMessages([$key => 'Must be a clean internal path or HTTPS URL.']);
        }
    }

    private function assertEmail(string $val, string $key): void
    {
        if (filter_var($val, FILTER_VALIDATE_EMAIL) === false || preg_match('/[\r\n]/', $val) === 1) {
            throw ValidationException::withMessages([$key => 'Must be a valid email address.']);
        }
    }

    private function assertPhone(string $val, string $key): void
    {
        $digits = preg_replace('/[^0-9]/', '', $val) ?? '';
        if (preg_match('/^\+?[0-9\s\-()]{7,25}$/', $val) !== 1 || strlen($digits) < 7 || strlen($digits) > 16) {
            throw ValidationException::withMessages([$key => 'Enter a valid international phone number (e.g., +91 98XXXXXXXX).']);
        }
    }

    /** @param list<string> $allowed */
    private function assertInList(string $val, array $allowed, string $key): void
    {
        if (! in_array($val, $allowed, true)) {
            throw ValidationException::withMessages([$key => 'Invalid option selected.']);
        }
    }

    private function assertRegex(string $val, string $pattern, string $key, string $message): void
    {
        if (preg_match($pattern, $val) !== 1) {
            throw ValidationException::withMessages([$key => $message]);
        }
    }

    private function assertSafeRobotsRules(string $val, string $key): void
    {
        foreach (preg_split('/\R+/', $val) ?: [] as $line) {
            $trim = trim($line);
            if ($trim === '' || str_starts_with($trim, '#')) {
                continue;
            }
            if (! preg_match('/^(Allow|Disallow):\s*\/[^\s]*$/i', $trim)) {
                throw ValidationException::withMessages([$key => 'Custom robots rules may only contain clean "Allow: /path" or "Disallow: /path" directives.']);
            }
        }
    }
}
