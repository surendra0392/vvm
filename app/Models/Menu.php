<?php

namespace App\Models;

use App\Enums\MenuLocation;
use Database\Factories\MenuFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    /** @use HasFactory<MenuFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'menu_key',
        'location',
        'is_active',
        'draft_items',
        'has_unpublished_changes',
        'published_at',
        'published_by_admin_id',
    ];

    protected $attributes = [
        'is_active' => 1,
        'has_unpublished_changes' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'location' => MenuLocation::class,
            'is_active' => 'boolean',
            'draft_items' => 'array',
            'has_unpublished_changes' => 'boolean',
            'published_at' => 'immutable_datetime',
            'published_by_admin_id' => 'integer',
        ];
    }

    /** @return BelongsTo<Admin, $this> */
    public function publishedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'published_by_admin_id');
    }

    /** @return HasMany<MenuItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'menu_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @param Builder<static> $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
