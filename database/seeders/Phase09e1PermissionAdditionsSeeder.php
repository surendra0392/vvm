<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Phase09e1PermissionAdditionsSeeder extends Seeder
{
    /** @var array<string, list<string>> */
    public const array GRANTS = [
        'content-reviews.view' => ['super-admin', 'administrator', 'content-manager', 'creative-manager', 'film-campaign-manager', 'viewer'],
        'content-reviews.submit' => ['super-admin', 'administrator', 'content-manager', 'creative-manager', 'film-campaign-manager'],
        'content-reviews.approve' => ['super-admin', 'administrator'],
        'content-reviews.schedule' => ['super-admin', 'administrator'],
        'clients.approve' => ['super-admin', 'administrator'],
        'partners.approve' => ['super-admin', 'administrator'],
        'testimonials.approve' => ['super-admin', 'administrator'],
        'portfolio.verify-metrics' => ['super-admin', 'administrator', 'creative-manager'],
        'film-campaigns.verify-metrics' => ['super-admin', 'administrator', 'film-campaign-manager'],
        'enquiries.convert' => ['super-admin', 'administrator', 'lead-manager'],
        'proposals.manage' => ['super-admin', 'administrator', 'lead-manager'],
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
