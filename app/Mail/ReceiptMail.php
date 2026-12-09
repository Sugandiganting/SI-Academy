<?php

namespace App\Mail;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ReceiptMail extends Mailable
{
    use Queueable;

    public function __construct(public Payment $payment) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Kwitansi Pembayaran '.$this->payment->receipt_no.' - '.setting('school_name'));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.receipt');
    }
}
