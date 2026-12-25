<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Address;
use App\Models\Order;
use App\Services\CartSession;
use App\Services\OrderTotals;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Surfsidemedia\Shoppingcart\Facades\Cart;

class CheckoutController extends Controller
{
    public function __construct(private CartSession $cartSession, private OrderTotals $totals) {}

    public function checkout()
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        if ($this->cartSession->clearConfirmedCart()) {
            return redirect()->route('cart.order.confirmation');
        }

        if ($pending = $this->cartSession->pendingCartOrder()) {
            return redirect()->route('user.order.details', $pending);
        }

        $amounts = $this->totals->preview();
        $checkoutKey = $this->cartSession->checkoutKey($amounts);
        $address = Address::where('user_id', Auth::user()->id)->where('isdefault', 1)->first();

        return view('checkout', compact('address', 'amounts', 'checkoutKey'));
    }

    public function place_an_order(CheckoutRequest $request, \App\Services\OrderService $orders)
    {

        $items = Cart::instance('cart')->content();
        if ($items->isEmpty()) {
            return redirect()->route('cart.index');
        }

        if ($pending = $this->cartSession->pendingCartOrder()) {
            return redirect()->route('user.order.details', $pending);
        }

        $result = $orders->place($request, $items);
        if ($result instanceof Order) {
            return redirect()->route('user.order.details', $result->id);
        }
        if ($result->mode === 'vnpay') {
            Session::put('vnp_cart', [$result->vnp_ref, $this->cartSession->cartSignature()]);

            return redirect()->away($result->payment_url);
        }
        $this->cartSession->clearCart();
        Session::put('order_id', $result->order_id);

        return redirect()->route('cart.order.confirmation');
    }

    public function order_confirmation()
    {
        if (Session::has('order_id')) {
            $order = Order::with(['transaction', 'orderItems.product'])->where('user_id', Auth::id())->findOrFail(Session::get('order_id'));
            if (in_array($order->status, ['canceled', 'returned'], true)) {
                return redirect()->route('user.order.details', $order->id);
            }

            return view('order-confirmation', compact('order'));
        }

        return redirect()->route('cart.index');
    }
}
