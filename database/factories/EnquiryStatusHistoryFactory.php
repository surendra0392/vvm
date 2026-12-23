<?php

namespace Database\Factories;

use App\Models\Enquiry;
use App\Models\EnquiryStatusHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EnquiryStatusHistory> */
class EnquiryStatusHistoryFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'enquiry_id' => Enquiry::factory(),
            'new_status' => 'qualified',
        ];
    }
}
