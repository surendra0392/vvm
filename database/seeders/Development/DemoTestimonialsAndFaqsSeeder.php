<?php

namespace Database\Seeders\Development;

use App\Enums\ApprovalStatus;
use App\Enums\PublicationStatus;
use App\Models\Client;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\PortfolioProject;
use App\Models\Testimonial;
use App\Services\Database\DemoSeedingGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds 18 synthetic testimonials (covering approval & publication states)
 * and 10 synthetic draft FAQs across existing categories.
 */
class DemoTestimonialsAndFaqsSeeder extends Seeder
{
    public function run(): void
    {
        app(DemoSeedingGuard::class)->assertSafeToSeed();

        DB::transaction(function (): void {
            $clients = Client::query()->where('slug', 'like', 'demo-client-%')->orderBy('id')->get()->values();
            $projects = PortfolioProject::query()->where('slug', 'like', 'demo-project-%')->orderBy('id')->get()->values();

            for ($i = 1; $i <= 18; $i++) {
                $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                $authorName = "Demo Testimonial Author {$num}";

                if (Testimonial::withTrashed()->where('author_name', $authorName)->exists()) {
                    continue;
                }

                $client = $i % 3 !== 0 && $clients->isNotEmpty() ? $clients->get(($i - 1) % $clients->count()) : null;
                $project = $i % 2 === 0 && $projects->isNotEmpty() ? $projects->get(($i - 1) % $projects->count()) : null;

                $approval = match (true) {
                    $i <= 10 => ApprovalStatus::Approved,
                    $i <= 14 => ApprovalStatus::Pending,
                    default => ApprovalStatus::Rejected,
                };

                Testimonial::create([
                    'client_id' => $client?->getKey(),
                    'portfolio_project_id' => $project?->getKey(),
                    'author_name' => $authorName,
                    'author_designation' => ['Brand Director', 'Marketing Lead', 'Producer', 'Founder'][($i - 1) % 4],
                    'organization_name' => $client !== null ? $client->name : "Demo Studio Group {$num}",
                    'testimonial' => "Synthetic demonstration testimonial {$num} validating quote formatting, approval checks, and consent safeguards.",
                    'rating' => null,
                    'source_url' => "https://demo-testimonial-{$num}.example.test",
                    'approval_status' => $approval,
                    'publication_permission_at' => $approval === ApprovalStatus::Approved ? now()->subDays(5) : null,
                    'is_featured' => $i <= 6,
                    'status' => $i >= 16 ? PublicationStatus::Archived : PublicationStatus::Draft,
                    'sort_order' => 100 + $i,
                ]);
            }

            $categories = FaqCategory::query()->orderBy('sort_order')->get()->values();
            if ($categories->isNotEmpty()) {
                for ($j = 1; $j <= 10; $j++) {
                    $num = str_pad((string) $j, 2, '0', STR_PAD_LEFT);
                    $question = "Demo FAQ {$num}: How are demonstration datasets isolated from live brand workflows?";
                    if (Faq::withTrashed()->where('question', $question)->exists()) {
                        continue;
                    }

                    $cat = $categories->get(($j - 1) % $categories->count());
                    Faq::create([
                        'faq_category_id' => $cat?->getKey(),
                        'question' => $question,
                        'answer' => "Synthetic FAQ fixture {$num} created strictly inside Layer 2 demonstration seeding.",
                        'status' => PublicationStatus::Draft,
                        'is_featured' => false,
                        'sort_order' => 200 + $j,
                    ]);
                }
            }
        });
    }
}
