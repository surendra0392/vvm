<?php

namespace Database\Seeders;

use App\Models\Industry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class IndustrySeeder extends Seeder
{
    public const array INDUSTRIES = [
        'Film & Entertainment', 'Real Estate', 'Fashion & Lifestyle',
        'Food & Hospitality', 'Corporate & Business', 'Consumer Brands',
    ];

    public function run(): void
    {
        foreach (self::INDUSTRIES as $index => $name) {
            Industry::withTrashed()->firstOrCreate(['slug' => Str::slug(str_replace('&', '', $name))], [
                'name' => $name,
                'template_key' => 'industry-detail',
                'sort_order' => $index + 1,
            ]);
        }
    }
}
