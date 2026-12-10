<?php

namespace Tests\Feature\AdminCatalog;

use App\Models\Bike;
use App\Models\Product;

class InventoryTest extends AdminCatalogTestCase
{
    public function test_pages_render_and_adjustments_write_ledger(): void
    {
        $admin = $this->admin();
        $p = Product::factory()->create(['stock' => 10, 'low_stock_threshold' => 5]);
        $bike = Bike::factory()->create(['stock' => 2]);

        $this->actingAs($admin)->get('/admin/inventory')->assertOk()->assertSee($p->name);
        $this->actingAs($admin)->get('/admin/inventory?tab=bikes&filter=low')->assertOk();
        $this->actingAs($admin)->get('/admin/inventory?filter=out&q=x')->assertOk();

        $this->actingAs($admin)->post("/admin/inventory/product/{$p->id}/adjust", ['action' => 'add', 'quantity' => 5, 'note' => 'PO-1'])->assertSessionHas('success');
        $this->assertSame(15, $p->fresh()->stock);
        $this->assertDatabaseHas('inventory_transactions', ['inventoriable_id' => $p->id, 'type' => 'purchase', 'quantity' => 5, 'balance_after' => 15, 'note' => 'PO-1']);

        $this->actingAs($admin)->post("/admin/inventory/product/{$p->id}/adjust", ['action' => 'remove', 'quantity' => 3])->assertSessionHas('success');
        $this->assertSame(12, $p->fresh()->stock);
        $this->actingAs($admin)->post("/admin/inventory/product/{$p->id}/adjust", ['action' => 'remove', 'quantity' => 99])->assertSessionHas('error');
        $this->assertSame(12, $p->fresh()->stock);

        $this->actingAs($admin)->post("/admin/inventory/bike/{$bike->id}/adjust", ['action' => 'set', 'quantity' => 7])->assertSessionHas('success');
        $this->assertSame(7, $bike->fresh()->stock);
        $this->assertDatabaseHas('inventory_transactions', ['inventoriable_type' => 'bike', 'type' => 'adjustment', 'quantity' => 5]);

        $this->actingAs($admin)->post("/admin/inventory/product/{$p->id}/adjust", ['action' => 'bogus', 'quantity' => 1])->assertSessionHasErrors('action');
        $this->actingAs($admin)->post("/admin/inventory/product/{$p->id}/adjust", ['action' => 'add', 'quantity' => 0])->assertSessionHas('error');
    }

    public function test_ledger_filters_and_csv_export(): void
    {
        $admin = $this->admin();
        $p = Product::factory()->create(['stock' => 1, 'name' => 'Ledger Widget']);
        $this->actingAs($admin)->post("/admin/inventory/product/{$p->id}/adjust", ['action' => 'add', 'quantity' => 4]);

        $this->actingAs($admin)->get('/admin/inventory/transactions')->assertOk()->assertSee('Ledger Widget');
        $this->actingAs($admin)->get('/admin/inventory/transactions?type=purchase&item_type=product&q=Widget&from='.now()->toDateString())->assertOk()->assertSee('Ledger Widget');
        $this->actingAs($admin)->get('/admin/inventory/transactions?type=sale')->assertOk()->assertDontSee('Ledger Widget');
        $this->actingAs($admin)->get("/admin/inventory/transactions?item_type=product&item_id={$p->id}")->assertOk()->assertSee('Ledger Widget');

        $csv = $this->actingAs($admin)->get('/admin/inventory/transactions/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('Ledger Widget', $csv);
        $this->assertStringContainsString('Balance after', $csv);
    }
}
