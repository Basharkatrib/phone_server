<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductImagesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_vendor_can_store_multiple_images_and_change_the_cover(): void
    {
        Storage::fake('public');

        $vendor = User::factory()->create([
            'isAdmin' => false,
            'is_vip' => true,
            'userBalance' => 500,
        ]);

        $category = Category::create([
            'name' => 'Gallery Phones ' . uniqid(),
            'description' => 'Test',
            'user_id' => $vendor->id,
        ]);

        Sanctum::actingAs($vendor);

        $create = $this->post('/api/vendor/products', [
            'name' => 'Multi Photo Phone ' . uniqid(),
            'description' => 'Several angles',
            'price' => 300,
            'stock_quantity' => 4,
            'brand' => 'PhotoBrand',
            'category_id' => $category->id,
            'images' => [
                UploadedFile::fake()->image('front.jpg'),
                UploadedFile::fake()->image('back.jpg'),
                UploadedFile::fake()->image('side.jpg'),
            ],
        ]);

        $create->assertStatus(201);
        $productId = $create->json('id');
        $images = $create->json('images');
        $this->assertCount(3, $images);
        $this->assertNotEmpty($create->json('image'));
        $this->assertStringContainsString(basename(parse_url($images[0]['image'], PHP_URL_PATH)), $create->json('image'));

        $show = $this->getJson('/api/product/show/' . $productId);
        $show->assertStatus(200)->assertJsonCount(3, 'data.images');

        $removeId = $images[0]['id'];
        $newCoverId = $images[2]['id'];

        $update = $this->post('/api/vendor/products/' . $productId, [
            '_method' => 'PUT',
            'name' => $create->json('name'),
            'description' => 'Several angles',
            'price' => 300,
            'stock_quantity' => 4,
            'brand' => 'PhotoBrand',
            'category_id' => $category->id,
            'discount' => 0,
            'delete_image_ids' => [$removeId],
            'cover_image_id' => $newCoverId,
            'images' => [
                UploadedFile::fake()->image('extra.jpg'),
            ],
        ]);

        $update->assertStatus(200);
        $updatedImages = $update->json('images');
        $this->assertCount(3, $updatedImages);
        $this->assertFalse(collect($updatedImages)->contains(fn ($img) => $img['id'] === $removeId));
        $this->assertSame($updatedImages[0]['id'], $newCoverId);
        $this->assertStringContainsString(basename(parse_url($updatedImages[0]['image'], PHP_URL_PATH)), $update->json('image'));
    }
}
