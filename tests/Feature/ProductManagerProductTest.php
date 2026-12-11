<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductManagerProductTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_admin_can_access_create_product_page(): void
    {
        $admin = User::where('email', 'superadmin@shopcalm.com')->first();
        if (!$admin) {
            $admin = User::factory()->create(['role_id' => User::ROLE_SUPER_ADMIN, 'email' => 'superadmin@shopcalm.com']);
        }

        $response = $this->actingAs($admin, 'admin')->get('https://hub.localhost/admin/products/create');
        $response->assertStatus(200);
    }

    public function test_admin_can_create_product_with_initial_stock(): void
    {
        $admin = User::where('email', 'superadmin@shopcalm.com')->first();
        if (!$admin) {
            $admin = User::factory()->create(['role_id' => User::ROLE_SUPER_ADMIN, 'email' => 'superadmin@shopcalm.com']);
        }

        $category = Category::first() ?? Category::create(['name' => 'Tech', 'slug' => 'tech', 'status' => 'Active']);
        $brand = Brand::first() ?? Brand::create(['name' => 'Sony', 'slug' => 'sony', 'category_id' => $category->id, 'status' => true]);

        $image = UploadedFile::fake()->create('product.jpg', 100, 'image/jpeg');

        $sku = 'TEST-' . uniqid();
        $response = $this->actingAs($admin, 'admin')->post('https://hub.localhost/admin/products', [
            'name' => 'Automated Test Headset',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'sku' => $sku,
            'cost_price' => 1200.00,
            'price' => 1999.00,
            'stock' => 25,
            'short_description' => 'Test short description',
            'description' => 'Detailed product description test',
            'main_image' => $image,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('products', [
            'sku' => $sku,
            'stock' => 25,
        ]);
    }
}
