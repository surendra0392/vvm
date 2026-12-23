<?php

namespace App\Models;

use App\Support\ContentTargets;
use App\Support\RevisionSnapshot;
use Database\Factories\ContentRevisionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

class ContentRevision extends Model
{
    /** @use HasFactory<ContentRevisionFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'revisionable_type',
        'revisionable_id',
        'version_number',
        'snapshot',
        'change_summary',
        'created_by_admin_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'revisionable_id' => 'integer',
            'version_number' => 'integer',
            'snapshot' => 'array',
            'created_by_admin_id' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function revisionable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<Admin, $this> */
    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    protected static function booted(): void
    {
        static::creating(function (ContentRevision $revision): void {
            ContentTargets::require($revision->revisionable_type, $revision->revisionable_id, ContentTargets::REVISIONABLE);
            $revision->snapshot = RevisionSnapshot::filter($revision->snapshot);
        });

        static::updating(fn () => throw new LogicException('Content revisions are immutable.'));
    }
}
