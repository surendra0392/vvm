<?php

namespace App\Models;

use Database\Factories\EnquiryNotificationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnquiryNotification extends Model
{
    /** @use HasFactory<EnquiryNotificationFactory> */
    use HasFactory;

    public const string TYPE_CUSTOMER_ACKNOWLEDGEMENT = 'customer_acknowledgement';

    public const string TYPE_ADMIN_ALERT = 'admin_alert';

    public const string STATUS_PENDING = 'pending';

    public const string STATUS_QUEUED = 'queued';

    public const string STATUS_SENT = 'sent';

    public const string STATUS_FAILED = 'failed';

    public const string STATUS_SKIPPED = 'skipped';

    protected $fillable = [
        'enquiry_id',
        'notification_type',
        'recipient_email',
        'recipient_admin_id',
        'status',
        'dedupe_key',
        'attempts',
        'queued_at',
        'sent_at',
        'failed_at',
        'last_error',
    ];

    protected $hidden = [
        'recipient_email',
        'last_error',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'enquiry_id' => 'integer',
            'recipient_admin_id' => 'integer',
            'attempts' => 'integer',
            'queued_at' => 'immutable_datetime',
            'sent_at' => 'immutable_datetime',
            'failed_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Enquiry, $this> */
    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class, 'enquiry_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function recipientAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'recipient_admin_id');
    }
}
