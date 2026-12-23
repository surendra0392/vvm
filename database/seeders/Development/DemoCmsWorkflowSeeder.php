<?php

namespace Database\Seeders\Development;

use App\Enums\ReviewStatus;
use App\Enums\ScheduleStatus;
use App\Enums\SectionType;
use App\Models\Admin;
use App\Models\ContentReview;
use App\Models\ContentRevision;
use App\Models\PublicationSchedule;
use App\Models\ReusableBlock;
use App\Services\Database\DemoSeedingGuard;
use App\Services\Editorial\ContentGraphService;
use App\Services\Editorial\PublicationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds 5 demonstration reusable blocks plus coherent editorial review,
 * revision history, and scheduled publication fixtures without altering genuine pages.
 */
class DemoCmsWorkflowSeeder extends Seeder
{
    public function run(): void
    {
        app(DemoSeedingGuard::class)->assertSafeToSeed();

        DB::transaction(function (): void {
            $superAdmin = Admin::query()->where('email', 'demo.superadmin.01@vvm-demo.example.test')->first()
                ?? Admin::query()->first();

            $blocks = [
                ['demo-cta-band', 'Demo CTA Banner Block', SectionType::Cta, 'Ready to Shape Your Campaign', 'published'],
                ['demo-company-brief', 'Demo Agency Information Block', SectionType::Introduction, 'Studio Capabilities Overview', 'published'],
                ['demo-process-rail', 'Demo Shared Delivery Process', SectionType::WorkingProcess, 'Five-Stage Execution Framework', 'in_review'],
                ['demo-faq-module', 'Demo Shared FAQ Block', SectionType::Faqs, 'Common Campaign Questions', 'changes_requested'],
                ['demo-contact-strip', 'Demo Contact Strip Block', SectionType::CustomStructured, 'Reach Visual Vibe Media Desk', 'scheduled'],
            ];

            $publication = app(PublicationService::class);
            $graph = app(ContentGraphService::class);

            foreach ($blocks as $index => [$key, $name, $type, $heading, $workflowState]) {
                $existing = ReusableBlock::withTrashed()->where('block_key', $key)->first();
                if ($existing !== null) {
                    continue;
                }

                $block = ReusableBlock::create([
                    'name' => $name,
                    'block_key' => $key,
                    'block_type' => $type,
                    'heading' => $heading,
                    'body' => "Synthetic reusable block content for {$name}. Strictly non-production demo fixture.",
                    'content' => ['summary' => "Structured demonstration payload #{$index}."],
                    'configuration' => ['is_demo_fixture' => true, 'variant' => 'editorial'],
                ]);

                if ($superAdmin === null) {
                    continue;
                }

                $revision1 = ContentRevision::create([
                    'revisionable_type' => $block->getMorphClass(),
                    'revisionable_id' => $block->getKey(),
                    'version_number' => 1,
                    'snapshot' => $graph->captureSnapshot($block),
                    'change_summary' => 'Initial demo block revision',
                    'created_by_admin_id' => $superAdmin->getKey(),
                ]);

                if ($workflowState === 'published') {
                    $publication->publish($block, $superAdmin, $revision1, true);
                } elseif ($workflowState === 'in_review') {
                    ContentReview::create([
                        'reviewable_type' => $block->getMorphClass(),
                        'reviewable_id' => $block->getKey(),
                        'content_revision_id' => $revision1->getKey(),
                        'status' => ReviewStatus::Pending,
                        'submitted_by_admin_id' => $superAdmin->getKey(),
                        'submission_notes' => 'Demo revision awaiting review.',
                        'submitted_at' => now()->subHours(6),
                    ]);
                } elseif ($workflowState === 'changes_requested') {
                    ContentReview::create([
                        'reviewable_type' => $block->getMorphClass(),
                        'reviewable_id' => $block->getKey(),
                        'content_revision_id' => $revision1->getKey(),
                        'status' => ReviewStatus::ChangesRequested,
                        'submitted_by_admin_id' => $superAdmin->getKey(),
                        'reviewed_by_admin_id' => $superAdmin->getKey(),
                        'submission_notes' => 'Demo draft review.',
                        'review_notes' => 'Demo feedback: tighten secondary copy length.',
                        'submitted_at' => now()->subDays(2),
                        'reviewed_at' => now()->subDay(),
                    ]);
                } elseif ($workflowState === 'scheduled') {
                    $review = ContentReview::create([
                        'reviewable_type' => $block->getMorphClass(),
                        'reviewable_id' => $block->getKey(),
                        'content_revision_id' => $revision1->getKey(),
                        'status' => ReviewStatus::Approved,
                        'submitted_by_admin_id' => $superAdmin->getKey(),
                        'reviewed_by_admin_id' => $superAdmin->getKey(),
                        'submitted_at' => now()->subDays(1),
                        'reviewed_at' => now()->subHours(3),
                    ]);
                    PublicationSchedule::create([
                        'schedulable_type' => $block->getMorphClass(),
                        'schedulable_id' => $block->getKey(),
                        'content_revision_id' => $revision1->getKey(),
                        'content_review_id' => $review->getKey(),
                        'scheduled_for' => now()->addDays(7),
                        'timezone' => 'Asia/Kolkata',
                        'scheduled_by_admin_id' => $superAdmin->getKey(),
                        'status' => ScheduleStatus::Pending,
                    ]);
                }
            }
        });
    }
}
