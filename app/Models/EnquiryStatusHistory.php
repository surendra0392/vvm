<?php

namespace App\Models;

use App\Enums\LeadStatus;
use Database\Factories\EnquiryStatusHistoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnquiryStatusHistory extends Model
{
    /** @use HasFactory<EnquiryStatusHistoryFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'enquiry_id',
        'previous_status',
        'new_status',
        'changed_by_admin_id',
        'remarks',
    ];

    protected $hidden = ['remarks'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'enquiry_id' => 'integer',
            'previous_status' => LeadStatus::class,
            'new_status' => LeadStatus::class,
            'changed_by_admin_id' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Enquiry, $this> */
    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class, 'enquiry_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function changedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'changed_by_admin_id');
    }
}
