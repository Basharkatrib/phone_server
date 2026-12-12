<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
              [
                'name' => 'Mobile Phones',
                'description' => 'Explore the newest smartphones and devices from top global brands.',
                'image' => 'myphotocategories/categoryphone.jpg',
                'created_at' => now(),
                'updated_at' => now(),
            ],
              [
                'name' => 'Mobile Accessories',
                'description' => 'Includes wired and wireless headphones, earphones, power banks, replacement batteries, and protective cases.',
                'image' => 'myphotocategories/mobile_accessories.jpg',
                'created_at' => now(),
                'updated_at' => now(),
            ],
              ];

        // إدخال البيانات في جدول الأقسام
        DB::table('categories')->insert($categories);
    }
}
