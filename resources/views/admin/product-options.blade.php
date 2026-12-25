<details class="mb-20" @if($errors->any()) open @endif>
    <summary class="body-title mb-10">Biến thể, lô hàng và thông tin mỹ phẩm</summary>
    <p class="body-text mb-10">Mỗi quy cách hoặc lô dùng một sản phẩm và SKU riêng. Dùng chung mã nhóm, thương hiệu và danh mục để liên kết các lựa chọn.</p>
    @foreach (['variant_group'=>'Mã nhóm biến thể', 'variant_label'=>'Quy cách (màu, dung tích hoặc kích thước)', 'lot_number'=>'Số lô', 'expires_on'=>'Hạn sử dụng', 'origin'=>'Xuất xứ', 'skin_type'=>'Loại da', 'ingredients'=>'Thành phần'] as $key=>$label)
        <label for="{{ $key }}" class="body-title mb-10">{{ $label }}</label>
        @if ($key === 'ingredients')
            <textarea id="{{ $key }}" name="{{ $key }}" class="mb-10">{{ old($key, $product->$key ?? '') }}</textarea>
        @else
            <input id="{{ $key }}" name="{{ $key }}" type="{{ $key === 'expires_on' ? 'date' : 'text' }}" class="mb-10" value="{{ old($key, $product->$key ?? '') }}">
        @endif
        @error($key)<p role="alert" class="alert alert-danger">{{ $message }}</p>@enderror
    @endforeach
</details>
