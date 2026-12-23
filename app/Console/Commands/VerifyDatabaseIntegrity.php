<?php

namespace App\Console\Commands;

use App\Services\Database\DatabaseIntegrityService;
use Illuminate\Console\Command;

class VerifyDatabaseIntegrity extends Command
{
    protected $signature = 'vvm:integrity:check
        {--strict-media : Fail when active MediaAsset rows lack physical Spatie original files}
        {--json : Output full structured JSON audit report}';

    protected $description = 'Run read-only relational, publication, media, and constraint integrity verification';

    public function handle(DatabaseIntegrityService $integrity): int
    {
        $report = $integrity->audit((bool) $this->option('strict-media'));

        if ($this->option('json')) {
            $this->line((string) json_encode($report, JSON_PRETTY_PRINT));

            return $report['healthy'] ? self::SUCCESS : self::FAILURE;
        }

        $summary = $report['summary'];
        $this->info("Database Integrity Audit [{$summary['driver']}:{$summary['database']}]");
        $this->table(
            ['Metric', 'Count / Value'],
            collect($summary)->map(fn ($v, $k) => [$k, (string) $v])->values()->all(),
        );

        if ($report['critical_issues'] !== []) {
            $this->error('Critical integrity issues detected:');
            $this->table(['Category', 'Code', 'Count', 'Details'], collect($report['critical_issues'])->map(
                fn (array $i) => [$i['category'], $i['code'], (string) $i['count'], $i['message']]
            )->all());
        } else {
            $this->info('Zero critical relational or publication integrity issues detected.');
        }

        if ($report['warnings'] !== []) {
            $this->warn('Non-blocking warnings:');
            $this->table(['Category', 'Code', 'Count', 'Details'], collect($report['warnings'])->map(
                fn (array $w) => [$w['category'], $w['code'], (string) $w['count'], $w['message']]
            )->all());
        }

        return $report['healthy'] ? self::SUCCESS : self::FAILURE;
    }
}
