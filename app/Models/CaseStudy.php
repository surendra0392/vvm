<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Models\Concerns\HasEditorialWorkflow;
use App\Models\Concerns\HasPublication;
use Database\Factories\CaseStudyFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class CaseStudy extends Model
{
    use HasEditorialWorkflow;

    /** @use HasFactory<CaseStudyFactory> */
    use HasFactory;

    use HasPublication;

    protected $fillable = [
        'portfolio_project_id',
        'challenge',
        'objectives',
        'strategy',
        'execution',
        'outcomes',
        'conclusion',
        'status',
        'published_at',
        'lock_version',
        'has_unpublished_changes',
        'published_revision_id',
        'published_by_admin_id',
    ];

    protected $attributes = [
        'status' => 'draft',
        'lock_version' => 1,
        'has_unpublished_changes' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'portfolio_project_id' => 'integer',
            'status' => PublicationStatus::class,
            'published_at' => 'immutable_datetime',
            'lock_version' => 'integer',
            'has_unpublished_changes' => 'boolean',
            'published_revision_id' => 'integer',
            'published_by_admin_id' => 'integer',
        ];
    }

    /** @return HasMany<PageSection, $this> */
    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class, 'case_study_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @return MorphMany<MediaAssignment, $this> */
    public function mediaAssignments(): MorphMany
    {
        return $this->morphMany(MediaAssignment::class, 'assignable')->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsTo<PortfolioProject, $this> */
    public function portfolioProject(): BelongsTo
    {
        return $this->belongsTo(PortfolioProject::class, 'portfolio_project_id');
    }

    /** @param Builder<static> $query */
    protected function constrainPublic(Builder $query): void
    {
        $query->whereHas('portfolioProject', fn ($project) => $project->published());
    }
}
