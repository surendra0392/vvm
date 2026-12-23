<?php

namespace App\Console\Commands;

use App\Services\Database\DatabaseIntegrityService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedVerifyCommand extends Command
{
    protected $signature = 'vvm:seed:verify';

    protected $description = 'Verify seeded Layer 1/Layer 2 record counts and relational integrity';

    public function handle(DatabaseIntegrityService $integrity): int
    {
        $report = $integrity->audit();

        $counts = [
            ['Roles', (string) DB::table('roles')->count()],
            ['Permissions', (string) DB::table('permissions')->count()],
            ['Core Pages', (string) DB::table('pages')->count()],
            ['Services', (string) DB::table('services')->count()],
            ['Industries', (string) DB::table('industries')->count()],
            ['Portfolio Categories', (string) DB::table('portfolio_categories')->count()],
            ['Portfolio Projects (all / is_demo)', DB::table('portfolio_projects')->count().' / '.DB::table('portfolio_projects')->where('is_demo', true)->count()],
            ['Case Studies / Metrics', DB::table('case_studies')->count().' / '.DB::table('project_metrics')->count()],
            ['Film Campaigns (all / is_demo)', DB::table('film_campaigns')->count().' / '.DB::table('film_campaigns')->where('is_demo', true)->count()],
            ['Film Stages / Activities / Metrics', DB::table('film_campaign_stages')->count().' / '.DB::table('film_campaign_activities')->count().' / '.DB::table('film_campaign_metrics')->count()],
            ['Clients / Partners / Testimonials / FAQs', DB::table('clients')->count().' / '.DB::table('partners')->count().' / '.DB::table('testimonials')->count().' / '.DB::table('faqs')->count()],
            ['Enquiries / Film Details / Notes / Follow-Ups', DB::table('enquiries')->count().' / '.DB::table('film_enquiry_details')->count().' / '.DB::table('enquiry_notes')->count().' / '.DB::table('enquiry_follow_ups')->count()],
            ['Redirects / Reusable Blocks / Settings', DB::table('redirects')->count().' / '.DB::table('reusable_blocks')->count().' / '.DB::table('settings')->count()],
        ];

        $this->table(['Dataset Inventory', 'Actual Count'], $counts);

        return $report['healthy'] ? self::SUCCESS : self::FAILURE;
    }
}
