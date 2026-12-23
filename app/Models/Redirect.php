<?php

namespace App\Models;

use App\Support\SafeDestination;
use Database\Factories\RedirectFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class Redirect extends Model
{
    /** @use HasFactory<RedirectFactory> */
    use HasFactory;

    public static bool $allowExternalDestination = false;

    protected $fillable = [
        'source_path',
        'destination',
        'status_code',
        'description',
        'is_active',
        'hit_count',
        'last_hit_at',
        'created_by_admin_id',
        'updated_by_admin_id',
    ];

    protected $attributes = [
        'status_code' => 301,
        'is_active' => 1,
        'hit_count' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'is_active' => 'boolean',
            'hit_count' => 'integer',
            'last_hit_at' => 'immutable_datetime',
            'created_by_admin_id' => 'integer',
            'updated_by_admin_id' => 'integer',
        ];
    }

    /** @return BelongsTo<Admin, $this> */
    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function updatedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'updated_by_admin_id');
    }

    /** @param array<string, mixed> $options */
    public function save(array $options = []): bool
    {
        return $this->getConnection()->transaction(function () use ($options): bool {
            $isExternal = SafeDestination::external($this->destination);

            if (! SafeDestination::internal($this->source_path)
                || SafeDestination::path($this->source_path) !== $this->source_path
                || ! in_array($this->status_code ?? 301, [301, 302], true)) {
                throw new InvalidArgumentException('Use a normalized source path and a local 301 or 302 destination.');
            }

            if ($isExternal) {
                if (! self::$allowExternalDestination) {
                    throw new InvalidArgumentException('External redirect destinations require explicit privilege.');
                }

                return parent::save($options);
            }

            if (! SafeDestination::internal($this->destination)) {
                throw new InvalidArgumentException('Use a normalized source path and a local 301 or 302 destination.');
            }

            $destinations = static::query()->lockForUpdate()->pluck('destination', 'source_path');
            $visited = [$this->source_path => true];
            $path = SafeDestination::path($this->destination);

            while (true) {
                if (isset($visited[$path])) {
                    throw new InvalidArgumentException('Redirect loops and self-redirects are invalid.');
                }

                if (! $destinations->has($path)) {
                    break;
                }

                $visited[$path] = true;
                $path = SafeDestination::path($destinations->get($path));
            }

            return parent::save($options);
        }, 3);
    }
}
