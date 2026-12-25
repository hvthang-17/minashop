<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function rules(): array
    {
        return ['mode' => 'required|in:cod,vnpay', 'checkout_key' => 'sometimes|string|size:64'];
    }

    // Only collect address fields for a buyer without a saved default address.
    public function shippingAddress(): array
    {
        return validator($this->all(), [
            'name' => 'required|string|max:100',
            'phone' => 'required|numeric|digits:10',
            'zip' => 'required|numeric|digits:6',
            'state' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'locality' => 'required|string|max:255',
            'landmark' => 'required|string|max:255',
        ])->validate();
    }
}
