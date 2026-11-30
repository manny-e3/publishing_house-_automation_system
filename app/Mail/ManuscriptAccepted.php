<?php

namespace App\Mail;

use App\Models\Invoice;
use App\Models\Prospect;
use App\Models\User;
use App\Traits\UsesCustomEmailTemplate;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Queue\SerializesModels;
use Barryvdh\DomPDF\Facade\Pdf;

class ManuscriptAccepted extends Mailable
{
    use SerializesModels, UsesCustomEmailTemplate;

    public $invoice;
    public $prospect;
    public $user;
    public $password;

    public function __construct(Invoice $invoice, ?User $user = null, ?string $password = null)
    {
        $this->invoice = $invoice;
        $this->prospect = $invoice->prospect;
        $this->user = $user ?: User::where('email', $invoice->prospect->email)->first();
        $this->password = $password;
    }

    protected function getCustomTemplate(): ?array
    {
        return $this->resolveCustomTemplate('manuscript_accepted', [
            'author_name' => $this->prospect->name ?? '',
            'book_title' => $this->prospect->book_title ?? '',
            'invoice_number' => $this->invoice->invoice_number ?? '',
            'amount' => ($this->invoice->currency ?? 'NGN') . ' ' . number_format((float) $this->invoice->amount, 2),
            'checkout_link' => route('payments.checkout', ['invoice' => $this->invoice->id]),
            'portal_link' => route('portal.author.index'),
            'login_link' => route('login'),
            'user_email' => $this->user?->email ?? $this->prospect->email ?? '',
            'password' => $this->password ?? 'Use your existing account password',
        ]);
    }

    public function envelope(): Envelope
    {
        $custom = $this->getCustomTemplate();

        return new Envelope(
            subject: $custom['subject'] ?? ('Congratulations! Manuscript Accepted - Invoice ' . $this->invoice->invoice_number),
        );
    }

    public function content(): Content
    {
        $custom = $this->getCustomTemplate();
        if ($custom) {
            return new Content(view: 'emails.dynamic', with: ['body' => $custom['body']]);
        }

        return new Content(
            view: 'emails.manuscript_accepted',
            with: [
                'checkoutLink' => route('payments.checkout', ['invoice' => $this->invoice->id]),
                'portalLink' => route('portal.author.index'),
                'loginLink' => route('login'),
                'user' => $this->user,
                'password' => $this->password,
            ]
        );
    }

    public function attachments(): array
    {
        $pdf = Pdf::loadView('admin.invoices.pdf', ['invoice' => $this->invoice]);

        return [
            Attachment::fromData(fn () => $pdf->output(), 'Invoice-' . $this->invoice->invoice_number . '.pdf')
                ->withMime('application/pdf'),
        ];
    }
}