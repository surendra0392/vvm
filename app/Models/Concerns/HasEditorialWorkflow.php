<?php

namespace App\Models\Concerns;

use App\Models\Admin;
use App\Models\ContentReview;
use App\Models\ContentRevision;
use App\Models\PublicationSchedule;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @property int $lock_version
 * @property bool $has_unpublished_changes
 * @property int|null $published_revision_id
 * @property int|null $published_by_admin_id
 */
trait HasEditorialWorkflow
{
    /** @return BelongsTo<ContentRevision, $this> */
    public function publishedRevision(): BelongsTo
    {
        return $this->belongsTo(ContentRevision::class, 'published_revision_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function publishedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'published_by_admin_id');
    }

    /** @return MorphMany<ContentRevision, $this> */
    public function revisions(): MorphMany
    {
        return $this->morphMany(ContentRevision::class, 'revisionable')->orderByDesc('version_number');
    }

    /** @return MorphMany<ContentReview, $this> */
    public function reviews(): MorphMany
    {
        return $this->morphMany(ContentReview::class, 'reviewable')->orderByDesc('submitted_at')->orderByDesc('id');
    }

    /** @return MorphMany<PublicationSchedule, $this> */
    public function schedules(): MorphMany
    {
        return $this->morphMany(PublicationSchedule::class, 'schedulable')->orderByDesc('scheduled_for')->orderByDesc('id');
    }
}
