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

class ReservationTest extends TestCase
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
    }

    public function test_reserve_inventory(): void
    {
        $response = $this->postJson('/api/reservations', [
            'order_id' => 1, 'order_item_id' => 1,
        ], ['X-Idempotency-Key' => 'res-001']);

        $response->assertStatus(201);
        $response->assertJsonPath('quantity_reserved', 5);
        $response->assertJsonPath('quantity_unfulfilled', 0);

        $this->assertDatabaseHas('inventory', [
            'product_id' => 1, 'warehouse_id' => 1,
            'quantity_available' => 195, 'quantity_reserved' => 5,
        ]);
    }

    public function test_release_partial(): void
    {
        $this->postJson('/api/reservations', [
            'order_id' => 1, 'order_item_id' => 1,
        ], ['X-Idempotency-Key' => 'res-release-001']);

        $reservation = \App\Models\Reservation::first();

        $response = $this->postJson("/api/reservations/{$reservation->uuid}/release", [
            'quantity' => 2,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.quantity', 3);

        $this->assertDatabaseHas('inventory', [
            'product_id' => 1, 'warehouse_id' => 1,
            'quantity_available' => 197, 'quantity_reserved' => 3,
        ]);
    }

    public function test_release_all(): void
    {
        $this->postJson('/api/reservations', [
            'order_id' => 1, 'order_item_id' => 1,
        ], ['X-Idempotency-Key' => 'res-release-all']);

        $reservation = \App\Models\Reservation::first();

        $response = $this->postJson("/api/reservations/{$reservation->uuid}/release");

        $response->assertStatus(200);
        $response->assertJsonPath('data.quantity', 0);
        $response->assertJsonPath('data.status', 2);

        $this->assertDatabaseHas('inventory', [
            'product_id' => 1, 'warehouse_id' => 1,
            'quantity_available' => 200, 'quantity_reserved' => 0,
        ]);
    }

    public function test_idempotency_prevents_duplicate_reservation(): void
    {
        $headers = ['X-Idempotency-Key' => 'res-dup'];
        $data = ['order_id' => 1, 'order_item_id' => 1];

        $this->postJson('/api/reservations', $data, $headers);
        $response = $this->postJson('/api/reservations', $data, $headers);

        $response->assertSuccessful();

        $this->assertDatabaseHas('inventory', [
            'product_id' => 1, 'warehouse_id' => 1,
            'quantity_available' => 195, 'quantity_reserved' => 5,
        ]);
    }
}
