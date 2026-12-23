<?php

namespace Database\Factories;

use App\Models\Enquiry;
use App\Models\EnquiryAssignmentHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EnquiryAssignmentHistory> */
class EnquiryAssignmentHistoryFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'enquiry_id' => Enquiry::factory(),
        ];
    }
}
