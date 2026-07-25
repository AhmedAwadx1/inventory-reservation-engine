<?php

namespace App\Services\Shipment;

use App\Contracts\Repositories\ShipmentRepositoryInterface;
use App\Contracts\Repositories\OrderRepositoryInterface;
use App\Contracts\ShippingProviderInterface;
use App\DTOs\Inventory\MoveBucketDTO;
use App\DTOs\Shipment\CreateShipmentDTO;
use App\Enums\InventoryBucket;
use App\Enums\MovementType;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ShipmentService
{
    public function __construct(
        private readonly ShipmentRepositoryInterface $shipmentRepo,
        private readonly OrderRepositoryInterface $orderRepo,
        private readonly InventoryService $inventoryService,
        private readonly ShippingProviderInterface $shippingProvider,
    ) {}

    public function createShipment(CreateShipmentDTO $dto): Shipment
    {
        $existing = $this->shipmentRepo->findByUuid($dto->idempotencyKey);
        if ($existing) {
            return $existing->load('items');
        }

        return DB::transaction(function () use ($dto) {
            $shipment = $this->shipmentRepo->create([
                'uuid'         => Str::uuid(),
                'order_id'     => $dto->orderId,
                'warehouse_id' => $dto->warehouseId,
                'status'       => ShipmentStatus::PENDING,
            ]);

            foreach ($dto->items as $item) {
                $orderItem = $this->orderRepo->findItemById($item['order_item_id']);

                $this->inventoryService->moveBucket(new MoveBucketDTO(
                    productId: $orderItem->product_id,
                    warehouseId: $dto->warehouseId,
                    fromBucket: InventoryBucket::RESERVED,
                    toBucket: InventoryBucket::PICKED,
                    quantity: $item['quantity'],
                    type: MovementType::PICK,
                    idempotencyKey: 'pick:' . $shipment->uuid . ':item:' . $item['order_item_id'],
                    orderId: $dto->orderId,
                    shipmentId: $shipment->id,
                    reason: 'Pick for shipment ' . $shipment->uuid,
                ));

                ShipmentItem::create([
                    'shipment_id'   => $shipment->id,
                    'order_item_id' => $item['order_item_id'],
                    'product_id'    => $orderItem->product_id,
                    'quantity'      => $item['quantity'],
                ]);
            }

            return $shipment->load('items');
        });
    }

    public function processShipment(string $uuid): Shipment
    {
        return DB::transaction(function () use ($uuid) {
            $shipment = $this->shipmentRepo->findByUuid($uuid);

            if (!$shipment || $shipment->status !== ShipmentStatus::PENDING) {
                throw new \RuntimeException(__('errors.shipment_not_found'));
            }

            $this->shipmentRepo->update($shipment, [
                'status' => ShipmentStatus::PROCESSING,
            ]);

            $shipment->load('items');

            foreach ($shipment->items as $item) {
                $this->inventoryService->moveBucket(new MoveBucketDTO(
                    productId: $item->product_id,
                    warehouseId: $shipment->warehouse_id,
                    fromBucket: InventoryBucket::PICKED,
                    toBucket: InventoryBucket::PACKED,
                    quantity: $item->quantity,
                    type: MovementType::PACK,
                    idempotencyKey: 'pack:' . $uuid . ':item:' . $item->id,
                    orderId: $shipment->order_id,
                    shipmentId: $shipment->id,
                    reason: 'Pack for shipment ' . $uuid,
                ));

                $this->inventoryService->moveBucket(new MoveBucketDTO(
                    productId: $item->product_id,
                    warehouseId: $shipment->warehouse_id,
                    fromBucket: InventoryBucket::PACKED,
                    toBucket: InventoryBucket::SHIPPED,
                    quantity: $item->quantity,
                    type: MovementType::SHIP,
                    idempotencyKey: 'ship:' . $uuid . ':item:' . $item->id,
                    orderId: $shipment->order_id,
                    shipmentId: $shipment->id,
                    reason: 'Ship for shipment ' . $uuid,
                ));
            }

            $result = $this->shippingProvider->ship($shipment);

            if ($result->isSuccess()) {
                $this->shipmentRepo->update($shipment, [
                    'status'             => ShipmentStatus::SHIPPED,
                    'tracking_number'    => $result->trackingNumber,
                    'provider_reference' => $result->providerReference,
                    'shipped_at'         => now(),
                ]);
            } else {
                $this->shipmentRepo->update($shipment, [
                    'status'         => ShipmentStatus::FAILED,
                    'failure_reason' => $result->error,
                ]);
            }

            return $shipment->fresh();
        });
    }
}
