<?php

namespace App\Models;

use App\Enums\SectionItemType;
use App\Models\Concerns\HasSortOrder;
use App\Support\SafeDestination;
use Database\Factories\PageSectionItemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use InvalidArgumentException;

/**
 * @property int $lock_version
 */
class PageSectionItem extends Model
{
    /** @use HasFactory<PageSectionItemFactory> */
    use HasFactory;

    use HasSortOrder;

    protected $fillable = [
        'page_section_id',
        'item_type',
        'title',
        'subtitle',
        'description',
        'body',
        'icon_key',
        'link_label',
        'link_url',
        'content',
        'configuration',
        'sort_order',
        'is_enabled',
        'lock_version',
    ];

    protected $attributes = [
        'sort_order' => 0,
        'is_enabled' => 1,
        'lock_version' => 1,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'page_section_id' => 'integer',
            'item_type' => SectionItemType::class,
            'content' => 'array',
            'configuration' => 'array',
            'sort_order' => 'integer',
            'is_enabled' => 'boolean',
            'lock_version' => 'integer',
        ];
    }

    /** @return MorphMany<MediaAssignment, $this> */
    public function mediaAssignments(): MorphMany
    {
        return $this->morphMany(MediaAssignment::class, 'assignable')->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsTo<PageSection, $this> */
    public function pageSection(): BelongsTo
    {
        return $this->belongsTo(PageSection::class, 'page_section_id');
    }

    /** @param Builder<static> $query
     * @return Builder<static>
     */
    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('is_enabled', true);
    }

    protected static function booted(): void
    {
        static::saving(function (PageSectionItem $item): void {
            if ($item->link_url !== null && ! SafeDestination::internal($item->link_url)
                && ! SafeDestination::external($item->link_url)) {
                throw new InvalidArgumentException('Use an internal path or an HTTPS link.');
            }
        });
    }
}
