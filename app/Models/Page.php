<?php

namespace App\Models;

use App\Enums\PageType;
use App\Enums\PublicationStatus;
use App\Models\Concerns\HasEditorialWorkflow;
use App\Models\Concerns\HasPublication;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Page extends Model
{
    use HasEditorialWorkflow;

    /** @use HasFactory<PageFactory> */
    use HasFactory;

    use HasPublication;
    use SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'internal_name',
        'page_type',
        'template_key',
        'excerpt',
        'status',
        'published_at',
        'scheduled_at',
        'lock_version',
        'has_unpublished_changes',
        'published_revision_id',
        'created_by_admin_id',
        'updated_by_admin_id',
        'published_by_admin_id',
    ];

    protected $hidden = ['singleton_page_type'];

    protected $attributes = [
        'status' => 'draft',
        'lock_version' => 1,
        'has_unpublished_changes' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'page_type' => PageType::class,
            'status' => PublicationStatus::class,
            'published_at' => 'immutable_datetime',
            'scheduled_at' => 'immutable_datetime',
            'lock_version' => 'integer',
            'has_unpublished_changes' => 'boolean',
            'published_revision_id' => 'integer',
            'created_by_admin_id' => 'integer',
            'updated_by_admin_id' => 'integer',
            'published_by_admin_id' => 'integer',
        ];
    }

    /** @return HasMany<PageSection, $this> */
    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class, 'page_id')->orderBy('sort_order')->orderBy('id');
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

    /** @return MorphMany<TestimonialAssignment, $this> */
    public function testimonialAssignments(): MorphMany
    {
        return $this->morphMany(TestimonialAssignment::class, 'assignable')->orderBy('sort_order')->orderBy('id');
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
}
