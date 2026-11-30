<?php

namespace App\Mail;

use App\Models\Invoice;
use App\Traits\UsesCustomEmailTemplate;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Mail\Mailables\Attachment;

class BalancePaymentSuccessfulMail extends Mailable
{
    use SerializesModels, UsesCustomEmailTemplate;

    public $invoice;
    public $prospect;

    public function __construct(Invoice $invoice)
    {
        $this->invoice = $invoice;
        $this->prospect = $invoice->prospect;
    }

    protected function getCustomTemplate(): ?array
    {
        return $this->resolveCustomTemplate('balance_payment_successful', [
            'author_name' => $this->prospect->name ?? '',
            'book_title' => $this->prospect->book_title ?? '',
            'invoice_number' => $this->invoice->invoice_number ?? '',
            'payment_reference' => $this->invoice->payment_reference ?? '',
            'amount' => ($this->invoice->currency ?? 'NGN') . ' ' . number_format((float) $this->invoice->amount, 2),
        ]);
    }

    public function envelope(): Envelope
    {
        $custom = $this->getCustomTemplate();

        return new Envelope(
            subject: $custom['subject'] ?? 'Payment Confirmation & Receipt',
        );
    }

    public function content(): Content
    {
        $custom = $this->getCustomTemplate();
        if ($custom) {
            return new Content(view: 'emails.dynamic', with: ['body' => $custom['body']]);
        }

        return new Content(
            view: 'emails.balance_payment_success',
        );
    }

    public function attachments(): array
    {
        $pdf = Pdf::loadView('admin.receipts.pdf', ['invoice' => $this->invoice]);

        return [
            Attachment::fromData(fn () => $pdf->output(), 'RECEIPT-' . $this->invoice->payment_reference . '.pdf')
                    ->withMime('application/pdf'),
        ];
    }
}