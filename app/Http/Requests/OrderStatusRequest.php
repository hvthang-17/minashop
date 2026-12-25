<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

class OrderStatusRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'order_id' => 'required|integer|min:1',
            'order_status' => ['required', 'string', \Illuminate\Validation\Rule::in(array_keys(Order::LABELS))],
        ];
    }
}
