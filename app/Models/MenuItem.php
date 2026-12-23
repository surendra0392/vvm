<?php

namespace App\Models;

use App\Enums\LinkTarget;
use App\Enums\MenuLinkType;
use App\Models\Concerns\HasSortOrder;
use App\Support\ContentTargets;
use App\Support\SafeDestination;
use Database\Factories\MenuItemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use InvalidArgumentException;

class MenuItem extends Model
{
    /** @use HasFactory<MenuItemFactory> */
    use HasFactory;

    use HasSortOrder;

    protected $fillable = [
        'menu_id',
        'parent_id',
        'label',
        'link_type',
        'linkable_type',
        'linkable_id',
        'url',
        'icon_key',
        'css_variant',
        'target',
        'rel',
        'sort_order',
        'is_enabled',
    ];

    protected $attributes = [
        'target' => '_self',
        'sort_order' => 0,
        'is_enabled' => 1,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'menu_id' => 'integer',
            'parent_id' => 'integer',
            'link_type' => MenuLinkType::class,
            'linkable_id' => 'integer',
            'target' => LinkTarget::class,
            'sort_order' => 'integer',
            'is_enabled' => 'boolean',
        ];
    }

    /** @return BelongsTo<MenuItem, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'parent_id');
    }

    /** @return HasMany<MenuItem, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @return MorphTo<Model, $this> */
    public function linkable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<Menu, $this> */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'menu_id');
    }

    /** @param Builder<static> $query
     * @return Builder<static>
     */
    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('is_enabled', true);
    }

    /** @param array<string, mixed> $options */
    public function save(array $options = []): bool
    {
        return $this->getConnection()->transaction(function () use ($options): bool {
            $this->menu()->lockForUpdate()->firstOrFail();

            if ($this->exists && $this->isDirty('menu_id')) {
                throw new InvalidArgumentException('A menu item cannot be moved to another menu.');
            }

            $expected = match ($this->link_type) {
                MenuLinkType::InternalPage => 'page',
                MenuLinkType::Service => 'service',
                MenuLinkType::Industry => 'industry',
                MenuLinkType::PortfolioProject => 'portfolio-project',
                default => null,
            };

            if ($expected !== null) {
                if ($this->url !== null || $this->linkable_type !== $expected) {
                    throw new InvalidArgumentException('Use the target type selected for this menu link.');
                }

                ContentTargets::require($this->linkable_type, $this->linkable_id, [$expected]);
            } elseif ($this->linkable_type !== null || $this->linkable_id !== null
                || ! match ($this->link_type) {
                    MenuLinkType::InternalUrl => SafeDestination::internal($this->url),
                    MenuLinkType::ExternalUrl => SafeDestination::external($this->url),
                }) {
                throw new InvalidArgumentException('Use a safe URL matching the menu link type.');
            }

            $ancestors = [];
            $parent = $this->parent_id;

            while ($parent !== null) {
                if ($parent === $this->getKey() || isset($ancestors[$parent])) {
                    throw new InvalidArgumentException('Menu nesting cannot contain a cycle.');
                }

                $ancestors[$parent] = true;
                $parent = static::query()->where('menu_id', $this->menu_id)
                    ->lockForUpdate()->findOrFail($parent)->parent_id;
            }

            return parent::save($options);
        });
    }
}
