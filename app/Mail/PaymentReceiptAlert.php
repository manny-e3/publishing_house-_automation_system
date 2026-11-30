<?php

namespace App\Mail;

use App\Models\Invoice;
use App\Traits\UsesCustomEmailTemplate;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentReceiptAlert extends Mailable
{
    use SerializesModels, UsesCustomEmailTemplate;

    public $invoice;

    public function __construct(Invoice $invoice)
    {
        $this->invoice = $invoice;
    }

    protected function getCustomTemplate(): ?array
    {
        return $this->resolveCustomTemplate('payment_receipt_alert', [
            'author_name' => $this->invoice->prospect->name ?? '',
            'book_title' => $this->invoice->prospect->book_title ?? '',
            'invoice_number' => $this->invoice->invoice_number ?? '',
            'payment_reference' => $this->invoice->payment_reference ?? '',
            'amount' => ($this->invoice->currency ?? 'NGN') . ' ' . number_format((float) $this->invoice->amount, 2),
        ]);
    }

    public function envelope(): Envelope
    {
        $custom = $this->getCustomTemplate();

        return new Envelope(
            subject: $custom['subject'] ?? ('PAYMENT RECEIVED: Invoice ' . $this->invoice->invoice_number),
        );
    }

    public function content(): Content
    {
        $custom = $this->getCustomTemplate();
        if ($custom) {
            return new Content(view: 'emails.dynamic', with: ['body' => $custom['body']]);
        }

        return new Content(
            view: 'emails.payment_receipt_alert',
        );
    }
}