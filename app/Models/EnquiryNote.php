<?php

namespace App\Models;

use App\Enums\EnquiryNoteType;
use Database\Factories\EnquiryNoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnquiryNote extends Model
{
    /** @use HasFactory<EnquiryNoteFactory> */
    use HasFactory;

    protected $fillable = [
        'enquiry_id',
        'admin_id',
        'note',
        'note_type',
    ];

    protected $hidden = ['note', 'admin_id'];

    protected $attributes = [
        'note_type' => 'internal',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'enquiry_id' => 'integer',
            'admin_id' => 'integer',
            'note_type' => EnquiryNoteType::class,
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
