<?php

namespace App\Console\Commands;

use App\Services\Editorial\PublicationScheduleService;
use Illuminate\Console\Command;

class PublishScheduledPages extends Command
{
    protected $signature = 'content:publish-scheduled {--batch=25 : Maximum number of due schedules to process per run}';

    protected $description = 'Safely publish due approved content revisions across all revision-controlled modules';

    public function handle(PublicationScheduleService $scheduler): int
    {
        $batch = max(1, min(100, (int) $this->option('batch')));
        $stats = $scheduler->processDueSchedules($batch);

        $this->info(sprintf(
            'Processed scheduled publications: %d published, %d failed, %d skipped.',
            $stats['published'],
            $stats['failed'],
            $stats['skipped'],
        ));

        return self::SUCCESS;
    }
}
