@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <div class="order-complete__message">
            <svg width="80" height="80" viewBox="0 0 80 80" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="40" cy="40" r="40" fill="#B94A48" />
                <path d="M52 28 L28 52 M28 28 L52 52" stroke="white" stroke-width="6" stroke-linecap="round" />
            </svg>
            <h3>Đặt hàng thất bại</h3>
            <p>{{ $message }}</p>
            <a href="{{ route('cart.index') }}" class="btn btn-secondary mt-3">Quay lại giỏ hàng</a>
        </div>
    </div>
@endsection
