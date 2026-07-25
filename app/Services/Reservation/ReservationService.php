<?php

namespace App\Services\Reservation;

use App\Contracts\Repositories\InventoryRepositoryInterface;
use App\Contracts\Repositories\ReservationRepositoryInterface;
use App\Contracts\Repositories\OrderRepositoryInterface;
use App\Contracts\Repositories\InventoryMovementRepositoryInterface;
use App\DTOs\Inventory\MoveBucketDTO;
use App\DTOs\Reservation\CreateReservationDTO;
use App\DTOs\Reservation\ReservationResultDTO;
use App\Enums\InventoryBucket;
use App\Enums\MovementType;
use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReservationService
{
    /**
     * Create a new class instance.
     */
    public function __construct(private readonly ReservationRepositoryInterface       $reservationRepo,
                                private readonly InventoryMovementRepositoryInterface $inventoryMovementRepo,
                                private readonly InventoryRepositoryInterface         $inventoryRepo,
                                private readonly OrderRepositoryInterface             $orderRepo,
                                private readonly InventoryService                     $inventoryService,


    )
    {
    }

    public function reserve(CreateReservationDTO $dto): ReservationResultDTO
    {
        $existing = $this->reservationRepo->findByIdempotencyKey($dto->idempotencyKey);
        if ($existing) {
            return new ReservationResultDTO(
                reservation: $existing,
                quantityReserved: $existing->quantity,
                quantityUnfulfilled: 0,   // الكمية اللي مقدرناش نحجزها
                isDuplicate: true
            );
        }
        // الحجز بيكون لمنتج واحد في الطلب
        /**
         * طلب حجز 1: order_id=1, order_item_id=1 → احجز 5 لابتوب
         * طلب حجز 2: order_id=1, order_item_id=2 → احجز 5 شاشة
         */
        $orderItem = $this->orderRepo->findItemById($dto->orderItemId);

        if (!$orderItem) {
            throw new \RuntimeException(__('errors.reservation_not_found'));
        }
        $quantityNeeded = $dto->quantityOverride ?? $orderItem->quantity_ordered;

        return DB::transaction(function () use ($dto, $orderItem, $quantityNeeded) {

            $inventory = $this->inventoryRepo->findByProductAndWarehouse(
                $orderItem->product_id,
                $orderItem->warehouse_id
            );

            $totalReserved = 0;

            if ($inventory && $inventory->quantity_available > 0) {
                $canReserve = min($inventory->quantity_available, $quantityNeeded);

                if ($canReserve > 0) {
                    $this->inventoryService->moveBucket(new MoveBucketDTO(
                        productId: $orderItem->product_id,
                        warehouseId: $orderItem->warehouse_id,
                        fromBucket: InventoryBucket::AVAILABLE,
                        toBucket: InventoryBucket::RESERVED,
                        quantity: $canReserve,
                        type: MovementType::RESERVATION,
                        idempotencyKey: $dto->idempotencyKey . ':wh:' . $orderItem->warehouse_id,
                        orderId: $dto->orderId,
                        reason: 'Reservation for order #' . $dto->orderId,
                    ));
                    $totalReserved = $canReserve;
                }
            }

            $reservation = $this->reservationRepo->create([
                'uuid'            => Str::uuid(),
                'idempotency_key' => $dto->idempotencyKey,
                'warehouse_id'    => $orderItem->warehouse_id,
                'order_id'        => $dto->orderId,
                'order_item_id'   => $dto->orderItemId,
                'product_id'      => $orderItem->product_id,
                'quantity'        => $totalReserved,
                'status'          => ReservationStatus::ACTIVE,
                'expires_at'      => now()->addMinutes(
                    $orderItem->product->reservation_ttl_minutes ?? 30
                ),
            ]);
            return new ReservationResultDTO(
                reservation: $reservation,
                quantityReserved: $totalReserved,
                quantityUnfulfilled: $quantityNeeded - $totalReserved,
                isDuplicate: false,
            );
        });
    }

    public function release(string $uuid, ?int $quantity = null): Reservation
    {
        return DB::transaction(function () use ($uuid, $quantity) {
            $reservation = $this->reservationRepo->findByUuid($uuid);

            if (!$reservation || $reservation->status !== ReservationStatus::ACTIVE) {
                throw new \RuntimeException(__('errors.reservation_not_found'));
            }
            //release qty if u pass it at request if not release reserved qty
            $releaseQuantity = $quantity ?? $reservation->quantity;

            if ($releaseQuantity > $reservation->quantity) {
                throw new \RuntimeException(
                    __('errors.release_exceeds_quantity', [
                        'release'   => $releaseQuantity,
                        'available' => $reservation->quantity,
                    ])
                );
            }
            $this->inventoryService->moveBucket(new MoveBucketDTO(
                productId: $reservation->product_id,
                warehouseId: $reservation->warehouse_id,
                fromBucket: InventoryBucket::RESERVED,
                toBucket: InventoryBucket::AVAILABLE,
                quantity: $releaseQuantity,
                type: MovementType::RESERVATION_RELEASE,
                idempotencyKey: 'release:' . $uuid . ':' . now()->timestamp,
                orderId: $reservation->order_id,
                reservationId: $reservation->id,
                reason: 'Release reservation ' . $uuid,
            ));
            $newQuantity = $reservation->quantity - $releaseQuantity;  // ← quantity
            $newStatus = $newQuantity <= 0 ? ReservationStatus::RELEASED : ReservationStatus::ACTIVE;
            $this->reservationRepo->updateStatus($reservation, [
                'quantity'    => $newQuantity,                          // ← quantity
                'status'      => $newStatus,
                'released_at' => $newStatus === ReservationStatus::RELEASED ? now() : null,
            ]);
            return $reservation->fresh();
        });
    }
}
