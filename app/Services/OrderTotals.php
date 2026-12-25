<?php

namespace App\Services;

use App\Models\Coupon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Surfsidemedia\Shoppingcart\Facades\Cart;

class OrderTotals
{
    public function preview(): array
    {
        $quote = $this->quote();
        if ($quote === null) {
            session()->flash('error', 'Mã giảm giá không còn hợp lệ và đã được gỡ bỏ.');

            return $this->quote();
        }

        return $quote;
    }

    public function quote(?string $code = null, bool $lock = false): ?array
    {
        $cart = Cart::instance('cart');
        $gross = round($cart->content()->sum(fn ($row) => (int) round($row->price * 100) * $row->qty) / 100, 2);
        $coupon = null;
        $code ??= session('coupon.code');
        if ($code !== null) {
            $coupon = Coupon::where('code', $code)->when($lock, fn ($q) => $q->lockForUpdate())->first();
            if (! $coupon || ! $coupon->available(Auth::id(), $gross) || $cart->content()->isEmpty()) {
                Session::forget(['coupon', 'discounts']);

                return null;
            }
            Session::put('coupon', $coupon->only('id', 'code', 'type', 'value', 'cart_value'));
        }

        $discount = $coupon?->discountFor($gross) ?? 0;
        $subtotal = round($gross - $discount, 2);
        $tax_rate = round(min(100, max(0, (float) config('cart.tax'))), 2);
        $tax = round($subtotal * $tax_rate / 100, 2);
        $threshold = (float) config('cart.free_shipping_from');
        $shipping_fee = ($threshold > 0 && $subtotal >= $threshold) || $cart->content()->isEmpty()
            ? 0 : max(0, round((float) config('cart.shipping_fee')));
        $total = round($subtotal + $tax + $shipping_fee);
        $amounts = compact('discount', 'subtotal', 'tax', 'tax_rate', 'shipping_fee', 'total');

        if ($coupon) {
            Session::put('discounts', array_map(fn ($v) => number_format($v, 2, '.', ''), $amounts));
        } else {
            Session::forget('discounts');
        }

        return $amounts;
    }
}
