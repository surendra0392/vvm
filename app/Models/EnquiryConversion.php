<?php

namespace App\Models;

use Database\Factories\EnquiryConversionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnquiryConversion extends Model
{
    /** @use HasFactory<EnquiryConversionFactory> */
    use HasFactory;

    protected $fillable = [
        'enquiry_id',
        'client_id',
        'film_campaign_id',
        'converted_by_admin_id',
        'notes',
        'converted_at',
    ];

    protected $hidden = ['notes'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'enquiry_id' => 'integer',
            'client_id' => 'integer',
            'film_campaign_id' => 'integer',
            'converted_by_admin_id' => 'integer',
            'converted_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Enquiry, $this> */
    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class, 'enquiry_id');
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    /** @return BelongsTo<FilmCampaign, $this> */
    public function filmCampaign(): BelongsTo
    {
        return $this->belongsTo(FilmCampaign::class, 'film_campaign_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function convertedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'converted_by_admin_id');
    }
}
