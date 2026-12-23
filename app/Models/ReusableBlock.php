<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Enums\SectionType;
use App\Models\Concerns\HasEditorialWorkflow;
use App\Models\Concerns\HasPublication;
use Database\Factories\ReusableBlockFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReusableBlock extends Model
{
    use HasEditorialWorkflow;

    /** @use HasFactory<ReusableBlockFactory> */
    use HasFactory;

    use HasPublication;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'block_key',
        'block_type',
        'heading',
        'body',
        'content',
        'configuration',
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
            'block_type' => SectionType::class,
            'content' => 'array',
            'configuration' => 'array',
            'status' => PublicationStatus::class,
            'published_at' => 'immutable_datetime',
            'lock_version' => 'integer',
            'has_unpublished_changes' => 'boolean',
            'published_revision_id' => 'integer',
            'published_by_admin_id' => 'integer',
        ];
    }

    /** @return BelongsToMany<PageSection, $this> */
    public function sections(): BelongsToMany
    {
        return $this->belongsToMany(PageSection::class, 'page_section_reusable_blocks')->withTimestamps()->withPivot('sort_order')->orderByPivot('sort_order');
    }

    /** @return MorphMany<MediaAssignment, $this> */
    public function mediaAssignments(): MorphMany
    {
        return $this->morphMany(MediaAssignment::class, 'assignable')->orderBy('sort_order')->orderBy('id');
    }
}
