<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Models\Concerns\HasEditorialWorkflow;
use App\Models\Concerns\HasPublication;
use App\Models\Concerns\HasSortOrder;
use Database\Factories\FaqFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Faq extends Model
{
    use HasEditorialWorkflow;

    /** @use HasFactory<FaqFactory> */
    use HasFactory;

    use HasPublication;
    use HasSortOrder;
    use SoftDeletes;

    protected $fillable = [
        'faq_category_id',
        'question',
        'answer',
        'status',
        'published_at',
        'lock_version',
        'has_unpublished_changes',
        'published_revision_id',
        'published_by_admin_id',
        'is_featured',
        'sort_order',
    ];

    protected $attributes = [
        'status' => 'draft',
        'lock_version' => 1,
        'has_unpublished_changes' => 0,
        'is_featured' => 0,
        'sort_order' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'faq_category_id' => 'integer',
            'status' => PublicationStatus::class,
            'published_at' => 'immutable_datetime',
            'lock_version' => 'integer',
            'has_unpublished_changes' => 'boolean',
            'published_revision_id' => 'integer',
            'published_by_admin_id' => 'integer',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** @return HasMany<FaqAssignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(FaqAssignment::class, 'faq_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsTo<FaqCategory, $this> */
    public function faqCategory(): BelongsTo
    {
        return $this->belongsTo(FaqCategory::class, 'faq_category_id');
    }

    /** @param Builder<static> $query
     * @return Builder<static>
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }
}
