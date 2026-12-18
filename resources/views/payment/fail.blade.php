@extends('layouts.app')
@section('content')

<main class="pt-90">
    <div class="mb-4 pb-4"></div>
    <section class="container">
        <div class="text-center">
            <h1>{{ ($pending ?? false) ? 'Đang xác nhận thanh toán' : 'Thông báo thanh toán VNPay' }}</h1>
            <p>{{ $message }}</p>
            <a href="{{ route('user.orders') }}" class="btn btn-outline-primary">Đơn hàng của tôi</a><a href="{{ route('cart.index') }}" class="btn btn-primary">Quay về giỏ hàng</a>
        </div>
    </section>
</main>

@endsection
