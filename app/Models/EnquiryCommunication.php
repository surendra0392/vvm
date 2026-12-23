<?php

namespace App\Models;

use App\Enums\CommunicationDirection;
use App\Enums\ContactMethod;
use Database\Factories\EnquiryCommunicationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnquiryCommunication extends Model
{
    /** @use HasFactory<EnquiryCommunicationFactory> */
    use HasFactory;

    protected $fillable = [
        'enquiry_id',
        'admin_id',
        'channel',
        'direction',
        'summary',
        'occurred_at',
    ];

    protected $hidden = ['summary'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'enquiry_id' => 'integer',
            'admin_id' => 'integer',
            'channel' => ContactMethod::class,
            'direction' => CommunicationDirection::class,
            'occurred_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Enquiry, $this> */
    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class, 'enquiry_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }
}
