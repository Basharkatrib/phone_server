<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $mobiles = Category::firstOrCreate(
            ['name' => 'Mobile Phones'],
            [
                'description' => 'Explore the newest smartphones and devices from top global brands.',
                'image' => 'myphotocategories/categoryphone.jpg',
            ]
        );

        $accessories = Category::firstOrCreate(
            ['name' => 'Mobile Accessories'],
            [
                'description' => 'Includes wired and wireless headphones, earphones, power banks, chargers, and protective cases.',
                'image' => 'myphotocategories/mobile_accessories.jpg',
            ]
        );

        // Subcategories under Mobile Phones
        foreach (['iPhone', 'Samsung'] as $subName) {
            Category::firstOrCreate(
                ['name' => $subName],
                [
                    'parent_id' => $mobiles->id,
                    'description' => "{$subName} smartphones and flagship devices.",
                ]
            );
        }

        // Subcategories under Mobile Accessories
        foreach (['Chargers', 'Cases & Covers'] as $subName) {
            Category::firstOrCreate(
                ['name' => $subName],
                [
                    'parent_id' => $accessories->id,
                    'description' => "High-quality {$subName} for your mobile devices.",
                ]
            );
        }
    }
}
