<?php

namespace App\Services;

use App\Mail\SendEmailNotification;
use Illuminate\Support\Facades\Mail;

class EmailService
{
    public static function sendEmail($toEmail, $subject, $message)
    {
        $data = [
            'subject' => $subject,
            'message' => $message,
        ];

        Mail::to($toEmail)->queue((new SendEmailNotification($data))
            ->from('hoangthang050517@gmail.com', 'Mina Shop'));
    }

    public static function statusChanged(\App\Models\Order $order, bool $refunded = false): void
    {
        $mail = new \App\Mail\OrderStatusMail($order->id, $order->status, $refunded);
        \Illuminate\Support\Facades\DB::afterCommit(static function () use ($order, $mail) {
            try {
                if ($order->user?->email) {
                    Mail::to($order->user->email)->queue($mail);
                }
            } catch (\Throwable $error) {
                report($error);
            }
        });
    }

    public static function notifyBuyer(\App\Models\Order $order): void
    {
        try {
            if ($order->user?->email) {
                Mail::to($order->user->email)->queue(new \App\Mail\OrderConfirmationMail($order));
            }
        } catch (\Throwable $error) {
            report($error);
        }
    }
}
