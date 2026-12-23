<?php

namespace App\Models;

use App\Enums\ScheduleStatus;
use App\Support\ContentTargets;
use Database\Factories\PublicationScheduleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PublicationSchedule extends Model
{
    /** @use HasFactory<PublicationScheduleFactory> */
    use HasFactory;

    protected $fillable = [
        'schedulable_type',
        'schedulable_id',
        'content_revision_id',
        'content_review_id',
        'scheduled_for',
        'timezone',
        'scheduled_by_admin_id',
        'status',
        'attempts',
        'executed_at',
        'failed_at',
        'failure_reason',
        'cancelled_at',
        'cancelled_by_admin_id',
        'active_lock_key',
    ];

    protected $attributes = [
        'status' => 'pending',
        'timezone' => 'Asia/Kolkata',
        'attempts' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'schedulable_id' => 'integer',
            'content_revision_id' => 'integer',
            'content_review_id' => 'integer',
            'scheduled_for' => 'immutable_datetime',
            'scheduled_by_admin_id' => 'integer',
            'status' => ScheduleStatus::class,
            'attempts' => 'integer',
            'executed_at' => 'immutable_datetime',
            'failed_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'cancelled_by_admin_id' => 'integer',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function schedulable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<ContentRevision, $this> */
    public function revision(): BelongsTo
    {
        return $this->belongsTo(ContentRevision::class, 'content_revision_id');
    }

    /** @return BelongsTo<ContentReview, $this> */
    public function review(): BelongsTo
    {
        return $this->belongsTo(ContentReview::class, 'content_review_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function scheduledByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'scheduled_by_admin_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function cancelledByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'cancelled_by_admin_id');
    }

    /** @param Builder<static> $query
     * @return Builder<static>
     */
    public function scopeDue(Builder $query): Builder
    {
        return $query->where('status', ScheduleStatus::Pending)
            ->where('scheduled_for', '<=', now());
    }

    public static function lockKeyFor(string $type, int $id): string
    {
        return "{$type}:{$id}";
    }

    protected static function booted(): void
    {
        static::creating(function (PublicationSchedule $schedule): void {
            ContentTargets::require($schedule->schedulable_type, $schedule->schedulable_id, ContentTargets::REVISIONABLE);
        });
    }
}
