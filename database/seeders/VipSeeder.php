<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class VipSeeder extends Seeder
{
    /**
     * يبني رابط صورة Unsplash من معرّف الصورة فقط.
     * لتغيير أي صورة: بدّل المعرّف داخل المصفوفات بالأسفل.
     */
    private function img(string $id, int $w = 900): string
    {
        return "https://images.unsplash.com/photo-{$id}?auto=format&fit=crop&w={$w}&q=80";
    }

    public function run(): void
    {
        // ===== 1) حساب الـ VIP =====
        $vip = User::updateOrCreate(
            ['email' => 'vip@gmail.com'],
            [
                'name'        => 'VIP Store',
                'password'    => Hash::make('Vip12345'),
                'isAdmin'     => false,
                'is_vip'      => true,
                'userBalance' => 5000,
            ]
        );

        // ===== 2) الأصناف + المنتجات + الصور =====
        $catalog = [
            [
                'name' => 'Laptops',
                'description' => 'Powerful laptops for work, study, gaming and creative projects.',
                'image' => '1496181133206-80ce9b88a853',
                'products' => [
                    [
                        'name' => 'UltraBook Pro 14',
                        'description' => '14-inch laptop with a sharp 2.8K display, 16GB RAM, 512GB SSD and all-day battery life.',
                        'price' => 1299.00,
                        'stock_quantity' => 15,
                        'brand' => 'Apple',
                        'images' => ['1517336714731-489689fd1ca8', '1525547719571-a2d4ac8945e2', '1531297484001-80022131f5a1'],
                    ],
                    [
                        'name' => 'Slim Work Laptop 15',
                        'description' => 'Lightweight 15.6-inch laptop with a fast processor, backlit keyboard and 1TB storage.',
                        'price' => 849.00,
                        'stock_quantity' => 22,
                        'brand' => 'Dell',
                        'images' => ['1588872657578-7efd1f1555ed', '1593642632823-8f785ba67e45', '1498050108023-c5249f4df085'],
                    ],
                    [
                        'name' => 'Creator Laptop 16',
                        'description' => '16-inch creator laptop with a dedicated GPU, color-accurate display and 32GB RAM.',
                        'price' => 1799.00,
                        'stock_quantity' => 8,
                        'brand' => 'Asus',
                        'images' => ['1496181133206-80ce9b88a853', '1531297484001-80022131f5a1', '1525547719571-a2d4ac8945e2'],
                    ],
                ],
            ],
            [
                'name' => 'Headphones',
                'description' => 'Over-ear and in-ear headphones with rich sound and active noise cancelling.',
                'image' => '1505740420928-5e560c06d30e',
                'products' => [
                    [
                        'name' => 'Studio Wireless Headphones',
                        'description' => 'Over-ear Bluetooth headphones with active noise cancelling and 40 hours of battery.',
                        'price' => 249.00,
                        'stock_quantity' => 30,
                        'brand' => 'Sony',
                        'images' => ['1505740420928-5e560c06d30e', '1583394838336-acd977736f90', '1546435770-a3e426bf472b'],
                    ],
                    [
                        'name' => 'Pro True Wireless Earbuds',
                        'description' => 'Compact earbuds with deep bass, transparency mode and a wireless charging case.',
                        'price' => 129.00,
                        'stock_quantity' => 45,
                        'brand' => 'Apple',
                        'images' => ['1590658268037-6bf12165a8df', '1606220588913-b3aacb4d2f46', '1608043152269-423dbba4e7e1'],
                    ],
                    [
                        'name' => 'Gaming Headset X',
                        'description' => 'Comfortable gaming headset with surround sound and a detachable noise-cancelling mic.',
                        'price' => 89.00,
                        'stock_quantity' => 25,
                        'brand' => 'Razer',
                        'images' => ['1484704849700-f032a568e944', '1572569511254-d8f925fe2cbb', '1583394838336-acd977736f90'],
                    ],
                ],
            ],
            [
                'name' => 'Smartwatches',
                'description' => 'Smartwatches and fitness trackers with health monitoring and GPS.',
                'image' => '1523275335684-37898b6baf30',
                'products' => [
                    [
                        'name' => 'Active Watch Series 9',
                        'description' => 'Always-on display, heart-rate and sleep tracking, GPS and water resistance.',
                        'price' => 399.00,
                        'stock_quantity' => 28,
                        'brand' => 'Apple',
                        'images' => ['1546868871-7041f2a55e12', '1508685096489-7aacd43bd3b1', '1579586337278-3befd40fd17a'],
                    ],
                    [
                        'name' => 'Fit Band Pro',
                        'description' => 'Slim fitness band with 14-day battery, step counter and 100+ workout modes.',
                        'price' => 59.00,
                        'stock_quantity' => 60,
                        'brand' => 'Xiaomi',
                        'images' => ['1575311373937-040b8e1fd5b6', '1551816230-ef5deaed4a26', '1434493789847-2f02dc6ca35d'],
                    ],
                    [
                        'name' => 'Classic Smart Watch',
                        'description' => 'Stainless steel smartwatch with a round AMOLED display and leather strap.',
                        'price' => 219.00,
                        'stock_quantity' => 18,
                        'brand' => 'Samsung',
                        'images' => ['1523275335684-37898b6baf30', '1544117519-31a4b719223d', '1617043786394-f977fa12eddf'],
                    ],
                ],
            ],
            [
                'name' => 'Cameras',
                'description' => 'Mirrorless and DSLR cameras for photographers and content creators.',
                'image' => '1516035069371-29a1b244cc32',
                'products' => [
                    [
                        'name' => 'Mirrorless Camera A7',
                        'description' => '24MP full-frame mirrorless camera with 4K video and fast autofocus.',
                        'price' => 1899.00,
                        'stock_quantity' => 6,
                        'brand' => 'Sony',
                        'images' => ['1516035069371-29a1b244cc32', '1502920917128-1aa500764cbd', '1526170375885-4d8ecf77b99f'],
                    ],
                    [
                        'name' => 'DSLR Camera D500',
                        'description' => 'Reliable DSLR with 20MP sensor, optical viewfinder and an 18-55mm kit lens.',
                        'price' => 749.00,
                        'stock_quantity' => 12,
                        'brand' => 'Canon',
                        'images' => ['1510127034890-ba27508e9f1c', '1606983340126-99ab4feaa64a', '1495707902641-75cac588d2e9'],
                    ],
                    [
                        'name' => 'Vlogging Camera Z',
                        'description' => 'Compact vlogging camera with flip screen, built-in stabilization and 4K recording.',
                        'price' => 559.00,
                        'stock_quantity' => 14,
                        'brand' => 'Nikon',
                        'images' => ['1452780212940-6f5c0d14d848', '1617005082133-548c4dd27f35', '1581591524425-c7e0978865fc'],
                    ],
                ],
            ],
        ];

        foreach ($catalog as $cat) {
            $categoryId = DB::table('categories')->insertGetId([
                'user_id'     => $vip->id,
                'name'        => $cat['name'],
                'description' => $cat['description'],
                'image'       => $this->img($cat['image'], 800),
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            foreach ($cat['products'] as $p) {
                $images = array_map(fn ($id) => $this->img($id), $p['images']);

                $product = Product::create([
                    'user_id'        => $vip->id,
                    'category_id'    => $categoryId,
                    'name'           => $p['name'],
                    'description'    => $p['description'],
                    'price'          => $p['price'],
                    'discount'       => null,
                    'image'          => $images[0], // الصورة الرئيسية
                    'stock_quantity' => $p['stock_quantity'],
                    'brand'          => $p['brand'],
                ]);

                // ثلاث صور لكل منتج
                foreach ($images as $i => $url) {
                    DB::table('product_images')->insert([
                        'product_id' => $product->id,
                        'path'       => $url,
                        'sort_order' => $i,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }
}