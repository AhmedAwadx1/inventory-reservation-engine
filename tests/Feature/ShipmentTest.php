<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $wh = Warehouse::create(['uuid' => 'wh-1', 'name' => 'Cairo', 'code' => 'CAI', 'address' => 'Cairo', 'is_active' => true]);
        $product = Product::create(['uuid' => 'pr-1', 'name' => 'Laptop', 'sku' => 'LAP-001', 'description' => 'Test']);

        Inventory::create([
            'product_id' => $product->id, 'warehouse_id' => $wh->id,
            'quantity_available' => 200, 'quantity_reserved' => 0,
            'quantity_picked' => 0, 'quantity_packed' => 0,
            'quantity_shipped' => 0, 'quantity_delivered' => 0, 'total_quantity' => 200,
        ]);

        $order = Order::create([
            'uuid' => 'ord-1', 'order_number' => 'ORD-001',
            'user_id' => null, 'status' => OrderStatus::PENDING,
        ]);

        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id,
            'warehouse_id' => $wh->id, 'quantity_ordered' => 5,
        ]);

        $this->postJson('/api/reservations', [
            'order_id' => 1, 'order_item_id' => 1,
        ], ['X-Idempotency-Key' => 'res-for-ship']);
    }

    public function test_create_shipment(): void
    {
        $response = $this->postJson('/api/shipments', [
            'order_id'     => 1,
            'warehouse_id' => 1,
            'items'        => [
                ['order_item_id' => 1, 'quantity' => 5],
            ],
        ], ['X-Idempotency-Key' => 'ship-001']);

        $response->assertStatus(201);
        $response->assertJsonPath('data.status', 1);

        $this->assertDatabaseHas('inventory', [
            'product_id' => 1, 'warehouse_id' => 1,
            'quantity_reserved' => 0, 'quantity_picked' => 5,
        ]);
    }

    public function test_process_shipment(): void
    {
        $createResponse = $this->postJson('/api/shipments', [
            'order_id'     => 1,
            'warehouse_id' => 1,
            'items'        => [
                ['order_item_id' => 1, 'quantity' => 5],
            ],
        ], ['X-Idempotency-Key' => 'ship-process']);

        $uuid = $createResponse->json('data.uuid');

        $response = $this->postJson("/api/shipments/{$uuid}/process");

        $response->assertSuccessful();

        $status = $response->json('data.status');
        $this->assertContains($status, [3, 5]);
    }
}
