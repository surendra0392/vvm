<?php

namespace App\Models;

use App\Models\Concerns\HasSortOrder;
use App\Support\ContentTargets;
use Database\Factories\TestimonialAssignmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class TestimonialAssignment extends Model
{
    /** @use HasFactory<TestimonialAssignmentFactory> */
    use HasFactory;

    use HasSortOrder;

    protected $fillable = [
        'testimonial_id',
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
            'testimonial_id' => 'integer',
            'assignable_id' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function assignable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<Testimonial, $this> */
    public function testimonial(): BelongsTo
    {
        return $this->belongsTo(Testimonial::class, 'testimonial_id');
    }

    protected static function booted(): void
    {
        static::saving(function (TestimonialAssignment $assignment): void {
            ContentTargets::require($assignment->assignable_type, $assignment->assignable_id, ContentTargets::TESTIMONIAL);
        });
    }
}
