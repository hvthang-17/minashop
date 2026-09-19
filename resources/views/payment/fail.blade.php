@extends('layouts.app')
@section('content')

<main class="pt-90">
    <div class="mb-4 pb-4"></div>
    <section class="container">
        <div class="text-center">
            <h1 class="text-danger">Thanh toán thất bại</h1>
            <p>Đã có lỗi xảy ra trong quá trình thanh toán. Vui lòng thử lại.</p>
            <p>Mã lỗi: {{ $data['vnp_ResponseCode'] ?? 'Không xác định' }}</p>
            <a href="{{ route('cart.index') }}" class="btn btn-primary">Quay về giỏ hàng</a>
        </div>
    </section>
</main>

@endsection
