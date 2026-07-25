<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ShipmentStatus;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $wh = Warehouse::create(['uuid' => 'wh-1', 'name' => 'Cairo', 'code' => 'CAI', 'address' => 'Cairo', 'is_active' => true]);
        $product = Product::create(['uuid' => 'pr-1', 'name' => 'Laptop', 'sku' => 'LAP-001', 'description' => 'Test']);

        Inventory::create([
            'product_id' => $product->id, 'warehouse_id' => $wh->id,
            'quantity_available' => 195, 'quantity_reserved' => 0,
            'quantity_picked' => 0, 'quantity_packed' => 0,
            'quantity_shipped' => 5, 'quantity_delivered' => 0, 'total_quantity' => 200,
        ]);

        $order = Order::create([
            'uuid' => 'ord-1', 'order_number' => 'ORD-001',
            'user_id' => null, 'status' => OrderStatus::PENDING,
        ]);

        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id,
            'warehouse_id' => $wh->id, 'quantity_ordered' => 5,
        ]);

        $shipment = Shipment::create([
            'uuid' => 'ship-uuid-001', 'order_id' => $order->id,
            'warehouse_id' => $wh->id, 'status' => ShipmentStatus::SHIPPED,
            'tracking_number' => 'TRK-TEST123', 'shipped_at' => now(),
        ]);

        ShipmentItem::create([
            'shipment_id' => $shipment->id, 'order_item_id' => 1,
            'product_id' => $product->id, 'quantity' => 5,
        ]);
    }

    public function test_delivery_webhook(): void
    {
        $response = $this->postJson('/api/webhooks/delivery', [
            'event_id'        => 'evt-001',
            'tracking_number' => 'TRK-TEST123',
            'provider'        => 'test',
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('inventory', [
            'product_id' => 1, 'warehouse_id' => 1,
            'quantity_shipped' => 0, 'quantity_delivered' => 5,
        ]);

        $this->assertDatabaseHas('webhook_logs', [
            'event_id' => 'evt-001', 'status' => 2,
        ]);
    }

    public function test_duplicate_webhook_ignored(): void
    {
        $data = [
            'event_id' => 'evt-dup', 'tracking_number' => 'TRK-TEST123', 'provider' => 'test',
        ];

        $this->postJson('/api/webhooks/delivery', $data);
        $response = $this->postJson('/api/webhooks/delivery', $data);

        $response->assertStatus(200);

        $this->assertEquals(1, \App\Models\WebhookLog::where('event_id', 'evt-dup')->count());
    }
}
