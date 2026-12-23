<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\PublicationStatus;
use App\Models\Concerns\HasEditorialWorkflow;
use App\Models\Concerns\HasPublication;
use App\Models\Concerns\HasSortOrder;
use Database\Factories\TestimonialFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Testimonial extends Model
{
    use HasEditorialWorkflow;

    /** @use HasFactory<TestimonialFactory> */
    use HasFactory;

    use HasPublication;
    use HasSortOrder;
    use SoftDeletes;

    protected $fillable = [
        'client_id',
        'portfolio_project_id',
        'author_name',
        'author_designation',
        'organization_name',
        'testimonial',
        'rating',
        'source_url',
        'approval_status',
        'publication_permission_at',
        'is_featured',
        'status',
        'published_at',
        'lock_version',
        'has_unpublished_changes',
        'published_revision_id',
        'published_by_admin_id',
        'sort_order',
    ];

    protected $attributes = [
        'approval_status' => 'pending',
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
            'client_id' => 'integer',
            'portfolio_project_id' => 'integer',
            'rating' => 'integer',
            'approval_status' => ApprovalStatus::class,
            'publication_permission_at' => 'immutable_datetime',
            'is_featured' => 'boolean',
            'status' => PublicationStatus::class,
            'published_at' => 'immutable_datetime',
            'lock_version' => 'integer',
            'has_unpublished_changes' => 'boolean',
            'published_revision_id' => 'integer',
            'published_by_admin_id' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /** @return HasMany<TestimonialAssignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(TestimonialAssignment::class, 'testimonial_id')->orderBy('sort_order')->orderBy('id');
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

    /** @return BelongsTo<PortfolioProject, $this> */
    public function portfolioProject(): BelongsTo
    {
        return $this->belongsTo(PortfolioProject::class, 'portfolio_project_id');
    }

    /** @param Builder<static> $query */
    protected function constrainPublic(Builder $query): void
    {
        $query->where('approval_status', ApprovalStatus::Approved)
            ->where('publication_permission_at', '<=', now())
            ->where(function (Builder $testimonial): void {
                $testimonial->whereNull('client_id')->orWhereHas('client', fn ($client) => $client->publiclyVisible());
            })->where(function (Builder $testimonial): void {
                $testimonial->whereNull('portfolio_project_id')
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
