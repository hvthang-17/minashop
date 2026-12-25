<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApplyCouponRequest;
use App\Http\Requests\CartItemRequest;
use App\Models\Product;
use App\Services\CartItems;
use App\Services\CartSession;
use App\Services\OrderTotals;
use Illuminate\Support\Facades\Session;
use Surfsidemedia\Shoppingcart\Facades\Cart;

class CartController extends Controller
{
    public function __construct(private CartSession $cartSession, private CartItems $cartItems, private OrderTotals $totals) {}

    public function index()
    {
        $this->cartSession->clearConfirmedCart();
        $items = Cart::instance('cart')->content();
        $amounts = $this->totals->preview();

        $images = Product::whereKey($items->pluck('id')->all())->pluck('image', 'id');

        return view('cart', compact('images', 'items', 'amounts'));
    }

    public function add_to_cart(CartItemRequest $request)
    {

        $this->cartItems->add($request->integer('id'), $request->integer('quantity'));

        return redirect()->back();
    }

    public function increase_cart_quantity($rowId)
    {
        $product = $this->cartItems->row('cart', $rowId);
        $qty = $product->qty + 1;
        $this->cartItems->checkStock(Product::findOrFail($product->id), $qty);
        Cart::instance('cart')->update($rowId, $qty);

        return redirect()->back();
    }

    public function decrease_cart_quantity($rowId)
    {
        $product = $this->cartItems->row('cart', $rowId);
        $qty = $product->qty - 1;
        Cart::instance('cart')->update($rowId, $qty);

        return redirect()->back();
    }

    public function remove_item($rowId)
    {
        $this->cartItems->row('cart', $rowId);
        Cart::instance('cart')->remove($rowId);
        if (Cart::instance('cart')->content()->isEmpty()) {
            $this->cartSession->clearCart();
        }

        return redirect()->back();
    }

    public function empty_cart()
    {
        $this->cartSession->clearCart();

        return redirect()->back();
    }

    public function apply_coupon_code(ApplyCouponRequest $request)
    {

        if (! $this->totals->quote($request->coupon_code)) {
            return back()->with('error', 'Mã giảm giá không hợp lệ!');
        }

        return back()->with('success', 'Mã giảm giá đã được áp dụng!');
    }

    public function remove_coupon_code()
    {
        Session::forget('coupon');
        Session::forget('discounts');

        return back()->with('success', 'Mã giảm giá đã được gỡ bỏ!');
    }
}
