<?php

namespace App\Models;

use App\Enums\SectionType;
use App\Enums\Theme;
use App\Models\Concerns\HasSortOrder;
use Database\Factories\PageSectionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use InvalidArgumentException;

/**
 * @property int $lock_version
 */
class PageSection extends Model
{
    /** @use HasFactory<PageSectionFactory> */
    use HasFactory;

    use HasSortOrder;

    protected $fillable = [
        'page_id',
        'service_id',
        'industry_id',
        'case_study_id',
        'section_key',
        'section_type',
        'internal_label',
        'eyebrow',
        'heading',
        'subheading',
        'description',
        'body',
        'layout_variant',
        'theme_variant',
        'content',
        'configuration',
        'sort_order',
        'is_enabled',
        'lock_version',
    ];

    protected $attributes = [
        'theme_variant' => 'default',
        'sort_order' => 0,
        'is_enabled' => 1,
        'lock_version' => 1,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'page_id' => 'integer',
            'service_id' => 'integer',
            'industry_id' => 'integer',
            'case_study_id' => 'integer',
            'section_type' => SectionType::class,
            'theme_variant' => Theme::class,
            'content' => 'array',
            'configuration' => 'array',
            'sort_order' => 'integer',
            'is_enabled' => 'boolean',
            'lock_version' => 'integer',
        ];
    }

    /** @return HasMany<PageSectionItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PageSectionItem::class, 'page_section_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsToMany<ReusableBlock, $this> */
    public function reusableBlocks(): BelongsToMany
    {
        return $this->belongsToMany(ReusableBlock::class, 'page_section_reusable_blocks')->withTimestamps()->withPivot('sort_order')->orderByPivot('sort_order');
    }

    /** @return MorphMany<MediaAssignment, $this> */
    public function mediaAssignments(): MorphMany
    {
        return $this->morphMany(MediaAssignment::class, 'assignable')->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsTo<Page, $this> */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'page_id');
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    /** @return BelongsTo<Industry, $this> */
    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class, 'industry_id');
    }

    /** @return BelongsTo<CaseStudy, $this> */
    public function caseStudy(): BelongsTo
    {
        return $this->belongsTo(CaseStudy::class, 'case_study_id');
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
        static::saving(function (PageSection $section): void {
            $owners = [$section->page_id, $section->service_id, $section->industry_id, $section->case_study_id];

            if (count(array_filter($owners, fn ($owner) => $owner !== null)) !== 1) {
                throw new InvalidArgumentException('A section must have exactly one owner.');
            }
        });
    }
}
