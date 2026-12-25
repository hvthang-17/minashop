<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Validation\ValidationException;
use Surfsidemedia\Shoppingcart\CartItem;
use Surfsidemedia\Shoppingcart\Facades\Cart;

class CartItems
{
    public function row(string $instance, string $rowId): CartItem
    {
        $row = Cart::instance($instance)->content()->get($rowId);
        abort_unless($row, 404);

        return $row;
    }

    public function add(int $id, int $quantity): void
    {
        $product = Product::findOrFail($id);
        $cart = Cart::instance('cart');
        $existing = $cart->content()->where('id', $id)->sum('qty');
        $this->checkStock($product, $existing + $quantity);
        $cart->add($id, $product->displayName(), $quantity, $product->sale_price ?? $product->regular_price, $product->stockIdentity())
            ->associate(Product::class);
    }

    public function checkStock(Product $product, int $quantity): void
    {
        if ($product->isExpired()) {
            throw ValidationException::withMessages(['quantity' => 'Sản phẩm đã hết hạn sử dụng.']);
        }
        if ($quantity < 1 || $quantity > $product->quantity || $product->stock_status !== 'Có hàng') {
            throw ValidationException::withMessages(['quantity' => 'Số lượng vượt quá tồn kho khả dụng.']);
        }
    }
}
