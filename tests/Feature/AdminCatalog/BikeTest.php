<?php

namespace Tests\Feature\AdminCatalog;

use App\Models\Bike;
use App\Models\BikeCategory;
use App\Models\Brand;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class BikeTest extends AdminCatalogTestCase
{
    private function payload(array $over = []): array
    {
        return array_merge([
            'brand_id' => Brand::factory()->create()->id,
            'bike_category_id' => BikeCategory::factory()->create()->id,
            'name' => 'Test Racer 300', 'condition' => 'new', 'price' => 500000, 'stock' => 3,
            'is_active' => 1, 'colors' => ['Red', 'Black'],
            'specs' => [['group' => 'Engine', 'key' => 'Cylinders', 'value' => '2'], ['group' => '', 'key' => '', 'value' => '']],
        ], $over);
    }

    public function test_pages_render_and_list_filters(): void
    {
        $admin = $this->admin();
        $bike = Bike::factory()->create(['name' => 'Findable Bike']);
        $this->actingAs($admin)->get('/admin/bikes')->assertOk()->assertSee('Findable Bike');
        $this->actingAs($admin)->get('/admin/bikes?q=Findable&condition=new&stock=in&status=active')->assertOk();
        $this->actingAs($admin)->get('/admin/bikes?q=nomatchxyz')->assertOk()->assertSee('No bikes match');
        $this->actingAs($admin)->get('/admin/bikes/create')->assertOk();
        $this->actingAs($admin)->get(route('admin.bikes.edit', $bike))->assertOk()->assertSee('Findable Bike');
    }

    public function test_create_with_images_specs_and_audit(): void
    {
        Storage::fake('public');
        $res = $this->actingAs($this->admin())->post('/admin/bikes', $this->payload([
            'thumbnail' => UploadedFile::fake()->image('t.jpg', 600, 400),
            'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
        ]));
        $bike = Bike::where('name', 'Test Racer 300')->firstOrFail();
        $res->assertRedirect(route('admin.bikes.edit', $bike));
        $this->assertSame('test-racer-300', $bike->slug);
        $this->assertSame(['Red', 'Black'], $bike->colors);
        $this->assertCount(1, $bike->specifications);
        $this->assertCount(2, $bike->images);
        Storage::disk('public')->assertExists($bike->thumbnail);
        foreach ($bike->images as $i) {
            Storage::disk('public')->assertExists($i->path);
        }
        $this->assertDatabaseHas('audit_logs', ['action' => 'created', 'subject_type' => 'bike', 'subject_id' => $bike->id]);
    }

    public function test_validation_errors_and_bad_upload(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/bikes', ['name' => ''])->assertSessionHasErrors(['name', 'brand_id', 'price', 'stock', 'condition']);
        $this->actingAs($admin)->post('/admin/bikes', $this->payload(['discount_price' => 600000]))->assertSessionHasErrors('discount_price');
        $this->actingAs($admin)->post('/admin/bikes', $this->payload(['images' => [UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]]))->assertSessionHasErrors('images.0');
        $this->assertDatabaseCount('bikes', 0);
    }

    public function test_update_adjusts_stock_via_ledger_and_deletes_image_and_soft_deletes(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/bikes', $this->payload(['images' => [UploadedFile::fake()->image('a.jpg')]]));
        $bike = Bike::firstOrFail();
        $image = $bike->images()->first();

        $this->actingAs($admin)->put(route('admin.bikes.update', $bike), $this->payload(['brand_id' => $bike->brand_id, 'name' => 'Renamed', 'stock' => 8, 'specs' => []]))
            ->assertRedirect();
        $bike->refresh();
        $this->assertSame('Renamed', $bike->name);
        $this->assertSame(8, $bike->stock);
        $this->assertDatabaseHas('inventory_transactions', ['inventoriable_type' => 'bike', 'inventoriable_id' => $bike->id, 'quantity' => 5, 'balance_after' => 8]);
        $this->assertCount(0, $bike->specifications);

        $this->actingAs($admin)->delete(route('admin.bikes.images.destroy', [$bike, $image->id]))->assertRedirect();
        $this->assertDatabaseMissing('bike_images', ['id' => $image->id]);
        Storage::disk('public')->assertMissing($image->path);

        $this->actingAs($admin)->delete(route('admin.bikes.destroy', $bike))->assertRedirect(route('admin.bikes.index'));
        $this->assertSoftDeleted('bikes', ['id' => $bike->id]);
    }
}
