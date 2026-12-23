<?php

namespace App\Models;

use App\Enums\FollowUpStatus;
use Database\Factories\EnquiryFollowUpFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnquiryFollowUp extends Model
{
    /** @use HasFactory<EnquiryFollowUpFactory> */
    use HasFactory;

    protected $fillable = [
        'enquiry_id',
        'assigned_admin_id',
        'created_by_admin_id',
        'title',
        'description',
        'due_at',
        'completed_at',
        'status',
    ];

    protected $hidden = ['description'];

    protected $attributes = [
        'status' => 'pending',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'enquiry_id' => 'integer',
            'assigned_admin_id' => 'integer',
            'created_by_admin_id' => 'integer',
            'due_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'status' => FollowUpStatus::class,
        ];
    }

    /** @return BelongsTo<Enquiry, $this> */
    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class, 'enquiry_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function assignedAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'assigned_admin_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    /** @param Builder<static> $query
     * @return Builder<static>
     */
    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('status', FollowUpStatus::Pending)->where('due_at', '<', now());
    }
}
