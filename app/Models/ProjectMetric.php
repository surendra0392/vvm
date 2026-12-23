<?php

namespace App\Models;

use App\Enums\VerificationStatus;
use App\Models\Concerns\HasSortOrder;
use Database\Factories\ProjectMetricFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectMetric extends Model
{
    /** @use HasFactory<ProjectMetricFactory> */
    use HasFactory;

    use HasSortOrder;

    protected $fillable = [
        'portfolio_project_id',
        'label',
        'numeric_value',
        'display_value',
        'unit',
        'measurement_period',
        'source_description',
        'verification_status',
        'verified_at',
        'verified_by_admin_id',
        'is_public',
        'sort_order',
    ];

    protected $attributes = [
        'verification_status' => 'pending',
        'is_public' => 0,
        'sort_order' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'portfolio_project_id' => 'integer',
            'numeric_value' => 'decimal:4',
            'verification_status' => VerificationStatus::class,
            'verified_at' => 'immutable_datetime',
            'verified_by_admin_id' => 'integer',
            'is_public' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<PortfolioProject, $this> */
    public function portfolioProject(): BelongsTo
    {
        return $this->belongsTo(PortfolioProject::class, 'portfolio_project_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function verifiedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'verified_by_admin_id');
    }

    /** @param Builder<static> $query
     * @return Builder<static>
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('is_public', true)->where('verification_status', VerificationStatus::Verified)
            ->where('verified_at', '<=', now())
            ->whereHas('portfolioProject', fn ($project) => $project->published());
    }
}
