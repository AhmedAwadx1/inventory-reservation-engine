<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Product;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddStockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Warehouse::create(['uuid' => 'wh-1', 'name' => 'Cairo', 'code' => 'CAI', 'address' => 'Cairo', 'is_active' => true]);
        Product::create(['uuid' => 'pr-1', 'name' => 'Laptop', 'sku' => 'LAP-001', 'description' => 'Test']);
    }

    public function test_add_stock_creates_inventory(): void
    {
        $response = $this->postJson('/api/inventory/add-stock', [
            'product_id'   => 1,
            'warehouse_id' => 1,
            'quantity'     => 100,
        ], ['X-Idempotency-Key' => 'add-stock-001']);

        $response->assertStatus(201);

        $this->assertDatabaseHas('inventory', [
            'product_id'        => 1,
            'warehouse_id'      => 1,
            'quantity_available' => 100,
        ]);
    }

    public function test_add_stock_increments_existing(): void
    {
        Inventory::create([
            'product_id' => 1, 'warehouse_id' => 1,
            'quantity_available' => 50, 'quantity_reserved' => 0,
            'quantity_picked' => 0, 'quantity_packed' => 0,
            'quantity_shipped' => 0, 'quantity_delivered' => 0, 'total_quantity' => 50,
        ]);

        $response = $this->postJson('/api/inventory/add-stock', [
            'product_id'   => 1,
            'warehouse_id' => 1,
            'quantity'     => 30,
        ], ['X-Idempotency-Key' => 'add-stock-002']);

        $response->assertStatus(201);

        $this->assertDatabaseHas('inventory', [
            'product_id' => 1, 'warehouse_id' => 1, 'quantity_available' => 80,
        ]);
    }

    public function test_idempotency_prevents_duplicate(): void
    {
        $headers = ['X-Idempotency-Key' => 'add-stock-dup'];
        $data = ['product_id' => 1, 'warehouse_id' => 1, 'quantity' => 100];

        $this->postJson('/api/inventory/add-stock', $data, $headers);
        $response = $this->postJson('/api/inventory/add-stock', $data, $headers);

        $response->assertSuccessful();

        $inventory = Inventory::where('product_id', 1)->where('warehouse_id', 1)->first();
        $this->assertEquals(100, $inventory->quantity_available);
    }
}
