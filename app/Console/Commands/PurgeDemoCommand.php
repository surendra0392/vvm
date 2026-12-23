<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\CaseStudy;
use App\Models\Client;
use App\Models\ContentReview;
use App\Models\ContentRevision;
use App\Models\Enquiry;
use App\Models\EnquiryAssignmentHistory;
use App\Models\EnquiryCommunication;
use App\Models\EnquiryConversion;
use App\Models\EnquiryFollowUp;
use App\Models\EnquiryNote;
use App\Models\EnquiryNotification;
use App\Models\EnquiryProposal;
use App\Models\EnquiryStatusHistory;
use App\Models\Faq;
use App\Models\FilmCampaign;
use App\Models\FilmEnquiryDetail;
use App\Models\Partner;
use App\Models\PortfolioProject;
use App\Models\PublicationSchedule;
use App\Models\Redirect;
use App\Models\ReusableBlock;
use App\Models\Testimonial;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PurgeDemoCommand extends Command
{
    protected $signature = 'vvm:demo:purge
        {--dry-run : Report positively identified demonstration records without modifying any data}
        {--force-purge : Actually execute deletion in non-production environments}';

    protected $description = 'Inspect or safely remove positively identified synthetic demonstration records';

    public function handle(): int
    {
        if (app()->isProduction() || strtolower((string) app()->environment()) === 'production') {
            $this->error('Demo purge command cannot execute in production.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run') || ! $this->option('force-purge');

        $targets = [
            'Demo Admins (@vvm-demo.example.test)' => Admin::query()->where('email', 'like', '%@vvm-demo.example.test')->count(),
            'Demo Reusable Blocks (demo-*)' => ReusableBlock::withTrashed()->where('block_key', 'like', 'demo-%')->count(),
            'Demo Clients (demo-client-*)' => Client::withTrashed()->where('slug', 'like', 'demo-client-%')->count(),
            'Demo Partners (demo-partner-*)' => Partner::withTrashed()->where('slug', 'like', 'demo-partner-%')->count(),
            'Demo Portfolio Projects (is_demo=1 & demo-project-*)' => PortfolioProject::withTrashed()->where('is_demo', true)->where('slug', 'like', 'demo-project-%')->count(),
            'Demo Film Campaigns (is_demo=1 & demo-film-campaign-*)' => FilmCampaign::withTrashed()->where('is_demo', true)->where('slug', 'like', 'demo-film-campaign-%')->count(),
            'Demo Testimonials (Demo Testimonial Author *)' => Testimonial::withTrashed()->where('author_name', 'like', 'Demo Testimonial Author %')->count(),
            'Demo FAQs (Demo FAQ *)' => Faq::withTrashed()->where('question', 'like', 'Demo FAQ %')->count(),
            'Demo Enquiries (DEMO-2026-*)' => Enquiry::withTrashed()->where('enquiry_reference', 'like', 'DEMO-2026-%')->count(),
            'Demo Redirects (/demo-legacy-campaign-*)' => Redirect::query()->where('source_path', 'like', '/demo-legacy-campaign-%')->count(),
        ];

        $this->table(
            ['Provenance Scope', 'Identified Rows'],
            collect($targets)->map(fn (int $c, string $label) => [$label, (string) $c])->values()->all(),
        );

        if ($dryRun) {
            $this->info('Dry-run mode active: zero records deleted. Pass --force-purge to delete positively identified demo rows.');

            return self::SUCCESS;
        }

        DB::transaction(function (): void {
            // 1. Delete positively identified demo enquiry children honoring ON DELETE RESTRICT FKs
            $demoEnquiryIds = Enquiry::withTrashed()
                ->where('enquiry_reference', 'like', 'DEMO-2026-%')
                ->pluck('id')
                ->all();

            if ($demoEnquiryIds !== []) {
                EnquiryConversion::query()->whereIn('enquiry_id', $demoEnquiryIds)->delete();
                EnquiryProposal::query()->whereIn('enquiry_id', $demoEnquiryIds)->delete();
                EnquiryCommunication::query()->whereIn('enquiry_id', $demoEnquiryIds)->delete();
                EnquiryFollowUp::query()->whereIn('enquiry_id', $demoEnquiryIds)->delete();
                EnquiryNote::query()->whereIn('enquiry_id', $demoEnquiryIds)->delete();
                EnquiryNotification::query()->whereIn('enquiry_id', $demoEnquiryIds)->delete();
                EnquiryAssignmentHistory::query()->whereIn('enquiry_id', $demoEnquiryIds)->delete();
                EnquiryStatusHistory::query()->whereIn('enquiry_id', $demoEnquiryIds)->delete();
                FilmEnquiryDetail::query()->whereIn('enquiry_id', $demoEnquiryIds)->delete();
                DB::table('enquiry_service')->whereIn('enquiry_id', $demoEnquiryIds)->delete();
                Enquiry::withTrashed()->whereIn('id', $demoEnquiryIds)->forceDelete();
            }

            // 2. Delete positively identified demo testimonials & FAQs
            Testimonial::withTrashed()->where('author_name', 'like', 'Demo Testimonial Author %')->forceDelete();
            Faq::withTrashed()->where('question', 'like', 'Demo FAQ %')->forceDelete();

            // 3. Delete morph revisions/reviews/schedules on positively identified demo entities before parent delete
            $demoProjectIds = PortfolioProject::withTrashed()->where('is_demo', true)->where('slug', 'like', 'demo-project-%')->pluck('id')->all();
            $demoCaseStudyIds = $demoProjectIds !== []
                ? CaseStudy::query()->whereIn('portfolio_project_id', $demoProjectIds)->pluck('id')->all()
                : [];
            $demoCampaignIds = FilmCampaign::withTrashed()->where('is_demo', true)->where('slug', 'like', 'demo-film-campaign-%')->pluck('id')->all();
            $demoBlockIds = ReusableBlock::withTrashed()->where('block_key', 'like', 'demo-%')->pluck('id')->all();

            foreach ([
                [(new PortfolioProject)->getMorphClass(), $demoProjectIds],
                [(new CaseStudy)->getMorphClass(), $demoCaseStudyIds],
                [(new FilmCampaign)->getMorphClass(), $demoCampaignIds],
                [(new ReusableBlock)->getMorphClass(), $demoBlockIds],
            ] as [$morph, $ids]) {
                if ($ids === []) {
                    continue;
                }
                PublicationSchedule::query()->where('schedulable_type', $morph)->whereIn('schedulable_id', $ids)->delete();
                ContentReview::query()->where('reviewable_type', $morph)->whereIn('reviewable_id', $ids)->delete();
                ContentRevision::query()->where('revisionable_type', $morph)->whereIn('revisionable_id', $ids)->delete();
            }

            // 4. Nullify self/circular published_revision_id before deleting demo parent rows cleanly
            if ($demoCampaignIds !== []) {
                FilmCampaign::withTrashed()->whereIn('id', $demoCampaignIds)->update(['published_revision_id' => null]);
                FilmCampaign::withTrashed()->whereIn('id', $demoCampaignIds)->forceDelete();
            }
            if ($demoCaseStudyIds !== []) {
                CaseStudy::query()->whereIn('id', $demoCaseStudyIds)->update(['published_revision_id' => null]);
                CaseStudy::query()->whereIn('id', $demoCaseStudyIds)->delete();
            }
            if ($demoProjectIds !== []) {
                PortfolioProject::withTrashed()->whereIn('id', $demoProjectIds)->update(['published_revision_id' => null]);
                PortfolioProject::withTrashed()->whereIn('id', $demoProjectIds)->forceDelete();
            }
            if ($demoBlockIds !== []) {
                ReusableBlock::withTrashed()->whereIn('id', $demoBlockIds)->update(['published_revision_id' => null]);
                ReusableBlock::withTrashed()->whereIn('id', $demoBlockIds)->forceDelete();
            }

            Client::withTrashed()->where('slug', 'like', 'demo-client-%')->forceDelete();
            Partner::withTrashed()->where('slug', 'like', 'demo-partner-%')->forceDelete();
            Redirect::query()->where('source_path', 'like', '/demo-legacy-campaign-%')->delete();
            Admin::query()->where('email', 'like', '%@vvm-demo.example.test')->delete();
        });

        $this->info('Positively identified synthetic demonstration records removed cleanly.');

        return self::SUCCESS;
    }
}
