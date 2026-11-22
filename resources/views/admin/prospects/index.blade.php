@extends('layouts.admin')

@section('title', 'Prospect Tracker')

@section('content')
<div class="nk-content ">
    <div class="container-fluid">
        <div class="nk-content-inner">
            <div class="nk-content-body">
                <div class="nk-block-head nk-block-head-sm">
                    <div class="nk-block-between">
                        <div class="nk-block-head-content">
                            <h3 class="nk-block-title page-title">Prospect Tracker</h3>
                            <div class="nk-block-des text-soft">
                                <p>You have {{ $prospects->count() }} incoming manuscripts awaiting review.</p>
                            </div>
                        </div>
                        <div class="nk-block-head-content">
                            <div class="toggle-wrap nk-block-tools-toggle">
                                <a href="#" class="btn btn-icon btn-trigger toggle-expand me-n1" data-target="pageMenu"><em class="icon ni ni-menu-alt-r"></em></a>
                                <div class="toggle-expand-content" data-content="pageMenu">
                                    <ul class="nk-block-tools g-3">
                                        <li><a href="#" class="btn btn-white btn-outline-light"><em class="icon ni ni-download-cloud"></em><span>Export</span></a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="nk-block">
                    <div class="card card-bordered card-stretch">
                        <div class="card-inner-group">
                            <div class="card-inner p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="ps-3" style="width: 80px;">ID</th>
                                                <th>Author Information</th>
                                                <th>Manuscript Details</th>
                                                <th style="min-width: 140px;">Submitted On</th>
                                                <th class="text-end" style="min-width: 130px;">Est. Revenue</th>
                                                <th class="text-center" style="min-width: 120px;">Status</th>
                                                <th class="text-end pe-3" style="width: 110px;">Action</th>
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
                                                <td class="ps-3">
                                                    <a href="{{ route('admin.prospects.show', $prospect->id) }}" class="fw-bold text-primary">
                                                        #{{ str_pad($prospect->id, 4, '0', STR_PAD_LEFT) }}
                                                    </a>
                                                </td>
                                                <td>
                                                    <a href="{{ route('admin.prospects.show', $prospect->id) }}" class="fw-bold text-dark d-block fs-14px">
                                                        {{ $prospect->name }}
                                                    </a>
                                                    <span class="text-soft small d-block">{{ $prospect->email }}</span>
                                                    <span class="text-soft small d-block">{{ $prospect->phone_number }}</span>
                                                </td>
                                                <td>
                                                    <a href="{{ route('admin.prospects.show', $prospect->id) }}" class="title d-block mb-1 text-dark fw-bold" style="font-family: var(--font-serif); font-size: 15px;">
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
                                                        <span class="fw-bold text-success fs-15px">
                                                            {{ $prospect->currency_symbol }}{{ number_format($prospect->estimated_cost, 0) }}
                                                        </span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge {{ $badgeClass }} px-2 py-1 text-uppercase" style="font-size: 11px;">
                                                        {{ ucfirst(str_replace('_', ' ', $statusVal)) }}
                                                    </span>
                                                </td>
                                                <td class="text-end pe-3 text-nowrap">
                                                    <a href="{{ route('admin.prospects.show', $prospect->id) }}" class="btn btn-sm btn-primary px-3 shadow-sm">
                                                        <em class="icon ni ni-eye me-1"></em> Review
                                                    </a>
                                                </td>
                                            </tr>
                                            @empty
                                            <tr>
                                                <td colspan="7" class="text-center py-5 text-muted">
                                                    <em class="icon ni ni-inbox fs-1 d-block mb-2 text-light"></em>
                                                    No publishing enquiries have been submitted yet.
                                                </td>
                                            </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            @if($prospects->hasPages())
                            <div class="card-inner">
                                {{ $prospects->links() }}
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
