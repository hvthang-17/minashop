<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderStatusRequest;
use App\Http\Requests\RefundRequest;
use App\Models\Order;
use App\Models\OrderItem;

class OrderController extends Controller
{
    public function orders()
    {
        $orders = Order::withCount('orderItems')->latest()->paginate(12);

        return view('admin.orders', compact('orders'));
    }

    public function order_details($order_id)
    {
        $order = Order::findOrFail($order_id);
        $orderItems = OrderItem::with(['product.brand', 'product.category'])->where('order_id', $order_id)->orderBy('id')->paginate(12);
        $transaction = $order->transaction;

        return view('admin.order-details', compact('order', 'orderItems', 'transaction'));
    }

    public function update_order_status(OrderStatusRequest $request, \App\Services\OrderWorkflow $workflow)
    {

        $workflow->transition($request->integer('order_id'), $request->order_status);

        return back()->with('status', 'Trạng thái đã được thay đổi thành công!');
    }

    public function refund(RefundRequest $request, int $order_id, \App\Services\VnPay $gateway)
    {

        $status = $gateway->refund($order_id, $request->user()->id);

        return back()->with('status', match ($status) {
            'refunded' => 'Đã xác nhận hoàn tiền và hoàn kho.',
            'rejected' => 'Yêu cầu hoàn tiền bị từ chối. Vui lòng đối soát với VNPay.',
            default => 'Đang chờ xác nhận hoàn tiền. Không gửi lại yêu cầu.',
        });
    }
}
