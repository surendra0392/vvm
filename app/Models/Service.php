<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Enums\ServiceDestination;
use App\Models\Concerns\HasEditorialWorkflow;
use App\Models\Concerns\HasPublication;
use App\Models\Concerns\HasSortOrder;
use App\Support\SafeDestination;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use InvalidArgumentException;

class Service extends Model
{
    use HasEditorialWorkflow;

    /** @use HasFactory<ServiceFactory> */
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
        'destination_type',
        'destination_url',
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
        'destination_type' => 'detail',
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
            'destination_type' => ServiceDestination::class,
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
        return $this->hasMany(PageSection::class, 'service_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsToMany<Industry, $this> */
    public function industries(): BelongsToMany
    {
        return $this->belongsToMany(Industry::class, 'industry_service')->withTimestamps()->withPivot('sort_order', 'is_highlighted')->orderByPivot('sort_order');
    }

    /** @return BelongsToMany<Service, $this> */
    public function relatedServices(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'related_services', 'service_id', 'related_service_id')
            ->withTimestamps()->withPivot('sort_order')->orderByPivot('sort_order');
    }

    /** @return BelongsToMany<Service, $this> */
    public function relatedFrom(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'related_services', 'related_service_id', 'service_id')
            ->withTimestamps()->withPivot('sort_order')->orderByPivot('sort_order');
    }

    /** @return BelongsToMany<PortfolioProject, $this> */
    public function portfolioProjects(): BelongsToMany
    {
        return $this->belongsToMany(PortfolioProject::class, 'portfolio_project_service')->withTimestamps()->withPivot('sort_order')->orderByPivot('sort_order');
    }

    /** @return BelongsToMany<FilmCampaign, $this> */
    public function filmCampaigns(): BelongsToMany
    {
        return $this->belongsToMany(FilmCampaign::class, 'film_campaign_service')->withTimestamps()->withPivot('sort_order')->orderByPivot('sort_order');
    }

    /** @return HasMany<Enquiry, $this> */
    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class, 'service_id');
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

    protected static function booted(): void
    {
        static::saving(function (Service $service): void {
            if ($service->slug === 'film-entertainment-promotions'
                && ($service->destination_type !== ServiceDestination::DedicatedPage
                    || $service->destination_url !== '/film-promotions')) {
                throw new InvalidArgumentException('Film promotions uses the dedicated /film-promotions page.');
            }

            if ($service->destination_type === ServiceDestination::DedicatedPage
                && ! SafeDestination::internal($service->destination_url)) {
                throw new InvalidArgumentException('Use an internal path for a dedicated service page.');
            }
        });
    }
}
