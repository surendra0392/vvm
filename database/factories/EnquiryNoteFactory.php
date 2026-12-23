<?php

namespace Database\Factories;

use App\Models\Enquiry;
use App\Models\EnquiryNote;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EnquiryNote> */
class EnquiryNoteFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'enquiry_id' => Enquiry::factory(),
            'note' => 'Development-only fixture',
        ];
    }
}
