<?php

namespace App\Models;

use App\Enums\ProposalStatus;
use Database\Factories\EnquiryProposalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class EnquiryProposal extends Model
{
    /** @use HasFactory<EnquiryProposalFactory> */
    use HasFactory;

    protected $fillable = [
        'enquiry_id',
        'proposal_reference',
        'title',
        'summary',
        'amount',
        'currency',
        'status',
        'sent_at',
        'valid_until',
        'decided_at',
        'media_asset_id',
        'created_by_admin_id',
    ];

    protected $hidden = ['summary', 'amount'];

    protected $attributes = [
        'currency' => 'INR',
        'status' => 'draft',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'enquiry_id' => 'integer',
            'amount' => 'decimal:2',
            'status' => ProposalStatus::class,
            'sent_at' => 'immutable_datetime',
            'valid_until' => 'immutable_date',
            'decided_at' => 'immutable_datetime',
            'media_asset_id' => 'integer',
            'created_by_admin_id' => 'integer',
        ];
    }

    /** @return BelongsTo<Enquiry, $this> */
    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class, 'enquiry_id');
    }

    /** @return BelongsTo<MediaAsset, $this> */
    public function mediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    /** @return MorphMany<MediaAssignment, $this> */
    public function mediaAssignments(): MorphMany
    {
        return $this->morphMany(MediaAssignment::class, 'assignable')->orderBy('sort_order')->orderBy('id');
    }
}
