@extends('layouts.author')

@section('title', 'Author Dashboard Overview')

@section('content')
<div class="max-w-6xl mx-auto">
    {{-- High-Priority Alert: Pending Invoice Notification at the Top of the Page --}}
    @if(isset($pendingInvoices) && $pendingInvoices->isNotEmpty())
        @foreach($pendingInvoices as $pendingInvoice)
            @php
                $outstanding = $pendingInvoice->amount - ($pendingInvoice->total_paid ?? 0);
                $depositPercent = $pendingInvoice->min_deposit_percentage ?? 100;
                $minDeposit = ($pendingInvoice->amount * $depositPercent) / 100;
            @endphp
            <div class="mb-8 rounded-sm bg-gradient-to-r from-[#00241C] via-[#00382B] to-[#014234] text-white p-6 md:p-7 shadow-lg border-l-4 border-amber-400 relative overflow-hidden">
                <div class="absolute -right-10 -top-10 w-48 h-48 bg-white/5 rounded-full blur-2xl pointer-events-none"></div>
                <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6 relative z-10">
                    <div class="flex items-start space-x-4">
                        <div class="p-3 bg-amber-400/20 rounded-sm border border-amber-400/30 text-amber-300 flex-shrink-0 mt-0.5">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                <span class="px-2.5 py-0.5 text-[10px] font-bold tracking-widest uppercase bg-amber-400 text-navy-950 rounded-full flex items-center">
                                    <span class="w-1.5 h-1.5 rounded-full bg-navy-950 mr-1.5 animate-pulse"></span>
                                    ACTION REQUIRED
                                </span>
                                <span class="text-xs text-emerald-200 font-mono">Invoice #{{ $pendingInvoice->invoice_number }}</span>
                            </div>
                            <h2 class="text-xl md:text-2xl font-serif font-bold text-white mb-1">
                                Pending Publication Invoice for &ldquo;{{ $pendingInvoice->prospect?->book_title ?: 'Your Manuscript' }}&rdquo;
                            </h2>
                            <p class="text-emerald-100/90 text-sm leading-relaxed max-w-2xl">
                                An outstanding balance of <span class="font-bold text-white">{{ $pendingInvoice->currency_symbol }}{{ number_format($outstanding, 2) }}</span> is pending.
                                @if($depositPercent < 100)
                                    You can activate your editorial and production schedule immediately with a <span class="text-amber-200 font-bold">{{ $depositPercent }}% minimum deposit ({{ $pendingInvoice->currency_symbol }}{{ number_format($minDeposit, 2) }})</span>.
                                @else
                                    Complete payment to begin your editorial and production schedule.
                                @endif
                            </p>
                        </div>
                    </div>
                    
                    <div class="flex flex-wrap items-center gap-3 w-full lg:w-auto flex-shrink-0">
                        <a href="{{ route('payments.checkout', $pendingInvoice->id) }}" class="inline-flex items-center justify-center px-6 py-3.5 bg-amber-400 hover:bg-amber-300 text-navy-950 font-bold text-xs uppercase tracking-widest rounded-sm transition-all shadow-md hover:shadow-lg w-full sm:w-auto">
                            <span>Proceed to Payment</span>
                            <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </a>
                        <a href="{{ route('author.invoices') }}" class="inline-flex items-center justify-center px-4 py-3.5 bg-white/10 hover:bg-white/20 text-white font-medium text-xs tracking-wider rounded-sm transition-colors w-full sm:w-auto border border-white/10">
                            View Invoices
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    @endif

    <div class="mb-12">
        @php
            $hour = now()->hour;
            $greeting = 'Good Morning';
            if ($hour >= 12 && $hour < 17) $greeting = 'Good Afternoon';
            elseif ($hour >= 17 || $hour < 5) $greeting = 'Good Evening';
        @endphp
        <h1 class="text-5xl font-serif font-bold mb-4">{{ $greeting }}, {{ auth()->user()->name }}</h1>
        <p class="text-gray-500 text-lg leading-relaxed">
            Welcome to your curated overview of your literary projects.
        </p>
    </div>

    {{-- Stats Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-12">
        <div class="bg-white p-8 rounded-sm shadow-sm border-l-4 border-navy-950">
            <h4 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 font-serif">Active Projects</h4>
            <p class="text-4xl font-bold text-navy-950">{{ $activeProjectsCount }}</p>
        </div>
        <div class="bg-white p-8 rounded-sm shadow-sm border-l-4 border-gold">
            <h4 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 font-serif">Pending Enquiries</h4>
            <p class="text-4xl font-bold text-navy-950">{{ $pendingEnquiriesCount }}</p>
        </div>
        <div class="bg-white p-8 rounded-sm shadow-sm border-l-4 border-orange-500">
            <h4 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 font-serif">Unsigned Contracts</h4>
            <p class="text-4xl font-bold text-navy-950">{{ $pendingSignatures->count() }}</p>
        </div>
        <div class="bg-white p-8 rounded-sm shadow-sm border-l-4 border-green-500">
            <h4 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-2 font-serif">Unpaid Invoices</h4>
            <p class="text-4xl font-bold text-navy-950">{{ $unpaidInvoicesCount }}</p>
        </div>
    </div>

    <!-- {{-- Critical Alerts --}}
    @if($pendingSignatures->isNotEmpty())
        <div class="mb-12">
            <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-6 font-serif">Action Required</h3>
            <div class="space-y-4">
                @foreach($pendingSignatures as $enquiry)
                    <div class="bg-orange-50 border border-orange-100 p-8 rounded-sm flex items-center justify-between">
                        <div class="flex items-center space-x-6">
                            <div class="p-3 bg-orange-500 text-white rounded-full">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                            </div>
                            <div>
                                <h4 class="font-bold text-orange-900 text-xl">Sign Publishing Agreement: {{ $enquiry->book_title }}</h4>
                                <p class="text-orange-700/70">Legal signature required before we can move to the production stage.</p>
                            </div>
                        </div>
                        <a href="{{ route('author.contracts.show', $enquiry->project->latestContract->id) }}" class="bg-orange-600 text-white text-xs font-bold py-4 px-8 rounded-sm hover:bg-orange-700 transition-colors shadow-sm">
                            REVIEW & SIGN
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif -->

    {{-- Recent Submissions --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-12">
        <div class="lg:col-span-2">
            <div class="flex items-center justify-between mb-8">
                <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest font-serif">Recent Submissions</h3>
                <a href="{{ route('author.enquiries.index') }}" class="text-xs font-bold text-navy-950 hover:underline">View All</a>
            </div>
            
            <div class="space-y-4">
                @forelse($recentEnquiries as $enquiry)
                    <div class="bg-white p-6 rounded-sm shadow-sm flex items-center justify-between group">
                        <div class="flex items-center space-x-8">
                            <div class="text-[10px] font-bold text-gray-400 uppercase tracking-tighter w-16">
                                {{ $enquiry->created_at->format('M d') }}
                            </div>
                            <div>
                                <h3 class="font-bold text-lg mb-1">{{ $enquiry->book_title }}</h3>
                                <p class="text-xs text-gray-400">{{ $enquiry->genre }}</p>
                            </div>
                        </div>
                        <a href="{{ route('author.enquiries.show', $enquiry->id) }}" class="text-navy-950 opacity-0 group-hover:opacity-100 transition-opacity">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </a>
                    </div>
                @empty
                    <p class="text-gray-400 italic">No recent activity.</p>
                @endforelse
            </div>
        </div>

        <div>
            <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-8 font-serif">Quick Actions</h3>
            <div class="space-y-3">
                <a href="{{ route('author.enquiries.create') }}" class="block w-full text-center bg-navy-950 text-white py-4 font-bold text-xs tracking-widest uppercase hover:bg-navy-900 transition-colors rounded-sm">
                    New Manuscript Submission
                </a>
                <a href="{{ route('author.invoices') }}" class="block w-full text-center border border-gray-200 py-4 font-bold text-xs tracking-widest uppercase hover:bg-gray-50 transition-colors rounded-sm text-gray-600">
                    Manage Billing
                </a>
                <a href="{{ route('author.transactions') }}" class="block w-full text-center border border-gray-200 py-4 font-bold text-xs tracking-widest uppercase hover:bg-gray-50 transition-colors rounded-sm text-gray-600">
                    Payment History
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
