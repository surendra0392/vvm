<?php

namespace App\Models;

use App\Enums\ReviewStatus;
use App\Support\ContentTargets;
use Database\Factories\ContentReviewFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ContentReview extends Model
{
    /** @use HasFactory<ContentReviewFactory> */
    use HasFactory;

    protected $fillable = [
        'reviewable_type',
        'reviewable_id',
        'content_revision_id',
        'status',
        'submitted_by_admin_id',
        'assigned_reviewer_admin_id',
        'reviewed_by_admin_id',
        'submission_notes',
        'review_notes',
        'submitted_at',
        'reviewed_at',
        'revoked_at',
    ];

    protected $attributes = [
        'status' => 'pending',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'reviewable_id' => 'integer',
            'content_revision_id' => 'integer',
            'status' => ReviewStatus::class,
            'submitted_by_admin_id' => 'integer',
            'assigned_reviewer_admin_id' => 'integer',
            'reviewed_by_admin_id' => 'integer',
            'submitted_at' => 'immutable_datetime',
            'reviewed_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function reviewable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<ContentRevision, $this> */
    public function revision(): BelongsTo
    {
        return $this->belongsTo(ContentRevision::class, 'content_revision_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function submittedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'submitted_by_admin_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function assignedReviewer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'assigned_reviewer_admin_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function reviewedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by_admin_id');
    }

    protected static function booted(): void
    {
        static::creating(function (ContentReview $review): void {
            ContentTargets::require($review->reviewable_type, $review->reviewable_id, ContentTargets::REVISIONABLE);
        });
    }
}
