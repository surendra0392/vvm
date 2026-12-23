<?php

namespace Database\Factories;

use App\Models\Enquiry;
use App\Models\EnquiryCommunication;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EnquiryCommunication> */
class EnquiryCommunicationFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'enquiry_id' => Enquiry::factory(),
            'channel' => 'email',
            'direction' => 'outbound',
            'summary' => 'Development-only fixture',
            'occurred_at' => now(),
        ];
    }
}
