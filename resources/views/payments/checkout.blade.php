@extends('layouts.app')

@section('content')
@php
    $currency = strtoupper($invoice->currency ?: 'NGN');
    $currencySymbol = $invoice->currency_symbol;
    $remainingBalance = (float) max(0, $invoice->amount - $invoice->total_paid);
    $minDepositPercent = (int) ($invoice->min_deposit_percentage ?: 40);
    $minDepositAmount = round($invoice->amount * ($minDepositPercent / 100), 2);
    $hasPartialOption = ($invoice->total_paid == 0 && $minDepositPercent > 0 && $minDepositPercent < 100);

    // Strict Currency-to-Gateway Isolation:
    // USD: only Stripe and Wire Transfer
    // NGN / Naira: only Paystack, Monnify, Flutterwave, Bank Transfer (NEVER Stripe)
    $allowed = $invoice->allowed_gateways ?? [];
    if (!empty($allowed)) {
        $availableGateways = $gateways->whereIn('slug', $allowed);
    } else {
        $availableGateways = $gateways;
    }

    if ($currency === 'USD') {
        $availableGateways = $availableGateways->filter(fn($gw) => in_array($gw->slug, ['stripe', 'bank_transfer', 'wire_transfer']));
        $preferredGateway = 'stripe';
    } else {
        // NGN / Naira: Strictly exclude Stripe
        $availableGateways = $availableGateways->filter(fn($gw) => $gw->slug !== 'stripe');
        $preferredGateway = 'paystack';
    }

    // Default to preferred if available, or the first active gateway
    $initialGateway = $availableGateways->firstWhere('slug', $preferredGateway)?->slug ?? $availableGateways->first()?->slug ?? 'paystack';

    // Retrieve offline bank transfer account configuration
    $bankGateway = \App\Models\PaymentGateway::where('slug', 'bank_transfer')->first();
    $bankConfig = $bankGateway ? ($bankGateway->config ?? []) : [];
@endphp

<div class="min-h-screen bg-[#F8FAF9] py-10 px-4 sm:px-6 flex flex-col justify-center items-center font-sans antialiased"
     x-data="{
        currencySymbol: '{{ $currencySymbol }}',
        currency: '{{ $currency }}',
        totalAmount: {{ $remainingBalance }},
        minDepositAmount: {{ $minDepositAmount }},
        amountType: '{{ $hasPartialOption ? 'deposit' : 'full' }}',
        amount: {{ $hasPartialOption ? $minDepositAmount : $remainingBalance }},
        gateway: '{{ $initialGateway }}',
        copiedField: null,
        formatCurrency(val) {
            return this.currencySymbol + Number(val).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        copyText(text, fieldName) {
            navigator.clipboard.writeText(text);
            this.copiedField = fieldName;
            setTimeout(() => { this.copiedField = null; }, 2500);
        }
     }">

    <div class="w-full max-w-lg bg-white rounded-3xl shadow-xl shadow-[#00382B]/10 border border-[#E5EBE8] overflow-hidden">
        
        <!-- Branded Header: Griots Hybrid Deep Emerald Gradient -->
        <div class="bg-gradient-to-br from-[#00271E] via-[#00382B] to-[#014737] p-8 text-center text-white relative overflow-hidden">
            <!-- Subtle aesthetic background glow -->
            <div class="absolute -top-12 -right-12 w-40 h-40 bg-emerald-500/10 rounded-full blur-2xl pointer-events-none"></div>
            <div class="absolute -bottom-10 -left-10 w-36 h-36 bg-[#96BBA4]/10 rounded-full blur-xl pointer-events-none"></div>

            <!-- Brand Insignia -->
            <div class="relative z-10 flex flex-col items-center">
                <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-white/10 ring-1 ring-[#96BBA4]/30 mb-3 shadow-inner backdrop-blur-md">
                    <svg class="w-6 h-6 text-[#96BBA4]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                </div>
                <h1 class="font-serif italic text-2xl sm:text-3xl font-bold tracking-tight text-white">Griots Hybrid</h1>
                <p class="text-[10px] uppercase tracking-[0.25em] text-[#96BBA4] font-semibold mt-1">Publishing House &bull; griotshybrid.com</p>

                <!-- Invoice Reference Pill -->
                <div class="inline-flex items-center gap-2 bg-white/10 px-3.5 py-1.5 rounded-full text-xs text-white/95 font-mono mt-4 border border-white/15 backdrop-blur-sm shadow-sm">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>Invoice #{{ $invoice->invoice_number }}</span>
                </div>

                <!-- Prospect & Manuscript Details -->
                <p class="text-xs text-white/80 mt-2 font-medium">
                    Author: <span class="text-white font-semibold">{{ $invoice->prospect->name }}</span>
                    @if($invoice->prospect->book_title)
                        &bull; <i class="text-white/90">"{{ $invoice->prospect->book_title }}"</i>
                    @endif
                </p>
            </div>
        </div>

        <!-- Bank Transfer Submission Notice Banner -->
        @if(request('bank_transfer_submitted'))
        <div class="bg-amber-50 border-b border-amber-200 px-6 py-4">
            <div class="flex items-start gap-3">
                <div class="text-amber-600 mt-0.5">
                    <em class="icon ni ni-clock text-xl"></em>
                </div>
                <div class="text-xs text-amber-900 leading-relaxed">
                    <strong class="font-bold text-amber-950 block text-sm">Direct Transfer Notice Logged</strong>
                    Your transfer notice has been recorded under reference <code class="bg-amber-100 px-1.5 py-0.5 rounded font-mono font-bold">{{ request('ref') }}</code>. Once our finance desk verifies the credit on our bank statement, your author portal project status will automatically activate.
                </div>
            </div>
        </div>
        @endif

        @if(session('error'))
        <div class="bg-red-50 border-b border-red-200 px-6 py-3 text-xs text-red-700 flex items-center gap-2">
            <em class="icon ni ni-alert-circle text-base"></em>
            <span>{{ session('error') }}</span>
        </div>
        @endif

        <div class="p-6 sm:p-8">
            
            <!-- Amount Section -->
            <div class="text-center pb-6 border-b border-gray-100">
                <div class="text-[11px] uppercase tracking-[0.2em] font-semibold text-gray-500 mb-1">
                    {{ $invoice->total_paid > 0 ? 'Remaining Balance' : 'Total Outstanding' }} ({{ $currency }})
                </div>
                <div class="font-serif font-bold text-3xl sm:text-4xl text-[#00382B] tracking-tight">
                    {{ $currencySymbol }}{{ number_format($remainingBalance, 2) }}
                </div>
                @if($invoice->total_paid > 0)
                    <div class="inline-flex items-center gap-1.5 bg-[#EBF3EF] text-[#00382B] text-xs font-semibold px-3 py-1 rounded-full mt-2">
                        <em class="icon ni ni-check-circle-fill text-emerald-600"></em>
                        <span>Paid to date: {{ $currencySymbol }}{{ number_format($invoice->total_paid, 2) }}</span>
                    </div>
                @endif
            </div>

            <form action="{{ route('payments.initiate', ['invoice' => $invoice->id]) }}" method="GET" id="paymentForm" class="mt-6">
                <!-- Hidden dynamic payment amount input -->
                <input type="hidden" name="amount" :value="amount">

                <!-- Flexible Payment Option Selection: Minimum Initial Deposit vs Full Payment -->
                @if($hasPartialOption)
                <div class="mb-6" style="margin-bottom: 1.5rem;">
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-2" style="display: block; margin-bottom: 0.5rem;">
                        Choose Payment Amount
                    </label>
                    <div class="bg-gray-50 rounded-2xl border border-gray-200"
                         style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; padding: 6px; align-items: stretch;">
                        <!-- Option 1: Minimum Deposit -->
                        <button type="button" 
                                @click="amountType = 'deposit'; amount = minDepositAmount"
                                :class="amountType === 'deposit' ? 'bg-[#00382B] text-white shadow-md' : 'text-gray-700 hover:text-gray-900 bg-transparent'"
                                :style="amountType === 'deposit'
                                    ? 'display: flex; flex-direction: column; align-items: center; justify-content: center; width: 100%; margin: 0; padding: 10px 12px; border: 0; border-radius: 12px; background-color: #00382B !important; color: #FFFFFF !important;'
                                    : 'display: flex; flex-direction: column; align-items: center; justify-content: center; width: 100%; margin: 0; padding: 10px 12px; border: 0; border-radius: 12px; background-color: transparent; color: #374151;'"
                                class="rounded-xl text-center transition-all">
                            <span class="block text-[11px] uppercase tracking-wider font-semibold opacity-80" :style="amountType === 'deposit' ? 'color: #FFFFFF !important;' : ''">Initial Deposit ({{ $minDepositPercent }}%)</span>
                            <span class="block text-sm sm:text-base font-serif font-bold mt-0.5" :style="amountType === 'deposit' ? 'color: #FFFFFF !important;' : ''">
                                {{ $currencySymbol }}{{ number_format($minDepositAmount, 2) }}
                            </span>
                        </button>

                        <!-- Option 2: Full Balance -->
                        <button type="button" 
                                @click="amountType = 'full'; amount = totalAmount"
                                :class="amountType === 'full' ? 'bg-[#00382B] text-white shadow-md' : 'text-gray-700 hover:text-gray-900 bg-transparent'"
                                :style="amountType === 'full'
                                    ? 'display: flex; flex-direction: column; align-items: center; justify-content: center; width: 100%; margin: 0; padding: 10px 12px; border: 0; border-radius: 12px; background-color: #00382B !important; color: #FFFFFF !important;'
                                    : 'display: flex; flex-direction: column; align-items: center; justify-content: center; width: 100%; margin: 0; padding: 10px 12px; border: 0; border-radius: 12px; background-color: transparent; color: #374151;'"
                                class="rounded-xl text-center transition-all">
                            <span class="block text-[11px] uppercase tracking-wider font-semibold opacity-80" :style="amountType === 'full' ? 'color: #FFFFFF !important;' : ''">Full Balance (100%)</span>
                            <span class="block text-sm sm:text-base font-serif font-bold mt-0.5" :style="amountType === 'full' ? 'color: #FFFFFF !important;' : ''">
                                {{ $currencySymbol }}{{ number_format($remainingBalance, 2) }}
                            </span>
                        </button>
                    </div>
                    <div class="text-[11px] text-gray-500 mt-2.5 px-1 text-center" style="margin-top: 10px; display: block;">
                        <span x-show="amountType === 'deposit'" class="text-emerald-700 font-medium">
                            &check; Paying the {{ $minDepositPercent }}% initial deposit activates full editorial &amp; design production immediately.
                        </span>
                        <span x-show="amountType === 'full'" class="text-emerald-700 font-medium">
                            &check; Full payment completely clears this invoice with zero outstanding installments.
                        </span>
                    </div>
                </div>
                @endif

                <!-- Payment Gateway Selection -->
                <div class="mb-6">
                    <div class="flex justify-between items-center mb-2.5">
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-500">
                            {{ $availableGateways->count() === 1 ? 'Payment Method' : 'Select Payment Method' }}
                        </label>
                        <span class="text-[10px] uppercase tracking-wider text-emerald-700 font-bold bg-[#EBF3EF] px-2 py-0.5 rounded-full flex items-center gap-1">
                            <em class="icon ni ni-shield-check"></em> 256-Bit SSL
                        </span>
                    </div>

                    <div class="grid {{ $availableGateways->count() === 1 ? 'grid-cols-1' : 'grid-cols-1 sm:grid-cols-2' }} gap-2.5" style="align-items: stretch;">
                        @foreach($availableGateways as $gw)
                        <label class="relative flex flex-col p-4 rounded-2xl border cursor-pointer transition-all text-left"
                               style="display: flex; flex-direction: column; justify-content: space-between; margin: 0; height: 100%; box-sizing: border-box;"
                               :class="gateway === '{{ $gw->slug }}' 
                                    ? 'border-[#00382B] bg-[#F4F9F6] ring-2 ring-[#00382B]/20 shadow-sm' 
                                    : 'border-gray-200 bg-white hover:border-gray-300 hover:bg-gray-50/50'">
                            <input type="radio" 
                                   id="gw_{{ $gw->slug }}"
                                   name="gateway" 
                                   value="{{ $gw->slug }}" 
                                   x-model="gateway" 
                                   class="sr-only" 
                                   required>
                            
                            <div class="flex items-center justify-between mb-1.5">
                                <div class="flex items-center gap-2">
                                    @if($gw->slug === 'paystack')
                                        <div class="w-7 h-7 rounded-lg bg-teal-500/10 text-teal-600 flex items-center justify-center font-bold text-xs">
                                            <em class="icon ni ni-cc-alt fs-5"></em>
                                        </div>
                                    @elseif($gw->slug === 'stripe')
                                        <div class="w-7 h-7 rounded-lg bg-indigo-500/10 text-indigo-600 flex items-center justify-center font-bold text-xs">
                                            <em class="icon ni ni-cc-secure fs-5"></em>
                                        </div>
                                    @elseif($gw->slug === 'bank_transfer')
                                        <div class="w-7 h-7 rounded-lg bg-emerald-500/10 text-emerald-700 flex items-center justify-center font-bold text-xs">
                                            <em class="icon ni ni-building fs-5"></em>
                                        </div>
                                    @else
                                        <div class="w-7 h-7 rounded-lg bg-gray-500/10 text-gray-600 flex items-center justify-center font-bold text-xs">
                                            <em class="icon ni ni-wallet fs-5"></em>
                                        </div>
                                    @endif
                                    <span class="font-bold text-sm text-gray-900">{{ $gw->name }}</span>
                                </div>

                                <!-- Selection indicator circle -->
                                <div class="w-4 h-4 rounded-full border flex items-center justify-center"
                                     :class="gateway === '{{ $gw->slug }}' ? 'border-[#00382B] bg-[#00382B]' : 'border-gray-300 bg-white'">
                                    <div class="w-1.5 h-1.5 rounded-full bg-white" x-show="gateway === '{{ $gw->slug }}'"></div>
                                </div>
                            </div>

                            <p class="text-xs text-gray-500 mt-1 leading-snug">
                                @if($gw->slug === 'paystack')
                                    Cards, USSD, Bank Transfer &amp; Apple Pay (NGN)
                                @elseif($gw->slug === 'stripe')
                                    Visa, Mastercard, Amex &amp; Global Cards (USD)
                                @elseif($gw->slug === 'bank_transfer')
                                    Direct Account Deposit / Online Banking Transfer
                                @else
                                    Instant secure electronic checkout
                                @endif
                            </p>
                        </label>
                        @endforeach
                    </div>
                </div>

                <!-- Direct Bank Transfer Instruction Box (Smoothly revealed when bank_transfer is active) -->
                <div x-show="gateway === 'bank_transfer'" 
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 -translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="mb-6 p-4 rounded-2xl bg-emerald-50/60 border border-emerald-200">
                    <div class="flex items-center gap-2 mb-3">
                        <em class="icon ni ni-building text-emerald-800 text-lg"></em>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-emerald-950">Griots Hybrid Bank Account</h4>
                    </div>

                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between items-center py-1 border-b border-emerald-100">
                            <span class="text-emerald-800">Bank Name:</span>
                            <span class="font-bold text-gray-900">{{ $bankConfig['bank_name'] ?? 'Access Bank' }}</span>
                        </div>
                        <div class="flex justify-between items-center py-1 border-b border-emerald-100">
                            <span class="text-emerald-800">Account Number:</span>
                            <div class="flex items-center gap-1.5">
                                <span class="font-mono font-bold text-sm text-[#00382B]">{{ $bankConfig['account_number'] ?? '0123456789' }}</span>
                                <button type="button" 
                                        @click="copyText('{{ $bankConfig['account_number'] ?? '0123456789' }}', 'acc')" 
                                        class="px-2 py-0.5 rounded text-[10px] font-semibold bg-white border border-emerald-300 text-emerald-800 hover:bg-emerald-100 transition">
                                    <span x-text="copiedField === 'acc' ? 'Copied!' : 'Copy'"></span>
                                </button>
                            </div>
                        </div>
                        <div class="flex justify-between items-center py-1 border-b border-emerald-100">
                            <span class="text-emerald-800">Account Name:</span>
                            <span class="font-bold text-gray-900">{{ $bankConfig['account_name'] ?? 'Griots Hybrid' }}</span>
                        </div>
                        <div class="flex justify-between items-center py-1">
                            <span class="text-emerald-800">Payment Reference:</span>
                            <div class="flex items-center gap-1.5">
                                <span class="font-mono font-bold text-xs text-emerald-900">{{ $invoice->invoice_number }}</span>
                                <button type="button" 
                                        @click="copyText('{{ $invoice->invoice_number }}', 'ref')" 
                                        class="px-2 py-0.5 rounded text-[10px] font-semibold bg-white border border-emerald-300 text-emerald-800 hover:bg-emerald-100 transition">
                                    <span x-text="copiedField === 'ref' ? 'Copied!' : 'Copy'"></span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <p class="text-[11px] text-emerald-800 mt-3 italic leading-relaxed">
                        &bull; Please use the invoice number <strong class="font-mono">{{ $invoice->invoice_number }}</strong> as your transfer remark or narration for instant matching.
                    </p>
                </div>

                <!-- Primary CTA Button -->
                <div class="mt-6">
                    <button type="submit" 
                            class="w-full bg-[#00382B] hover:bg-[#00271E] active:scale-[0.99] font-bold py-4 px-6 rounded-2xl shadow-xl shadow-[#00382B]/20 transition-all flex items-center justify-center gap-2 text-base font-sans tracking-wide pay-submit-btn"
                            style="background-color: #00382B !important; color: #FFFFFF !important;">
                        <em class="icon ni ni-lock text-lg" style="color: #96BBA4 !important;"></em>
                        <span x-show="gateway !== 'bank_transfer'" class="pay-submit-btn" style="color: #FFFFFF !important; font-weight: 700 !important;">
                            Pay <span x-text="formatCurrency(amount)" style="color: #FFFFFF !important; font-weight: 700 !important;"></span> Now &rarr;
                        </span>
                        <span x-show="gateway === 'bank_transfer'" class="pay-submit-btn" style="color: #FFFFFF !important; font-weight: 700 !important;">
                            Log Transfer Notice of <span x-text="formatCurrency(amount)" style="color: #FFFFFF !important; font-weight: 700 !important;"></span> &rarr;
                        </span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Trust & Security Footer -->
        <div class="bg-gray-50/80 px-8 py-4 border-t border-gray-100 text-center">
            <div class="flex items-center justify-center gap-4 text-xs text-gray-400 mb-1">
                <span class="flex items-center gap-1">
                    <em class="icon ni ni-shield-check text-emerald-600"></em> Encrypted 256-Bit SSL
                </span>
                <span>&bull;</span>
                <span class="flex items-center gap-1">
                    <em class="icon ni ni-file-docs text-emerald-600"></em> Instant Official Receipt
                </span>
            </div>
            <p class="text-[11px] text-gray-400 mt-1">
                Official payment terminal for Griots Hybrid (griotshybrid.com)
            </p>
        </div>
    </div>

    <!-- Return Link -->
    <div class="text-center mt-6">
        <a href="{{ url('/') }}" class="inline-flex items-center gap-1 text-xs text-gray-500 hover:text-gray-800 transition">
            <em class="icon ni ni-arrow-left"></em>
            <span>Return to Griots Hybrid Homepage</span>
        </a>
    </div>

</div>

@push('styles')
<style>
    .pay-submit-btn,
    .pay-submit-btn *,
    .pay-submit-btn span {
        color: #FFFFFF !important;
        -webkit-text-fill-color: #FFFFFF !important;
    }
</style>
@endpush
@endsection
