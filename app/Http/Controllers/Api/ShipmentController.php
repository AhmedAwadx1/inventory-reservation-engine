<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateShipmentRequest;
use App\Http\Resources\ShipmentResource;
use App\DTOs\Shipment\CreateShipmentDTO;
use App\Services\Shipment\ShipmentService;
use Illuminate\Http\JsonResponse;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
    ) {}

    public function store(CreateShipmentRequest $request): JsonResponse
    {
        $validated = array_merge($request->validated(), [
            'idempotency_key' => $request->input('idempotency_key'),
        ]);

        $dto = CreateShipmentDTO::fromRequest($validated);
        $shipment = $this->shipmentService->createShipment($dto);

        return response()->json([
            'message' => __('messages.shipment_created'),
            'data'    => new ShipmentResource($shipment),
        ], 201);
    }

    public function process(string $uuid): JsonResponse
    {
        try {
            $shipment = $this->shipmentService->processShipment($uuid);

            return response()->json([
                'message' => __('messages.shipment_processed'),
                'data'    => new ShipmentResource($shipment),
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
