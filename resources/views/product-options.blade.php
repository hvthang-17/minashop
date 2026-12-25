@if ($product->variant_group)
    <div class="mb-3" role="group" aria-label="Chọn quy cách">
        @foreach($variants as $choice)
            <a href="{{ route('shop.product.details',$choice->slug) }}" class="btn btn-sm {{ $choice->is($product) ? 'btn-primary' : 'btn-outline-secondary' }}" @if($choice->is($product)) aria-current="page" @endif>
                {{ $choice->variant_label }}{{ $choice->lot_number ? ' · '.$choice->lot_number : '' }}
            </a>
        @endforeach
    </div>
@endif
@foreach(['origin'=>'Xuất xứ','skin_type'=>'Loại da','ingredients'=>'Thành phần','lot_number'=>'Số lô','expires_on'=>'Hạn sử dụng'] as $key=>$label)
    @if($product->$key)
        <p class="mb-1 text-break"><strong>{{ $label }}</strong> {{ $key==='expires_on' ? \Illuminate\Support\Carbon::parse($product->$key)->format('d/m/Y') : $product->$key }}</p>
    @endif
@endforeach
