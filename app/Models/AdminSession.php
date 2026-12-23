<?php

namespace App\Models;

use Database\Factories\AdminSessionFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminSession extends Model
{
    /** @use HasFactory<AdminSessionFactory> */
    use HasFactory;

    use HasUlids;

    public $timestamps = false;

    protected $fillable = ['admin_id', 'session_digest', 'authenticated_at', 'last_seen_at', 'revoked_at', 'device'];

    protected $hidden = ['session_digest'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'authenticated_at' => 'immutable_datetime',
            'last_seen_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Admin, $this> */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function expired(): bool
    {
        return $this->revoked_at !== null
            || $this->last_seen_at->lte(now()->subMinutes(config()->integer('admin.idle_minutes')))
            || $this->authenticated_at->lte(now()->subMinutes(config()->integer('admin.absolute_minutes')));
    }
}
