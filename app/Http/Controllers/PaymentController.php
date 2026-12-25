<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\CartSession;
use App\Services\VnPay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class PaymentController extends Controller
{
    public function __construct(private CartSession $cartSession) {}

    public function vnpayReturn(Request $request, VnPay $gateway)
    {
        $fields = $gateway->verify($request->query());
        $payment = $fields ? Transaction::where('mode', 'vnpay')->where('user_id', Auth::id())
            ->where('vnp_ref', $fields['vnp_TxnRef'])->first() : null;
        if (! $payment || $payment->vnp_ref !== $fields['vnp_TxnRef']
            || (string) ((int) $payment->order->total * 100) !== $fields['vnp_Amount']) {
            return view('payment.fail', ['message' => 'Không xác minh được giao dịch. Hãy đăng nhập và kiểm tra đơn hàng trước khi thanh toán lại.']);
        }
        if ($payment->order->transaction->id !== $payment->id || $payment->status === 'refunded') {
            return redirect()->route('user.order.details', $payment->order_id);
        }
        if (! $gateway->successful($fields) || $payment->status === 'declined') {
            return view('payment.fail', ['message' => $fields['vnp_ResponseCode'] === '24'
                ? 'Bạn đã hủy thanh toán VNPay.' : 'Thanh toán chưa thành công. Mã phản hồi '.$fields['vnp_ResponseCode']]);
        }
        if ($payment->status !== 'approved' || $payment->order->hasLatePayment()) {
            return view('payment.fail', ['pending' => true, 'message' => 'Đơn #'.$payment->order_id.' đang chờ xác nhận từ VNPay. Vui lòng không thanh toán lại.']);
        }
        if (session('vnp_cart') === [$payment->vnp_ref, $this->cartSession->cartSignature()]) {
            $this->cartSession->clearCart();
        }
        Session::put('order_id', $payment->order_id);

        return redirect()->route('cart.order.confirmation');
    }

    public function vnpayIPN(Request $request, VnPay $gateway)
    {
        try {
            $fields = $gateway->verify($request->query());
            $code = $fields ? $gateway->confirm($fields) : '97';
        } catch (\Throwable $error) {
            report($error);
            $code = '99';
        }
        $messages = ['00' => 'Confirm Success', '01' => 'Order not found', '02' => 'Order already confirmed',
            '04' => 'Invalid amount', '97' => 'Invalid signature', '99' => 'Unknown error'];

        return response()->json(['RspCode' => $code, 'Message' => $messages[$code]]);
    }
}
