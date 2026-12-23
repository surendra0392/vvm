<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;

final class RolePermissionSeeder
{
    public const array MODULES = [
        'super-admin' => ['*'],
        'administrator' => ['dashboard', 'pages', 'sections', 'services', 'industries', 'portfolio', 'case-studies', 'film-campaigns', 'media', 'enquiries', 'clients', 'partners', 'testimonials', 'faqs', 'navigation', 'seo', 'redirects', 'settings', 'audit-logs'],
        'content-manager' => ['dashboard', 'pages', 'sections', 'services', 'industries', 'faqs', 'testimonials', 'navigation', 'media.view'],
        'creative-manager' => ['dashboard', 'portfolio', 'case-studies', 'media', 'clients', 'partners'],
        'film-campaign-manager' => ['dashboard', 'film-campaigns', 'media', 'portfolio.view'],
        'lead-manager' => ['dashboard', 'enquiries'],
        'seo-manager' => ['dashboard', 'seo', 'redirects', 'pages.view', 'services.view', 'industries.view', 'portfolio.view'],
        'viewer' => ['dashboard.view', 'pages.view', 'services.view', 'industries.view', 'portfolio.view', 'case-studies.view', 'film-campaigns.view', 'faqs.view'],
    ];

    /** @param list<string> $modules */
    public static function assignDefaults(Role $role, array $modules): void
    {
        $additional = array_keys(array_filter(
            array_merge(AdminPermissionAdditionsSeeder::GRANTS, Phase09e1PermissionAdditionsSeeder::GRANTS, Phase09pPermissionAdditionsSeeder::GRANTS),
            fn (array $roles) => in_array($role->slug, $roles, true),
        ));
        $permissions = Permission::query()->whereIn('key', [...self::defaultKeys($modules), ...$additional]);

        $role->permissions()->syncWithoutDetaching($permissions->pluck('id')->all());
    }

    /** @param list<string> $modules
     * @return list<string>
     */
    private static function defaultKeys(array $modules): array
    {
        $keys = [];
        foreach (PermissionSeeder::ACTIONS as $module => $actions) {
            foreach ($actions as $action) {
                $key = "$module.$action";

                if (in_array('*', $modules, true) || in_array($module, $modules, true) || in_array($key, $modules, true)) {
                    $keys[] = $key;
                }
            }
        }

        return $keys;
    }
}
