<?php

namespace Database\Seeders;

use App\Models\FaqCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class FaqCategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (['General', 'Services', 'Industries', 'Film Promotions', 'Project Enquiries'] as $index => $name) {
            FaqCategory::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'sort_order' => $index + 1]);
        }
    }
}
