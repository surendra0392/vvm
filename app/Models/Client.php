<?php

namespace App\Models;

use App\Enums\RecordStatus;
use App\Models\Concerns\HasSortOrder;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory;

    use HasSortOrder;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'short_description',
        'industry_id',
        'website_url',
        'location',
        'is_featured',
        'is_public',
        'logo_publication_approved_at',
        'sort_order',
        'status',
    ];

    protected $attributes = [
        'is_featured' => 0,
        'is_public' => 0,
        'sort_order' => 0,
        'status' => 'active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'industry_id' => 'integer',
            'is_featured' => 'boolean',
            'is_public' => 'boolean',
            'logo_publication_approved_at' => 'immutable_datetime',
            'sort_order' => 'integer',
            'status' => RecordStatus::class,
        ];
    }

    /** @return HasMany<PortfolioProject, $this> */
    public function portfolioProjects(): HasMany
    {
        return $this->hasMany(PortfolioProject::class, 'client_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<FilmCampaign, $this> */
    public function filmCampaigns(): HasMany
    {
        return $this->hasMany(FilmCampaign::class, 'client_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<Testimonial, $this> */
    public function testimonials(): HasMany
    {
        return $this->hasMany(Testimonial::class, 'client_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @return MorphMany<MediaAssignment, $this> */
    public function mediaAssignments(): MorphMany
    {
        return $this->morphMany(MediaAssignment::class, 'assignable')->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsTo<Industry, $this> */
    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class, 'industry_id');
    }

    /** @param Builder<static> $query
     * @return Builder<static>
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /** @param Builder<static> $query
     * @return Builder<static>
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('status', RecordStatus::Active)
            ->where('is_public', true)->where('logo_publication_approved_at', '<=', now());
    }
}
