<?php

namespace Tests\Feature\AdminCatalog;

use App\Models\Bike;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ProductTest extends AdminCatalogTestCase
{
    public function test_product_crud_with_compatibility_images_and_unique_sku(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $bikes = Bike::factory()->count(2)->create();
        $cat = ProductCategory::factory()->create();

        $this->actingAs($admin)->get('/admin/products')->assertOk();
        $this->actingAs($admin)->get('/admin/products/create')->assertOk();
        $data = ['name' => 'Brake Pad X', 'sku' => 'SKU-1', 'product_category_id' => $cat->id, 'price' => 800, 'discount_price' => 700, 'stock' => 10, 'low_stock_threshold' => 3, 'is_active' => 1,
            'compatible_bikes' => $bikes->pluck('id')->all(), 'images' => [UploadedFile::fake()->image('p1.jpg'), UploadedFile::fake()->image('p2.jpg')]];
        $this->actingAs($admin)->post('/admin/products', $data)->assertRedirect();
        $p = Product::where('sku', 'SKU-1')->firstOrFail();
        $this->assertCount(2, $p->compatibleBikes);
        $this->assertCount(2, $p->images);
        $this->assertNotNull($p->thumbnail);
        $this->actingAs($admin)->get(route('admin.products.edit', $p))->assertOk()->assertSee('Brake Pad X');

        $this->actingAs($admin)->post('/admin/products', ['name' => 'Dup', 'sku' => 'SKU-1', 'price' => 1, 'stock' => 1, 'low_stock_threshold' => 1])->assertSessionHasErrors('sku');

        $this->actingAs($admin)->put(route('admin.products.update', $p), ['name' => 'Brake Pad Y', 'sku' => 'SKU-1', 'price' => 900, 'stock' => 4, 'low_stock_threshold' => 3, 'compatible_bikes' => [$bikes[0]->id]])->assertRedirect();
        $p->refresh();
        $this->assertSame(4, $p->stock);
        $this->assertCount(1, $p->compatibleBikes);
        $this->assertDatabaseHas('inventory_transactions', ['inventoriable_type' => 'product', 'inventoriable_id' => $p->id, 'quantity' => -6]);

        $img = $p->images()->first();
        $this->actingAs($admin)->delete(route('admin.products.images.destroy', [$p, $img->id]))->assertRedirect();
        $this->assertDatabaseMissing('product_images', ['id' => $img->id]);

        $this->actingAs($admin)->get('/admin/products?q=Pad&stock=low')->assertOk();
        $this->actingAs($admin)->delete(route('admin.products.destroy', $p))->assertRedirect(route('admin.products.index'));
        $this->assertSoftDeleted('products', ['id' => $p->id]);
    }
}
