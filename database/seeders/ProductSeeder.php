<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
//use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class ProductSeeder extends Seeder
{
    /**
     * تشغيل بيانات الهواتف الذكية التجريبية.
     */
    public function run(): void
    {
        // Get admin user to assign products to
        $adminUser = \App\Models\User::where('isAdmin', true)->first();
        $userId = $adminUser ? $adminUser->id : 1;

$phones = [
    [
        'category_id' => 1,
        'name' => 'iPhone 15 Pro Max (Natural Titanium)',
        'description' => '6.7-inch Super Retina XDR display, powerful A17 Pro chip, 256GB storage, and a professional camera system with 5x optical zoom.',
        'price' => 1199.00,
        'discount' => 1149.00,
        'image' => 'myphotoproducts/iphone15pro.jpg',
        'stock_quantity' => 25,
        'brand' => 'Apple',
    ],
    [
        'category_id' => 1,
        'name' => 'Samsung Galaxy S24 Ultra',
        'description' => 'Dynamic AMOLED 2X display with a 120Hz refresh rate, Snapdragon 8 Gen 3 processor, built-in S Pen, 200MP camera, and Galaxy AI features.',
        'price' => 1299.00,
        'discount' => 1199.00,
        'image' => 'myphotoproducts/s24ultra.jpg',
        'stock_quantity' => 20,
        'brand' => 'Samsung',
    ],
    [
        'category_id' => 1,
        'name' => 'Google Pixel 8 Pro',
        'description' => 'Google flagship smartphone featuring the Tensor G3 processor, an ultra-bright display, advanced AI-powered photo processing, and 12GB of RAM.',
        'price' => 999.00,
        'discount' => null,
        'image' => 'myphotoproducts/pixel8pro.png',
        'stock_quantity' => 15,
        'brand' => 'Google',
    ],
    [
        'category_id' => 1,
        'name' => 'Xiaomi 14 Ultra',
        'description' => 'Xiaomi flagship smartphone with professional Leica lenses, a powerful processor, 90W fast wired charging, and a premium eco-friendly leather design.',
        'price' => 1099.00,
        'discount' => 1049.00,
        'image' => 'myphotoproducts/xiaomi14.jpg',
        'stock_quantity' => 12,
        'brand' => 'Xiaomi',
    ],
    [
        'category_id' => 1,
        'name' => 'OnePlus 12',
        'description' => 'A flagship killer featuring a stunning 2K display, powerful processor, massive 5400mAh battery, and 100W fast charging.',
        'price' => 799.00,
        'discount' => 749.00,
        'image' => 'myphotoproducts/oneplus12.jpg',
        'stock_quantity' => 35,
        'brand' => 'OnePlus',
    ],
    [
        'category_id' => 1,
        'name' => 'Samsung Galaxy A55 5G',
        'description' => 'An excellent mid-range Samsung smartphone with a high-quality AMOLED display, IP67 water and dust resistance, and a 50MP triple rear camera system.',
        'price' => 420.00,
        'discount' => 399.00,
        'image' => 'myphotoproducts/samsung_a55.jpg',
        'stock_quantity' => 50,
        'brand' => 'Samsung',
    ],
    [
        'category_id' => 1,
        'name' => 'iPhone 13 128GB',
        'description' => '6.1-inch Super Retina XDR display, A15 Bionic chip, advanced dual-camera system, and excellent all-day battery life.',
        'price' => 599.00,
        'discount' => null,
        'image' => 'myphotoproducts/iphone13.png',
        'stock_quantity' => 18,
        'brand' => 'Apple',
    ],
             [
                'name' => 'Samsung 25W Fast Charger',
                'description' => 'Original Samsung 25W USB-C fast charger with adaptive fast charging.',
                 'image' => 'myphotoproducts/charger_25w.jpg',
                'price' => 15.99,
               'discount' => 10,
               'stock_quantity' => 50,
               'brand' => 'Samsung',
               'category_id' => 2,
               ],
               [
              'name' => 'Original Type-C Cable',
              'description' => 'Durable 1-meter USB Type-C charging and data cable.',
        'image' => 'myphotoproducts/typec_cable.jpg',
        'price' => 5.99,
        'discount' => 0,
         'stock_quantity' => 120,
        'brand' => 'Samsung',
        'category_id' => 2,
    ],
    [
        'name' => 'TWS Bluetooth Earbuds',
        'description' => 'Wireless Bluetooth earbuds with noise reduction and charging case.',
        'image' => 'myphotoproducts/tws_earbuds.jpg',
        'price' => 24.99,
        'discount' => 15,
        'stock_quantity'=> 35,
        'brand' => 'Lenovo',
        'category_id' => 2,
    ],
    [
        'name' => '10000mAh Power Bank',
        'description' => 'Portable power bank with dual USB outputs and fast charging support.',
        'image' => 'myphotoproducts/powerbank_10000.jpg',
        'price' => 29.99,
        'discount' => 20,
         'stock_quantity' => 40,
        'brand' => 'Anker',
        'category_id' => 2,
    ],
    [
        'name' => 'Car Phone Holder',
        'description' => 'Universal dashboard and air vent phone holder for all smartphones.',
        'image' => 'myphotoproducts/car_holder.jpg',
        'price' => 9.99,
        'discount' => 5,
         'stock_quantity' => 60,
        'brand' => 'Baseus',
        'category_id' => 2,
    ],

        ];

        // حقن مصفوفة الهواتف داخل الجدول
        foreach ($phones as $phone) {
            $phone['user_id'] = $userId;
            Product::create($phone);
        }

        // Assign existing products without user_id to admin
        $existingProducts = Product::whereNull('user_id')->get();
        foreach ($existingProducts as $product) {
            $product->user_id = $userId;
            $product->save();
        }
    }
}
