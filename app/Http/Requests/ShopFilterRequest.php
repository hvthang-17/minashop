<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ShopFilterRequest extends FormRequest
{
    protected $redirectRoute = 'shop.index';

    protected function prepareForValidation(): void
    {
        foreach (['brands', 'categories'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $this->merge([$field => $value === '' ? [] : explode(',', $value, 101)]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'size' => 'nullable|integer|between:1,102',
            'page' => 'nullable|integer|between:1,1000000',
            'order' => 'nullable|integer|in:-1,1,2,3,4',
            'brands' => ['nullable', 'array', 'list', 'max:100'],
            'categories' => ['nullable', 'array', 'list', 'max:100'],
            'brands.*' => ['bail', 'integer', 'min:1', 'distinct'],
            'categories.*' => ['bail', 'integer', 'min:1', 'distinct'],
            'min' => 'bail|nullable|numeric|decimal:0,2|between:0,9999999999999.99',
            'max' => ['bail', 'nullable', 'numeric', 'decimal:0,2', 'between:0,9999999999999.99', ...(is_numeric($this->input('min')) ? ['gte:min'] : [])],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            foreach (['brands' => \App\Models\Brand::class, 'categories' => \App\Models\Category::class] as $field => $model) {
                $ids = $this->input($field) ?? [];
                if ($ids && $model::whereKey($ids)->count() !== count($ids)) {
                    $validator->errors()->add($field, 'Bộ lọc không hợp lệ hoặc đã ngừng sử dụng.');
                }
            }
        }];
    }
}
