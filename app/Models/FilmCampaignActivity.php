<?php

namespace App\Models;

use App\Enums\ActivityType;
use App\Enums\WorkStatus;
use App\Models\Concerns\HasSortOrder;
use Database\Factories\FilmCampaignActivityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class FilmCampaignActivity extends Model
{
    /** @use HasFactory<FilmCampaignActivityFactory> */
    use HasFactory;

    use HasSortOrder;

    protected $fillable = [
        'film_campaign_id',
        'film_campaign_stage_id',
        'activity_type',
        'title',
        'description',
        'scheduled_at',
        'completed_at',
        'status',
        'external_url',
        'is_public',
        'sort_order',
    ];

    protected $attributes = [
        'status' => 'planned',
        'is_public' => 0,
        'sort_order' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'film_campaign_id' => 'integer',
            'film_campaign_stage_id' => 'integer',
            'activity_type' => ActivityType::class,
            'scheduled_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'status' => WorkStatus::class,
            'is_public' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** @return MorphMany<MediaAssignment, $this> */
    public function mediaAssignments(): MorphMany
    {
        return $this->morphMany(MediaAssignment::class, 'assignable')->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsTo<FilmCampaign, $this> */
    public function filmCampaign(): BelongsTo
    {
        return $this->belongsTo(FilmCampaign::class, 'film_campaign_id');
    }

    /** @return BelongsTo<FilmCampaignStage, $this> */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(FilmCampaignStage::class, 'film_campaign_stage_id');
    }

    /** @param Builder<static> $query
     * @return Builder<static>
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('is_public', true)
            ->whereHas('filmCampaign', fn ($campaign) => $campaign->published());
    }
}
