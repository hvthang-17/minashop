<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancelOrderRequest;
use App\Http\Requests\ReviewRequest;
use App\Models\Comment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\EmailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    public function index()
    {
        return view('user.index');
    }

    public function orders()
    {
        $orders = Order::withCount('orderItems')->where('user_id', Auth::user()->id)->orderBy('created_at', 'desc')->paginate(10);

        return view('user.orders', compact('orders'));
    }

    public function order_details($order_id)
    {
        $order = Order::where('user_id', Auth::user()->id)->where('id', $order_id)->first();
        if ($order) {
            $orderItems = OrderItem::with(['product.brand', 'product.category'])->where('order_id', $order_id)->orderBy('id')->paginate(12);
            $transaction = $order->transaction;

            return view('user.order-details', compact('order', 'orderItems', 'transaction'));
        } else {
            return redirect()->route('login');
        }
    }

    public function order_cancel(CancelOrderRequest $request, \App\Services\OrderWorkflow $workflow)
    {

        $workflow->transition($request->integer('order_id'), 'canceled', Auth::id());

        return back()->with('status', 'Đơn hàng đã được hủy thành công!');
    }

    public function retryPayment(Request $request, int $order_id, \App\Services\OrderWorkflow $workflow, \App\Services\VnPay $gateway)
    {
        $previous = Order::where('user_id', Auth::id())->findOrFail($order_id)->transaction;
        $payment = $workflow->retry($order_id, Auth::id(), $request->ip(), $gateway);
        if (session('vnp_cart.0') === $previous?->vnp_ref && session()->has('vnp_cart')) {
            session()->put('vnp_cart.0', $payment->vnp_ref);
        }

        return redirect()->away($payment->payment_url);
    }

    public function comment_store(ReviewRequest $request, $productId)
    {
        \App\Models\Product::findOrFail($productId);
        $validated = $request->validated();

        $comment = new Comment([
            'product_id' => $productId,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'review' => $validated['review'],
            'rating' => $validated['rating'],
        ]);

        $comment->save();

        $toEmail = $validated['email'];
        $subject = 'Thư cảm ơn đánh giá sản phẩm';
        $message = 'Đây là email tự động gửi qua Gmail.';

        EmailService::sendEmail($toEmail, $subject, $message);

        return back()->with('success', 'Bình luận đã được gửi thành công!');
    }
}
