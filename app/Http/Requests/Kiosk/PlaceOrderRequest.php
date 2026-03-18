<?php

namespace App\Http\Requests\Kiosk;

use App\Enums\OrderType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlaceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_name'           => ['required', 'string', 'min:2', 'max:100'],
            'order_type'              => ['required', Rule::enum(OrderType::class)],
            'items'                   => ['required', 'array', 'min:1'],
            'items.*.product_id'      => ['required', 'integer', 'min:1'],
            'items.*.quantity'        => ['required', 'integer', 'min:1', 'max:20'],
            'items.*.notes'           => ['nullable', 'string', 'max:255'],
            'notes'                   => ['nullable', 'string', 'max:500'],
            'kiosk_identifier'        => ['nullable', 'string', 'max:100'],
        ];
    }
}
