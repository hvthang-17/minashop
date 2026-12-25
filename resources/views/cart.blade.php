@extends('layouts.app')
@section('content')
<style>
  .text-success {
    color: green !important;
  }
  .text-danger {
    color: red !important;
  }
</style>
<main class="pt-90">
    <div class="mb-4 pb-4"></div>
    <section class="shop-checkout container">
      <h2 class="page-title">Giỏ hàng</h2>
      <div class="checkout-steps">
        <a href="javascript:void(0)" class="checkout-steps__item active">
          <span class="checkout-steps__item-number">01</span>
          <span class="checkout-steps__item-title">
            <span>Giỏ hàng</span>
            <em>Quản lý danh sách sản phẩm của bạn</em>
          </span>
        </a>
        <a href="javascript:void(0)" class="checkout-steps__item">
          <span class="checkout-steps__item-number">02</span>
          <span class="checkout-steps__item-title">
            <span>Vận chuyển và Thanh toán</span>
            <em>Hoàn tất thanh toán</em>
          </span>
        </a>
        <a href="javascript:void(0)" class="checkout-steps__item">
          <span class="checkout-steps__item-number">03</span>
          <span class="checkout-steps__item-title">
            <span>Xác nhận</span>
            <em>Kiểm tra và gửi đơn hàng</em>
          </span>
        </a>
      </div>
      <div class="shopping-cart">
        @if($items->count()>0)
        <div class="cart-table__wrapper">
          <table class="cart-table">
            <thead>
              <tr>
                <th>Sản phẩm</th>
                <th></th>
                <th>Giá</th>
                <th>Số lượng</th>
                <th>Tạm tính</th>
                <th></th>
              </tr>
            </thead>
            <tbody>

            @foreach ($items as $item)

              <tr>
                <td>
                  <div class="shopping-cart__product-item">
                    <img loading="lazy" src="{{ isset($images[$item->id]) ? asset('uploads/products/thumbnails/' . $images[$item->id]) : asset('images/default.png') }}" width="120" height="120" alt="{{$item->name}}" />
                  </div>
                </td>
                <td>
                  <div class="shopping-cart__product-item__detail">
                    <h4>{{$item->name}}</h4>
                  </div>
                </td>
                <td>
                  <span class="shopping-cart__product-price">{{$item->price}} VNĐ</span>
                </td>
                <td>
                  <div class="qty-control position-relative">
                    <input type="number" aria-label="Số lượng" name="quantity" value="{{$item->qty}}" min="1" class="qty-control__number text-center">
                    <form method="POST" action="{{route('cart.qty.decrease', ['rowId'=>$item->rowId])}}">
                      @csrf
                      @method('PUT')
                      <button type="button" aria-label="Giảm số lượng" class="qty-control__reduce">-</button>
                    </form>
                    <form method="POST" action="{{route('cart.qty.increase', ['rowId'=>$item->rowId])}}">
                      @csrf
                      @method('PUT')
                      <button type="button" aria-label="Tăng số lượng" class="qty-control__increase">+</button>
                    </form>
                  </div>
                </td>
                <td>
                  <span class="shopping-cart__subtotal">{{$item->subTotal()}} VNĐ</span>
                </td>
                <td>
                  <form method="POST" action="{{route('cart.item.remove', ['rowId'=>$item->rowId])}}">
                    @csrf
                    @method('DELETE')
                    <a href="javascript:void(0)" aria-label="Xóa {{ $item->name }} khỏi giỏ" class="remove-cart">
                      <svg width="10" height="10" viewBox="0 0 10 10" fill="#767676" xmlns="http://www.w3.org/2000/svg">
                        <path d="M0.259435 8.85506L9.11449 0L10 0.885506L1.14494 9.74056L0.259435 8.85506Z" />
                        <path d="M0.885506 0.0889838L9.74057 8.94404L8.85506 9.82955L0 0.97449L0.885506 0.0889838Z" />
                      </svg>
                    </a>
                </form>
                </td>
              </tr>

              @endforeach

            </tbody>
          </table>

          <div class="cart-table-footer">

            @if(!Session::has('coupon'))
              <form action="{{route('cart.coupon.apply')}}" method="POST" class="position-relative bg-body">
                @csrf
                <input class="form-control" type="text" name="coupon_code" aria-label="Mã giảm giá" placeholder="Mã giảm giá" value="">
                <input class="btn-link fw-medium position-absolute top-0 end-0 h-100 px-4" type="submit" value="ÁP DỤNG MÃ GIẢM GIÁ">
              </form>
            @else
              <form action="{{route('cart.coupon.remove')}}" method="POST" class="position-relative bg-body">
                @csrf
                @method('DELETE')
                <input class="form-control" type="text" name="coupon_code" aria-label="Mã giảm giá" placeholder="Mã giảm giá" value="@if(Session::has('coupon')) {{Session::get('coupon')['code']}} Đã áp dụng! @endif">
                <input class="btn-link fw-medium position-absolute top-0 end-0 h-100 px-4" type="submit" value="XÓA MÃ GIẢM GIÁ">
              </form>
            @endif
            <form action="{{route('cart.empty')}}" method="POST" class="mt-2">
              @csrf
              @method('DELETE')
              <button class="btn btn-light" type="submit">XÓA GIỎ HÀNG</button>
            </form>
          </div>

          <div class="mt-3">
            @if(Session::has('success'))
              <p class="text-success">{{Session::get('success')}}</p>
            @elseif(Session::has('error'))
              <p class="text-danger">{{Session::get('error')}}</p>
            @endif
          </div>

        </div>
        <div class="shopping-cart__totals-wrapper">
          <div class="sticky-content">
            <div class="shopping-cart__totals">
              <h3>Tổng Giỏ Hàng</h3>
              @if(Session::has('discounts'))
              <table class="cart-totals">
                <tbody>
                  <tr>
                    <th>Tạm tính</th>
                    <td>{{Cart::instance('cart')->subtotal()}} VNĐ</td>
                  </tr>
                  <tr>
                    <th>Giảm giá {{Session::get('coupon')['code']}}</th>
                    <td>{{Session::get('discounts')['discount']}} VNĐ</td>
                  </tr>
                  <tr>
                    <th>Tạm tính sau giảm giá</th>
                    <td>{{Session::get('discounts')['subtotal']}} VNĐ</td>
                  </tr>
                  <tr>
                    <th>Vận chuyển</th>
                    <td>{{ $amounts['shipping_fee'] ? number_format($amounts['shipping_fee']).' VNĐ' : 'Miễn phí' }}</td>
                  </tr>
                  <tr>
                    <th>VAT</th>
                    <td>{{Session::get('discounts')['tax']}} VNĐ</td>
                  </tr>
                  <tr>
                    <th>Tổng cộng</th>
                    <td>{{Session::get('discounts')['total']}} VNĐ</td>
                  </tr>
                </tbody>
              </table>
              @else
              <table class="cart-totals">
                <tbody>
                  <tr>
                    <th>Tạm tính</th>
                    <td>{{Cart::instance('cart')->subtotal()}} VNĐ</td>
                  </tr>
                  <tr>
                    <th>Vận chuyển</th>
                    <td>{{ $amounts['shipping_fee'] ? number_format($amounts['shipping_fee']).' VNĐ' : 'Miễn phí' }}</td>
                  </tr>
                  <tr>
                    <th>VAT</th>
                    <td>{{number_format($amounts['tax'], 2)}} VNĐ</td>
                  </tr>
                  <tr>
                    <th>Tổng cộng</th>
                    <td>{{number_format($amounts['total'], 2)}} VNĐ</td>
                  </tr>
                </tbody>
              </table>
              @endif
            </div>
            <div class="mobile_fixed-btn_wrapper">
              <div class="button-wrapper container">
                <a href="{{route('cart.checkout')}}" class="btn btn-primary btn-checkout">TIẾN HÀNH THANH TOÁN</a>
              </div>
            </div>
          </div>
        </div>
        @else
            <div class="row">
                <div class="col-md-12 text-center pt-5 bp-5">
                    <p>Không có sản phẩm trong giỏ hàng của bạn</p>
                    <a href="{{route('shop.index')}}" class = "btn btn-light">Mua ngay</a>
                </div>
            </div>
        @endif
      </div>
    </section>
  </main>
@endsection

@push('scripts')
<script>
  $(function(){
    $(".qty-control__increase").on("click", function(){
      $(this).closest('form').submit();
    });

    $(".qty-control__reduce").on("click", function(){
      $(this).closest('form').submit();
    });

    $(".remove-cart").on("click", function(){
      $(this).closest('form').submit();
    });

  })
</script>
@endpush
