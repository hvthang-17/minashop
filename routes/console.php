<?php

use App\Models\Transaction;
use App\Services\VnPay;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('vnpay:reconcile {--order= : Kiểm tra riêng một đơn hàng}', function (VnPay $gateway) {
    $order = $this->option('order');
    $payments = Transaction::where('mode', 'vnpay')->whereNotNull('vnp_ref')
        ->where(function ($query) use ($order) {
            $query->where(function ($query) use ($order) {
                $query->where('status', 'pending');
                if (! $order) {
                    $query->where('vnp_expires_at', '<=', now());
                }
            })->orWhere('refund_status', 'pending');
        })
        ->when($order, fn ($q) => $q->where('order_id', $order))
        ->when(! $order, fn ($q) => $q->where(fn ($q) => $q->whereNull('checked_at')->orWhere('checked_at', '<=', now()->subMinutes(5))))
        ->orderBy('checked_at')->orderBy('id')->limit(50)->get();

    foreach ($payments as $payment) {
        try {
            $this->line('#'.$payment->order_id.' '.$gateway->reconcile($payment));
        } catch (Throwable $error) {
            report($error);
            $this->error('Lỗi đối soát đơn #'.$payment->order_id);
        }
    }
})->purpose('Đối soát đơn quá hạn và hoàn tiền VNPay');

Schedule::command('vnpay:reconcile')->everyFiveMinutes()->withoutOverlapping(20);
