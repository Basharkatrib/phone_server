<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VipVendorFlowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_register_always_creates_standard_non_admin_non_vip_user(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Test Register User',
            'email' => 'newuser_' . uniqid() . '@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('user.isAdmin', false)
            ->assertJsonPath('user.is_vip', false);
    }

    public function test_non_vip_user_cannot_access_vendor_routes(): void
    {
        $user = User::factory()->create([
            'isAdmin' => false,
            'is_vip' => false,
            'userBalance' => 500,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/vendor/products')->assertStatus(403);
        $this->getJson('/api/vendor/orders')->assertStatus(403);
    }

    public function test_user_can_subscribe_to_vip_and_manage_products_and_receive_orders(): void
    {
        Storage::fake('public');

        $admin = User::where('isAdmin', true)->first() ?? User::factory()->create([
            'isAdmin' => true,
            'userBalance' => 10000,
        ]);
        $adminInitialBalance = (float) $admin->userBalance;

        $category = Category::first() ?? Category::create([
            'name' => 'Test Phones',
            'description' => 'Test',
        ]);

        $vendor = User::factory()->create([
            'name' => 'VIP Seller',
            'isAdmin' => false,
            'is_vip' => false,
            'userBalance' => 500,
        ]);

        // 1. Subscribe to VIP
        Sanctum::actingAs($vendor);
        $vipRes = $this->postJson('/api/vip/subscribe');
        $vipRes->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('user.is_vip', true);

        $vendor->refresh();
        $this->assertTrue((bool) $vendor->is_vip);
        $this->assertEquals(401.00, (float) $vendor->userBalance);

        // 2. VIP Vendor adds a product
        $productRes = $this->postJson('/api/vendor/products', [
            'name' => 'VIP Custom Phone ' . uniqid(),
            'description' => 'Flagship device from VIP vendor',
            'price' => 250,
            'discount' => 0,
            'stock_quantity' => 10,
            'brand' => 'CustomBrand',
            'category_id' => $category->id,
            'image' => UploadedFile::fake()->image('phone.jpg'),
        ]);
        $productRes->assertStatus(201);
        $vendorProductId = $productRes->json('id');

        // 3. Another VIP vendor cannot edit/delete this product
        $otherVip = User::factory()->create([
            'isAdmin' => false,
            'is_vip' => true,
            'userBalance' => 500,
        ]);
        Sanctum::actingAs($otherVip);
        $this->deleteJson("/api/vendor/products/{$vendorProductId}")->assertStatus(403);

        // 4. Admin creates a product too
        $adminProduct = Product::create([
            'user_id' => $admin->id,
            'name' => 'Admin Store Case ' . uniqid(),
            'description' => 'Admin product',
            'price' => 50,
            'stock_quantity' => 10,
            'brand' => 'StoreBrand',
            'category_id' => $category->id,
        ]);

        // 5. Buyer checks out both products in one order
        $buyer = User::factory()->create([
            'isAdmin' => false,
            'is_vip' => false,
            'userBalance' => 1000,
        ]);
        Sanctum::actingAs($buyer);
        $checkoutRes = $this->postJson('/api/chackout', [
            'cart_items' => [
                ['id' => $vendorProductId, 'quantity' => 2],
                ['id' => $adminProduct->id, 'quantity' => 1],
            ],
        ]);
        $checkoutRes->assertStatus(201);
        $orderId = $checkoutRes->json('data.id');

        // 6. VIP vendor sees ONLY their product in /api/vendor/orders
        Sanctum::actingAs($vendor);
        $vendorOrdersRes = $this->getJson('/api/vendor/orders');
        $vendorOrdersRes->assertStatus(200);
        $vendorOrders = $vendorOrdersRes->json('data');
        $foundOrder = collect($vendorOrders)->firstWhere('id', $orderId);
        $this->assertNotNull($foundOrder);
        $this->assertCount(1, $foundOrder['products']);
        $this->assertEquals($vendorProductId, $foundOrder['products'][0]['id']);
        $this->assertEquals(500.0, (float) $foundOrder['vendor_total']);

        // 7. Admin sees BOTH products in /api/admin/orders (General Orders)
        Sanctum::actingAs($admin);
        $adminOrdersRes = $this->getJson('/api/admin/orders');
        $adminOrdersRes->assertStatus(200);
        $adminOrder = collect($adminOrdersRes->json('data'))->firstWhere('id', $orderId);
        $this->assertNotNull($adminOrder);
        $this->assertCount(2, $adminOrder['products']);
    }

    public function test_vip_partner_can_create_own_category_and_add_products_to_it(): void
    {
        Storage::fake('public');

        $vendor = User::factory()->create([
            'name' => 'Category Partner',
            'isAdmin' => false,
            'is_vip' => true,
            'userBalance' => 500,
        ]);

        $otherVendor = User::factory()->create([
            'name' => 'Other Partner',
            'isAdmin' => false,
            'is_vip' => true,
            'userBalance' => 500,
        ]);

        Sanctum::actingAs($vendor);

        $catName = 'Partner Gaming ' . uniqid();
        $catRes = $this->postJson('/api/vendor/categories', [
            'name' => $catName,
            'description' => 'Partner custom category',
        ]);
        $catRes->assertStatus(201)->assertJsonPath('user_id', $vendor->id);
        $categoryId = $catRes->json('id');

        // Partner sees their category in /vendor/categories and /vendor/categories/names
        $this->getJson('/api/vendor/categories')
            ->assertStatus(200)
            ->assertJsonFragment(['id' => $categoryId]);

        $this->getJson('/api/vendor/categories/names')
            ->assertStatus(200)
            ->assertJsonFragment(['id' => $categoryId, 'name' => $catName]);

        // Partner adds a product inside their own category
        $prodRes = $this->postJson('/api/vendor/products', [
            'name' => 'Gaming Controller ' . uniqid(),
            'description' => 'Wireless controller',
            'price' => 75,
            'stock_quantity' => 5,
            'brand' => 'ProGame',
            'category_id' => $categoryId,
            'image' => UploadedFile::fake()->image('controller.jpg'),
        ]);
        $prodRes->assertStatus(201)->assertJsonPath('category_id', $categoryId);

        // Other partner cannot add a product to this partner's private category or delete/edit it
        Sanctum::actingAs($otherVendor);
        $this->postJson('/api/vendor/products', [
            'name' => 'Unauthorized Product ' . uniqid(),
            'description' => 'Should fail',
            'price' => 40,
            'stock_quantity' => 3,
            'brand' => 'X',
            'category_id' => $categoryId,
            'image' => UploadedFile::fake()->image('x.jpg'),
        ])->assertStatus(403);

        $this->deleteJson("/api/vendor/categories/{$categoryId}")->assertStatus(403);

        // Owner partner can update and delete their own category
        Sanctum::actingAs($vendor);
        $this->putJson("/api/vendor/categories/{$categoryId}", [
            'name' => $catName . ' Updated',
        ])->assertStatus(200);
        $this->deleteJson("/api/vendor/categories/{$categoryId}")->assertStatus(200);
    }
}
