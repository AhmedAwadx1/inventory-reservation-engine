<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'uuid'             => $this->uuid,
            'order_id'         => $this->order_id,
            'warehouse_id'     => $this->warehouse_id,
            'status'           => $this->status,
            'status_label'     => $this->status->label(),
            'tracking_number'  => $this->tracking_number,
            'carrier'          => $this->carrier,
            'shipped_at'       => $this->shipped_at,
            'delivered_at'     => $this->delivered_at,
            'items'            => $this->whenLoaded('items'),
            'created_at'       => $this->created_at,
        ];
    }
}
