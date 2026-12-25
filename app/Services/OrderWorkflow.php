<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderWorkflow
{
    public function transition(int $id, string $target, ?int $buyer = null): void
    {
        DB::transaction(function () use ($id, $target, $buyer) {
            $order = Order::when($buyer, fn ($q) => $q->where('user_id', $buyer))->lockForUpdate()->findOrFail($id);
            $payment = $order->transaction;
            if (($buyer && $target !== 'canceled') || ! in_array($target, $order->nextStatuses(), true)) {
                throw ValidationException::withMessages(['order_status' => 'Không thể chuyển trạng thái này. Hãy kiểm tra đơn và giao dịch.']);
            }
            if ($target === 'canceled') {
                $payment->status = 'declined';
                $payment->save();
                $this->release($order);

                return;
            }
            if ($target === 'delivered') {
                $order->delivered_date = today();
                if ($payment->mode === 'cod') {
                    $payment->status = 'approved';
                    $payment->save();
                }
            }
            $order->status = $target;
            $order->save();
            EmailService::statusChanged($order);
        }, 3);
    }

    // Caller owns a row lock on the order for the duration of the transaction.
    public function release(Order $order): void
    {
        if ($order->stock_released_at || in_array($order->status, ['canceled', 'returned'], true)) {
            return;
        }
        foreach ($order->orderItems()->orderBy('product_id')->get() as $item) {
            Product::withTrashed()->whereKey($item->product_id)->increment('quantity', $item->quantity);
        }

        if ($order->status === 'delivered') {
            $order->status = 'returned';
            $order->returned_at = now();
            $order->orderItems()->update(['rstatus' => true]);
        } else {
            $order->status = 'canceled';
            $order->canceled_date = today();
        }
        $order->stock_released_at = now();
        $order->save();
        $payment = $order->transaction()->first();
        if ($payment?->mode === 'cod' || $payment?->status === 'refunded') {
            EmailService::statusChanged($order, $payment->status === 'refunded');
        }
    }

    public function retry(int $id, int $buyer, string $ip, VnPay $gateway): Transaction
    {
        return DB::transaction(function () use ($id, $buyer, $ip, $gateway) {
            $order = Order::where('user_id', $buyer)->lockForUpdate()->findOrFail($id);
            // Take the coupon lock before any snapshot reads under MySQL REPEATABLE READ.
            $coupon = $order->coupon_id ? Coupon::lockForUpdate()->find($order->coupon_id) : null;
            if (! $order->canRetry()) {
                throw ValidationException::withMessages(['payment' => 'Đơn này chưa thể thanh toán lại. Vui lòng kiểm tra trạng thái.']);
            }
            if ($order->transaction->status === 'pending') {
                return $order->transaction;
            }
            if ($order->coupon_id) {
                if (! $coupon || $coupon->code !== $order->coupon_code ||
                    ! $coupon->available($buyer, (float) $order->subtotal + $order->discount) ||
                    $coupon->discountFor((float) $order->subtotal + $order->discount) != $order->discount) {
                    throw ValidationException::withMessages(['payment' => 'Mã giảm giá đã thay đổi. Vui lòng đặt đơn mới.']);
                }
            }
            foreach ($order->orderItems()->orderBy('product_id')->get() as $item) {
                $product = Product::lockForUpdate()->find($item->product_id);
                if (! $product || ! $product->matchesSnapshot($item->product_snapshot ?? []) || $product->isExpired() || $product->stock_status !== 'Có hàng' || $product->quantity < $item->quantity
                    || (float) ($product->sale_price ?? $product->regular_price) !== (float) $item->price) {
                    throw ValidationException::withMessages(['payment' => 'Giá hoặc tồn kho đã thay đổi. Vui lòng đặt đơn mới.']);
                }
                $product->decrement('quantity', $item->quantity);
            }
            $order->status = 'pending';
            $order->stock_released_at = $order->canceled_date = null;
            $order->save();
            $attempt = new Transaction;
            $attempt->user_id = $buyer;
            $attempt->order_id = $order->id;
            $attempt->mode = 'vnpay';
            $attempt->status = 'pending';
            $gateway->start($order, $attempt, $ip);
            $attempt->save();

            return $attempt;
        }, 3);
    }
}
