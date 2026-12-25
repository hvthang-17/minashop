<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CartItemRequest extends FormRequest
{
    public function rules(): array
    {
        return ['id' => 'required|integer|min:1', 'quantity' => 'required|integer|between:1,4294967295'];
    }
}
