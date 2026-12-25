<h2>Mina Shop</h2>
<p>Đơn hàng #{{ $orderId }} vừa chuyển sang trạng thái <strong>{{ \App\Models\Order::LABELS[$status] }}</strong>.</p>
@if($refunded)<p>Cửa hàng đã ghi nhận hoàn tiền toàn bộ đơn hàng.</p>@endif
<p><a href="{{ route('user.order.details',$orderId) }}">Xem trạng thái hiện tại của đơn hàng</a></p>
