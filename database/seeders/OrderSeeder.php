<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        // ── طلب 1: لابتوب + شاشة من مخزن القاهرة ──
        $order1 = Order::create([
            'uuid'         => Str::uuid(),
            'order_number' => 'ORD-2026-001',
            'user_id'      => 1,
            'status'       => OrderStatus::PENDING,
            'notes'        => 'طلب لابتوب وشاشة',
        ]);

        OrderItem::create([
            'order_id'         => $order1->id,
            'product_id'       => 1, // لابتوب
            'warehouse_id'     => 1, // القاهرة
            'quantity_ordered'  => 5,
        ]);

        OrderItem::create([
            'order_id'         => $order1->id,
            'product_id'       => 2, // شاشة
            'warehouse_id'     => 1, // القاهرة
            'quantity_ordered'  => 5,
        ]);

        // ── طلب 2: كيبورد + ماوس من مخزن الإسكندرية ──
        $order2 = Order::create([
            'uuid'         => Str::uuid(),
            'order_number' => 'ORD-2026-002',
            'user_id'      => 1,
            'status'       => OrderStatus::PENDING,
            'notes'        => 'طلب كيبورد وماوس',
        ]);

        OrderItem::create([
            'order_id'         => $order2->id,
            'product_id'       => 3, // كيبورد
            'warehouse_id'     => 2, // إسكندرية
            'quantity_ordered'  => 10,
        ]);

        OrderItem::create([
            'order_id'         => $order2->id,
            'product_id'       => 4, // ماوس
            'warehouse_id'     => 2, // إسكندرية
            'quantity_ordered'  => 10,
        ]);

        // ── طلب 3: طلب كبير — عشان نختبر الحجز الجزئي ──
        $order3 = Order::create([
            'uuid'         => Str::uuid(),
            'order_number' => 'ORD-2026-003',
            'user_id'      => 1,
            'status'       => OrderStatus::PENDING,
            'notes'        => 'طلب كبير — عشان نختبر الحجز الجزئي',
        ]);

        OrderItem::create([
            'order_id'         => $order3->id,
            'product_id'       => 1, // لابتوب
            'warehouse_id'     => 3, // أسيوط (فيها 50 بس!)
            'quantity_ordered'  => 999, // أكتر من المتاح
        ]);
    }
}
