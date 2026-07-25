<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateReservationRequest;
use App\Http\Requests\ReleaseReservationRequest;
use App\Http\Resources\ReservationResource;
use App\DTOs\Reservation\CreateReservationDTO;
use App\Services\Reservation\ReservationService;
use Illuminate\Http\JsonResponse;


class ReservationController extends Controller
{
    public function __construct(
        private readonly ReservationService $reservationService,
    ) {}
    /**
     * POST /api/reservations
     */
    public function store(CreateReservationRequest $request): JsonResponse
    {
        $validated = array_merge($request->validated(), [
            'idempotency_key' => $request->input('idempotency_key'),
        ]);
        $dto = CreateReservationDTO::fromRequest($validated);

        $result = $this->reservationService->reserve($dto);

        if ($result->isDuplicate) {
            return response()->json([
                'message' => __('messages.reservation_duplicate'),
                'data'    => new ReservationResource($result->reservation),
            ]);
        }
        $message = $result->isPartial()
            ? __('messages.reservation_partial', [
                'reserved'  => $result->quantityReserved,
                'requested' => $result->quantityReserved + $result->quantityUnfulfilled,
            ])
            : __('messages.reservation_created');
        return response()->json([
            'message'              => $message,
            'data'                 => new ReservationResource($result->reservation),
            'quantity_reserved'     => $result->quantityReserved,
            'quantity_unfulfilled'  => $result->quantityUnfulfilled,
        ], 201);
    }

    /**
     * POST /api/reservations/{uuid}/release
     */
    public function release(string $uuid, ReleaseReservationRequest $request): JsonResponse
    {
        try {
            $reservation = $this->reservationService->release(
                $uuid,
                $request->validated()['quantity'] ?? null
            );
            return response()->json([
                'message' => __('messages.reservation_released'),
                'data'    => new ReservationResource($reservation),
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
