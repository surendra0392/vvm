<?php

namespace App\Console\Commands;

use App\Services\Database\DatabaseIntegrityService;
use App\Services\Database\DemoSeedingGuard;
use Database\Seeders\Development\DevelopmentDemoSeeder;
use Illuminate\Console\Command;
use RuntimeException;

class SeedDemoCommand extends Command
{
    protected $signature = 'vvm:seed:demo
        {--confirm-isolated : Confirm execution against the verified isolated non-production database}
        {--verify : Run database integrity audit after demo seeding}';

    protected $description = 'Execute guarded Layer 2 synthetic demonstration seeders (never runs in production)';

    public function handle(DemoSeedingGuard $guard, DatabaseIntegrityService $integrity): int
    {
        try {
            $context = $guard->assertSafeToSeed((bool) $this->option('confirm-isolated'));
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $guard->isolateSideEffects();
        $this->info("Seeding Layer 2 synthetic demonstration dataset into [{$context['connection']}:{$context['database']}] (env={$context['environment']}).");

        $this->call(DevelopmentDemoSeeder::class);
        $this->info('Layer 2 demonstration seeding completed deterministically.');

        if ($this->option('verify')) {
            $report = $integrity->audit();
            if (! $report['healthy']) {
                $this->error('Integrity audit reported critical issues after demo seeding.');

                return self::FAILURE;
            }
            $this->info('Post-demo integrity verification passed cleanly.');
        }

        return self::SUCCESS;
    }
}
