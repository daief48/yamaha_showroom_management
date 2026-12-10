<?php

namespace Tests\Feature\AdminCatalog;

use App\Models\Bike;
use App\Models\BikeCategory;
use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class TaxonomyTest extends AdminCatalogTestCase
{
    public function test_brand_crud_and_delete_protection(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/brands')->assertOk();
        $this->actingAs($admin)->get('/admin/brands/create')->assertOk();
        $this->actingAs($admin)->post('/admin/brands', ['name' => 'Yamaha X', 'country' => 'Japan', 'is_active' => 1, 'logo' => UploadedFile::fake()->image('l.png')])->assertRedirect(route('admin.brands.index'));
        $brand = Brand::where('name', 'Yamaha X')->firstOrFail();
        Storage::disk('public')->assertExists($brand->logo);
        $this->actingAs($admin)->get(route('admin.brands.edit', $brand))->assertOk();
        $this->actingAs($admin)->put(route('admin.brands.update', $brand), ['name' => 'Yamaha Y', 'is_active' => 1])->assertRedirect();
        $this->assertSame('Yamaha Y', $brand->fresh()->name);
        $this->actingAs($admin)->post('/admin/brands', ['name' => 'Yamaha Y'])->assertSessionHasErrors('name');

        Bike::factory()->create(['brand_id' => $brand->id]);
        $this->actingAs($admin)->delete(route('admin.brands.destroy', $brand))->assertSessionHas('error');
        $this->assertDatabaseHas('brands', ['id' => $brand->id]);

        $free = Brand::factory()->create();
        $this->actingAs($admin)->delete(route('admin.brands.destroy', $free))->assertSessionHas('success');
        $this->assertDatabaseMissing('brands', ['id' => $free->id]);
    }

    public function test_bike_category_crud_and_protection(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/bike-categories')->assertOk();
        $this->actingAs($admin)->get('/admin/bike-categories/create')->assertOk();
        $this->actingAs($admin)->post('/admin/bike-categories', ['name' => 'Hyper', 'is_active' => 1])->assertRedirect(route('admin.bike-categories.index'));
        $cat = BikeCategory::where('name', 'Hyper')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.bike-categories.edit', $cat))->assertOk();
        $this->actingAs($admin)->put(route('admin.bike-categories.update', $cat), ['name' => 'Hyper2', 'sort' => 3])->assertRedirect();
        $this->assertSame(3, $cat->fresh()->sort);
        Bike::factory()->create(['bike_category_id' => $cat->id]);
        $this->actingAs($admin)->delete(route('admin.bike-categories.destroy', $cat))->assertSessionHas('error');
        Bike::query()->forceDelete();
        $this->actingAs($admin)->delete(route('admin.bike-categories.destroy', $cat))->assertSessionHas('success');
    }

    public function test_product_category_nesting_cycle_and_protection(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/product-categories/create')->assertOk();
        $this->actingAs($admin)->post('/admin/product-categories', ['name' => 'Brakes', 'is_active' => 1])->assertRedirect();
        $parent = ProductCategory::where('name', 'Brakes')->firstOrFail();
        $this->actingAs($admin)->post('/admin/product-categories', ['name' => 'Pads', 'parent_id' => $parent->id])->assertRedirect();
        $child = ProductCategory::where('name', 'Pads')->firstOrFail();
        $this->assertSame($parent->id, $child->parent_id);
        $this->actingAs($admin)->get('/admin/product-categories')->assertOk()->assertSee('Pads');
        $this->actingAs($admin)->get(route('admin.product-categories.edit', $parent))->assertOk();

        $this->actingAs($admin)->put(route('admin.product-categories.update', $parent), ['name' => 'Brakes', 'parent_id' => $child->id])->assertSessionHasErrors('parent_id');
        $this->actingAs($admin)->delete(route('admin.product-categories.destroy', $parent))->assertSessionHas('error');
        Product::factory()->create(['product_category_id' => $child->id]);
        $this->actingAs($admin)->delete(route('admin.product-categories.destroy', $child))->assertSessionHas('error');
    }
}
