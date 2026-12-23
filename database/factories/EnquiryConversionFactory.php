<?php

namespace Database\Factories;

use App\Models\Admin;
use App\Models\Client;
use App\Models\Enquiry;
use App\Models\EnquiryConversion;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EnquiryConversion> */
class EnquiryConversionFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'enquiry_id' => Enquiry::factory(),
            'client_id' => Client::factory(),
            'film_campaign_id' => null,
            'converted_by_admin_id' => Admin::factory(),
            'notes' => 'Converted from qualified CRM lead.',
            'converted_at' => now(),
        ];
    }
}
