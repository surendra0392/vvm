<?php

namespace App\Models;

use App\Enums\Confidentiality;
use App\Enums\PublicationStatus;
use App\Models\Concerns\HasEditorialWorkflow;
use App\Models\Concerns\HasPublication;
use App\Models\Concerns\HasSortOrder;
use Database\Factories\PortfolioProjectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class PortfolioProject extends Model
{
    use HasEditorialWorkflow;

    /** @use HasFactory<PortfolioProjectFactory> */
    use HasFactory;

    use HasPublication;
    use HasSortOrder;
    use SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'client_id',
        'display_client_name',
        'short_description',
        'overview',
        'project_type',
        'location',
        'project_date',
        'started_at',
        'completed_at',
        'external_project_url',
        'confidentiality_level',
        'is_featured',
        'is_demo',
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
        'confidentiality_level' => 'private',
        'is_featured' => 0,
        'is_demo' => 0,
        'status' => 'draft',
        'lock_version' => 1,
        'has_unpublished_changes' => 0,
        'sort_order' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'client_id' => 'integer',
            'project_date' => 'immutable_date',
            'started_at' => 'immutable_date',
            'completed_at' => 'immutable_date',
            'confidentiality_level' => Confidentiality::class,
            'is_featured' => 'boolean',
            'is_demo' => 'boolean',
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

    /** @return BelongsToMany<PortfolioCategory, $this> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(PortfolioCategory::class, 'portfolio_category_project')->withTimestamps()->withPivot('sort_order')->orderByPivot('sort_order');
    }

    /** @return BelongsToMany<Service, $this> */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'portfolio_project_service')->withTimestamps()->withPivot('sort_order')->orderByPivot('sort_order');
    }

    /** @return BelongsToMany<Industry, $this> */
    public function industries(): BelongsToMany
    {
        return $this->belongsToMany(Industry::class, 'industry_portfolio_project')->withTimestamps()->withPivot('sort_order')->orderByPivot('sort_order');
    }

    /** @return HasOne<CaseStudy, $this> */
    public function caseStudy(): HasOne
    {
        return $this->hasOne(CaseStudy::class, 'portfolio_project_id');
    }

    /** @return HasMany<ProjectMetric, $this> */
    public function metrics(): HasMany
    {
        return $this->hasMany(ProjectMetric::class, 'portfolio_project_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<FilmCampaign, $this> */
    public function filmCampaigns(): HasMany
    {
        return $this->hasMany(FilmCampaign::class, 'portfolio_project_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<Testimonial, $this> */
    public function testimonials(): HasMany
    {
        return $this->hasMany(Testimonial::class, 'portfolio_project_id')->orderBy('sort_order')->orderBy('id');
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

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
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

    /** @param Builder<static> $query */
    protected function constrainPublic(Builder $query): void
    {
        $query->where('is_demo', false)->where('confidentiality_level', Confidentiality::Public);
    }

    /** @param Builder<static> $query
     * @return Builder<static>
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }
}
