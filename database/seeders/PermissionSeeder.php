<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PermissionSeeder extends Seeder
{
    public const array ACTIONS = [
        'dashboard' => ['view'],
        'administrators' => ['view', 'create', 'update', 'delete'],
        'roles' => ['view', 'create', 'update', 'delete', 'assign'],
        'permissions' => ['view', 'assign'],
        'pages' => ['view', 'create', 'update', 'delete', 'publish'],
        'sections' => ['view', 'create', 'update', 'delete'],
        'services' => ['view', 'create', 'update', 'delete', 'publish'],
        'industries' => ['view', 'create', 'update', 'delete', 'publish'],
        'portfolio' => ['view', 'create', 'update', 'delete', 'publish'],
        'case-studies' => ['view', 'create', 'update', 'delete', 'publish'],
        'film-campaigns' => ['view', 'create', 'update', 'delete', 'publish'],
        'media' => ['view', 'upload', 'update', 'delete'],
        'enquiries' => ['view', 'update', 'assign', 'archive'],
        'clients' => ['view', 'create', 'update', 'delete'],
        'partners' => ['view', 'create', 'update', 'delete'],
        'testimonials' => ['view', 'create', 'update', 'delete', 'publish'],
        'faqs' => ['view', 'create', 'update', 'delete', 'publish'],
        'navigation' => ['view', 'update'],
        'seo' => ['view', 'update'],
        'redirects' => ['view', 'create', 'update', 'delete'],
        'settings' => ['view', 'update'],
        'audit-logs' => ['view'],
    ];

    public function run(): void
    {
        foreach (self::ACTIONS as $module => $actions) {
            foreach ($actions as $action) {
                Permission::firstOrCreate(
                    ['key' => "$module.$action"],
                    ['name' => Str::headline("$action $module")],
                );
            }
        }
    }
}
