<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Phase09pPermissionAdditionsSeeder extends Seeder
{
    /** @var array<string, list<string>> */
    public const array GRANTS = [
        'seo.indexing.manage' => ['super-admin'],
        'seo.sitemap.manage' => ['super-admin', 'administrator', 'seo-manager'],
        'settings.branding.update' => ['super-admin', 'administrator', 'creative-manager'],
        'settings.analytics.update' => ['super-admin', 'administrator'],
        'settings.privacy.update' => ['super-admin', 'administrator'],
        'settings.notifications.update' => ['super-admin', 'administrator', 'lead-manager'],
        'settings.system.update' => ['super-admin'],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (self::GRANTS as $key => $roles) {
                $permission = Permission::firstOrCreate(
                    ['key' => $key],
                    ['name' => Str::headline(str_replace('.', ' ', $key))],
                );

                if ($permission->wasRecentlyCreated) {
                    $permission->roles()->syncWithoutDetaching(
                        Role::whereIn('slug', $roles)->pluck('id')->all(),
                    );
                }
            }
        });
    }
}
