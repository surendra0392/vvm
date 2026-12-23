<?php

namespace App\Console\Commands;

use App\Services\Database\DatabaseIntegrityService;
use Database\Seeders\Foundation\FoundationSeeder;
use Illuminate\Console\Command;

class SeedFoundationCommand extends Command
{
    protected $signature = 'vvm:seed:foundation
        {--verify : Run integrity verification immediately after foundation seeding}';

    protected $description = 'Execute production-safe idempotent Layer 1 foundation seeders';

    public function handle(DatabaseIntegrityService $integrity): int
    {
        $this->call(FoundationSeeder::class);
        $this->info('Layer 1 foundation seeding completed idempotently.');

        if ($this->option('verify')) {
            $report = $integrity->audit();
            if (! $report['healthy']) {
                $this->error('Integrity audit reported critical issues after foundation seeding.');

                return self::FAILURE;
            }
            $this->info('Post-seed integrity check passed cleanly.');
        }

        return self::SUCCESS;
    }
}
