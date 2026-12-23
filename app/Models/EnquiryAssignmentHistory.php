<?php

namespace App\Models;

use Database\Factories\EnquiryAssignmentHistoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnquiryAssignmentHistory extends Model
{
    /** @use HasFactory<EnquiryAssignmentHistoryFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'enquiry_id',
        'previous_admin_id',
        'assigned_admin_id',
        'assigned_by_admin_id',
        'reason',
    ];

    protected $hidden = ['reason'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'enquiry_id' => 'integer',
            'previous_admin_id' => 'integer',
            'assigned_admin_id' => 'integer',
            'assigned_by_admin_id' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Enquiry, $this> */
    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class, 'enquiry_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function previousAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'previous_admin_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function assignedAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'assigned_admin_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function assignedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'assigned_by_admin_id');
    }
}
