<?php

namespace Database\Factories;

use App\Enums\ProposalStatus;
use App\Models\Admin;
use App\Models\Enquiry;
use App\Models\EnquiryProposal;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EnquiryProposal> */
class EnquiryProposalFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'enquiry_id' => Enquiry::factory(),
            'proposal_reference' => 'PROP-'.fake()->unique()->numberBetween(10000, 99999),
            'title' => 'Synthetic Integrated Campaign Proposal',
            'summary' => 'Synthetic scope & milestone proposal outline.',
            'amount' => '150000.00',
            'currency' => 'INR',
            'status' => ProposalStatus::Draft,
            'valid_until' => now()->addDays(30)->toDateString(),
            'created_by_admin_id' => Admin::factory(),
        ];
    }

    public function sent(): static
    {
        return $this->state(fn (): array => [
            'status' => ProposalStatus::Sent,
            'sent_at' => now()->subDay(),
        ]);
    }
}
