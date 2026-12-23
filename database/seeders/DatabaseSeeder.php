<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(fn () => $this->call([
            PermissionSeeder::class,
            RoleSeeder::class,
            AdminPermissionAdditionsSeeder::class,
            Phase09e1PermissionAdditionsSeeder::class,
            Phase09pPermissionAdditionsSeeder::class,
            CorePageSeeder::class,
            ServiceSeeder::class,
            IndustrySeeder::class,
            PortfolioCategorySeeder::class,
            FaqCategorySeeder::class,
            NavigationSeeder::class,
            SettingsSeeder::class,
            Phase09pSettingsAndLegalSeeder::class,
            MediaFolderSeeder::class,
            MediaAssetRegistrySeeder::class,
        ]));

        if (config('site.seed_live_website', false)) {
            $this->call([
                HomepageSeeder::class,
                PublicCatalogSeeder::class,
                PortfolioPageSeeder::class,
                FilmPromotionsPageSeeder::class,
                ContactPageSeeder::class,
                LiveWebsiteSeeder::class,
            ]);
        }
    }
}
