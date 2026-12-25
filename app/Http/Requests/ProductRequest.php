<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class ProductRequest extends CatalogRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        if (! $this->filled('variant_label') && ! $this->filled('lot_number')) {
            return;
        }
        $values = $this->only('name', 'variant_label', 'lot_number');
        if (array_filter($values, fn ($value) => ! is_null($value) && ! is_string($value))) {
            return;
        }

        $existing = $this->isMethod('put') ? \App\Models\Product::find($this->integer('id')) : null;
        $slug = $existing && $existing->name === $this->input('name') ? $existing->slug : \Illuminate\Support\Str::slug(implode('-', $values));
        $this->merge(['slug' => $slug]);
    }

    public function rules(): array
    {
        $base = $this->catalogRules('products');

        return $base + [
            'variant_group' => 'nullable|required_with:variant_label|string|max:80',
            'variant_label' => 'nullable|required_with:variant_group|string|max:100',
            'lot_number' => 'nullable|string|max:80',
            'expires_on' => 'nullable|date_format:Y-m-d|after:1000-01-01',
            'origin' => 'nullable|string|max:100',
            'skin_type' => 'nullable|string|max:150',
            'ingredients' => 'nullable|string|max:5000',
            'short_description' => 'required|string|max:255',
            'description' => 'required|string|max:16000',
            'regular_price' => 'required|numeric|decimal:0,2|gt:0|max:9999999999999.99',
            'sale_price' => 'nullable|numeric|decimal:0,2|gt:0|lte:regular_price',
            'SKU' => ['required', 'string', 'max:255', Rule::unique('products', 'SKU')->ignore($this->isMethod('put') ? $this->integer('id') : null)],
            'stock_status' => 'required|string|in:Có hàng,Hết hàng',
            'featured' => 'required|boolean',
            'quantity' => 'required|integer|between:0,4294967295',
            'category_id' => ['bail', 'required', 'integer', Rule::exists('categories', 'id')->withoutTrashed()],
            'brand_id' => ['bail', 'required', 'integer', Rule::exists('brands', 'id')->withoutTrashed()],
            'images' => 'nullable|array|max:8',
            'images.*' => $base['image'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Tên sản phẩm là bắt buộc!',
            'name.string' => 'Tên sản phẩm phải là chuỗi ký tự!',
            'name.max' => 'Tên sản phẩm không được vượt quá 255 ký tự!',
            'slug.required' => 'Slug sản phẩm là bắt buộc!',
            'slug.unique' => 'Slug sản phẩm này đã tồn tại. Vui lòng chọn slug khác!',
            'slug.string' => 'Slug sản phẩm phải là chuỗi ký tự!',
            'slug.max' => 'Slug sản phẩm không được vượt quá 255 ký tự!',
            'short_description.required' => 'Mô tả ngắn sản phẩm là bắt buộc!',
            'short_description.string' => 'Mô tả ngắn phải là chuỗi ký tự.',
            'short_description.max' => 'Mô tả ngắn không được vượt quá 255 ký tự!',
            'description.required' => 'Mô tả chi tiết sản phẩm là bắt buộc!',
            'description.string' => 'Mô tả chi tiết sản phẩm phải là chuỗi ký tự!',
            'regular_price.required' => 'Giá gốc sản phẩm là bắt buộc!',
            'regular_price.numeric' => 'Giá gốc sản phẩm phải là số!',
            'sale_price.required' => 'Giá bán sản phẩm là bắt buộc!',
            'sale_price.numeric' => 'Giá bán sản phẩm phải là số!',
            'sale_price.lte' => 'Giá bán sản phẩm phải nhỏ hơn hoặc bằng giá gốc!',
            'SKU.required' => 'Mã sản phẩm là bắt buộc!',
            'SKU.string' => 'Mã sản phẩm phải là chuỗi ký tự!',
            'SKU.max' => 'Mã sản phẩm không được vượt quá 255 ký tự!',
            'stock_status.required' => 'Tình trạng kho sản phẩm là bắt buộc!',
            'stock_status.string' => 'Tình trạng kho phải là chuỗi ký tự!',
            'stock_status.max' => 'Tình trạng kho không được vượt quá 255 ký tự!',
            'featured.required' => 'Trạng thái nổi bật của sản phẩm là bắt buộc!',
            'featured.boolean' => 'Trạng thái nổi bật phải là giá trị boolean!',
            'quantity.required' => 'Số lượng sản phẩm là bắt buộc!',
            'quantity.numeric' => 'Số lượng sản phẩm phải là số.',
            'quantity.min' => 'Số lượng sản phẩm phải lớn hơn hoặc bằng 0!',
            'image.mimes' => 'Ảnh sản phẩm phải có định dạng png, jpg hoặc jpeg!',
            'image.max' => 'Ảnh sản phẩm không được vượt quá 2MB!',
            'category_id.required' => 'Danh mục sản phẩm là bắt buộc!',
            'category_id.exists' => 'Danh mục sản phẩm không tồn tại!',
            'brand_id.required' => 'Thương hiệu sản phẩm là bắt buộc!',
            'brand_id.exists' => 'Thương hiệu sản phẩm không tồn tại!',
        ];
    }
}
