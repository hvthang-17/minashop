<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;

class OrderStatusMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [30, 120];

    public function __construct(public int $orderId, public string $status, public bool $refunded)
    {
        $this->afterCommit();
    }

    public function build()
    {
        return $this->subject('Mina Shop · Đơn #'.$this->orderId.' · '.Order::LABELS[$this->status])
            ->view('emails.order-status');
    }
}
