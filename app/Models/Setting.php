<?php

namespace App\Models;

use App\Enums\SettingGroup;
use App\Enums\SettingType;
use Database\Factories\SettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

/** @property array<array-key, mixed>|bool|int|string|null $value */
class Setting extends Model
{
    /** @use HasFactory<SettingFactory> */
    use HasFactory;

    protected $fillable = [
        'group',
        'key',
        'value',
        'value_type',
        'media_asset_id',
        'description',
        'is_public',
        'is_editable',
        'updated_by_admin_id',
    ];

    protected $hidden = ['value', 'media_asset_id'];

    protected $attributes = [
        'is_public' => 0,
        'is_editable' => 1,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'group' => SettingGroup::class,
            'value' => 'json',
            'value_type' => SettingType::class,
            'media_asset_id' => 'integer',
            'is_public' => 'boolean',
            'is_editable' => 'boolean',
            'updated_by_admin_id' => 'integer',
        ];
    }

    /** @return BelongsTo<Admin, $this> */
    public function updatedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'updated_by_admin_id');
    }

    /** @return BelongsTo<MediaAsset, $this> */
    public function mediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class);
    }

    private const array PUBLIC_KEYS = [
        'company' => [
            'name', 'legal_name', 'tagline', 'website_url', 'primary_email', 'description',
            'phone_number', 'whatsapp_number', 'whatsapp_default_message', 'office_address',
            'country', 'state', 'city', 'postal_code', 'business_hours', 'map_url',
        ],
        'branding' => [
            'primary_logo', 'alternate_logo', 'dark_logo', 'horizontal_logo', 'brand_symbol',
            'footer_logo', 'email_logo', 'favicon', 'default_social_image', 'colors', 'typography',
        ],
        'social_media' => ['instagram', 'facebook', 'linkedin', 'youtube', 'x'],
        'website' => [
            'footer_copyright', 'footer_brand_statement', 'footer_cta_label',
            'footer_cta_url', 'footer_section_order',
        ],
        'seo' => [
            'default_title', 'default_description', 'brand_name', 'title_separator',
            'default_social_metadata', 'google_site_verification', 'bing_site_verification',
        ],
        'privacy' => [
            'consent_banner_enabled', 'consent_version', 'banner_heading', 'banner_description', 'categories',
        ],
    ];

    protected static function booted(): void
    {
        static::saving(function (Setting $setting): void {
            $value = $setting->value;
            $matches = $setting->value_type === SettingType::MediaAsset
                ? $value === null
                : $setting->media_asset_id === null && ($value === null || match ($setting->value_type) {
                    SettingType::String => is_string($value),
                    SettingType::Integer => is_int($value),
                    SettingType::Boolean => is_bool($value),
                    SettingType::Array => is_array($value) && array_is_list($value),
                    SettingType::Object => is_array($value) && ! array_is_list($value),
                });

            if (! $matches) {
                throw new InvalidArgumentException('The setting value must match its declared type.');
            }
        });
    }

    public function valueForPublic(): mixed
    {
        $group = $this->group->value;

        if (! $this->is_public || ! in_array($this->key, self::PUBLIC_KEYS[$group] ?? [], true)) {
            return null;
        }

        if ($this->value_type === SettingType::MediaAsset) {
            return $this->mediaAsset?->publicUrl();
        }

        return $this->value;
    }
}
