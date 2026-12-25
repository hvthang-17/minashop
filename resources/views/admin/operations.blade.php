<div class="wg-box mb-30">
    <h5>Doanh thu đã thanh toán</h5>
    <div class="flex flex-wrap gap40">
        @foreach(['Tổng thực nhận'=>$income->total, 'Hôm nay'=>$income->day_total, 'Tháng này'=>$income->month_total, 'Năm nay'=>$income->year_total, 'COD'=>$income->cod, 'VNPay'=>$income->vnpay, 'Trung bình mỗi đơn đã thanh toán'=>$income->n ? $income->total / $income->n : 0] as $label=>$value)
            <div><div class="body-text mb-2">{{ $label }}</div><h5>{{ number_format($value ?? 0,0,',','.') }} đ</h5></div>
        @endforeach
        <div><div class="body-text mb-2">Tỷ lệ hủy và trả hàng</div><h5>{{ number_format($cancelRate,1,',','.') }}%</h5></div>
    </div>
    <details @if($review->isNotEmpty() || $expiry->isNotEmpty()) open @endif>
        <summary class="body-title">Hàng bán chạy, tồn kho và đối soát</summary>
        <div class="flex flex-wrap gap40 mt-3">
            <div><h6>Bán chạy</h6>@forelse($best as $p)<p>{{ $p->name }} · {{ $p->sold }}</p>@empty<p>Chưa có dữ liệu</p>@endforelse</div>
            <div><h6>Tồn kho từ 5 trở xuống</h6>@forelse($low as $p)<p><a href="{{ route('admin.product.edit',$p) }}">{{ $p->name }} · {{ $p->quantity }}</a></p>@empty<p>Không có</p>@endforelse</div>
            <div><h6>Đã hết hạn hoặc còn tối đa 30 ngày</h6>@forelse($expiry as $p)<p><a href="{{ route('admin.product.edit',$p) }}">{{ $p->name }} · {{ $p->lot_number }} · {{ $p->expires_on }}</a></p>@empty<p>Không có</p>@endforelse</div>
            <div><h6>Đơn chờ đối soát</h6>@forelse($review as $id)<p><a href="{{ url('/admin/order/'.$id.'/details') }}">#{{ $id }}</a></p>@empty<p>Không có</p>@endforelse</div>
        </div>
    </details>
</div>
