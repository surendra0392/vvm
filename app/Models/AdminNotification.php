<?php

namespace App\Models;

use App\Enums\NotificationCategory;
use App\Support\SafeDestination;
use Database\Factories\AdminNotificationFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class AdminNotification extends Model
{
    /** @use HasFactory<AdminNotificationFactory> */
    use HasFactory;

    use HasUlids;

    public const UPDATED_AT = null;

    protected $fillable = [
        'admin_id',
        'category',
        'event_key',
        'title',
        'summary',
        'action_url',
        'subject_type',
        'subject_id',
        'dedupe_key',
        'read_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'admin_id' => 'integer',
            'category' => NotificationCategory::class,
            'subject_id' => 'integer',
            'read_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Admin, $this> */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }

    protected static function booted(): void
    {
        static::creating(function (AdminNotification $notification): void {
            if ($notification->action_url !== null && ! SafeDestination::internal($notification->action_url)) {
                throw new InvalidArgumentException('Notification destinations must be internal paths.');
            }
        });
    }
}
