<?php

namespace App\Mail;

use App\Billing\Receipt;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ReceiptMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Receipt $receipt)
    {
    }

    public function build(): self
    {
        return $this->subject(__('checkout.receipt_subject', ['number' => $this->receipt->number]))
            ->markdown('emails.receipt', ['receipt' => $this->receipt]);
    }
}
