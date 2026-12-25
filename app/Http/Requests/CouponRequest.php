<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $unique = Rule::unique('coupons', 'code');
        if ($this->isMethod('put')) {
            $unique->ignore($this->integer('id'));
        }

        return [
            'id' => $this->isMethod('put') ? 'bail|required|integer|min:1|exists:coupons,id' : 'prohibited',
            'code' => ['bail', 'required', 'string', 'max:255', $unique],
            'type' => 'required|string|in:fixed,percent',
            'value' => ['required', 'numeric', 'decimal:0,2', 'gt:0', $this->input('type') === 'percent' ? 'max:100' : 'max:9999999999999.99'],
            'cart_value' => 'required|numeric|decimal:0,2|between:0,9999999999999.99',
            'usage_limit' => 'nullable|integer|between:1,4294967295',
            'per_user_limit' => 'nullable|integer|between:1,4294967295',
            'expiry_date' => 'required|date_format:Y-m-d|after:today',
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Mã giảm giá là bắt buộc!',
            'code.unique' => 'Mã giảm giá này đã tồn tại, vui lòng chọn mã khác!',
            'type.required' => 'Loại mã giảm giá là bắt buộc!',
            'value.required' => 'Giá trị giảm giá là bắt buộc!',
            'value.numeric' => 'Giá trị giảm giá phải là một số!',
            'cart_value.required' => 'Giá trị giỏ hàng tối thiểu là bắt buộc!',
            'cart_value.numeric' => 'Giá trị giỏ hàng tối thiểu phải là một số!',
            'expiry_date.required' => 'Ngày hết hạn là bắt buộc!',
            'expiry_date.date' => 'Ngày hết hạn phải có định dạng ngày hợp lệ!',
            'expiry_date.after' => 'Ngày hết hạn phải sau ngày hôm nay!',
        ];
    }
}
