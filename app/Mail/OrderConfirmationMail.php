<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderConfirmationMail extends Mailable implements \Illuminate\Contracts\Queue\ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [30, 120];

    public $order;

    /**
     * Create a new message instance.
     */
    public function __construct($order)
    {
        $this->afterCommit();
        $this->order = $order->withoutRelations();
    }

    /**
     * Build the message.
     */
    public function build()
    {
        return $this->from('hoangthang050517@gmail.com', 'Mina Shop')
            ->subject('Xác nhận đơn hàng từ cửa hàng của bạn')
            ->view('emails.order-confirmation');
    }
}
