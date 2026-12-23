<?php

namespace App\Models;

use App\Enums\ContactMethod;
use App\Enums\EnquiryType;
use App\Enums\LeadStatus;
use App\Enums\Priority;
use Database\Factories\EnquiryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use InvalidArgumentException;

class Enquiry extends Model
{
    /** @use HasFactory<EnquiryFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'enquiry_reference',
        'enquiry_type',
        'full_name',
        'email',
        'phone',
        'company_name',
        'designation',
        'website_url',
        'service_id',
        'industry_id',
        'portfolio_project_id',
        'film_campaign_id',
        'subject',
        'project_name',
        'collaboration_type',
        'message',
        'budget_min',
        'budget_max',
        'budget_range_key',
        'currency',
        'preferred_contact_method',
        'city',
        'expected_start_date',
        'project_timeline',
        'project_objectives',
        'status',
        'priority',
        'assigned_admin_id',
        'source_page',
        'source_channel',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_term',
        'utm_content',
        'initial_context',
        'privacy_consent_at',
        'consent_version',
        'privacy_evidence',
        'idempotency_key_hash',
        'idempotency_payload_hash',
        'contacted_at',
        'qualified_at',
        'closed_at',
        'last_activity_at',
    ];

    protected $hidden = [
        'full_name',
        'email',
        'phone',
        'company_name',
        'designation',
        'website_url',
        'city',
        'project_name',
        'collaboration_type',
        'message',
        'budget_min',
        'budget_max',
        'budget_range_key',
        'project_objectives',
        'preferred_contact_method',
        'source_page',
        'source_channel',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_term',
        'utm_content',
        'initial_context',
        'privacy_consent_at',
        'consent_version',
        'privacy_evidence',
        'idempotency_key_hash',
        'idempotency_payload_hash',
    ];

    protected $attributes = [
        'enquiry_type' => 'general',
        'currency' => 'INR',
        'status' => 'new',
        'priority' => 'normal',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'enquiry_type' => EnquiryType::class,
            'service_id' => 'integer',
            'industry_id' => 'integer',
            'portfolio_project_id' => 'integer',
            'film_campaign_id' => 'integer',
            'budget_min' => 'decimal:2',
            'budget_max' => 'decimal:2',
            'preferred_contact_method' => ContactMethod::class,
            'expected_start_date' => 'immutable_date',
            'project_objectives' => 'array',
            'initial_context' => 'array',
            'privacy_evidence' => 'array',
            'status' => LeadStatus::class,
            'priority' => Priority::class,
            'assigned_admin_id' => 'integer',
            'privacy_consent_at' => 'immutable_datetime',
            'contacted_at' => 'immutable_datetime',
            'qualified_at' => 'immutable_datetime',
            'closed_at' => 'immutable_datetime',
            'last_activity_at' => 'immutable_datetime',
        ];
    }

    /** @return HasOne<FilmEnquiryDetail, $this> */
    public function filmDetails(): HasOne
    {
        return $this->hasOne(FilmEnquiryDetail::class, 'enquiry_id');
    }

    /** @return HasMany<EnquiryNote, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(EnquiryNote::class, 'enquiry_id');
    }

    /** @return HasMany<EnquiryStatusHistory, $this> */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(EnquiryStatusHistory::class, 'enquiry_id');
    }

    /** @return HasMany<EnquiryAssignmentHistory, $this> */
    public function assignmentHistory(): HasMany
    {
        return $this->hasMany(EnquiryAssignmentHistory::class, 'enquiry_id');
    }

    /** @return HasMany<EnquiryFollowUp, $this> */
    public function followUps(): HasMany
    {
        return $this->hasMany(EnquiryFollowUp::class, 'enquiry_id');
    }

    /** @return HasMany<EnquiryCommunication, $this> */
    public function communications(): HasMany
    {
        return $this->hasMany(EnquiryCommunication::class, 'enquiry_id');
    }

    /** @return HasMany<EnquiryProposal, $this> */
    public function proposals(): HasMany
    {
        return $this->hasMany(EnquiryProposal::class, 'enquiry_id')->orderByDesc('created_at');
    }

    /** @return HasOne<EnquiryConversion, $this> */
    public function conversion(): HasOne
    {
        return $this->hasOne(EnquiryConversion::class, 'enquiry_id');
    }

    /** @return MorphMany<MediaAssignment, $this> */
    public function mediaAssignments(): MorphMany
    {
        return $this->morphMany(MediaAssignment::class, 'assignable')->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    /** @return BelongsToMany<Service, $this> */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'enquiry_service', 'enquiry_id', 'service_id')
            ->withPivot(['is_primary', 'sort_order'])
            ->orderBy('enquiry_service.sort_order')
            ->orderBy('services.sort_order');
    }

    /** @return BelongsTo<Industry, $this> */
    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class, 'industry_id');
    }

    /** @return BelongsTo<PortfolioProject, $this> */
    public function portfolioProject(): BelongsTo
    {
        return $this->belongsTo(PortfolioProject::class, 'portfolio_project_id');
    }

    /** @return BelongsTo<FilmCampaign, $this> */
    public function filmCampaign(): BelongsTo
    {
        return $this->belongsTo(FilmCampaign::class, 'film_campaign_id');
    }

    /** @return HasMany<EnquiryNotification, $this> */
    public function emailNotifications(): HasMany
    {
        return $this->hasMany(EnquiryNotification::class, 'enquiry_id')->orderByDesc('created_at');
    }

    /** @return BelongsTo<Admin, $this> */
    public function assignedAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'assigned_admin_id');
    }

    protected static function booted(): void
    {
        static::saving(function (Enquiry $enquiry): void {
            if (($enquiry->budget_min !== null && (float) $enquiry->budget_min < 0)
                || ($enquiry->budget_max !== null && (float) $enquiry->budget_max < 0)
                || ($enquiry->budget_min !== null && $enquiry->budget_max !== null
                    && (float) $enquiry->budget_min > (float) $enquiry->budget_max)) {
                throw new InvalidArgumentException('Enter a nonnegative budget range with the minimum first.');
            }
        });
    }
}
