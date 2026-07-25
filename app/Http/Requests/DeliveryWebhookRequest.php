<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DeliveryWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'event_id'         => ['required', 'string'],
            'tracking_number'  => ['required_without:shipment_uuid', 'string'],
            'shipment_uuid'    => ['required_without:tracking_number', 'string'],
            'provider'         => ['nullable', 'string'],
            'delivered_at'     => ['nullable', 'date'],
        ];
    }
}
