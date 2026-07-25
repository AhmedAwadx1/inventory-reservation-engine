<?php

namespace App\Jobs;

use App\Contracts\Repositories\ShipmentRepositoryInterface;
use App\Services\Shipment\ShipmentService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessPendingShipmentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(
        public readonly int $limit = 50,
    ) {}

    public function handle(
        ShipmentRepositoryInterface $shipmentRepo,
        ShipmentService $shipmentService,
    ): void {
        $pending = $shipmentRepo->getPending($this->limit);

        if ($pending->isEmpty()) {
            Log::info('ProcessPendingShipmentsJob: No pending shipments found.');
            return;
        }

        Log::info("ProcessPendingShipmentsJob: Processing {$pending->count()} shipment(s).");

        foreach ($pending as $shipment) {
            try {
                $shipmentService->processShipment($shipment->uuid);
                Log::info("ProcessPendingShipmentsJob: Shipment {$shipment->uuid} processed.");
            } catch (\Throwable $e) {
                Log::error("ProcessPendingShipmentsJob: Shipment {$shipment->uuid} failed: {$e->getMessage()}");
            }
        }
    }
}
