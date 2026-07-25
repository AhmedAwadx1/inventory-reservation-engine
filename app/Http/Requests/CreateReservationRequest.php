<?php

namespace App\Http\Requests;

use App\Models\OrderItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CreateReservationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $maxOrderQty= OrderItem::where('id',$this->input('order_item_id'))
            ->where('order_id',$this->input('order_id'))
            ->value('quantity_ordered');

        return [
            'order_id'      => ['required', 'integer', 'exists:orders,id'],
            'order_item_id' => ['required','integer','exists:order_items,id,order_id,' . $this->input('order_id')],
            'quantity'       => ['nullable', 'integer', 'min:1','max:' . $maxOrderQty,],
            // idempotency_key at Header (X-Idempotency-Key)
        ];
    }
}
