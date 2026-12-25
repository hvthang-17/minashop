<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VnPay
{
    public function __construct(private OrderWorkflow $workflow, private VnPayApi $api) {}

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

        $payment->vnp_created = $fields['vnp_CreateDate'];
        $payment->vnp_merchant = $fields['vnp_TmnCode'];

        $payment->payment_url = $url.'?'.http_build_query($fields, '', '&', PHP_QUERY_RFC1738).'&vnp_SecureHash='.$this->sign($fields);

        return $payment->payment_url;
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
            || (isset($fields['vnp_TransactionNo']) && ! preg_match('/^[0-9]{1,32}$/D', $fields['vnp_TransactionNo']))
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
            $attempt = Transaction::where('mode', 'vnpay')->where('vnp_ref', $fields['vnp_TxnRef'])->first();
            if (! $attempt || $attempt->vnp_ref !== $fields['vnp_TxnRef']) {
                return '01';
            }
            $order = Order::lockForUpdate()->findOrFail($attempt->order_id);
            $payment = Transaction::lockForUpdate()->findOrFail($attempt->id);
            if ($payment->vnp_merchant && $payment->vnp_merchant !== config('vnpay.vnp_TmnCode')) {
                return '97';
            }
            if ((string) ((int) $order->total * 100) !== (string) $fields['vnp_Amount']) {
                return '04';
            }
            if ($payment->status !== 'pending' || $order->transaction->id !== $payment->id) {
                if ($payment->status === 'declined' && $this->successful($fields)) {
                    $payment->review_reason = 'late_success';
                    $payment->vnp_transaction_no = $fields['vnp_TransactionNo'] ?? $payment->vnp_transaction_no;
                    $payment->save();
                    Log::warning('VNPay late success requires review', ['transaction' => $payment->id]);
                }

                return '02';
            }
            if (! in_array($order->status, ['ordered', 'pending'], true)) {
                return '99';
            }
            if ($this->successful($fields) && ! empty($fields['vnp_TransactionNo'])) {
                $payment->status = 'approved';
            } elseif ($fields['vnp_TransactionStatus'] === '02') {
                $payment->status = 'declined';
                $this->workflow->release($order);
            } else {
                $payment->review_reason = 'unconfirmed';
                $payment->save();

                return '99';
            }
            $payment->checked_at = now();
            $payment->vnp_response = $fields['vnp_ResponseCode'];
            $payment->vnp_transaction_no = $fields['vnp_TransactionNo'] ?? null;
            $payment->review_reason = $payment->payment_url = null;
            $payment->save();
            if ($payment->status === 'approved' && ! $order->hasLatePayment()) {
                DB::afterCommit(fn () => EmailService::notifyBuyer($order));
            }

            return '00';
        }, 3);
    }

    public function refund(int $orderId, int $adminId): string
    {
        $payment = DB::transaction(function () use ($orderId, $adminId) {
            $order = Order::lockForUpdate()->findOrFail($orderId);
            $payment = $order->transaction;
            if (! $order->canRefund() || ($payment->mode === 'vnpay' && (! $payment->vnp_ref || ! $payment->vnp_transaction_no))) {
                throw ValidationException::withMessages(['payment' => 'Không thể hoàn tiền giao dịch này.']);
            }
            if ($payment->mode === 'vnpay') {
                $this->api->checkConfiguration($payment);
            }
            $payment->refund_by = $adminId;
            $payment->refund_requested_at = now();
            $payment->refund_request_id = (string) Str::ulid();
            $payment->refund_status = 'pending';
            $payment->save();
            if ($payment->mode === 'cod') {
                $this->completeRefund($payment, $order, null);
            }

            return $payment;
        }, 3);

        if ($payment->mode === 'cod') {
            return 'refunded';
        }
        try {
            $response = $this->api->request($payment, true);
        } catch (\RuntimeException|\Illuminate\Http\Client\HttpClientException|ValidationException $e) {
            $this->review($payment, 'refund_unverified');

            return 'pending';
        }

        return $this->refundResult($payment, $response);
    }

    private function completeRefund(Transaction $payment, Order $order, ?string $number): void
    {
        $payment->status = 'refunded';
        $payment->refund_status = 'completed';
        $payment->refunded_at = now();
        $payment->refund_no = $number;
        $payment->review_reason = null;
        $payment->save();
        $this->workflow->release($order);
    }

    private function refundResult(Transaction $attempt, array $fields): string
    {
        return DB::transaction(function () use ($attempt, $fields) {
            $order = Order::lockForUpdate()->findOrFail($attempt->order_id);
            $payment = Transaction::lockForUpdate()->findOrFail($attempt->id);
            if ($payment->refund_status !== 'pending' || $payment->status !== 'approved') {
                return $payment->status;
            }
            if (($fields['vnp_TransactionType'] ?? '') === '02') {
                if ($fields['vnp_TransactionStatus'] === '00' && ! empty($fields['vnp_TransactionNo'])) {
                    $this->completeRefund($payment, $order, (string) $fields['vnp_TransactionNo']);

                    return 'refunded';
                }
                if ($fields['vnp_TransactionStatus'] === '09') {
                    $payment->refund_status = 'rejected';
                    $payment->review_reason = 'refund_rejected';
                    $payment->save();

                    return 'rejected';
                }
            }
            $this->review($payment, 'refund_pending');

            return 'pending';
        }, 3);
    }

    public function reconcile(Transaction $payment): string
    {
        if ($payment->mode !== 'vnpay' || ($payment->status !== 'pending' && $payment->refund_status !== 'pending')) {
            return 'skipped';
        }
        try {
            $fields = $this->api->request($payment);
        } catch (\RuntimeException|\Illuminate\Http\Client\HttpClientException|ValidationException $e) {
            $this->review($payment, 'query_unverified');

            return 'review';
        }
        if ($payment->refund_status === 'pending') {
            return $this->refundResult($payment, $fields);
        }
        if (($fields['vnp_TransactionType'] ?? null) !== '01'
            || ! in_array($fields['vnp_TransactionStatus'], ['00', '02'], true)
            || ($fields['vnp_TransactionStatus'] === '00' && empty($fields['vnp_TransactionNo']))) {
            $this->review($payment, 'query_pending');

            return 'review';
        }

        return $this->confirm($fields) === '00' ? $payment->refresh()->status : 'skipped';
    }

    private function review(Transaction $payment, string $reason): void
    {
        Transaction::whereKey($payment->id)->where('status', $payment->status)
            ->where('refund_status', $payment->refund_status)
            ->update(['checked_at' => now(), 'review_reason' => $reason]);
        Log::warning('VNPay requires reconciliation', ['transaction' => $payment->id, 'reason' => $reason]);
    }
}
