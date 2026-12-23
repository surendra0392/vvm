<?php

namespace App\Models;

use App\Models\Concerns\HasSortOrder;
use App\Support\ContentTargets;
use Database\Factories\FaqAssignmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class FaqAssignment extends Model
{
    /** @use HasFactory<FaqAssignmentFactory> */
    use HasFactory;

    use HasSortOrder;

    protected $fillable = [
        'faq_id',
        'assignable_type',
        'assignable_id',
        'sort_order',
    ];

    protected $attributes = [
        'sort_order' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'faq_id' => 'integer',
            'assignable_id' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function assignable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<Faq, $this> */
    public function faq(): BelongsTo
    {
        return $this->belongsTo(Faq::class, 'faq_id');
    }

    protected static function booted(): void
    {
        static::saving(function (FaqAssignment $assignment): void {
            ContentTargets::require($assignment->assignable_type, $assignment->assignable_id, ContentTargets::FAQ);
        });
    }
}
