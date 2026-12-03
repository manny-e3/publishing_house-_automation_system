<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Receipt - {{ $invoice->payment_reference }}</title>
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
        .badge-paid { background-color: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .badge-installment { background-color: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }

        .section-heading { font-size: 13px; font-weight: bold; color: #13294B; margin: 16px 0 8px 0; }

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

        .stamp-wrapper { margin-top: 24px; text-align: center; }
        .stamp-box { display: inline-block; padding: 8px 22px; border: 2px solid #13294B; color: #13294B; background-color: #f8fafc; font-weight: bold; font-size: 14px; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.08em; }
        .stamp-box.paid { border-color: #065f46; color: #065f46; background-color: #ecfdf5; }
        .stamp-box.installment { border-color: #1e40af; color: #1e40af; background-color: #eff6ff; }

        .account-box { margin-top: 16px; padding: 10px 12px; background-color: #f8fafc; border: 1px solid #cbd5e1; border-left: 3px solid #C59B27; font-size: 10px; color: #1e293b; }
        .footer { margin-top: 24px; border-top: 1px solid #cbd5e1; padding-top: 10px; text-align: center; color: #64748b; font-size: 9px; }
    </style>
</head>
<body>
    @php
        $currencySymbol = $invoice->currency_symbol;
        $currency = $invoice->currency;
        $prospect = $invoice->prospect;
        $amountPaid = (float) ($invoice->is_installment ? $invoice->total_paid : $invoice->amount);
        $balanceRemaining = max(0, (float) $invoice->amount - $amountPaid);

        // Detect payment method dynamically
        $latestTx = $invoice->transactions()->latest()->first();
        $gateway = $latestTx?->gateway_slug ?? ($prospect?->payment_merchant ?? '');

        if ($gateway === 'stripe' || str_starts_with($invoice->payment_reference ?? '', 'cs_') || str_contains($invoice->payment_reference ?? '', 'stripe')) {
            $paymentMethod = 'Stripe Online Checkout (USD)';
        } elseif ($gateway === 'paystack' || str_contains($invoice->payment_reference ?? '', 'pstk') || str_contains(strtolower($invoice->payment_reference ?? ''), 'paystack')) {
            $paymentMethod = 'Paystack Online Gateway (NGN)';
        } elseif ($gateway === 'flutterwave') {
            $paymentMethod = 'Flutterwave Online (NGN)';
        } elseif (str_starts_with($invoice->payment_reference ?? '', 'MANUAL-')) {
            $paymentMethod = 'Manual Bank Transfer / Confirmed by Admin';
        } else {
            $paymentMethod = ($currency === 'USD') ? 'Stripe Online Checkout (USD)' : 'Electronic Payment / Bank Transfer';
        }

        $paymentDate = $invoice->paid_at
            ? \Carbon\Carbon::parse($invoice->paid_at)->format('F d, Y H:i')
            : $invoice->updated_at->format('F d, Y H:i');
    @endphp

    <!-- Banner Header -->
    <table class="banner-table">
        <tr>
            <td class="banner-cell" style="width: 72%;">
                <div class="banner-eyebrow">OSISI IMPRINT &bull; GRIOTS HYBRID (griotshybrid.com)</div>
                <div class="banner-title">OFFICIAL PAYMENT RECEIPT</div>
                <div class="banner-sub">
                    Transaction Ref: {{ $invoice->payment_reference }} &bull; {{ $prospect->book_title }} | Date: {{ $paymentDate }}
                </div>
            </td>
            <td class="banner-cell text-right" style="width: 28%;">
                <span class="banner-badge {{ $invoice->is_installment ? 'badge-installment' : 'badge-paid' }}">
                    {{ $invoice->is_installment ? 'INSTALLMENT' : 'PAID IN FULL' }}
                </span>
            </td>
        </tr>
    </table>

    <!-- 1. Payer & Transaction Details -->
    <div class="section-heading">1. Payer &amp; Transaction Information</div>

    <table class="meta-table">
        <tr>
            <td style="width: 50%;">
                <div class="meta-label">Received From (Author)</div>
                <strong>{{ $prospect->name }}</strong><br>
                {{ $prospect->email }}<br>
                {{ $prospect->phone_number }}
            </td>
            <td style="width: 50%;">
                <div class="meta-label">Transaction Summary</div>
                Original Invoice: <strong>#{{ $invoice->invoice_number }}</strong><br>
                Payment Date: <strong>{{ $paymentDate }}</strong><br>
                Payment Method: <strong>{{ $paymentMethod }}</strong>
            </td>
        </tr>
    </table>

    <!-- 2. Payment & Financial Breakdown -->
    <div class="section-heading">2. Payment &amp; Financial Breakdown</div>

    <table class="schedule-table">
        <thead>
            <tr>
                <th style="width: 52%;">Description</th>
                <th class="text-center" style="width: 22%;">Project Title</th>
                <th class="text-right" style="width: 26%;">Amount Paid ({{ $currencySymbol }})</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <strong>Publishing Service Activation &amp; Production Settlement</strong><br>
                    <span style="color: #64748b; font-size: 9.5px;">Ref: {{ $invoice->payment_reference }}</span>
                </td>
                <td class="text-center">{{ $prospect->book_title }}</td>
                <td class="text-right"><strong>{{ $currencySymbol }}{{ number_format($amountPaid, 2) }}</strong></td>
            </tr>
            @if($invoice->is_installment)
            <tr class="subtotal-row">
                <td colspan="2">Total Invoice Contract Value</td>
                <td class="text-right">{{ $currencySymbol }}{{ number_format($invoice->amount, 2) }}</td>
            </tr>
            <tr>
                <td colspan="2" style="color: #991b1b;"><strong>Remaining Balance Due</strong></td>
                <td class="text-right" style="color: #991b1b;"><strong>{{ $currencySymbol }}{{ number_format($balanceRemaining, 2) }}</strong></td>
            </tr>
            @endif
            <tr class="grand-total-row">
                <td colspan="2">TOTAL AMOUNT RECEIVED ({{ $currency }})</td>
                <td class="text-right">{{ $currencySymbol }}{{ number_format($amountPaid, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="stamp-wrapper">
        <div class="stamp-box {{ $invoice->is_installment ? 'installment' : 'paid' }}">
            {{ $invoice->is_installment ? 'INSTALLMENT RECEIVED' : 'PAID IN FULL — VERIFIED' }}
        </div>
    </div>

    <div class="account-box">
        <strong>Designated Merchant &amp; Settlement Record:</strong> Griots Lounge Publishing Nigeria &bull; Access Bank (1452999159) / {{ $paymentMethod }}.
    </div>

    <div class="footer">
        This is a computer-generated official payment receipt and requires no physical signature.<br>
        &copy; {{ date('Y') }} Griots Hybrid (griotshybrid.com). All rights reserved.
    </div>
</body>
</html>
