<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VnPay
{
    private function sign(array $fields): string
    {
        ksort($fields);

        return hash_hmac('sha512', http_build_query($fields, '', '&', PHP_QUERY_RFC1738), config('vnpay.vnp_HashSecret'));
    }

    public function start(Order $order, Transaction $payment, string $ip): string
    {
        $url = config('vnpay.vnp_Url');
        $return = config('vnpay.vnp_ReturnUrl') ?: route('payment.vnpay.return');
        if (! config('vnpay.vnp_TmnCode') || ! config('vnpay.vnp_HashSecret')
            || ! filter_var($url, FILTER_VALIDATE_URL) || ! str_starts_with($url, 'https://')
            || ! filter_var($return, FILTER_VALIDATE_URL)) {
            throw ValidationException::withMessages(['mode' => 'VNPay chưa được cấu hình đầy đủ.']);
        }
        $now = now();
        $expires = $now->copy()->addMinutes(15);
        $payment->vnp_ref = (string) Str::ulid();
        $payment->vnp_expires_at = $expires;
        $fields = [
            'vnp_Version' => '2.1.0',
            'vnp_Command' => 'pay',
            'vnp_TmnCode' => config('vnpay.vnp_TmnCode'),
            'vnp_Amount' => (int) $order->total * 100,
            'vnp_CurrCode' => 'VND',
            'vnp_TxnRef' => $payment->vnp_ref,
            'vnp_OrderInfo' => 'Thanh toan don hang '.$order->id,
            'vnp_OrderType' => 'other',
            'vnp_Locale' => 'vn',
            'vnp_ReturnUrl' => $return,
            'vnp_IpAddr' => $ip,
            'vnp_CreateDate' => $now->copy()->setTimezone('Asia/Ho_Chi_Minh')->format('YmdHis'),
            'vnp_ExpireDate' => $expires->copy()->setTimezone('Asia/Ho_Chi_Minh')->format('YmdHis'),
        ];
        ksort($fields);

        return $url.'?'.http_build_query($fields, '', '&', PHP_QUERY_RFC1738).'&vnp_SecureHash='.$this->sign($fields);
    }

    public function verify(array $query): ?array
    {
        $fields = array_filter($query, fn ($key) => str_starts_with($key, 'vnp_'), ARRAY_FILTER_USE_KEY);
        $hash = $fields['vnp_SecureHash'] ?? null;
        unset($fields['vnp_SecureHash'], $fields['vnp_SecureHashType']);
        if (! is_string($hash) || ! config('vnpay.vnp_HashSecret') || ! config('vnpay.vnp_TmnCode')
            || ($fields['vnp_TmnCode'] ?? null) !== config('vnpay.vnp_TmnCode')
            || array_filter($fields, fn ($value) => ! is_string($value))
            || ! hash_equals($this->sign($fields), $hash)
            || empty($fields['vnp_TxnRef']) || ! ctype_digit($fields['vnp_Amount'] ?? '')
            || ! preg_match('/^[0-9A-Z]{2}$/D', $fields['vnp_ResponseCode'] ?? '')
            || ! preg_match('/^[0-9]{2}$/D', $fields['vnp_TransactionStatus'] ?? '')
            || ($fields['vnp_CurrCode'] ?? 'VND') !== 'VND') {
            return null;
        }

        return $fields;
    }

    public function successful(array $fields): bool
    {
        return $fields['vnp_ResponseCode'] === '00' && $fields['vnp_TransactionStatus'] === '00';
    }

    public function confirm(array $fields): string
    {
        return DB::transaction(function () use ($fields) {
            $payment = Transaction::where('mode', 'vnpay')->where('vnp_ref', $fields['vnp_TxnRef'])->lockForUpdate()->first();
            if (! $payment || $payment->vnp_ref !== $fields['vnp_TxnRef']) {
                return '01';
            }
            $order = $payment->order()->lockForUpdate()->firstOrFail();
            if ((string) ((int) $order->total * 100) !== $fields['vnp_Amount']) {
                return '04';
            }
            if ($payment->status !== 'pending') {
                return '02';
            }
            if ($order->status !== 'ordered') {
                return '99';
            }
            $payment->vnp_response = $fields['vnp_ResponseCode'];
            $payment->vnp_transaction_no = $fields['vnp_TransactionNo'] ?? null;
            if ($this->successful($fields)) {
                $payment->status = 'approved';
                $payment->save();
                DB::afterCommit(fn () => $this->notifyBuyer($order));
            } else {
                $this->release($payment, $order);
            }

            return '00';
        }, 3);
    }

    private function release(Transaction $payment, Order $order): void
    {
        $payment->status = 'declined';
        $payment->save();
        $order->status = 'canceled';
        $order->canceled_date = today();
        $order->save();
        foreach ($order->orderItems as $item) {
            Product::whereKey($item->product_id)->increment('quantity', $item->quantity);
        }
    }

    public function notifyBuyer(Order $order): void
    {
        try {
            if ($order->user?->email) {
                \Illuminate\Support\Facades\Mail::to($order->user->email)->send(new \App\Mail\OrderConfirmationMail($order));
            }
        } catch (\Throwable $error) {
            report($error);
        }
    }
}
