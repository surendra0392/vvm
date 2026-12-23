<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminPermissionAdditionsSeeder extends Seeder
{
    public const array GRANTS = [
        'reusable-blocks.view' => ['super-admin', 'administrator', 'content-manager'],
        'reusable-blocks.create' => ['super-admin', 'administrator', 'content-manager'],
        'reusable-blocks.update' => ['super-admin', 'administrator', 'content-manager'],
        'reusable-blocks.delete' => ['super-admin', 'administrator'],
        'reusable-blocks.publish' => ['super-admin', 'administrator'],
        'enquiries.export' => ['super-admin'],
        'pages.restore' => ['super-admin', 'administrator'],
        'pages.force-delete' => ['super-admin'],
    ];

    private const array READ_GRANTS = [
        'content-manager' => ['media.view'],
        'film-campaign-manager' => ['portfolio.view'],
        'seo-manager' => ['pages.view', 'services.view', 'industries.view', 'portfolio.view'],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (self::GRANTS as $key => $roles) {
                $permission = Permission::firstOrCreate(['key' => $key], ['name' => Str::headline(str_replace('.', ' ', $key))]);

                if ($permission->wasRecentlyCreated) {
                    $permission->roles()->attach(Role::whereIn('slug', $roles)->pluck('id')->all());
                    if ($key === 'reusable-blocks.view') {
                        foreach (self::READ_GRANTS as $role => $keys) {
                            Role::where('slug', $role)->first()?->permissions()->syncWithoutDetaching(
                                Permission::whereIn('key', $keys)->pluck('id')->all(),
                            );
                        }
                    }
                }
            }
        });
    }
}
