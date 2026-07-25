<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'uuid'                => $this->uuid,
            'order_id'            => $this->order_id,
            'order_item_id'       => $this->order_item_id,
            'product_id'          => $this->product_id,
            'quantity'             => $this->quantity,
            'status'               => $this->status,
            'status_label'         => $this->status->label(),
            'expires_at'           => $this->expires_at,
            'created_at'           => $this->created_at,
        ];
    }
}
