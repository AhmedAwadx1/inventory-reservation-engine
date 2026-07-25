<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DeliveryWebhookRequest;
use App\Services\Webhook\WebhookService;
use Illuminate\Http\JsonResponse;

class WebhookController extends Controller
{
    public function __construct(
        private readonly WebhookService $webhookService,
    ) {}

    public function delivery(DeliveryWebhookRequest $request): JsonResponse
    {
        try {
            $log = $this->webhookService->handleDelivery($request->validated());

            return response()->json([
                'message' => __('messages.webhook_processed'),
                'data'    => [
                    'event_id' => $log->event_id,
                    'status'   => $log->status,
                ],
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
