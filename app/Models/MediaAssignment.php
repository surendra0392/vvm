<?php

namespace App\Models;

use App\Enums\MediaCollection;
use App\Models\Concerns\HasSortOrder;
use App\Support\ContentTargets;
use Database\Factories\MediaAssignmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class MediaAssignment extends Model
{
    /** @use HasFactory<MediaAssignmentFactory> */
    use HasFactory;

    use HasSortOrder;

    protected $fillable = [
        'media_asset_id',
        'assignable_type',
        'assignable_id',
        'collection_key',
        'sort_order',
        'alt_text_override',
        'caption_override',
        'configuration',
    ];

    protected $hidden = ['singleton_collection'];

    protected $attributes = [
        'sort_order' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'media_asset_id' => 'integer',
            'assignable_id' => 'integer',
            'collection_key' => MediaCollection::class,
            'sort_order' => 'integer',
            'configuration' => 'array',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function assignable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<MediaAsset, $this> */
    public function mediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }

    protected static function booted(): void
    {
        static::saving(function (MediaAssignment $assignment): void {
            ContentTargets::require($assignment->assignable_type, $assignment->assignable_id, ContentTargets::MEDIA);
        });
    }
}
