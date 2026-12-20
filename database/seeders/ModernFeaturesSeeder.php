<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Specification;
use App\Models\SpecificationValue;
use App\Models\User;
use Illuminate\Database\Seeder;

class ModernFeaturesSeeder extends Seeder
{
    public function run(): void
    {
        $specs = [
            ['name' => 'RAM', 'slug' => 'ram', 'type' => 'select', 'unit' => 'GB', 'sort_order' => 1],
            ['name' => 'Storage', 'slug' => 'storage', 'type' => 'select', 'unit' => 'GB', 'sort_order' => 2],
            ['name' => 'Screen Size', 'slug' => 'screen-size', 'type' => 'text', 'unit' => 'inch', 'sort_order' => 3],
            ['name' => 'Battery', 'slug' => 'battery', 'type' => 'number', 'unit' => 'mAh', 'sort_order' => 4],
        ];

        $specModels = [];
        foreach ($specs as $spec) {
            $specModels[$spec['slug']] = Specification::firstOrCreate(
                ['slug' => $spec['slug']],
                $spec
            );
        }

        $user = User::first();
        $products = Product::all();

        foreach ($products as $product) {
            if ($product->variants()->count() === 0) {
                ProductVariant::create([
                    'product_id' => $product->id,
                    'sku' => 'SKU-' . $product->id . '-BLK-128',
                    'color' => 'Black',
                    'color_hex' => '#111827',
                    'storage' => '128GB',
                    'ram' => '8GB',
                    'price' => $product->price,
                    'discount' => $product->discount,
                    'stock_quantity' => (int) $product->stock_quantity,
                    'is_default' => true,
                ]);

                ProductVariant::create([
                    'product_id' => $product->id,
                    'sku' => 'SKU-' . $product->id . '-SLV-256',
                    'color' => 'Silver',
                    'color_hex' => '#D1D5DB',
                    'storage' => '256GB',
                    'ram' => '12GB',
                    'price' => (float) $product->price + 100,
                    'discount' => $product->discount ? (float) $product->discount + 100 : null,
                    'stock_quantity' => max(5, (int) $product->stock_quantity),
                    'is_default' => false,
                ]);
            }

            if ($product->specificationValues()->count() === 0) {
                SpecificationValue::create([
                    'product_id' => $product->id,
                    'specification_id' => $specModels['ram']->id,
                    'value' => '8',
                ]);
                SpecificationValue::create([
                    'product_id' => $product->id,
                    'specification_id' => $specModels['storage']->id,
                    'value' => '128',
                ]);
            }

            if ($user && $product->reviews()->count() === 0) {
                Review::create([
                    'user_id' => $user->id,
                    'product_id' => $product->id,
                    'rating' => 5,
                    'comment' => 'Great quality and fast delivery!',
                    'is_approved' => true,
                ]);
            }
        }
    }
}
