<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Surfsidemedia\Shoppingcart\Facades\Cart;

class CartSession
{
    public function cartSignature(): string
    {
        return hash('sha256', serialize(Cart::instance('cart')->content()->map(
            fn ($item) => [$item->id, $item->qty, $item->price]
        )->all()));
    }

    // Keep the original reservation when checkout has consumed the last coupon use.
    public function pendingCartOrder(): ?int
    {
        if (! session('vnp_cart.0') || session('vnp_cart.1') !== $this->cartSignature()) {
            return null;
        }

        return Transaction::where('user_id', Auth::id())->where('mode', 'vnpay')
            ->where('vnp_ref', session('vnp_cart.0'))->where('status', 'pending')->value('order_id');
    }

    // IPN may arrive after the buyer has already returned from VNPay.
    public function clearConfirmedCart(): bool
    {
        $reference = session('vnp_cart.0');
        if (! $reference || ! Auth::check() || session('vnp_cart.1') !== $this->cartSignature()) {
            return false;
        }
        $payment = Transaction::where('mode', 'vnpay')->where('user_id', Auth::id())
            ->where('vnp_ref', $reference)->where('status', 'approved')->first();
        if (! $payment || $payment->order->hasLatePayment()) {
            return false;
        }

        $this->clearCart();
        Session::put('order_id', $payment->order_id);

        return true;
    }

    public function clearCart(): void
    {
        Cart::instance('cart')->destroy();
        Session::put('cart_nonce', (string) Str::uuid());
        Session::forget(['checkout', 'coupon', 'discounts', 'vnp_cart']);
    }

    public function checkoutKey(array $amounts): string
    {
        if (! session()->has('cart_nonce')) {
            session()->put('cart_nonce', session()->getId());
        }
        $nonce = session('cart_nonce');

        return hash('sha256', serialize([Auth::id(), $nonce, $this->cartSignature(), session('coupon.id'), $amounts]));
    }
}
