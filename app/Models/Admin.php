<?php

namespace App\Models;

use App\Enums\AdminStatus;
use App\Notifications\AdminPasswordReset;
use Database\Factories\AdminFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Admin extends Authenticatable
{
    /** @use HasFactory<AdminFactory> */
    use HasFactory;

    use Notifiable;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'job_title',
        'status',
    ];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'last_login_ip', 'phone'];

    protected $attributes = [
        'status' => 'active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'immutable_datetime',
            'password' => 'hashed',
            'status' => AdminStatus::class,
            'last_login_at' => 'immutable_datetime',
            'password_changed_at' => 'immutable_datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsToMany<Role, $this> */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'admin_role')->withTimestamps();
    }

    /** @return HasMany<Enquiry, $this> */
    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class, 'assigned_admin_id');
    }

    /** @return HasMany<ActivityLog, $this> */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'actor_id');
    }

    /** @param Builder<static> $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', AdminStatus::Active);
    }

    /** @return HasMany<AdminSession, $this> */
    public function adminSessions(): HasMany
    {
        return $this->hasMany(AdminSession::class);
    }

    /** @return HasMany<AdminNotification, $this> */
    public function adminNotifications(): HasMany
    {
        return $this->hasMany(AdminNotification::class, 'admin_id')->orderByDesc('created_at');
    }

    protected static function booted(): void
    {
        static::updating(function (Admin $admin): void {
            if ($admin->isDirty('status') || $admin->isDirty('deleted_at')) {
                $admin->setRememberToken(Str::random(60));
            }
        });
        static::updated(function (Admin $admin): void {
            if ($admin->wasChanged('status') || $admin->wasChanged('deleted_at')) {
                $admin->adminSessions()->whereNull('revoked_at')->update(['revoked_at' => now()]);
                DB::table('admin_password_reset_tokens')->where('email', $admin->email)->delete();
            }
        });
        static::deleted(function (Admin $admin): void {
            $admin->adminSessions()->whereNull('revoked_at')->update(['revoked_at' => now()]);
            DB::table('admin_password_reset_tokens')->where('email', $admin->email)->delete();
        });
    }

    public function isEligible(): bool
    {
        return $this->status === AdminStatus::Active && ! $this->trashed();
    }

    public function hasConfirmedTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null && filled($this->two_factor_secret);
    }

    public function requiresTwoFactor(): bool
    {
        return $this->roles()->whereIn('slug', config()->array('admin.required_two_factor_roles'))->exists();
    }

    public function securityEligible(): bool
    {
        return $this->isEligible() && ($this->hasConfirmedTwoFactor() || ! $this->requiresTwoFactor());
    }

    public function hasRole(string $role): bool
    {
        return $this->isEligible() && $this->roles()->where('slug', $role)->exists();
    }

    /** @return list<string> */
    public function permissionKeys(): array
    {
        if (! $this->securityEligible()) {
            return [];
        }

        $permissions = Permission::query()->whereHas('roles.admins', fn (Builder $admins) => $admins->whereKey($this->getKey()))
            ->orderBy('key')->get(['key'])->map(fn (Permission $permission): string => $permission->key);

        return array_values($permissions->all());
    }

    public function hasPermission(string $key): bool
    {
        return $this->hasAnyPermission([$key]);
    }

    /** @param list<string> $keys */
    public function hasAnyPermission(array $keys): bool
    {
        return array_intersect($keys, $this->permissionKeys()) !== [];
    }

    /** @param list<string> $keys */
    public function hasAllPermissions(array $keys): bool
    {
        return $keys !== [] && array_diff($keys, $this->permissionKeys()) === [];
    }

    public function isSuperAdministrator(): bool
    {
        return $this->hasRole('super-admin');
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new AdminPasswordReset($token));
    }
}
