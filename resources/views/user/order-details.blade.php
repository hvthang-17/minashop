@extends('layouts.app')

@section('content')
    <style>
        .pt-90 {
            padding-top: 90px !important;
        }

        .pr-6px {
            padding-right: 6px;
            text-transform: uppercase;
        }

        .my-account .page-title {
            font-size: 1.5rem;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 40px;
            border-bottom: 1px solid;
            padding-bottom: 13px;
        }

        .my-account .wg-box {
            display: -webkit-box;
            display: -moz-box;
            display: -ms-flexbox;
            display: -webkit-flex;
            display: flex;
            padding: 24px;
            flex-direction: column;
            gap: 24px;
            border-radius: 12px;
            background: var(--White);
            box-shadow: 0px 4px 24px 2px rgba(20, 25, 38, 0.05);
        }

        .bg-success {
            background-color: #40c710 !important;
        }

        .bg-danger {
            background-color: #f44032 !important;
        }

        .bg-warning {
            background-color: #f5d700 !important;
            color: #000;
        }

        .table-transaction>tbody>tr:nth-of-type(odd) {
            --bs-table-accent-bg: #fff !important;
        }

        .table-transaction th,
        .table-transaction td {
            padding: 0.625rem 1.5rem .25rem !important;
            color: #000 !important;
        }

        .table> :not(caption)>tr>th {
            padding: 0.625rem 1.5rem .25rem !important;
            background-color: #6a6e51 !important;
        }

        .table-bordered>:not(caption)>*>* {
            border-width: inherit;
            line-height: 32px;
            font-size: 14px;
            border: 1px solid #e1e1e1;
            vertical-align: middle;
        }

        .table-striped .image {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 50px;
            height: 50px;
            flex-shrink: 0;
            border-radius: 10px;
            overflow: hidden;
        }

        .table-striped td:nth-child(1) {
            min-width: 250px;
            padding-bottom: 7px;
        }

        .pname {
            display: flex;
            gap: 13px;
        }

        .table-bordered> :not(caption)>tr>th,
        .table-bordered> :not(caption)>tr>td {
            border-width: 1px 1px;
            border-color: #6a6e51;
        }
    </style>
    <main class="pt-90" style="padding-top: 0px;">
        <div class="mb-4 pb-4"></div>
        <section class="my-account container">
            <h2 class="page-title">Chi tiết đơn hàng</h2>
            <div class="row">
                <div class="col-lg-2">
                    @include('user.account-nav')
                </div>
                <div class="col-lg-10">
                    <div class="wg-box">
                        <div class="flex items-center justify-between gap10 flex-wrap">
                            <div class="row">
                                <div class="col-6">
                                    <h5>Thông tin đơn hàng</h5>
                                </div>
                                <div class="col-6 text-right">
                                    <a class="btn btn-sm btn-danger" href="{{ route('user.orders') }}">Quay lại</a>
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive">
                            @if ($errors->any()) <p class="alert alert-danger">{{ $errors->first() }}</p> @endif
                    @if (Session::has('status'))
                                <p class="alert alert-success">{{ Session::get('status') }}</p>
                            @endif
                            <table class="table table-bordered">
                                <tr>
                                    <th>Mã đơn hàng</th>
                                    <td>{{ $order->id }}</td>
                                    <th>Số điện thoại</th>
                                    <td>{{ $order->phone }}</td>
                                    <th>Mã bưu điện</th>
                                    <td>{{ $order->zip }}</td>
                                </tr>

                                <tr>
                                    <th>Ngày đặt hàng</th>
                                    <td>{{ $order->created_at }}</td>
                                    <th>Ngày giao hàng</th>
                                    <td>{{ $order->delivered_date }}</td>
                                    <th>{{ $order->returned_at ? 'Ngày trả hàng' : 'Ngày hủy đơn' }}</th>
                                    <td>{{ $order->returned_at ?? $order->canceled_date }}</td>
                                </tr>

                                <tr>
                                    <th>Trạng thái đơn hàng</th>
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
                                        <th>Tên sản phẩm</th>
                                        <th class="text-center">Giá</th>
                                        <th class="text-center">Số lượng</th>
                                        <th class="text-center">SKU</th>
                                        <th class="text-center">Danh mục</th>
                                        <th class="text-center">Thương hiệu</th>
                                        <th class="text-center">Tùy chọn</th>
                                        <th class="text-center">Trạng thái trả hàng</th>
                                        <th class="text-center">Thao tác</th>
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
                                            <td class="text-center">{{ $item->price }} VNĐ</td>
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
                                <p>{{ $order->name }}</p>
                                <p>{{ $order->address }}</p>
                                <p>{{ $order->locality }}</p>
                                <p>{{ $order->city }}, {{ $order->country }}</p>
                                <p>{{ $order->landmark }}</p>
                                <p>{{ $order->zip }}</p>
                                <br>
                                <p>Di động: {{ $order->phone }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="wg-box mt-5">
                        <h5>Giao dịch</h5>
                        <table class="table table-striped table-bordered table-transaction">
                            <tbody>
                                <tr>
                                    <th>Tạm tính</th>
                                    <td>{{ $order->subtotal }} VNĐ</td>
                                    <th>Thuế</th>
                                    <td>{{ $order->tax }} VNĐ</td>
                                    <th>Giảm giá</th>
                                    <td>{{ $order->discount }} VNĐ</td>
                                </tr>
                                <tr>
                                    <th>Tổng cộng</th>
                                    <td>{{ $order->total }} VNĐ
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
                                            <span class="badge bg-success">Đã duyệt</span>
                                        @elseif($transaction->status == 'declined')
                                            <span class="badge bg-danger">Bị từ chối</span>
                                        @elseif($transaction->status == 'refunded')
                                            <span class="badge bg-secondary">Đã hoàn tiền</span>
                                        @else
                                            <span class="badge bg-warning">Đang chờ xử lý</span>
                                        @endif
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    @if ($order->hasLatePayment())
                        <p class="alert alert-warning">Cửa hàng cần đối soát giao dịch. Vui lòng không thanh toán lại.</p>
                    @elseif ($order->canRetry())
                        <form class="mt-3 text-end" action="{{ route('user.order.retry', $order->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-primary">{{ $transaction->status === 'pending' ? 'Tiếp tục thanh toán' : 'Thanh toán lại' }}</button>
                        </form>
                    @endif
                    @if (in_array('canceled', $order->nextStatuses(), true))
                        <div class="wg-box mt-5 text-right">
                            <form action="{{ route('user.order.cancel') }}" method="POST">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="order_id" value="{{ $order->id }}">
                                <button type="button" class="btn btn-danger cancel-order">Hủy đơn hàng</button>
                            </form>
                        </div>
                    @endif

                </div>
            </div>
        </section>
    </main>
@endsection

{{-- Tạo thông báo Y/N khi xóa --}}
@push('scripts')
    <script>
        $(function() {
            $('.cancel-order').on('click', function(e) {
                e.preventDefault();
                var form = $(this).closest('form');
                swal({
                    title: "Bạn có chắc không?",
                    text: "Bạn muốn hủy đơn hàng này?",
                    icon: "warning",
                    buttons: ["Không", "Có"],
                    dangerMode: true,
                }).then(function(result) {
                    if (result) {
                        form.submit();
                    }
                });
            });
        });
    </script>
@endpush
