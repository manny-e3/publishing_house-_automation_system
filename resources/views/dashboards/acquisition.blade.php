@extends('layouts.admin')

@section('title', 'Acquisitions Dashboard')

@section('content')
<div class="nk-content-inner">
    <div class="nk-content-body">
        <div class="nk-block-head nk-block-head-sm">
            <div class="nk-block-between">
                <div class="nk-block-head-content">
                    <h3 class="nk-block-title page-title">Acquisitions & Vetting Department</h3>
                    <div class="nk-block-des text-soft">
                        <p>Intake assessment, manuscript classification (Osisi Hybrid vs Traditional), and ISBN management.</p>
                    </div>
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-icon mb-4">
                <em class="icon ni ni-check-circle"></em> {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-icon mb-4">
                <em class="icon ni ni-alert-circle"></em> {{ session('error') }}
            </div>
        @endif

        <!-- Quick Stats Cards -->
        <div class="row g-gs mb-4">
            <div class="col-sm-6 col-lg-3">
                <div class="card card-bordered" role="button" data-switch-tab="#tab-vetting-queue" style="cursor: pointer;">
                    <div class="card-inner">
                        <div class="card-title-group align-start mb-2">
                            <div class="card-title">
                                <h6 class="title">Awaiting Vetting</h6>
                            </div>
                            <div class="card-tools">
                                <em class="card-hint icon ni ni-inbox text-primary"></em>
                            </div>
                        </div>
                        <div class="align-end flex-sm-wrap g-4 flex-md-nowrap">
                            <div class="nk-sale-data">
                                <span class="amount">{{ $stats['pending_review'] }}</span>
                                <span class="sub-title">Active manuscripts in queue</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card card-bordered">
                    <div class="card-inner">
                        <div class="card-title-group align-start mb-2">
                            <div class="card-title">
                                <h6 class="title">Traditional Candidates</h6>
                            </div>
                            <div class="card-tools">
                                <em class="card-hint icon ni ni-award text-success"></em>
                            </div>
                        </div>
                        <div class="align-end flex-sm-wrap g-4 flex-md-nowrap">
                            <div class="nk-sale-data">
                                <span class="amount">{{ $stats['traditional_candidates'] }}</span>
                                <span class="sub-title">100% house-funded</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card card-bordered">
                    <div class="card-inner">
                        <div class="card-title-group align-start mb-2">
                            <div class="card-title">
                                <h6 class="title">Osisi Hybrid Leads</h6>
                            </div>
                            <div class="card-tools">
                                <em class="card-hint icon ni ni-layers text-info"></em>
                            </div>
                        </div>
                        <div class="align-end flex-sm-wrap g-4 flex-md-nowrap">
                            <div class="nk-sale-data">
                                <span class="amount">{{ $stats['osisi_hybrid'] }}</span>
                                <span class="sub-title">Author co-published</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card card-bordered border-danger" role="button" data-switch-tab="#tab-abandoned-followups" style="cursor: pointer;">
                    <div class="card-inner">
                        <div class="card-title-group align-start mb-2">
                            <div class="card-title">
                                <h6 class="title text-danger">Pending Follow-Up Alert</h6>
                            </div>
                            <div class="card-tools">
                                <em class="card-hint icon ni ni-bell-fill text-danger"></em>
                            </div>
                        </div>
                        <div class="align-end flex-sm-wrap g-4 flex-md-nowrap">
                            <div class="nk-sale-data">
                                <span class="amount text-danger">{{ $stats['critical_followups'] }}</span>
                                <span class="sub-title text-danger">24hr abandoned reservations</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @php $tab = $activeTab ?? 'vetting-queue'; @endphp

        <!-- Tables in Tabs -->
        <div class="card card-bordered">
            <ul class="nav nav-tabs nav-tabs-card" role="tablist">
                <li class="nav-item" role="presentation">
                    <a class="nav-link {{ $tab === 'vetting-queue' ? 'active' : '' }}" data-bs-toggle="tab" href="#tab-vetting-queue" role="tab" aria-selected="{{ $tab === 'vetting-queue' ? 'true' : 'false' }}">
                        <em class="icon ni ni-inbox"></em>
                        <span>Active Vetting Queue</span>
                        <span class="badge bg-primary ms-1">{{ $vettingQueue->total() }}</span>
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link {{ $tab === 'all-submissions' ? 'active' : '' }}" data-bs-toggle="tab" href="#tab-all-submissions" role="tab" aria-selected="{{ $tab === 'all-submissions' ? 'true' : 'false' }}">
                        <em class="icon ni ni-list-index"></em>
                        <span>All Prospect Submissions</span>
                        <span class="badge bg-light text-muted ms-1">{{ $prospects->total() }}</span>
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link {{ $tab === 'abandoned-followups' ? 'active' : '' }}" data-bs-toggle="tab" href="#tab-abandoned-followups" role="tab" aria-selected="{{ $tab === 'abandoned-followups' ? 'true' : 'false' }}">
                        <em class="icon ni ni-alert-fill {{ $abandonedFollowups->count() > 0 ? 'text-danger' : 'text-soft' }}"></em>
                        <span>Pending Follow-Up Pipeline</span>
                        @if($abandonedFollowups->count() > 0)
                            <span class="badge bg-danger ms-1">{{ $abandonedFollowups->count() }}</span>
                        @else
                            <span class="badge bg-light text-muted ms-1">0</span>
                        @endif
                    </a>
                </li>
            </ul>
            <div class="card-inner">
                <div class="tab-content">
                    <!-- Tab 1: Active Acquisition Intake & Vetting Queue -->
                    <div class="tab-pane {{ $tab === 'vetting-queue' ? 'active' : '' }}" id="tab-vetting-queue" role="tabpanel">
                        <div class="mb-4 pb-3 border-bottom">
                            <h5 class="title mb-1">Active Acquisition Intake &amp; Vetting Queue</h5>
                            <p class="text-soft small mb-0">Manuscripts undergoing editorial assessment, classification, and post-payment ISBN allocation.</p>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Priority / Title</th>
                                        <th>Author</th>
                                        <th>Genre / Model</th>
                                        <th>Rating</th>
                                        <th>Payment</th>
                                        <th>Status</th>
                                        <th>Assigned ISBN</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($vettingQueue as $item)
                                    <tr>
                                        <td>
                                            @if(!empty($item->metadata_file['escalated_acquisition']))
                                                <span class="badge bg-warning text-dark me-1"><em class="icon ni ni-zap"></em> Escalated</span>
                                            @endif
                                            <strong>{{ $item->book_title }}</strong><br>
                                            <small class="text-muted">{{ number_format($item->number_of_words) }} words</small>
                                        </td>
                                        <td>
                                            {{ $item->name }}<br>
                                            <small class="text-muted">{{ $item->email }}</small>
                                        </td>
                                        <td>
                                            <span class="badge {{ $item->isTraditional() ? 'bg-success' : 'bg-primary' }}">
                                                {{ $item->isTraditional() ? 'Traditional' : 'Osisi Hybrid' }}
                                            </span><br>
                                            <small class="text-muted">{{ $item->genre }}</small>
                                        </td>
                                        <td>
                                            @if($item->manuscript_rating)
                                                <span class="badge bg-outline-info">{{ ucfirst($item->manuscript_rating->value ?? $item->manuscript_rating) }}</span>
                                            @else
                                                <span class="badge bg-outline-light text-muted">Unrated</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge {{ $item->payment_status === 'paid' ? 'bg-success' : 'bg-warning' }}">
                                                {{ ucfirst($item->payment_status) }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-outline-secondary">{{ ucfirst(str_replace('_', ' ', $item->status?->value ?? $item->status)) }}</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark">{{ $item->metadata_file['isbn'] ?? 'Not Assigned' }}</span>
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('dashboard.acquisition.show', $item->id) }}" class="btn btn-sm btn-primary">
                                                <em class="icon ni ni-eye me-1"></em> Review &amp; Checklist
                                            </a>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-4 text-muted">No manuscripts currently waiting in the acquisition queue.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        @if($vettingQueue->hasPages())
                        <div class="mt-3">
                            {{ $vettingQueue->links() }}
                        </div>
                        @endif
                    </div>

                    <!-- Tab 2: All Prospect Submissions -->
                    <div class="tab-pane {{ $tab === 'all-submissions' ? 'active' : '' }}" id="tab-all-submissions" role="tabpanel">
                        <div class="mb-4 pb-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <h5 class="title mb-1">All Prospect Submissions</h5>
                                <p class="text-soft small mb-0">Complete ledger of all incoming manuscript submissions and their current publishing status.</p>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 80px;">ID</th>
                                        <th>Author Information</th>
                                        <th>Manuscript Details</th>
                                        <th style="min-width: 140px;">Submitted On</th>
                                        <th class="text-end" style="min-width: 130px;">Est. Revenue</th>
                                        <th class="text-center" style="min-width: 120px;">Status</th>
                                        <th class="text-end" style="width: 130px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($prospects as $prospect)
                                    @php
                                        $statusVal = $prospect->status?->value ?? $prospect->status;
                                        $badgeClass = match($statusVal) {
                                            'accepted', 'published', 'project_active' => 'bg-success',
                                            'submitted', 'under_review', 'lead_captured', 'prospect' => 'bg-info',
                                            'in_editing', 'in_design', 'contract_pending' => 'bg-warning',
                                            'rejected' => 'bg-danger',
                                            default => 'bg-secondary'
                                        };
                                    @endphp
                                    <tr>
                                        <td>
                                            <a href="{{ route('dashboard.acquisition.show', $prospect->id) }}" class="fw-bold text-primary">
                                                #{{ str_pad($prospect->id, 4, '0', STR_PAD_LEFT) }}
                                            </a>
                                        </td>
                                        <td>
                                            <a href="{{ route('dashboard.acquisition.show', $prospect->id) }}" class="fw-bold text-dark d-block fs-14px">
                                                {{ $prospect->name }}
                                            </a>
                                            <span class="text-soft small d-block">{{ $prospect->email }}</span>
                                            <span class="text-soft small d-block">{{ $prospect->phone_number }}</span>
                                        </td>
                                        <td>
                                            <a href="{{ route('dashboard.acquisition.show', $prospect->id) }}" class="title d-block mb-1 text-dark fw-bold" style="font-family: var(--font-serif); font-size: 15px;">
                                                <i>{{ $prospect->book_title }}</i>
                                            </a>
                                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                                <span class="badge badge-dim bg-outline-primary">{{ $prospect->genre }}</span>
                                                <span class="badge badge-dim bg-outline-secondary">{{ number_format($prospect->number_of_words) }} Words</span>
                                                @if($prospect->isTraditional())
                                                    <span class="badge bg-success-dim text-success">Traditional</span>
                                                @else
                                                    <span class="badge bg-primary-dim text-primary">Osisi Hybrid</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <span class="d-block fw-medium text-dark">{{ $prospect->created_at->format('d M, Y') }}</span>
                                            <span class="text-soft small">{{ $prospect->created_at->format('h:i A') }}</span>
                                        </td>
                                        <td class="text-end">
                                            @if($prospect->isTraditional())
                                                <span class="fw-bold text-success fs-14px">100% Funded</span>
                                                <span class="d-block text-soft small">Traditional</span>
                                            @else
                                                <span class="fw-bold text-dark fs-14px">₦{{ number_format($prospect->total_calculated_fee ?? 0, 2) }}</span>
                                                <span class="d-block text-soft small">{{ ucfirst($prospect->payment_status ?? 'unpaid') }}</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge {{ $badgeClass }} text-white">{{ ucfirst(str_replace('_', ' ', $statusVal)) }}</span>
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('dashboard.acquisition.show', $prospect->id) }}" class="btn btn-sm btn-outline-primary">
                                                <em class="icon ni ni-eye me-1"></em> Open
                                            </a>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">No prospect submissions recorded yet.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        @if($prospects->hasPages())
                        <div class="mt-3">
                            {{ $prospects->links() }}
                        </div>
                        @endif
                    </div>

                    <!-- Tab 3: Pending Follow-Up Pipeline -->
                    <div class="tab-pane {{ $tab === 'abandoned-followups' ? 'active' : '' }}" id="tab-abandoned-followups" role="tabpanel">
                        <div class="card-title-group mb-3">
                            <div class="card-title">
                                <h5 class="title text-danger d-flex align-items-center">
                                    <em class="icon ni ni-alert-fill me-2"></em> Pending Follow-Up Pipeline (24hr Editorial Slot Expiry)
                                </h5>
                                <p class="text-soft small mb-0">Osisi Hybrid leads that abandoned checkout over 24 hours ago requiring direct follow-up.</p>
                            </div>
                        </div>

                        @if($abandonedFollowups->count() > 0)
                        <div class="alert alert-danger alert-icon mb-3">
                            <em class="icon ni ni-alert-circle"></em>
                            <div>
                                <strong>Critical Attention Required:</strong> The following Osisi Hybrid leads abandoned checkout over 24 hours ago. Final warning emails have been dispatched. Direct intervention is recommended before editorial slots expire.
                            </div>
                        </div>

                        <div class="table-responsive bg-white rounded border">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Author</th>
                                        <th>Book Title</th>
                                        <th>Attribution Source</th>
                                        <th>Age</th>
                                        <th>Word Count</th>
                                        <th>Calculated Fee</th>
                                        <th>Abandoned Since</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($abandonedFollowups as $lead)
                                    <tr class="table-danger">
                                        <td>
                                            <strong>{{ $lead->name }}</strong><br>
                                            <small class="text-muted">{{ $lead->email }}</small>
                                        </td>
                                        <td>{{ $lead->book_title }}</td>
                                        <td>
                                            <span class="badge bg-outline-danger">{{ ucfirst($lead->marketing_source ?: 'direct') }}</span>
                                        </td>
                                        <td>{{ $lead->author_age ?? 'N/A' }}</td>
                                        <td>{{ number_format($lead->number_of_words) }}</td>
                                        <td>₦{{ number_format($lead->total_calculated_fee, 2) }}</td>
                                        <td>{{ \Carbon\Carbon::parse($lead->created_at)->diffForHumans() }}</td>
                                        <td class="text-end">
                                            <a href="mailto:{{ $lead->email }}" class="btn btn-sm btn-danger">
                                                <em class="icon ni ni-mail"></em> Reach Out
                                            </a>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @else
                        <div class="text-center py-5">
                            <em class="icon ni ni-check-circle text-success" style="font-size: 3rem;"></em>
                            <h6 class="mt-3 text-dark">All Follow-Ups Clear</h6>
                            <p class="text-soft small mb-0">There are currently no 24-hour abandoned reservations requiring follow-up.</p>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Handle URL hash on page load (e.g. #tab-abandoned-followups)
        const hash = window.location.hash;
        if (hash) {
            const triggerEl = document.querySelector(`.nav-tabs a[href="${hash}"]`);
            if (triggerEl) {
                const tab = new bootstrap.Tab(triggerEl);
                tab.show();
            }
        }

        // Update URL hash when a tab is selected
        const tabLinks = document.querySelectorAll('.nav-tabs a[data-bs-toggle="tab"]');
        tabLinks.forEach(function (tabLink) {
            tabLink.addEventListener('shown.bs.tab', function (event) {
                const href = event.target.getAttribute('href');
                if (href && href.startsWith('#')) {
                    history.replaceState(null, null, href);
                }
            });
        });

        // Quick jump from stats cards if clicked
        document.querySelectorAll('[data-switch-tab]').forEach(function (el) {
            el.addEventListener('click', function (e) {
                e.preventDefault();
                const targetTabId = this.getAttribute('data-switch-tab');
                const triggerEl = document.querySelector(`.nav-tabs a[href="${targetTabId}"]`);
                if (triggerEl) {
                    const tab = new bootstrap.Tab(triggerEl);
                    tab.show();
                    triggerEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        });
    });
</script>
@endpush
