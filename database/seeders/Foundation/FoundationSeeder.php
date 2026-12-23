<?php

namespace Database\Seeders\Foundation;

use Database\Seeders\ContactPageSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FilmPromotionsPageSeeder;
use Database\Seeders\HomepageSeeder;
use Database\Seeders\PortfolioPageSeeder;
use Database\Seeders\PublicCatalogSeeder;
use Illuminate\Database\Seeder;

/**
 * Layer 1 — Complete production-safe foundation seeder.
 *
 * Orchestrates master identity, permissions, roles, settings, navigation, canonical
 * pages/services/industries drafts, and Phase 08 asset registry in deterministic
 * dependency order without overwriting existing administrator edits or creating
 * fake projects, campaigns, or enquiries.
 */
class FoundationSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DatabaseSeeder::class,
        ]);

        if (! config('site.seed_live_website', false)) {
            $this->call([
                HomepageSeeder::class,
                PublicCatalogSeeder::class,
                PortfolioPageSeeder::class,
                FilmPromotionsPageSeeder::class,
                ContactPageSeeder::class,
            ]);
        }
    }
}
