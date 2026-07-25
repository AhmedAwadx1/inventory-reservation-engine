<?php

namespace App\Services\Webhook;

use App\Contracts\Repositories\ShipmentRepositoryInterface;
use App\Contracts\Repositories\WebhookLogRepositoryInterface;
use App\DTOs\Inventory\MoveBucketDTO;
use App\Enums\InventoryBucket;
use App\Enums\MovementType;
use App\Enums\ShipmentStatus;
use App\Enums\WebhookStatus;
use App\Models\WebhookLog;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Facades\DB;

class WebhookService
{
    public function __construct(
        private readonly WebhookLogRepositoryInterface $webhookLogRepo,
        private readonly ShipmentRepositoryInterface $shipmentRepo,
        private readonly InventoryService $inventoryService,
    ) {}

    public function handleDelivery(array $payload): WebhookLog
    {
        $existing = $this->webhookLogRepo->findByEventId($payload['event_id']);
        if ($existing) {
            return $existing;
        }

        $log = $this->webhookLogRepo->create([
            'provider'   => $payload['provider'] ?? 'unknown',
            'event_id'   => $payload['event_id'],
            'event_type' => 'delivery',
            'payload'    => $payload,
            'status'     => WebhookStatus::RECEIVED,
        ]);

        try {
            return DB::transaction(function () use ($log, $payload) {
                $shipment = $this->shipmentRepo->findByUuid($payload['shipment_uuid'] ?? '');

                if (!$shipment) {
                    $shipment = \App\Models\Shipment::where('tracking_number', $payload['tracking_number'] ?? '')->first();
                }

                if (!$shipment || $shipment->status !== ShipmentStatus::SHIPPED) {
                    throw new \RuntimeException('Shipment not found or not in SHIPPED status');
                }

                $shipment->load('items');

                foreach ($shipment->items as $item) {
                    $this->inventoryService->moveBucket(new MoveBucketDTO(
                        productId: $item->product_id,
                        warehouseId: $shipment->warehouse_id,
                        fromBucket: InventoryBucket::SHIPPED,
                        toBucket: InventoryBucket::DELIVERED,
                        quantity: $item->quantity,
                        type: MovementType::DELIVER,
                        idempotencyKey: 'deliver:' . $shipment->uuid . ':item:' . $item->id,
                        orderId: $shipment->order_id,
                        shipmentId: $shipment->id,
                        reason: 'Delivery confirmed via webhook',
                    ));
                }

                $this->shipmentRepo->update($shipment, [
                    'status'       => ShipmentStatus::DELIVERED,
                    'delivered_at' => $payload['delivered_at'] ?? now(),
                ]);

                $this->webhookLogRepo->update($log, [
                    'status'       => WebhookStatus::PROCESSED,
                    'processed_at' => now(),
                ]);

                return $log->fresh();
            });
        } catch (\Throwable $e) {
            $this->webhookLogRepo->update($log, [
                'status'        => WebhookStatus::FAILED,
                'error_message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
