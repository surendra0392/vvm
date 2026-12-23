<?php

namespace Database\Factories;

use App\Models\Enquiry;
use App\Models\FilmEnquiryDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FilmEnquiryDetail> */
class FilmEnquiryDetailFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'enquiry_id' => Enquiry::factory()->filmPromotion(),
        ];
    }
}
