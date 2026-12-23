<?php

namespace App\Models;

use App\Enums\CampaignStage;
use App\Enums\EnquiryType;
use Database\Factories\FilmEnquiryDetailFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class FilmEnquiryDetail extends Model
{
    /** @use HasFactory<FilmEnquiryDetailFactory> */
    use HasFactory;

    protected $table = 'film_enquiry_details';

    protected $fillable = [
        'enquiry_id',
        'film_title',
        'production_house',
        'language',
        'genre',
        'film_status',
        'release_type',
        'release_date',
        'promotional_start_date',
        'target_audience',
        'current_campaign_stage',
        'selected_stages',
        'selected_requirements',
        'promotional_requirements',
    ];

    protected $hidden = [
        'production_house',
        'target_audience',
        'selected_stages',
        'selected_requirements',
        'promotional_requirements',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'enquiry_id' => 'integer',
            'release_date' => 'immutable_date',
            'promotional_start_date' => 'immutable_date',
            'current_campaign_stage' => CampaignStage::class,
            'selected_stages' => 'array',
            'selected_requirements' => 'array',
        ];
    }

    /** @return BelongsTo<Enquiry, $this> */
    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class, 'enquiry_id');
    }

    protected static function booted(): void
    {
        static::saving(function (FilmEnquiryDetail $detail): void {
            if (! $detail->enquiry()->where('enquiry_type', EnquiryType::FilmPromotion)->exists()) {
                throw new InvalidArgumentException('Film details require a film-promotion enquiry.');
            }
        });
    }
}
