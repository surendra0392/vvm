<?php

namespace App\Models;

use App\Enums\RecordStatus;
use App\Models\Concerns\HasSortOrder;
use Database\Factories\PartnerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Partner extends Model
{
    /** @use HasFactory<PartnerFactory> */
    use HasFactory;

    use HasSortOrder;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'partner_type',
        'description',
        'website_url',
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
            'is_featured' => 'boolean',
            'is_public' => 'boolean',
            'logo_publication_approved_at' => 'immutable_datetime',
            'sort_order' => 'integer',
            'status' => RecordStatus::class,
        ];
    }

    /** @return MorphMany<MediaAssignment, $this> */
    public function mediaAssignments(): MorphMany
    {
        return $this->morphMany(MediaAssignment::class, 'assignable')->orderBy('sort_order')->orderBy('id');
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
