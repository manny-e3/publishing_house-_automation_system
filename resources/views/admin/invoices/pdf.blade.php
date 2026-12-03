<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice - {{ $invoice->invoice_number }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #1e293b; line-height: 1.45; margin: 0; padding: 0; }
        
        /* Schedule A Banner Header */
        .banner-table { width: 100%; border-collapse: collapse; background-color: #13294B; border-bottom: 3px solid #C59B27; margin-bottom: 20px; }
        .banner-cell { padding: 16px 20px; color: #ffffff; vertical-align: middle; }
        .banner-eyebrow { font-size: 9px; font-weight: bold; color: #C59B27; text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 4px; }
        .banner-title { font-size: 18px; font-weight: bold; color: #ffffff; text-transform: uppercase; letter-spacing: 0.03em; margin: 0 0 4px 0; }
        .banner-sub { font-size: 10px; color: #cbd5e1; margin: 0; }
        .banner-badge { display: inline-block; padding: 4px 10px; border-radius: 3px; font-size: 9px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.05em; }
        .badge-unpaid { background-color: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .badge-paid { background-color: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .badge-installment { background-color: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }

        .section-heading { font-size: 13px; font-weight: bold; color: #13294B; margin: 16px 0 8px 0; }
        .sub-heading { font-size: 11px; font-weight: bold; color: #1e293b; margin: 0 0 8px 0; }

        /* Metadata Info Table */
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .meta-table td { border: 1px solid #cbd5e1; padding: 8px 12px; vertical-align: top; font-size: 10.5px; }
        .meta-label { font-size: 9px; font-weight: bold; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 3px; }

        /* Schedule A Styled Data Tables */
        .schedule-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .schedule-table th { background-color: #13294B; color: #ffffff; font-size: 10.5px; font-weight: bold; padding: 8px 10px; border: 1px solid #13294B; text-align: left; }
        .schedule-table td { padding: 8px 10px; border: 1px solid #94a3b8; font-size: 10.5px; vertical-align: middle; }
        .schedule-table tr.subtotal-row td { background-color: #f8fafc; font-weight: bold; color: #0f172a; }
        .schedule-table tr.grand-total-row td { background-color: #13294B; color: #ffffff; font-weight: bold; font-size: 11.5px; border-color: #13294B; }

        .text-right { text-align: right; }
        .text-center { text-align: center; }

        .note-italic { font-size: 9.5px; font-style: italic; color: #475569; margin: 6px 0 16px 0; line-height: 1.4; }
        .account-box { margin-top: 12px; padding: 10px 12px; background-color: #f8fafc; border: 1px solid #cbd5e1; border-left: 3px solid #C59B27; font-size: 10px; color: #1e293b; }
        .footer { margin-top: 24px; border-top: 1px solid #cbd5e1; padding-top: 10px; text-align: center; color: #64748b; font-size: 9px; }
    </style>
</head>
<body>
    @php
        $currencySymbol = $invoice->currency_symbol;
        $currency = $invoice->currency;
        $prospect = $invoice->prospect;
        $model = $prospect->determined_model?->value ?? $prospect->determined_model ?? 'hybrid_osisi';
        $grossFee = (float) ($prospect->total_calculated_fee ?: $invoice->amount);
        $printEstimate = (float) ($prospect->total_bulk_print_estimate ?? 0);
        $netTotal = (float) $invoice->amount;
        $amountSettled = $invoice->is_installment ? (float) $invoice->total_paid : ($invoice->status === 'paid' ? $netTotal : 0);
        $balanceDue = max(0, $netTotal - $amountSettled);
    @endphp

    <!-- Banner Header -->
    <table class="banner-table">
        <tr>
            <td class="banner-cell" style="width: 72%;">
                <div class="banner-eyebrow">OSISI IMPRINT &bull; GRIOTS HYBRID (griotshybrid.com)</div>
                <div class="banner-title">SCHEDULE A: PROJECT INVOICE &amp; COST SCHEDULE</div>
                <div class="banner-sub">
                    Invoice #{{ $invoice->invoice_number }} &bull; {{ $prospect->book_title }} by {{ $prospect->name }} | Date: {{ $invoice->created_at->format('F d, Y') }}
                </div>
            </td>
            <td class="banner-cell text-right" style="width: 28%;">
                @if($invoice->status === 'paid')
                    <span class="banner-badge badge-paid">PAID IN FULL</span>
                @elseif($invoice->is_installment)
                    <span class="banner-badge badge-installment">INSTALLMENT ACTIVE</span>
                @else
                    <span class="banner-badge badge-unpaid">{{ strtoupper($invoice->status) }}</span>
                @endif
            </td>
        </tr>
    </table>

    <!-- Author & Billing Metadata -->
    <table class="meta-table">
        <tr>
            <td style="width: 55%;">
                <div class="meta-label">Billed To (Author)</div>
                <strong>{{ $prospect->name }}</strong><br>
                {{ $prospect->email }}<br>
                {{ $prospect->phone_number }}
            </td>
            <td style="width: 45%;">
                <div class="meta-label">Project &amp; Billing Reference</div>
                Publishing Model: <strong>{{ $model === 'traditional' ? 'Traditional Publishing' : 'Osisi Hybrid Imprint' }}</strong><br>
                Genre: <strong>{{ $prospect->genre ?? 'General' }}</strong><br>
                @if($invoice->payment_reference)
                    Payment Ref: <code>{{ $invoice->payment_reference }}</code>
                @else
                    Issue Date: <strong>{{ $invoice->created_at->format('d M, Y') }}</strong>
                @endif
            </td>
        </tr>
    </table>

    <!-- 1. Production & Service Breakdown -->
    <div class="section-heading">1. Title Production &amp; Service Breakdown</div>
    <div class="sub-heading">Title: {{ $prospect->book_title }} &mdash; By {{ $prospect->name }}</div>

    <table class="schedule-table">
        <thead>
            <tr>
                <th style="width: 52%;">Service Item</th>
                <th class="text-center" style="width: 22%;">Word Count / Spec</th>
                <th class="text-right" style="width: 26%;">Amount ({{ $currencySymbol }})</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Production Package &amp; Publishing Service Charge</td>
                <td class="text-center">{{ number_format((int) $prospect->number_of_words) }} words</td>
                <td class="text-right">{{ $currencySymbol }}{{ number_format($grossFee, 2) }}</td>
            </tr>
            <tr>
                <td>Editorial, Cover Design &amp; Multi-Format Typesetting (Offset, Amazon, ePub)</td>
                <td class="text-center">Included</td>
                <td class="text-right">Bundled</td>
            </tr>
            <tr>
                <td>Digital Distribution &amp; ISBN Metadata Registry</td>
                <td class="text-center">KDP / Selar / ABC</td>
                <td class="text-right">Bundled</td>
            </tr>
            <tr>
                <td>Physical Print Run Allocation</td>
                <td class="text-center">{{ number_format((int) ($prospect->requested_print_quantity ?: 500)) }} copies</td>
                <td class="text-right">
                    @if($printEstimate > 0)
                        {{ $currencySymbol }}{{ number_format($printEstimate, 2) }}
                    @else
                        NA
                    @endif
                </td>
            </tr>
            <tr class="subtotal-row">
                <td colspan="2">Sub-Total ({{ $prospect->book_title }})</td>
                <td class="text-right">{{ $currencySymbol }}{{ number_format($netTotal, 2) }}</td>
            </tr>
        </tbody>
    </table>

    @if($printEstimate <= 0)
    <div class="note-italic">
        <strong>*Note on Printing:</strong> Printing cost will be determined when the manuscript is print-ready and a final decision is made on the quantity and quality of print to be produced. Appropriate technical and cost advice will be provided by the Publisher.
    </div>
    @endif

    <!-- 2. Financial Summary & Payment Details -->
    <div class="section-heading">2. Financial Summary &amp; Payment Details</div>

    <table class="schedule-table">
        <thead>
            <tr>
                <th style="width: 74%;">Financial Summary</th>
                <th class="text-right" style="width: 26%;">Amount ({{ $currencySymbol }})</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>GROSS INVOICE TOTAL</strong></td>
                <td class="text-right">{{ $currencySymbol }}{{ number_format($netTotal, 2) }}</td>
            </tr>
            @if($invoice->is_installment || $amountSettled > 0)
            <tr>
                <td>LESS: AMOUNT SETTLED TO DATE</td>
                <td class="text-right">({{ $currencySymbol }}{{ number_format($amountSettled, 2) }})</td>
            </tr>
            @endif
            <tr class="grand-total-row">
                <td>{{ $balanceDue <= 0 ? 'NET SETTLED TOTAL' : 'NET PAYABLE BALANCE DUE' }}</td>
                <td class="text-right">{{ $currencySymbol }}{{ number_format($balanceDue <= 0 ? $netTotal : $balanceDue, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="account-box">
        <strong>Designated Payment Account Details:</strong> Access Bank | Account Number: <strong>1452999159</strong> | Account Name: <strong>Griots Lounge Publishing Nigeria</strong>
        <br>
        <span style="color: #64748b;">Online Checkout also supported via {{ $currency === 'USD' ? 'Stripe International (USD)' : 'Paystack Gateway (NGN)' }} from your Author Portal.</span>
    </div>

    <div class="footer">
        &copy; {{ date('Y') }} Griots Hybrid (griotshybrid.com). All rights reserved.<br>
        Official Electronic Invoice #{{ $invoice->invoice_number }} &bull; Generated on {{ date('Y-m-d H:i:s') }} UTC.
    </div>
</body>
</html>
