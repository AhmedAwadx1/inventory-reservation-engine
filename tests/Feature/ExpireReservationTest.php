<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ReservationStatus;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ExpireReservationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $wh = Warehouse::create(['uuid' => 'wh-1', 'name' => 'Cairo', 'code' => 'CAI', 'address' => 'Cairo', 'is_active' => true]);
        $product = Product::create(['uuid' => 'pr-1', 'name' => 'Laptop', 'sku' => 'LAP-001', 'description' => 'Test']);

        Inventory::create([
            'product_id' => $product->id, 'warehouse_id' => $wh->id,
            'quantity_available' => 195, 'quantity_reserved' => 5,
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

        Reservation::create([
            'uuid'            => Str::uuid(),
            'idempotency_key' => 'res-expire-test',
            'warehouse_id'    => $wh->id,
            'order_id'        => $order->id,
            'order_item_id'   => 1,
            'product_id'      => $product->id,
            'quantity'        => 5,
            'status'          => ReservationStatus::ACTIVE,
            'expires_at'      => now()->subMinutes(10),
        ]);
    }

    public function test_expire_command_releases_expired_reservations(): void
    {
        $this->artisan('reservations:expire')
            ->assertExitCode(0);

        $this->assertDatabaseHas('inventory', [
            'product_id' => 1, 'warehouse_id' => 1,
            'quantity_available' => 200, 'quantity_reserved' => 0,
        ]);

        $this->assertDatabaseHas('reservations', [
            'idempotency_key' => 'res-expire-test',
            'quantity'        => 0,
            'status'          => ReservationStatus::EXPIRED->value,
        ]);
    }
}
