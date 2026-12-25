<?php

namespace App\Http\Controllers;

use App\Http\Requests\CartItemRequest;
use App\Models\Product;
use App\Services\CartItems;
use Surfsidemedia\Shoppingcart\Facades\Cart;

class WishlistController extends Controller
{
    public function __construct(private CartItems $cartItems) {}

    public function index()
    {
        $items = Cart::instance('wishlist')->content();

        $images = Product::whereKey($items->pluck('id')->all())->pluck('image', 'id');

        return view('wishlist', compact('images', 'items'));
    }

    public function add_to_wishlist(CartItemRequest $request)
    {

        $product = Product::findOrFail($request->integer('id'));
        $wishlist = Cart::instance('wishlist');
        if (! $wishlist->content()->contains('id', $product->id)) {
            $wishlist->add($product->id, $product->displayName(), $request->integer('quantity'), $product->sale_price ?? $product->regular_price)
                ->associate(Product::class);
        }

        return redirect()->back();
    }

    public function remove_item($rowId)
    {
        $this->cartItems->row('wishlist', $rowId);
        Cart::instance('wishlist')->remove($rowId);

        return redirect()->back();
    }

    public function empty_wishlist()
    {
        Cart::instance('wishlist')->destroy();

        return redirect()->back();
    }

    public function move_to_cart($rowId)
    {
        $item = $this->cartItems->row('wishlist', $rowId);
        $this->cartItems->add($item->id, $item->qty);
        Cart::instance('wishlist')->remove($rowId);

        return redirect()->back();
    }
}
