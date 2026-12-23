<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Models\Concerns\HasEditorialWorkflow;
use App\Models\Concerns\HasPublication;
use App\Models\Concerns\HasSortOrder;
use Database\Factories\IndustryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Industry extends Model
{
    use HasEditorialWorkflow;

    /** @use HasFactory<IndustryFactory> */
    use HasFactory;

    use HasPublication;
    use HasSortOrder;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'short_description',
        'introduction',
        'description',
        'eyebrow',
        'hero_heading',
        'hero_description',
        'icon_key',
        'template_key',
        'is_featured',
        'status',
        'published_at',
        'lock_version',
        'has_unpublished_changes',
        'published_revision_id',
        'published_by_admin_id',
        'sort_order',
        'created_by_admin_id',
        'updated_by_admin_id',
    ];

    protected $attributes = [
        'is_featured' => 0,
        'status' => 'draft',
        'lock_version' => 1,
        'has_unpublished_changes' => 0,
        'sort_order' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'status' => PublicationStatus::class,
            'published_at' => 'immutable_datetime',
            'lock_version' => 'integer',
            'has_unpublished_changes' => 'boolean',
            'published_revision_id' => 'integer',
            'published_by_admin_id' => 'integer',
            'sort_order' => 'integer',
            'created_by_admin_id' => 'integer',
            'updated_by_admin_id' => 'integer',
        ];
    }

    /** @return HasMany<PageSection, $this> */
    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class, 'industry_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsToMany<Service, $this> */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'industry_service')->withTimestamps()->withPivot('sort_order', 'is_highlighted')->orderByPivot('sort_order');
    }

    /** @return BelongsToMany<PortfolioProject, $this> */
    public function portfolioProjects(): BelongsToMany
    {
        return $this->belongsToMany(PortfolioProject::class, 'industry_portfolio_project')->withTimestamps()->withPivot('sort_order')->orderByPivot('sort_order');
    }

    /** @return HasMany<Client, $this> */
    public function clients(): HasMany
    {
        return $this->hasMany(Client::class, 'industry_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<Enquiry, $this> */
    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class, 'industry_id');
    }

    /** @return MorphOne<SeoMetadata, $this> */
    public function seo(): MorphOne
    {
        return $this->morphOne(SeoMetadata::class, 'seoable');
    }

    /** @return MorphMany<MediaAssignment, $this> */
    public function mediaAssignments(): MorphMany
    {
        return $this->morphMany(MediaAssignment::class, 'assignable')->orderBy('sort_order')->orderBy('id');
    }

    /** @return MorphMany<FaqAssignment, $this> */
    public function faqAssignments(): MorphMany
    {
        return $this->morphMany(FaqAssignment::class, 'assignable')->orderBy('sort_order')->orderBy('id');
    }

    /** @return MorphMany<TestimonialAssignment, $this> */
    public function testimonialAssignments(): MorphMany
    {
        return $this->morphMany(TestimonialAssignment::class, 'assignable')->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function updatedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'updated_by_admin_id');
    }

    /** @param Builder<static> $query
     * @return Builder<static>
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }
}
