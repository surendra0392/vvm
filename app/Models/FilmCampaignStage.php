<?php

namespace App\Models;

use App\Enums\CampaignStage;
use App\Enums\WorkStatus;
use App\Models\Concerns\HasSortOrder;
use Database\Factories\FilmCampaignStageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FilmCampaignStage extends Model
{
    /** @use HasFactory<FilmCampaignStageFactory> */
    use HasFactory;

    use HasSortOrder;

    protected $fillable = [
        'film_campaign_id',
        'stage_type',
        'title',
        'description',
        'start_date',
        'end_date',
        'status',
        'sort_order',
    ];

    protected $attributes = [
        'status' => 'planned',
        'sort_order' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'film_campaign_id' => 'integer',
            'stage_type' => CampaignStage::class,
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'status' => WorkStatus::class,
            'sort_order' => 'integer',
        ];
    }

    /** @return HasMany<FilmCampaignActivity, $this> */
    public function activities(): HasMany
    {
        return $this->hasMany(FilmCampaignActivity::class, 'film_campaign_stage_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsTo<FilmCampaign, $this> */
    public function filmCampaign(): BelongsTo
    {
        return $this->belongsTo(FilmCampaign::class, 'film_campaign_id');
    }
}
