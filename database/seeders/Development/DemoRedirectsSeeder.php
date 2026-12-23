<?php

namespace Database\Seeders\Development;

use App\Models\Admin;
use App\Models\Redirect;
use App\Services\Database\DemoSeedingGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds 15 controlled synthetic redirect scenarios covering 301/302, active, and inactive states.
 */
class DemoRedirectsSeeder extends Seeder
{
    public function run(): void
    {
        app(DemoSeedingGuard::class)->assertSafeToSeed();

        DB::transaction(function (): void {
            $actor = Admin::query()->where('email', 'demo.seo.01@vvm-demo.example.test')->first()
                ?? Admin::query()->first();

            $targets = ['/services/digital-marketing', '/services/creative-designing-branding', '/industries/real-estate', '/film-promotions', '/contact'];

            for ($i = 1; $i <= 15; $i++) {
                $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                $source = "/demo-legacy-campaign-{$num}";
                Redirect::query()->firstOrCreate(
                    ['source_path' => $source],
                    [
                        'destination' => $targets[($i - 1) % count($targets)],
                        'status_code' => $i % 3 === 0 ? 302 : 301,
                        'description' => "Synthetic demo redirect scenario {$num}.",
                        'is_active' => $i <= 12,
                        'hit_count' => $i <= 5 ? $i * 4 : 0,
                        'last_hit_at' => $i <= 5 ? now()->subDays($i) : null,
                        'created_by_admin_id' => $actor?->getKey(),
                        'updated_by_admin_id' => $actor?->getKey(),
                    ],
                );
            }
        });
    }
}
