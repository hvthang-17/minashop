@extends('layouts.admin')
@section('content')
    <style>
        .table-transaction>tbody>tr:nth-of-type(odd) {
            --bs-table-accent-bg: #fff !important;
        }
    </style>
    <div class="main-content-inner">
        <div class="main-content-wrap">
            <div class="flex items-center flex-wrap justify-between gap20 mb-27">
                <h3>Chi tiết đơn hàng</h3>
                <ul class="breadcrumbs flex items-center flex-wrap justify-start gap10">
                    <li>
                        <a href="{{ route('admin.index') }}">
                            <div class="text-tiny">Bảng điều khiển</div>
                        </a>
                    </li>
                    <li>
                        <i class="icon-chevron-right"></i>
                    </li>
                    <li>
                        <div class="text-tiny">Chi tiết đơn hàng</div>
                    </li>
                </ul>
            </div>

            <div class="wg-box">
                <div class="flex items-center justify-between gap10 flex-wrap">
                    <div class="wg-filter flex-grow">
                        <h5>Chi tiết đơn hàng</h5>
                    </div>
                    <a class="tf-button style-1 w208" href="{{ route('admin.orders') }}">Quay lại</a>
                </div>
                <div class="table-responsive">
                    @if ($errors->any()) <p class="alert alert-danger">{{ $errors->first() }}</p> @endif
                    @if (Session::has('status'))
                        <p class="alert alert-success">{{ Session::get('status') }}</p>
                    @endif
                    <table class="table table-striped table-bordered">
                        <tr>
                            <th>Mã đơn hàng</th>
                            <td>{{ $order->id }}</td>
                            <th>SĐT</th>
                            <td>{{ $order->phone }}</td>
                            <th>Mã bưu điện</th>
                            <td>{{ $order->zip }}</td>
                        </tr>

                        <tr>
                            <th>Ngày đặt hàng</th>
                            <td>{{ $order->created_at }}</td>
                            <th>Ngày giao</th>
                            <td>{{ $order->delivered_date }}</td>
                            <th>{{ $order->returned_at ? 'Ngày trả hàng' : 'Ngày hủy' }}</th>
                            <td>{{ $order->returned_at ?? $order->canceled_date }}</td>
                        </tr>

                        <tr>
                            <th>Tình trạng đơn hàng</th>
                            <td colspan="5">
                                <span class="badge {{ match ($order->status) { 'delivered' => 'bg-success', 'canceled', 'returned' => 'bg-danger', default => 'bg-warning' } }}">{{ \App\Models\Order::LABELS[$order->status] ?? $order->status }}</span>
                            </td>
                        </tr>
                    </table>
                </div>
                <div class="divider"></div>
            </div>

            <div class="wg-box">
                <div class="flex items-center justify-between gap10 flex-wrap">
                    <div class="wg-filter flex-grow">
                        <h5>Sản phẩm đã đặt</h5>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>Tên</th>
                                <th class="text-center">Giá</th>
                                <th class="text-center">Số lượng</th>
                                <th class="text-center">SKU</th>
                                <th class="text-center">Danh mục</th>
                                <th class="text-center">Thương hiệu</th>
                                <th class="text-center">Tùy chọn</th>
                                <th class="text-center">Tình trạng trả lại</th>
                                <th class="text-center">Hành động</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orderItems as $item)
                                <tr>
                                    <td class="pname">
                                        <div class="image">
                                            <img src="{{ asset('uploads/products/thumbnails') }}/{{ $item->product_snapshot['image'] ?? $item->product->image }}"
                                                alt="{{ $item->product_snapshot['name'] ?? $item->product->name }}" class="image">
                                        </div>
                                        <div class="name">
                                            <a @unless($item->product->trashed()) href="{{ route('shop.product.details', ['product_slug' => $item->product->slug]) }}" @endunless
                                                target="_blank" class="body-title-2">{{ $item->product_snapshot['name'] ?? $item->product->name }}</a>
                                        </div>
                                    </td>
                                    <td class="text-center">{{ $item->price }}</td>
                                    <td class="text-center">{{ $item->quantity }}</td>
                                    <td class="text-center">{{ $item->product_snapshot['SKU'] ?? $item->product->SKU }}</td>
                                    <td class="text-center">{{ $item->product_snapshot['category'] ?? $item->product->category?->name }}</td>
                                    <td class="text-center">{{ $item->product_snapshot['brand'] ?? $item->product->brand?->name }}</td>
                                    <td class="text-center">{{ $item->options }}</td>
                                    <td class="text-center">{{ $item->rstatus == 0 ? 'Không' : 'Có' }}</td>
                                    <td class="text-center">
                                        <div class="list-icon-function view-icon">
                                            <div class="item eye">
                                                <i class="icon-eye"></i>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="divider"></div>
                <div class="flex items-center justify-between flex-wrap gap10 wgp-pagination">
                    {{ $orderItems->links('pagination::bootstrap-5') }}
                </div>
            </div>

            <div class="wg-box mt-5">
                <h5>Địa chỉ giao hàng</h5>
                <div class="my-account__address-item col-md-6">
                    <div class="my-account__address-item__detail">
                        <p>Họ và tên: {{$order->name}}</p>
                        <p>Số điện thoại: {{$order->phone}}</p>
                        <p>Số nhà, tên đường: {{$order->address}}</p>
                        <p>Mã bưu điện: {{$order->zip}}</p>
                        <p>Phường / Xã: {{$order->locality}}</p>
                        <p>Quận / Huyện: {{$order->state}}</p>
                        <p>Tỉnh / Thành phố: {{$order->city}}, {{$order->country}}</p>
                        <p>Điểm nhận biết: {{$order->landmark}}</p>

                    </div>
                </div>
            </div>

            <div class="wg-box mt-5">
                <h5>Giao dịch</h5>
                @foreach ($order->transactions()->where('review_reason', 'late_success')->get() as $late)
                    <p class="alert alert-warning">VNPay báo thành công muộn cho mã {{ $late->vnp_ref }}. Hãy đối soát trước khi xử lý tiếp.</p>
                @endforeach
                <table class="table table-striped table-bordered table-transaction">
                    <tbody>
                        <tr>
                            <th>Giá trị đơn hàng</th>
                            <td>{{ $order->subtotal }}</td>
                            <th>Thuế</th>
                            <td>{{ $order->tax }}</td>
                            <th>Giảm giá</th>
                            <td>{{ $order->discount }}</td>
                        </tr>
                        <tr>
                            <th>Tổng cộng</th>
                            <td>{{ $order->total }}
                                @if ($order->shipping_fee > 0)<br><small>Phí vận chuyển {{ number_format($order->shipping_fee) }} VNĐ</small>@endif
                                @if ($order->coupon_code)<br><small>Mã giảm giá {{ $order->coupon_code }}</small>@endif
                            </td>
                            <th>Phương thức thanh toán</th>
                            <td>{{ strtoupper($transaction->mode) }}
                                @if ($transaction->mode === 'vnpay')
                                    <br><small>Mã tham chiếu {{ $transaction->vnp_ref }}</small>
                                    @if ($transaction->vnp_transaction_no)
                                        <br><small>Mã giao dịch {{ $transaction->vnp_transaction_no }}</small>
                                    @endif
                                    @if ($transaction->status === 'pending' && now()->gt($transaction->vnp_expires_at))
                                        <br><small>Hết hạn thanh toán, chờ đối soát</small>
                                    @endif
                                @endif</td>
                            <th>Tình trạng</th>
                            <td>
                                @if ($transaction->refund_status === 'pending')
                                    <span class="badge bg-warning">Chờ xác nhận hoàn tiền</span>
                                @elseif ($transaction->refund_status === 'rejected')
                                    <span class="badge bg-danger">Hoàn tiền bị từ chối</span>
                                @elseif ($transaction->review_reason)
                                    <span class="badge bg-warning">Chờ đối soát</span>
                                @elseif ($transaction->status == 'approved')
                                    <span class="badge bg-success">Được phê duyệt</span>
                                @elseif($transaction->status == 'declined')
                                    <span class="badge bg-danger">Bị từ chối</span>
                                @elseif($transaction->status == 'refunded')
                                    <span class="badge bg-secondary">Đã hoàn tiền</span>
                                @else
                                    <span class="badge bg-warning">Đang chờ</span>
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="wg-box mt-5">
                <h5>Cập nhật trạng thái đơn hàng</h5>
                <form action="{{ route('admin.order.status.update') }}" method="POST">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="order_id" value="{{ $order->id }}">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="select">
                                <select name="order_status" id="order_status">
                                    @foreach (array_merge([$order->status], $order->nextStatuses()) as $status)
                                        <option value="{{ $status }}" @selected($order->status === $status)>{{ \App\Models\Order::LABELS[$status] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary tf-button w208" @disabled(!$order->nextStatuses())>Cập nhật trạng thái</button>
                        </div>
                    </div>
                </form>

                @if ($order->canRefund())
                    <form method="POST" action="{{ route('admin.order.refund', $order->id) }}" class="mt-3"
                          onsubmit="return window.confirm('Xác nhận hoàn toàn bộ {{ number_format($order->total) }} VNĐ cho đơn #{{ $order->id }}?')">
                        @csrf
                        <label><input type="checkbox" name="confirm" value="1" required>
                            {{ $order->status === 'delivered' ? 'Đã nhận lại đủ hàng' : 'Xác nhận hủy đơn' }}
                            {{ $transaction->mode === 'cod' ? 'và đã trả tiền cho khách' : 'và yêu cầu hoàn toàn bộ qua VNPay' }}
                        </label>
                        <button type="submit" class="btn btn-primary tf-button w208">Hoàn tiền</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
