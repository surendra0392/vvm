<?php

namespace App\Models;

use App\Enums\CampaignStatus;
use App\Enums\PublicationStatus;
use App\Models\Concerns\HasEditorialWorkflow;
use App\Models\Concerns\HasPublication;
use App\Models\Concerns\HasSortOrder;
use Database\Factories\FilmCampaignFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class FilmCampaign extends Model
{
    use HasEditorialWorkflow;

    /** @use HasFactory<FilmCampaignFactory> */
    use HasFactory;

    use HasPublication;
    use HasSortOrder;
    use SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'film_title',
        'production_house',
        'client_id',
        'portfolio_project_id',
        'language',
        'genre',
        'release_date',
        'campaign_start_date',
        'campaign_end_date',
        'campaign_overview',
        'campaign_objectives',
        'distribution_notes',
        'campaign_status',
        'publication_status',
        'published_at',
        'lock_version',
        'has_unpublished_changes',
        'published_revision_id',
        'published_by_admin_id',
        'is_featured',
        'is_demo',
        'sort_order',
        'created_by_admin_id',
        'updated_by_admin_id',
    ];

    protected $attributes = [
        'campaign_status' => 'planned',
        'publication_status' => 'draft',
        'lock_version' => 1,
        'has_unpublished_changes' => 0,
        'is_featured' => 0,
        'is_demo' => 0,
        'sort_order' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'client_id' => 'integer',
            'portfolio_project_id' => 'integer',
            'release_date' => 'immutable_date',
            'campaign_start_date' => 'immutable_date',
            'campaign_end_date' => 'immutable_date',
            'campaign_status' => CampaignStatus::class,
            'publication_status' => PublicationStatus::class,
            'published_at' => 'immutable_datetime',
            'lock_version' => 'integer',
            'has_unpublished_changes' => 'boolean',
            'published_revision_id' => 'integer',
            'published_by_admin_id' => 'integer',
            'is_featured' => 'boolean',
            'is_demo' => 'boolean',
            'sort_order' => 'integer',
            'created_by_admin_id' => 'integer',
            'updated_by_admin_id' => 'integer',
        ];
    }

    /** @return HasMany<FilmCampaignStage, $this> */
    public function stages(): HasMany
    {
        return $this->hasMany(FilmCampaignStage::class, 'film_campaign_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<FilmCampaignActivity, $this> */
    public function activities(): HasMany
    {
        return $this->hasMany(FilmCampaignActivity::class, 'film_campaign_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<FilmCampaignMetric, $this> */
    public function metrics(): HasMany
    {
        return $this->hasMany(FilmCampaignMetric::class, 'film_campaign_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsToMany<Service, $this> */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'film_campaign_service')->withTimestamps()->withPivot('sort_order')->orderByPivot('sort_order');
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

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    /** @return BelongsTo<PortfolioProject, $this> */
    public function portfolioProject(): BelongsTo
    {
        return $this->belongsTo(PortfolioProject::class, 'portfolio_project_id');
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

    protected function publicationColumn(): string
    {
        return 'publication_status';
    }

    /** @param Builder<static> $query */
    protected function constrainPublic(Builder $query): void
    {
        $query->where('is_demo', false)->where(function (Builder $campaign): void {
            $campaign->whereNull('portfolio_project_id')
                ->orWhereHas('portfolioProject', fn ($project) => $project->published());
        });
    }

    /** @param Builder<static> $query
     * @return Builder<static>
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }
}
