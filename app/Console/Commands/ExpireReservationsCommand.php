<?php

namespace App\Console\Commands;

use App\Contracts\Repositories\ReservationRepositoryInterface;
use App\DTOs\Inventory\MoveBucketDTO;
use App\Enums\InventoryBucket;
use App\Enums\MovementType;
use App\Enums\ReservationStatus;
use App\Services\Inventory\InventoryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireReservationsCommand extends Command
{
    protected $signature = 'reservations:expire {--limit=100}';

    protected $description = 'Expire active reservations that have passed their expiry time';

    public function __construct(
        private readonly ReservationRepositoryInterface $reservationRepo,
        private readonly InventoryService $inventoryService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $limit = (int) $this->option('limit');
        $expired = $this->reservationRepo->getExpired($limit);

        if ($expired->isEmpty()) {
            $this->info('No expired reservations found.');
            return self::SUCCESS;
        }

        $this->info("Found {$expired->count()} expired reservation(s).");

        $released = 0;
        $failed = 0;

        foreach ($expired as $reservation) {
            try {
                DB::transaction(function () use ($reservation) {
                    if ($reservation->quantity > 0) {
                        $this->inventoryService->moveBucket(new MoveBucketDTO(
                            productId: $reservation->product_id,
                            warehouseId: $reservation->warehouse_id,
                            fromBucket: InventoryBucket::RESERVED,
                            toBucket: InventoryBucket::AVAILABLE,
                            quantity: $reservation->quantity,
                            type: MovementType::EXPIRATION_RELEASE,
                            idempotencyKey: 'expire:' . $reservation->uuid,
                            orderId: $reservation->order_id,
                            reservationId: $reservation->id,
                            reason: 'Reservation expired',
                        ));
                    }

                    $this->reservationRepo->updateStatus($reservation, [
                        'quantity' => 0,
                        'status'  => ReservationStatus::EXPIRED,
                    ]);
                });

                $released++;
                $this->line("  ✓ Reservation {$reservation->uuid} expired.");
            } catch (\Throwable $e) {
                $failed++;
                $this->error("  ✗ Reservation {$reservation->uuid}: {$e->getMessage()}");
            }
        }

        $this->info("Done. Released: {$released}, Failed: {$failed}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
