<?php

namespace Database\Seeders\Development;

use App\Services\Database\DemoSeedingGuard;
use Database\Seeders\Foundation\FoundationSeeder;
use Illuminate\Database\Seeder;

/**
 * Layer 2 — Explicitly guarded development demonstration seeder.
 * Populates synthetic records across all admin & business modules in deterministic order.
 */
class DevelopmentDemoSeeder extends Seeder
{
    public function run(): void
    {
        $guard = app(DemoSeedingGuard::class);
        $guard->assertSafeToSeed();
        $guard->isolateSideEffects();

        $this->call([
            FoundationSeeder::class,
            DemoAdministratorsSeeder::class,
            DemoCmsWorkflowSeeder::class,
            DemoClientsAndPartnersSeeder::class,
            DemoPortfolioSeeder::class,
            DemoFilmCampaignsSeeder::class,
            DemoTestimonialsAndFaqsSeeder::class,
            DemoCrmSeeder::class,
            DemoRedirectsSeeder::class,
        ]);
    }
}
