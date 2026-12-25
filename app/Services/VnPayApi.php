<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class VnPayApi
{
    // VNPay 2.1.0 querydr/refund use pipe-delimited signatures, unlike the payment URL.
    private const RESPONSE = ['ResponseId', 'Command', 'ResponseCode', 'Message', 'TmnCode', 'TxnRef',
        'Amount', 'BankCode', 'PayDate', 'TransactionNo', 'TransactionType', 'TransactionStatus', 'OrderInfo'];

    public function checkConfiguration(Transaction $payment): void
    {
        $merchant = config('vnpay.vnp_TmnCode');
        $secret = config('vnpay.vnp_HashSecret');
        $url = config('vnpay.api_url');
        $ip = config('vnpay.merchant_ip');
        if (! $secret || ! $merchant || ! $payment->vnp_ref || ($payment->vnp_merchant && $payment->vnp_merchant !== $merchant)
            || ! filter_var($url, FILTER_VALIDATE_URL) || ! str_starts_with((string) $url, 'https://') || ! filter_var($ip, FILTER_VALIDATE_IP)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['payment' => 'Kiểm tra lại cấu hình VNPay và tài khoản nhận thanh toán.']);
        }
    }

    public function request(Transaction $payment, bool $refund = false): array
    {
        $this->checkConfiguration($payment);
        $merchant = config('vnpay.vnp_TmnCode');
        $secret = config('vnpay.vnp_HashSecret');
        $url = config('vnpay.api_url');
        $ip = config('vnpay.merchant_ip');
        $command = $refund ? 'refund' : 'querydr';
        $date = $payment->vnp_created ?? $payment->created_at->setTimezone('Asia/Ho_Chi_Minh')->format('YmdHis');
        $params = [
            'vnp_RequestId' => $refund ? $payment->refund_request_id : (string) Str::ulid(),
            'vnp_Version' => '2.1.0',
            'vnp_Command' => $command,
            'vnp_TmnCode' => $merchant,
        ];
        if ($refund) {
            $params['vnp_TransactionType'] = '02';
        }
        $params['vnp_TxnRef'] = $payment->vnp_ref;
        $amount = (int) $payment->order->total * 100;
        if ($refund) {
            $params['vnp_Amount'] = $amount;
            $params['vnp_TransactionNo'] = $payment->vnp_transaction_no;
        }
        $params['vnp_TransactionDate'] = $date;
        if ($refund) {
            $params['vnp_CreateBy'] = 'admin'.$payment->refund_by;
        }
        $params['vnp_CreateDate'] = now('Asia/Ho_Chi_Minh')->format('YmdHis');
        $params['vnp_IpAddr'] = $ip;
        $params['vnp_OrderInfo'] = ($refund ? 'Hoan tien don hang ' : 'Truy van don hang ').$payment->order_id;
        $params['vnp_SecureHash'] = hash_hmac('sha512', implode('|', $params), $secret);

        // A known transaction number is optional for querydr and is not in its checksum.
        if (! $refund && $payment->vnp_transaction_no) {
            $params['vnp_TransactionNo'] = $payment->vnp_transaction_no;
        }

        // Never automatically resend a refund after an ambiguous network failure.
        $data = Http::asJson()->withoutRedirecting()->connectTimeout(10)->timeout(15)
            ->post($url, $params)->throw()->json();
        $fields = self::RESPONSE;
        if (! $refund) {
            $fields = [...$fields, 'PromotionCode', 'PromotionAmount'];
        }
        $parts = [];
        foreach ($fields as $field) {
            $value = $data['vnp_'.$field] ?? '';
            if (! is_scalar($value) || str_contains((string) $value, '|')) {
                throw new RuntimeException('Invalid VNPay field.');
            }
            $parts[] = $value;
        }
        $signature = hash_hmac('sha512', implode('|', $parts), $secret);
        if (! is_string($data['vnp_SecureHash'] ?? null) || ! hash_equals($signature, $data['vnp_SecureHash'])
            || ($data['vnp_Command'] ?? null) !== $command || ($data['vnp_TmnCode'] ?? null) !== $merchant
            || ($data['vnp_TxnRef'] ?? null) !== $payment->vnp_ref
            || (string) ($data['vnp_Amount'] ?? '') !== (string) $amount
            || ($data['vnp_ResponseCode'] ?? null) !== '00'
            || ! preg_match('/^[0-9]{1,15}$/D', (string) ($data['vnp_TransactionNo'] ?? ''))
            || ! is_string($data['vnp_TransactionStatus'] ?? null) || ! preg_match('/^[0-9]{2}$/D', $data['vnp_TransactionStatus'])) {
            throw new RuntimeException('Unverified or inconclusive VNPay response.');
        }

        return $data;
    }
}
