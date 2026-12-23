<?php

namespace App\Models;

use App\Enums\AuditEvent;
use App\Support\AuditPayload;
use App\Support\ContentTargets;
use Database\Factories\ActivityLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use InvalidArgumentException;
use LogicException;

class ActivityLog extends Model
{
    /** @use HasFactory<ActivityLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'actor_type',
        'actor_id',
        'event',
        'subject_type',
        'subject_id',
        'module',
        'description',
        'old_values',
        'new_values',
        'request_identifier',
    ];

    protected $hidden = ['description', 'old_values', 'new_values', 'request_identifier'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'actor_id' => 'integer',
            'event' => AuditEvent::class,
            'subject_id' => 'integer',
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<Admin, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'actor_id');
    }

    protected static function booted(): void
    {
        static::creating(function (ActivityLog $log): void {
            if ($log->actor_id !== null && $log->actor_type !== 'admin') {
                throw new InvalidArgumentException('Only a dedicated administrator can be a named audit actor.');
            }

            if ($log->subject_type !== null || $log->subject_id !== null) {
                ContentTargets::require($log->subject_type, $log->subject_id, array_keys(ContentTargets::MAP));
            }

            $log->old_values = AuditPayload::filter($log->old_values);
            $log->new_values = AuditPayload::filter($log->new_values);
        });

        static::updating(fn () => throw new LogicException('Activity logs are append-only.'));
        static::deleting(fn () => throw new LogicException('Use the authorized retention process to remove activity logs.'));
    }
}
