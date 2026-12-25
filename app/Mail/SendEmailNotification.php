<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SendEmailNotification extends Mailable implements \Illuminate\Contracts\Queue\ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [30, 120];

    public $data;

    public function __construct($data)
    {
        $this->afterCommit();
        $this->data = $data;
    }

    public function build()
    {
        return $this->view('emails.notification')
            ->subject($this->data['subject'])
            ->with(['messageContent' => $this->data['message']]);
    }
}
