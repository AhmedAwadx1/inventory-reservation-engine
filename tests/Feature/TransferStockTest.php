<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Product;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransferStockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $wh1 = Warehouse::create(['uuid' => 'wh-1', 'name' => 'Cairo', 'code' => 'CAI', 'address' => 'Cairo', 'is_active' => true]);
        $wh2 = Warehouse::create(['uuid' => 'wh-2', 'name' => 'Alex', 'code' => 'ALX', 'address' => 'Alex', 'is_active' => true]);
        Product::create(['uuid' => 'pr-1', 'name' => 'Laptop', 'sku' => 'LAP-001', 'description' => 'Test']);

        Inventory::create([
            'product_id' => 1, 'warehouse_id' => $wh1->id,
            'quantity_available' => 100, 'quantity_reserved' => 0,
            'quantity_picked' => 0, 'quantity_packed' => 0,
            'quantity_shipped' => 0, 'quantity_delivered' => 0, 'total_quantity' => 100,
        ]);

        Inventory::create([
            'product_id' => 1, 'warehouse_id' => $wh2->id,
            'quantity_available' => 50, 'quantity_reserved' => 0,
            'quantity_picked' => 0, 'quantity_packed' => 0,
            'quantity_shipped' => 0, 'quantity_delivered' => 0, 'total_quantity' => 50,
        ]);
    }

    public function test_transfer_moves_stock(): void
    {
        $response = $this->postJson('/api/inventory/transfer', [
            'product_id'               => 1,
            'source_warehouse_id'      => 1,
            'destination_warehouse_id' => 2,
            'quantity'                 => 20,
        ], ['X-Idempotency-Key' => 'transfer-001']);

        $response->assertSuccessful();

        $this->assertDatabaseHas('inventory', [
            'product_id' => 1, 'warehouse_id' => 1, 'quantity_available' => 80,
        ]);
        $this->assertDatabaseHas('inventory', [
            'product_id' => 1, 'warehouse_id' => 2, 'quantity_available' => 70,
        ]);
    }
}
