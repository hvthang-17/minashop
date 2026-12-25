<?php

namespace App\Http\Requests;

class BrandRequest extends CatalogRequest
{
    public function rules(): array
    {
        return $this->catalogRules('brands');
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Tên thương hiệu là bắt buộc!',
            'slug.required' => 'Slug là bắt buộc!',
            'slug.unique' => 'Slug đã tồn tại. Vui lòng chọn slug khác!',
            'image.mimes' => 'Ảnh phải có định dạng png, jpg hoặc jpeg!',
            'image.max' => 'Kích thước ảnh tối đa là 2MB!',
        ];
    }
}
