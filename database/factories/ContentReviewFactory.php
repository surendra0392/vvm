<?php

namespace Database\Factories;

use App\Enums\ReviewStatus;
use App\Models\Admin;
use App\Models\ContentReview;
use App\Models\ContentRevision;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ContentReview> */
class ContentReviewFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'reviewable_type' => (new Page)->getMorphClass(),
            'reviewable_id' => Page::factory(),
            'content_revision_id' => ContentRevision::factory(),
            'status' => ReviewStatus::Pending,
            'submitted_by_admin_id' => Admin::factory(),
            'submitted_at' => now()->subHour(),
            'submission_notes' => 'Submitted for editorial review.',
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (): array => [
            'status' => ReviewStatus::Approved,
            'reviewed_by_admin_id' => Admin::factory(),
            'reviewed_at' => now(),
            'review_notes' => 'Approved for publication.',
        ]);
    }

    public function changesRequested(): static
    {
        return $this->state(fn (): array => [
            'status' => ReviewStatus::ChangesRequested,
            'reviewed_by_admin_id' => Admin::factory(),
            'reviewed_at' => now(),
            'review_notes' => 'Refine lead heading clarity.',
        ]);
    }
}
