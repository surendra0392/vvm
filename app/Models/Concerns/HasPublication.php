<?php

namespace App\Models\Concerns;

use App\Enums\PublicationStatus;
use App\Services\Seo\PublicCacheInvalidator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait HasPublication
{
    public static function bootHasPublication(): void
    {
        static::saved(function (Model $model): void {
            if ($model->wasChanged(['status', 'publication_status', 'published_at', 'confidentiality_level', 'is_demo', 'slug', 'deleted_at'])) {
                app(PublicCacheInvalidator::class)->forgetSitemap();
            }
        });

        static::deleted(function (): void {
            app(PublicCacheInvalidator::class)->forgetSitemap();
        });
    }

    /** @param Builder<static> $query
     * @return Builder<static>
     */
    public function scopePublished(Builder $query): Builder
    {
        $query->where($this->qualifyColumn($this->publicationColumn()), PublicationStatus::Published)
            ->where($this->qualifyColumn('published_at'), '<=', now());

        $this->constrainPublic($query);

        return $query;
    }

    /** @param Builder<static> $query
     * @return Builder<static>
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $this->scopePublished($query);
    }

    protected function publicationColumn(): string
    {
        return 'status';
    }

    /** @param Builder<static> $query */
    protected function constrainPublic(Builder $query): void {}
}
