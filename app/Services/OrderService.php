<?php

namespace App\Services;

use App\Http\Requests\CheckoutRequest;
use App\Models\Address;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private CartSession $cartSession, private OrderTotals $totals, private VnPay $gateway) {}

    // A repeated checkout returns its existing order, otherwise return the new payment.
    public function place(CheckoutRequest $request, \Illuminate\Support\Collection $items): Order|Transaction
    {
        return DB::transaction(function () use ($items, $request) {
            $user_id = $request->user()->id;
            User::lockForUpdate()->findOrFail($user_id);
            $amounts = $this->totals->quote(lock: true);
            if (! $amounts) {
                throw ValidationException::withMessages(['mode' => 'Mã giảm giá không còn hợp lệ. Vui lòng kiểm tra tổng tiền.']);
            }
            $key = $this->cartSession->checkoutKey($amounts);
            if ($request->has('checkout_key') && ! hash_equals($key, $request->input('checkout_key'))) {
                throw ValidationException::withMessages(['mode' => 'Thông tin thanh toán đã thay đổi. Vui lòng tải lại trang.']);
            }
            $existing = Order::where('checkout_key', $key)->where('user_id', $user_id)->first();
            if ($existing) {
                return $existing;
            }
            $products = Product::with(['brand', 'category'])->whereIn('id', $items->pluck('id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($items as $item) {
                $product = $products->get($item->id);
                if (! $product || ! $product->matchesSnapshot($item->options->all()) || $product->isExpired() || $product->stock_status !== 'Có hàng' || $item->qty < 1 || $product->quantity < $item->qty
                    || (float) $item->price !== (float) ($product->sale_price ?? $product->regular_price)) {
                    throw ValidationException::withMessages(['mode' => 'Giá hoặc tồn kho đã thay đổi. Vui lòng cập nhật giỏ hàng.']);
                }
                $product->quantity -= $item->qty;
            }

            $address = Address::where('user_id', $user_id)->where('isdefault', true)->first();

            if (! $address) {
                $address = new Address;
                $address->forceFill($request->shippingAddress());
                $address->country = '';
                $address->user_id = $user_id;
                $address->isdefault = true;
                $address->save();
            }

            $order = new Order;
            $order->forceFill($amounts);
            $order->user_id = $user_id;
            $order->status = 'pending';
            $order->checkout_key = $key;
            $order->coupon_id = session('coupon.id');
            $order->coupon_code = session('coupon.code');
            if (max($order->shipping_fee, $order->total, $order->subtotal, $order->discount, $order->tax) >= 10000000000000) {
                throw ValidationException::withMessages(['mode' => 'Tổng tiền vượt quá giới hạn cho phép.']);
            }
            if ($order->total < 0 || ($request->mode === 'vnpay' && $order->total < 5000)) {
                throw ValidationException::withMessages(['mode' => 'Vui lòng kiểm tra tổng tiền. VNPay yêu cầu tối thiểu 5.000 đồng.']);
            }
            $order->name = $address->name;
            $order->phone = $address->phone;
            $order->locality = $address->locality;
            $order->address = $address->address;
            $order->city = $address->city;
            $order->state = $address->state;
            $order->country = $address->country;
            $order->landmark = $address->landmark;
            $order->zip = $address->zip;
            $order->save();

            foreach ($items as $item) {
                $line = new OrderItem;
                $line->product_id = $item->id;
                $line->price = $item->price;
                $line->product_snapshot = $products[$item->id]->orderSnapshot();
                $line->quantity = $item->qty;
                $order->orderItems()->save($line);
                $products[$item->id]->save();
            }

            $payment = new Transaction;
            $payment->user_id = $user_id;
            $payment->order_id = $order->id;
            $payment->mode = $request->mode;
            $payment->status = 'pending';
            if ($payment->mode === 'vnpay') {
                $this->gateway->start($order, $payment, $request->ip());
            }
            $payment->save();
            if ($payment->mode === 'cod') {
                DB::afterCommit(fn () => EmailService::notifyBuyer($order));
            }

            return $payment;
        }, 3);
    }
}
