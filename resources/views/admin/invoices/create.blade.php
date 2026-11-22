@extends('layouts.admin')

@section('title', 'Generate Invoice')

@section('content')
<div class="nk-content ">
    <div class="container-fluid">
        <div class="nk-content-inner">
            <div class="nk-content-body">
                <div class="nk-block-head nk-block-head-sm">
                    <div class="nk-block-between">
                        <div class="nk-block-head-content">
                            <h3 class="nk-block-title page-title">Generate Publishing Invoice</h3>
                            <div class="nk-block-des text-soft">
                                <p>You accepted the manuscript. Now lock in the final cost and generate the invoice.</p>
                            </div>
                        </div>
                        <div class="nk-block-head-content">
                            <a href="{{ route('admin.prospects.index') }}" class="btn btn-outline-light bg-white d-none d-sm-inline-flex"><em class="icon ni ni-arrow-left"></em><span>Back to Tracker</span></a>
                        </div>
                    </div>
                </div>
                
                <div class="nk-block">
                    <div class="card card-bordered card-stretch" style="max-width: 600px;">
                        <div class="card-inner">
                            <form action="{{ route('admin.invoices.store') }}" method="POST">
                                @csrf
                                <input type="hidden" name="prospect_id" value="{{ $prospect->id }}">
                                
                                <div class="form-group">
                                    <label class="form-label">Author</label>
                                    <div class="form-control-wrap">
                                        <div class="form-icon form-icon-left">
                                            <em class="icon ni ni-user"></em>
                                        </div>
                                        <input type="text" class="form-control" value="{{ $prospect->name }}" disabled>
                                    </div>
                                </div>

                                <div class="form-group mt-3">
                                    <label class="form-label">Manuscript Title</label>
                                    <div class="form-control-wrap">
                                        <div class="form-icon form-icon-left">
                                            <em class="icon ni ni-book-read"></em>
                                        </div>
                                        <input type="text" class="form-control" value="{{ $prospect->book_title }}" disabled>
                                    </div>
                                </div>

                                <div class="form-group mt-3">
                                    <label class="form-label" for="amount">Final Invoice Amount (₦)</label>
                                    <div class="form-control-wrap">
                                        <div class="form-icon form-icon-left">
                                            <em class="icon ni ni-sign-naira"></em>
                                        </div>
                                        <input type="number" step="0.01" id="amount" name="amount" class="form-control form-control-lg" value="{{ $prospect->estimated_cost }}" required>
                                    </div>
                                    <div class="form-note text-primary mt-1">You can adjust the system-calculated estimate here before locking the invoice.</div>
                                </div>

                                <div class="form-group mt-4">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label class="form-label mb-0 fw-bold">Offered Payment Methods</label>
                                        <span class="badge {{ $currency === 'USD' ? 'bg-success' : 'bg-primary' }}">
                                            Currency: {{ $currency }}
                                        </span>
                                    </div>
                                    <div class="form-note text-soft mb-2">
                                        @if($currency === 'USD')
                                            Showing USD-compatible payment gateways (Stripe, Wire Transfer).
                                        @else
                                            Showing Naira (NGN)-compatible payment gateways (Paystack, Monnify, Bank Transfer). Stripe is excluded as it cannot process Naira.
                                        @endif
                                    </div>
                                    <div class="row g-3">
                                        @forelse($gateways as $gateway)
                                        <div class="col-sm-6">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input" name="allowed_gateways[]" value="{{ $gateway->slug }}" id="gw-{{ $gateway->slug }}" checked>
                                                <label class="custom-control-label" for="gw-{{ $gateway->slug }}">
                                                    {{ $gateway->name }}
                                                    @if($gateway->slug === 'stripe')
                                                        <span class="text-muted small">(USD Only)</span>
                                                    @elseif($gateway->slug === 'paystack')
                                                        <span class="text-muted small">(NGN Cards/Transfer)</span>
                                                    @endif
                                                </label>
                                            </div>
                                        </div>
                                        @empty
                                        <div class="col-12">
                                            <div class="alert alert-warning py-2 small">
                                                No active gateways found for {{ $currency }}. Please enable compatible gateways in Settings.
                                            </div>
                                        </div>
                                        @endforelse
                                    </div>
                                    @error('allowed_gateways')
                                        <span class="text-danger small">{{ $message }}</span>
                                    @enderror
                                    <div class="form-note mt-1">Select at least one payment method to offer the author.</div>
                                </div>

                                <div class="form-group mt-4 pt-4 border-top">
                                    <div class="row g-3 align-items-start">
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold mb-1" for="deposit-percentage-select">Minimum Deposit Percentage (%)</label>
                                            <p class="text-soft small mb-2">The lowest initial deposit percentage the author must pay to activate production.</p>
                                            <div id="deposit-calculated-preview" class="alert alert-light border py-1 px-2 small text-muted">
                                                Required initial deposit: <strong class="text-success" id="preview-calculated-amount">₦0.00</strong>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-control-wrap">
                                                <select id="deposit-percentage-select" class="form-select form-select-lg">
                                                    <option value="100" {{ (int)$minDeposit === 100 ? 'selected' : '' }}>100% — Full Payment Required (No Installments)</option>
                                                    <option value="75" {{ (int)$minDeposit === 75 ? 'selected' : '' }}>75% — Major Upfront Deposit (25% on delivery)</option>
                                                    <option value="60" {{ (int)$minDeposit === 60 ? 'selected' : '' }}>60% — Production Split (40% on delivery)</option>
                                                    <option value="50" {{ (int)$minDeposit === 50 ? 'selected' : '' }}>50% — Half Deposit (50% on completion)</option>
                                                    <option value="40" {{ (int)$minDeposit === 40 || !in_array((int)$minDeposit, [100, 75, 60, 50, 30, 25]) ? 'selected' : '' }}>40% — Standard Editorial Minimum (Default)</option>
                                                    <option value="30" {{ (int)$minDeposit === 30 ? 'selected' : '' }}>30% — Low Initial Entry (70% in installments)</option>
                                                    <option value="25" {{ (int)$minDeposit === 25 ? 'selected' : '' }}>25% — Quarter Deposit</option>
                                                    <option value="custom" {{ !in_array((int)$minDeposit, [100, 75, 60, 50, 40, 30, 25]) ? 'selected' : '' }}>Custom Percentage...</option>
                                                </select>
                                            </div>

                                            <!-- Number Input (linked with select and capped between 1% and 100%) -->
                                            <div class="form-control-wrap mt-2" id="custom-percentage-wrap" style="{{ in_array((int)$minDeposit, [100, 75, 60, 50, 40, 30, 25]) ? 'display: none;' : '' }}">
                                                <div class="form-text-hint">
                                                    <span class="overline-title">%</span>
                                                </div>
                                                <input type="number" 
                                                       id="min_deposit_percentage_input" 
                                                       name="min_deposit_percentage" 
                                                       class="form-control form-control-lg" 
                                                       value="{{ $minDeposit }}" 
                                                       min="1" 
                                                       max="100" 
                                                       placeholder="Enter percentage (1 - 100)" 
                                                       required>
                                                <div class="form-note text-muted mt-1">Allowed range: 1% to 100%</div>
                                            </div>

                                            <!-- Quick percentage pills -->
                                            <div class="d-flex align-items-center gap-1 mt-2 flex-wrap">
                                                <span class="small text-muted me-1">Quick Select:</span>
                                                @foreach([25, 30, 40, 50, 60, 75, 100] as $preset)
                                                    <button type="button" 
                                                            class="btn btn-xs btn-outline-light bg-white percentage-preset-btn" 
                                                            data-percent="{{ $preset }}">
                                                        {{ $preset }}%
                                                    </button>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group mt-4 pt-2 border-top">
                                    <button type="submit" class="btn btn-lg btn-primary fw-bold w-100"><em class="icon ni ni-file-docs"></em><span>Lock & Generate Invoice</span></button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectElem = document.getElementById('deposit-percentage-select');
    const inputElem = document.getElementById('min_deposit_percentage_input');
    const customWrap = document.getElementById('custom-percentage-wrap');
    const amountInput = document.getElementById('amount');
    const previewAmount = document.getElementById('preview-calculated-amount');
    const presetBtns = document.querySelectorAll('.percentage-preset-btn');

    function updatePreview() {
        const totalAmount = parseFloat(amountInput.value) || 0;
        let percent = parseFloat(inputElem.value) || 0;
        if (percent > 100) {
            percent = 100;
            inputElem.value = 100;
        } else if (percent < 0) {
            percent = 0;
            inputElem.value = 0;
        }
        const deposit = totalAmount * (percent / 100);
        if (previewAmount) {
            previewAmount.textContent = '₦' + deposit.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' (' + percent + '%)';
        }

        // Highlight active preset button
        presetBtns.forEach(btn => {
            const p = parseInt(btn.getAttribute('data-percent'), 10);
            if (p === Math.round(percent)) {
                btn.classList.remove('btn-outline-light', 'bg-white');
                btn.classList.add('btn-primary', 'text-white');
            } else {
                btn.classList.remove('btn-primary', 'text-white');
                btn.classList.add('btn-outline-light', 'bg-white');
            }
        });
    }

    selectElem.addEventListener('change', function() {
        if (this.value === 'custom') {
            customWrap.style.display = 'block';
            inputElem.focus();
        } else {
            customWrap.style.display = 'none';
            inputElem.value = this.value;
        }
        updatePreview();
    });

    inputElem.addEventListener('input', function() {
        const val = this.value;
        const matchingOption = Array.from(selectElem.options).find(opt => opt.value === val);
        if (matchingOption) {
            selectElem.value = val;
            customWrap.style.display = 'none';
        } else {
            selectElem.value = 'custom';
            customWrap.style.display = 'block';
        }
        updatePreview();
    });

    if (amountInput) {
        amountInput.addEventListener('input', updatePreview);
    }

    presetBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const p = this.getAttribute('data-percent');
            inputElem.value = p;
            const matchingOption = Array.from(selectElem.options).find(opt => opt.value === p);
            if (matchingOption) {
                selectElem.value = p;
                customWrap.style.display = 'none';
            } else {
                selectElem.value = 'custom';
                customWrap.style.display = 'block';
            }
            updatePreview();
        });
    });

    updatePreview();
});
</script>
@endpush
@endsection
