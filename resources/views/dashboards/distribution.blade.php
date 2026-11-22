@extends('layouts.admin')

@section('title', 'Print & Multi-Channel Distribution')

@section('content')
<div class="nk-content">
    <div class="container-fluid">
        <div class="nk-content-inner">
            <div class="nk-content-body">
                <!-- Page Header with Search & Quick Stats -->
                <div class="nk-block-head nk-block-head-sm mb-4">
                    <div class="nk-block-between align-items-center flex-wrap gap-2">
                        <div class="nk-block-head-content">
                            <h3 class="nk-block-title page-title mb-1">Print Distribution & Multi-Platform Syndication</h3>
                            <div class="nk-block-des text-soft">
                                <p class="mb-0">Manage digital storefronts (Amazon KDP, Selar, African Book Collective), physical warehouse stock, and Gate 3 & Gate 4 access locks.</p>
                            </div>
                        </div>
                        <div class="nk-block-head-content">
                            <form action="{{ route('dashboard.distribution.index') }}" method="GET" class="d-flex align-items-center gap-2">
                                <div class="form-control-wrap">
                                    <div class="form-icon form-icon-left">
                                        <em class="icon ni ni-search"></em>
                                    </div>
                                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search book, author, ISBN..." value="{{ request('search') }}">
                                </div>
                                <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                                @if(request('search'))
                                    <a href="{{ route('dashboard.distribution.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                                @endif
                            </form>
                        </div>
                    </div>
                </div>

                @if(session('success'))
                    <div class="alert alert-success alert-icon mb-4 border border-success">
                        <em class="icon ni ni-check-circle"></em> {{ session('success') }}
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-icon mb-4 border border-danger">
                        <em class="icon ni ni-alert-circle"></em> {{ session('error') }}
                    </div>
                @endif

                @if($lowStockItems->count() > 0)
                <!-- Low Inventory Stock Alert -->
                <div class="alert alert-warning alert-icon mb-4 border border-warning shadow-sm">
                    <em class="icon ni ni-alert-fill fs-3 text-warning me-2"></em>
                    <div>
                        <strong>Low Inventory Warning:</strong> {{ $lowStockItems->count() }} title(s) have fallen below the 20-copy safety threshold in warehouse storage. Bulk reprint reorders recommended.
                    </div>
                </div>
                @endif

                <!-- Master Tabbed Management Card for Syndication & Physical Inventory -->
                <div class="card card-bordered">
                    <ul class="nav nav-tabs nav-tabs-card" role="tablist">
                        <li class="nav-item" role="presentation">
                            <a class="nav-link active" data-bs-toggle="tab" href="#tab-syndication" role="tab" aria-selected="true">
                                <em class="icon ni ni-layers-fill"></em>
                                <span>Multi-Channel Syndication &amp; Release Validation (Gates 3 &amp; 4)</span>
                                <span class="badge bg-primary ms-1">{{ $manuscripts->total() }}</span>
                            </a>
                        </li>
                        <li class="nav-item" role="presentation">
                            <a class="nav-link" data-bs-toggle="tab" href="#tab-warehouse-inventory" role="tab" aria-selected="false">
                                <em class="icon ni ni-box {{ $lowStockItems->count() > 0 ? 'text-warning' : '' }}"></em>
                                <span>Physical Warehouse Inventory Ledger</span>
                                @if($lowStockItems->count() > 0)
                                    <span class="badge bg-warning ms-1" title="Low stock items">{{ $inventories->count() }} ({{ $lowStockItems->count() }} low)</span>
                                @else
                                    <span class="badge bg-light text-muted ms-1">{{ $inventories->count() }}</span>
                                @endif
                            </a>
                        </li>
                    </ul>
                    <div class="card-inner">
                        <div class="tab-content">
                            <!-- Tab 1: Multi-Channel Syndication & Release Validation (Gates 3 & 4) -->
                            <div class="tab-pane active" id="tab-syndication" role="tabpanel">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4 pb-3 border-bottom">
                                    <div>
                                        <h5 class="nk-block-title mb-1 d-flex align-items-center">
                                            <em class="icon ni ni-layers-fill text-primary me-2 fs-4"></em>
                                            <span>Multi-Channel Syndication &amp; Release Validation (Gates 3 &amp; 4)</span>
                                        </h5>
                                        <p class="text-muted small mb-0">Titles awaiting final release validation are pinned to the top of the queue.</p>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-light text-secondary border px-2.5 py-1.5" style="font-size: 12px;">
                                            Showing {{ $manuscripts->count() }} of {{ $manuscripts->total() }} Titles
                                        </span>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th style="min-width: 200px;">Book Title &amp; ISBN</th>
                                                <th style="min-width: 140px;">Author</th>
                                                <th style="min-width: 130px;">Target Artifacts</th>
                                                <th class="text-center" style="min-width: 90px;">Amazon KDP</th>
                                                <th class="text-center" style="min-width: 90px;">Selar</th>
                                                <th class="text-center" style="min-width: 80px;">ABC</th>
                                                <th class="text-center" style="min-width: 160px;">Gate 4 Clearance Action</th>
                                                <th class="text-end" style="min-width: 120px;">Panel</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($manuscripts as $book)
                                            @php
                                                $listings = $book->channelListings->keyBy('channel');
                                                $isAmazonLive = !empty($listings['amazon_kdp']) && $listings['amazon_kdp']->is_live;
                                                $isSelarLive = !empty($listings['selar']) && $listings['selar']->is_live;
                                                $isAbcLive = !empty($listings['african_book_collective']) && $listings['african_book_collective']->is_live;
                                                $isDistributionValidated = !empty($book->metadata_file['distribution_validated']);
                                                $bookStatus = $book->status?->value ?? $book->status;
                                                $isPublished = $bookStatus === 'published' || $isDistributionValidated;
                                            @endphp
                                            <tr class="{{ !$isPublished ? 'table-warning-subtle' : '' }}">
                                                <td>
                                                    <div class="fw-bold text-dark fs-6">{{ $book->book_title }}</div>
                                                    <div class="small text-muted">
                                                        ISBN: <strong class="text-dark">{{ $book->isbn_code ?? $book->metadata_file['isbn'] ?? 'Not registered' }}</strong>
                                                        &bull; <span class="badge {{ $book->isTraditional() ? 'bg-success-dim text-success' : 'bg-primary-dim text-primary' }}" style="font-size: 10px;">{{ $book->isTraditional() ? 'Traditional' : 'Osisi Hybrid' }}</span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="fw-medium text-dark">{{ $book->name }}</div>
                                                    <small class="text-muted">{{ $book->email }}</small>
                                                </td>
                                                <td>
                                                    <div class="d-flex flex-wrap gap-1">
                                                        <span class="badge {{ $book->epub_file_url ? 'bg-success text-white' : 'bg-light text-muted border' }}" style="font-size: 10px;">
                                                            <em class="icon ni {{ $book->epub_file_url ? 'ni-check' : 'ni-cross' }}"></em> ePub
                                                        </span>
                                                        <span class="badge {{ $book->amazon_kdp_ready_url ? 'bg-success text-white' : 'bg-light text-muted border' }}" style="font-size: 10px;">
                                                            <em class="icon ni {{ $book->amazon_kdp_ready_url ? 'ni-check' : 'ni-cross' }}"></em> KDP
                                                        </span>
                                                        <span class="badge {{ $book->print_ready_pdf_url ? 'bg-success text-white' : 'bg-light text-muted border' }}" style="font-size: 10px;">
                                                            <em class="icon ni {{ $book->print_ready_pdf_url ? 'ni-check' : 'ni-cross' }}"></em> PDF
                                                        </span>
                                                    </div>
                                                </td>
                                                <td class="text-center">
                                                    <!-- Amazon KDP Gate 3 Form -->
                                                    <form action="{{ route('dashboard.distribution.channel.update', $book->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="channel" value="amazon_kdp">
                                                        <input type="hidden" name="is_live" value="{{ $isAmazonLive ? '0' : '1' }}">
                                                        @if($isAmazonLive)
                                                            <button type="submit" class="btn btn-xs btn-success" title="Click to deactivate Amazon KDP">
                                                                <em class="icon ni ni-check"></em> Live
                                                            </button>
                                                        @else
                                                            <button type="submit" class="btn btn-xs {{ $book->amazon_kdp_ready_url ? 'btn-outline-primary' : 'btn-outline-danger' }}" 
                                                                title="{{ $book->amazon_kdp_ready_url ? 'Activate Amazon' : 'Blocked by Gate 3: Upload Amazon Ready file first' }}">
                                                                <em class="icon ni {{ $book->amazon_kdp_ready_url ? 'ni-plus' : 'ni-lock' }}"></em> Activate
                                                            </button>
                                                        @endif
                                                    </form>
                                                </td>
                                                <td class="text-center">
                                                    <!-- Selar Gate 3 Form -->
                                                    <form action="{{ route('dashboard.distribution.channel.update', $book->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="channel" value="selar">
                                                        <input type="hidden" name="is_live" value="{{ $isSelarLive ? '0' : '1' }}">
                                                        @if($isSelarLive)
                                                            <button type="submit" class="btn btn-xs btn-success" title="Click to deactivate Selar">
                                                                <em class="icon ni ni-check"></em> Live
                                                            </button>
                                                        @else
                                                            <button type="submit" class="btn btn-xs {{ $book->epub_file_url ? 'btn-outline-primary' : 'btn-outline-danger' }}"
                                                                title="{{ $book->epub_file_url ? 'Activate Selar' : 'Blocked by Gate 3: Upload ePub file first' }}">
                                                                <em class="icon ni {{ $book->epub_file_url ? 'ni-plus' : 'ni-lock' }}"></em> Activate
                                                            </button>
                                                        @endif
                                                    </form>
                                                </td>
                                                <td class="text-center">
                                                    <!-- African Book Collective Form -->
                                                    <form action="{{ route('dashboard.distribution.channel.update', $book->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="channel" value="african_book_collective">
                                                        <input type="hidden" name="is_live" value="{{ $isAbcLive ? '0' : '1' }}">
                                                        <button type="submit" class="btn btn-xs {{ $isAbcLive ? 'btn-success' : 'btn-outline-secondary' }}">
                                                            <em class="icon ni {{ $isAbcLive ? 'ni-check' : 'ni-plus' }}"></em> {{ $isAbcLive ? 'Live' : 'List' }}
                                                        </button>
                                                    </form>
                                                </td>
                                                <td class="text-center">
                                                    <!-- Gate 4 Release Validation Button -->
                                                    <form action="{{ route('dashboard.distribution.release.validate', $book->id) }}" method="POST" class="d-inline-flex align-items-center gap-1">
                                                        @csrf
                                                        @if($isDistributionValidated || $bookStatus === 'published')
                                                            <input type="hidden" name="validated" value="0">
                                                            <span class="badge bg-success text-white py-1.5 px-2.5">
                                                                <em class="icon ni ni-shield-check me-1"></em> Published & Live
                                                            </span>
                                                            <button type="submit" class="btn btn-xs btn-outline-danger" title="Revoke validation / Lock Gate 4">
                                                                <em class="icon ni ni-lock"></em>
                                                            </button>
                                                        @else
                                                            <input type="hidden" name="validated" value="1">
                                                            <button type="submit" class="btn btn-sm btn-primary text-nowrap shadow-sm">
                                                                <em class="icon ni ni-check-circle me-1"></em> Validate Final Print & Release
                                                            </button>
                                                        @endif
                                                    </form>
                                                </td>
                                                <td class="text-end">
                                                    <button type="button" class="btn btn-xs btn-outline-primary text-nowrap" data-bs-toggle="modal" data-bs-target="#distModal-{{ $book->id }}">
                                                        <em class="icon ni ni-layout-alt me-1"></em> Distribution Panel
                                                    </button>
                                                </td>
                                            </tr>
                                            @empty
                                            <tr>
                                                <td colspan="8" class="text-center py-4 text-muted">No titles matching query in distribution staging.</td>
                                            </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>

                                <div class="mt-3">
                                    {{ $manuscripts->links() }}
                                </div>
                            </div>

                            <!-- Tab 2: Physical Warehouse Inventory Ledger -->
                            <div class="tab-pane" id="tab-warehouse-inventory" role="tabpanel">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4 pb-3 border-bottom">
                                    <div>
                                        <h5 class="nk-block-title mb-1 d-flex align-items-center">
                                            <em class="icon ni ni-box text-primary me-2 fs-4"></em> 
                                            <span>Physical Warehouse Inventory Ledger</span>
                                        </h5>
                                        <p class="text-muted small mb-0">Track real-time bulk print storage, reorder safety thresholds, and warehouse logistics.</p>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-light text-secondary border px-2.5 py-1.5" style="font-size: 12px;">
                                            {{ $inventories->count() }} Batches Recorded
                                        </span>
                                        <button type="button" class="btn btn-sm btn-primary d-inline-flex align-items-center" data-bs-toggle="modal" data-bs-target="#modalAddInventory">
                                            <em class="icon ni ni-plus-circle me-1.5 fs-6"></em> 
                                            <span>Log Warehouse Stock</span>
                                        </button>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th style="min-width: 220px;">Book Title</th>
                                                <th style="min-width: 100px;">Format</th>
                                                <th style="min-width: 170px;">Warehouse Location</th>
                                                <th class="text-center" style="min-width: 120px;">Quantity Ordered</th>
                                                <th class="text-center" style="min-width: 120px;">Quantity In Stock</th>
                                                <th class="text-center" style="min-width: 90px;">Threshold</th>
                                                <th style="min-width: 130px;">Stock Status</th>
                                                <th class="text-end" style="min-width: 110px;">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($inventories as $inv)
                                            <tr class="{{ $inv->isLowStock() ? 'table-warning' : '' }}">
                                                <td>
                                                    <strong>{{ $inv->prospect->book_title ?? 'N/A' }}</strong><br>
                                                    <small class="text-muted">{{ $inv->prospect->name ?? 'Author' }} &bull; ISBN: {{ $inv->prospect->isbn_code ?? $inv->prospect->metadata_file['isbn'] ?? 'N/A' }}</small>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-dark border">
                                                        {{ ucfirst($inv->format?->value ?? $inv->format ?? 'paperback') }}
                                                    </span>
                                                </td>
                                                <td>{{ $inv->warehouse_location ?: 'Main Warehouse' }}</td>
                                                <td class="text-center">{{ number_format($inv->quantity_ordered) }}</td>
                                                <td class="text-center fw-bold fs-6 {{ $inv->isLowStock() ? 'text-danger' : 'text-success' }}">
                                                    {{ number_format($inv->quantity_in_stock) }}
                                                </td>
                                                <td class="text-center text-muted">{{ $inv->reorder_threshold }}</td>
                                                <td>
                                                    @if($inv->isLowStock())
                                                        <span class="badge bg-danger text-white"><em class="icon ni ni-alert-fill me-1"></em> Low Stock (&le;{{ $inv->reorder_threshold }})</span>
                                                    @else
                                                        <span class="badge bg-success text-white"><em class="icon ni ni-check-circle me-1"></em> In Stock</span>
                                                    @endif
                                                </td>
                                                <td class="text-end">
                                                    <button type="button" class="btn btn-xs btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalEditInventory-{{ $inv->id }}">
                                                        <em class="icon ni ni-edit me-1"></em> Adjust Stock
                                                    </button>
                                                </td>
                                            </tr>
                                            @empty
                                            <tr>
                                                <td colspan="8" class="text-center py-5 text-muted">
                                                    <div class="py-2">
                                                        <em class="icon ni ni-box fs-1 d-block mb-2 text-primary opacity-50"></em>
                                                        <h6 class="text-dark mb-1">No Physical Warehouse Batches Recorded Yet</h6>
                                                        <p class="text-muted small mb-3">When physical books arrive from the commercial printer, record them here to monitor real-time stock levels.</p>
                                                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalAddInventory">
                                                            <em class="icon ni ni-plus-circle me-1"></em> Log First Physical Print Batch
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modals rendered outside tabs & tables to prevent browser DOM distortion -->
                @foreach($manuscripts as $book)
                @php
                    $listings = $book->channelListings->keyBy('channel');
                    $isAmazonLive = !empty($listings['amazon_kdp']) && $listings['amazon_kdp']->is_live;
                    $isSelarLive = !empty($listings['selar']) && $listings['selar']->is_live;
                    $isAbcLive = !empty($listings['african_book_collective']) && $listings['african_book_collective']->is_live;
                    $isDistributionValidated = !empty($book->metadata_file['distribution_validated']);
                    $bookStatus = $book->status?->value ?? $book->status;
                    $isPublished = $bookStatus === 'published' || $isDistributionValidated;
                @endphp
                <div class="modal fade" id="distModal-{{ $book->id }}" tabindex="-1" aria-labelledby="distModalLabel-{{ $book->id }}" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered">
                        <div class="modal-content shadow">
                            <div class="modal-header bg-lighter border-bottom">
                                <div>
                                    <h5 class="modal-title text-dark" id="distModalLabel-{{ $book->id }}">Distribution Panel: {{ $book->book_title }}</h5>
                                    <span class="small text-muted">Author: {{ $book->name }} &bull; ISBN: {{ $book->isbn_code ?? $book->metadata_file['isbn'] ?? 'In Registration' }}</span>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-4">
                                <!-- Master Release Validation Action Box (Gate 4) -->
                                <div class="p-3 mb-4 rounded border {{ $isPublished ? 'border-success bg-success-dim' : 'border-primary bg-primary-dim' }}">
                                    <div class="row align-items-center g-3">
                                        <div class="col-md-7 col-12">
                                            <h6 class="mb-1 text-dark fw-bold">
                                                <em class="icon ni {{ $isPublished ? 'ni-shield-check text-success' : 'ni-lock text-primary' }} fs-5 me-1 align-middle"></em>
                                                Gate 4 Digital Bookshelf Release Gate
                                            </h6>
                                            <p class="small mb-0 text-dark" style="line-height: 1.45;">
                                                @if($isPublished)
                                                    Global release has been validated! The manuscript is live across storefronts and the author's digital bookshelf downloads are unlocked.
                                                @else
                                                    This manuscript is currently in production layout stage. Click to validate final print & release, clear Gate 4, and unlock all multi-format files in the Author Portal.
                                                @endif
                                            </p>
                                        </div>
                                        <div class="col-md-5 col-12 text-md-end text-start">
                                            <form action="{{ route('dashboard.distribution.release.validate', $book->id) }}" method="POST" class="m-0 d-inline-block">
                                                @csrf
                                                @if($isPublished)
                                                    <input type="hidden" name="validated" value="0">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger bg-white shadow-sm text-nowrap">
                                                        <em class="icon ni ni-lock me-1"></em> Lock Bookshelf (Revoke Release)
                                                    </button>
                                                @else
                                                    <input type="hidden" name="validated" value="1">
                                                    <button type="submit" class="btn btn-primary btn-sm shadow text-nowrap">
                                                        <em class="icon ni ni-check-circle me-1"></em> Validate Final Print & Release
                                                    </button>
                                                @endif
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Production Target Files Summary -->
                                <h6 class="overline-title text-muted mb-2">Compiled Production Artifacts</h6>
                                <div class="row g-2 mb-4">
                                    <div class="col-sm-3 col-6">
                                        <div class="p-2 border rounded text-center {{ $book->epub_file_url ? 'bg-light' : 'bg-lighter text-muted' }}">
                                            <div class="small fw-bold">ePub Mobile</div>
                                            <span class="badge {{ $book->epub_file_url ? 'bg-success' : 'bg-light text-muted border' }}" style="font-size: 10px;">
                                                {{ $book->epub_file_url ? 'Ready' : 'Missing' }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="col-sm-3 col-6">
                                        <div class="p-2 border rounded text-center {{ $book->ebook_pdf_url ? 'bg-light' : 'bg-lighter text-muted' }}">
                                            <div class="small fw-bold">eBook PDF</div>
                                            <span class="badge {{ $book->ebook_pdf_url ? 'bg-success' : 'bg-light text-muted border' }}" style="font-size: 10px;">
                                                {{ $book->ebook_pdf_url ? 'Ready' : 'Missing' }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="col-sm-3 col-6">
                                        <div class="p-2 border rounded text-center {{ $book->print_ready_pdf_url ? 'bg-light' : 'bg-lighter text-muted' }}">
                                            <div class="small fw-bold">Press Blueprint</div>
                                            <span class="badge {{ $book->print_ready_pdf_url ? 'bg-success' : 'bg-light text-muted border' }}" style="font-size: 10px;">
                                                {{ $book->print_ready_pdf_url ? 'Ready' : 'Missing' }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="col-sm-3 col-6">
                                        <div class="p-2 border rounded text-center {{ $book->amazon_kdp_ready_url ? 'bg-light' : 'bg-lighter text-muted' }}">
                                            <div class="small fw-bold">KDP Package</div>
                                            <span class="badge {{ $book->amazon_kdp_ready_url ? 'bg-success' : 'bg-light text-muted border' }}" style="font-size: 10px;">
                                                {{ $book->amazon_kdp_ready_url ? 'Ready' : 'Missing' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Gate 3 Channels Section -->
                                <h6 class="overline-title text-muted mb-2">Channel Storefronts (Gate 3 Enforcement)</h6>
                                <p class="text-muted small mb-3">Activating a storefront triggers an automated announcement email to the author with their purchase link and alerts the Marketing team.</p>
                                <div class="list-group mb-3">
                                    <!-- Amazon -->
                                    <div class="list-group-item p-3">
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                            <div>
                                                <div class="fw-bold d-flex align-items-center gap-2">
                                                    <span>Amazon KDP Global Direct</span>
                                                    @if($isAmazonLive)
                                                        <span class="badge bg-success text-white" style="font-size: 10px;"><em class="icon ni ni-check"></em> LIVE</span>
                                                    @endif
                                                </div>
                                                <small class="text-muted">Requires compiled Amazon KDP Package (.kpf / .zip / .mobi)</small>
                                            </div>
                                            <div>
                                                <form action="{{ route('dashboard.distribution.channel.update', $book->id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="channel" value="amazon_kdp">
                                                    <input type="hidden" name="is_live" value="{{ $isAmazonLive ? '0' : '1' }}">
                                                    @if($isAmazonLive)
                                                        <button type="submit" class="btn btn-xs btn-outline-danger" title="Click to deactivate Amazon listing">
                                                            <em class="icon ni ni-cross me-1"></em> Deactivate
                                                        </button>
                                                    @endif
                                                </form>
                                            </div>
                                        </div>
                                        <form action="{{ route('dashboard.distribution.channel.update', $book->id) }}" method="POST" class="row g-2 align-items-center">
                                            @csrf
                                            <input type="hidden" name="channel" value="amazon_kdp">
                                            <input type="hidden" name="is_live" value="1">
                                            <div class="col-sm-8 col-12">
                                                <input type="url" name="storefront_url" class="form-control form-control-sm" placeholder="Amazon Listing URL: https://amazon.com/dp/..." value="{{ $listings['amazon_kdp']->storefront_url ?? '' }}">
                                            </div>
                                            <div class="col-sm-4 col-12">
                                                <button type="submit" class="btn btn-sm w-100 {{ $isAmazonLive ? 'btn-success' : ($book->amazon_kdp_ready_url ? 'btn-primary' : 'btn-outline-danger') }}"
                                                    {{ !$isAmazonLive && !$book->amazon_kdp_ready_url ? 'disabled' : '' }}>
                                                    <em class="icon ni {{ $isAmazonLive ? 'ni-check-circle' : ($book->amazon_kdp_ready_url ? 'ni-upload' : 'ni-lock') }} me-1"></em>
                                                    {{ $isAmazonLive ? 'Update URL' : 'Publish Live' }}
                                                </button>
                                            </div>
                                        </form>
                                    </div>

                                    <!-- Selar -->
                                    <div class="list-group-item p-3">
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                            <div>
                                                <div class="fw-bold d-flex align-items-center gap-2">
                                                    <span>Selar Digital Storefront (NGN / USD)</span>
                                                    @if($isSelarLive)
                                                        <span class="badge bg-success text-white" style="font-size: 10px;"><em class="icon ni ni-check"></em> LIVE</span>
                                                    @endif
                                                </div>
                                                <small class="text-muted">Requires reflowable .epub format</small>
                                            </div>
                                            <div>
                                                <form action="{{ route('dashboard.distribution.channel.update', $book->id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="channel" value="selar">
                                                    <input type="hidden" name="is_live" value="{{ $isSelarLive ? '0' : '1' }}">
                                                    @if($isSelarLive)
                                                        <button type="submit" class="btn btn-xs btn-outline-danger" title="Click to deactivate Selar listing">
                                                            <em class="icon ni ni-cross me-1"></em> Deactivate
                                                        </button>
                                                    @endif
                                                </form>
                                            </div>
                                        </div>
                                        <form action="{{ route('dashboard.distribution.channel.update', $book->id) }}" method="POST" class="row g-2 align-items-center">
                                            @csrf
                                            <input type="hidden" name="channel" value="selar">
                                            <input type="hidden" name="is_live" value="1">
                                            <div class="col-sm-8 col-12">
                                                <input type="url" name="storefront_url" class="form-control form-control-sm" placeholder="Selar Store Link: https://selar.co/p/..." value="{{ $listings['selar']->storefront_url ?? '' }}">
                                            </div>
                                            <div class="col-sm-4 col-12">
                                                <button type="submit" class="btn btn-sm w-100 {{ $isSelarLive ? 'btn-success' : ($book->epub_file_url ? 'btn-primary' : 'btn-outline-danger') }}"
                                                    {{ !$isSelarLive && !$book->epub_file_url ? 'disabled' : '' }}>
                                                    <em class="icon ni {{ $isSelarLive ? 'ni-check-circle' : ($book->epub_file_url ? 'ni-upload' : 'ni-lock') }} me-1"></em>
                                                    {{ $isSelarLive ? 'Update URL' : 'Publish Live' }}
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer bg-light border-top">
                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close Panel</button>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach

                <!-- Master Modal: Log Physical Warehouse Stock -->
                <div class="modal fade" id="modalAddInventory" tabindex="-1" aria-labelledby="modalAddInventoryLabel" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content shadow">
                            <div class="modal-header bg-primary text-white">
                                <h5 class="modal-title text-white" id="modalAddInventoryLabel">
                                    <em class="icon ni ni-box me-1"></em> Log Physical Warehouse Stock
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <form action="{{ route('dashboard.distribution.inventory.store') }}" method="POST">
                                @csrf
                                <div class="modal-body p-4">
                                    <p class="text-muted small mb-3">Record incoming bulk printing runs (offset/digital press) delivered to warehouse facilities for storage and physical order fulfillment.</p>
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Select Manuscript / Title <span class="text-danger">*</span></label>
                                        <select name="prospect_id" class="form-select form-select-sm" required>
                                            <option value="" disabled selected>-- Choose Title Awaiting Print Stock --</option>
                                            @foreach($eligibleBooks as $bk)
                                                <option value="{{ $bk->id }}">{{ $bk->book_title }} (Author: {{ $bk->name }})</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="row g-2 mb-3">
                                        <div class="col-6">
                                            <label class="form-label fw-bold">Binding Format <span class="text-danger">*</span></label>
                                            <select name="format" class="form-select form-select-sm" required>
                                                <option value="paperback" selected>Paperback (Softcover)</option>
                                                <option value="hardcover">Hardcover (Casebound)</option>
                                            </select>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label fw-bold">Low-Stock Alert Threshold</label>
                                            <input type="number" name="reorder_threshold" class="form-control form-control-sm" value="20" min="1" required>
                                            <div class="form-text" style="font-size: 11px;">Triggers warning alert when &le; this number.</div>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Warehouse Facility / Shelf Location <span class="text-danger">*</span></label>
                                        <input type="text" name="warehouse_location" class="form-control form-control-sm" placeholder="e.g. Lagos Central Depot - Shelf B4" list="locationsList" required>
                                        <datalist id="locationsList">
                                            <option value="Lagos Central Depot - Shelf B4">
                                            <option value="Lagos Central Depot - Vault A">
                                            <option value="Nairobi Distribution Hub - Rack 2">
                                            <option value="Accra Central Store - Aisle 3">
                                        </datalist>
                                    </div>

                                    <div class="row g-2">
                                        <div class="col-6">
                                            <label class="form-label fw-bold">Total Ordered from Press <span class="text-danger">*</span></label>
                                            <input type="number" name="quantity_ordered" class="form-control form-control-sm" value="500" min="1" required>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label fw-bold">Current Stock Delivered <span class="text-danger">*</span></label>
                                            <input type="number" name="quantity_in_stock" class="form-control form-control-sm" value="500" min="0" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer bg-light border-top">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-sm btn-primary">
                                        <em class="icon ni ni-check-circle me-1"></em> Save Warehouse Batch
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Modals to Adjust Stock for Existing Batches -->
                @foreach($inventories as $inv)
                <div class="modal fade" id="modalEditInventory-{{ $inv->id }}" tabindex="-1" aria-labelledby="modalEditInventoryLabel-{{ $inv->id }}" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content shadow">
                            <div class="modal-header bg-light border-bottom">
                                <h5 class="modal-title" id="modalEditInventoryLabel-{{ $inv->id }}">
                                    <em class="icon ni ni-box text-primary me-1"></em> Adjust Stock: {{ $inv->prospect->book_title ?? 'Title' }}
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <form action="{{ route('dashboard.distribution.inventory.add', $inv->prospect_id) }}" method="POST">
                                @csrf
                                <input type="hidden" name="format" value="{{ $inv->format?->value ?? $inv->format ?? 'paperback' }}">
                                <div class="modal-body p-4">
                                    <div class="mb-3">
                                        <span class="badge bg-light text-dark border">{{ ucfirst($inv->format?->value ?? $inv->format ?? 'paperback') }}</span>
                                        <span class="small text-muted ms-2">Author: {{ $inv->prospect->name ?? 'N/A' }}</span>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Warehouse Facility / Location</label>
                                        <input type="text" name="warehouse_location" class="form-control form-control-sm" value="{{ $inv->warehouse_location }}" required>
                                    </div>

                                    <div class="row g-2 mb-3">
                                        <div class="col-6">
                                            <label class="form-label fw-bold">Quantity In Stock</label>
                                            <input type="number" name="quantity_in_stock" class="form-control form-control-sm fw-bold fs-6" value="{{ $inv->quantity_in_stock }}" min="0" required>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label fw-bold">Total Ordered</label>
                                            <input type="number" name="quantity_ordered" class="form-control form-control-sm" value="{{ $inv->quantity_ordered }}" min="1" required>
                                        </div>
                                    </div>

                                    <div class="mb-2">
                                        <label class="form-label fw-bold">Safety Threshold Alert</label>
                                        <input type="number" name="reorder_threshold" class="form-control form-control-sm" value="{{ $inv->reorder_threshold }}" min="1" required>
                                        <div class="form-text" style="font-size: 11px;">Triggers low stock warning when inventory is at or below this count.</div>
                                    </div>
                                </div>
                                <div class="modal-footer bg-light border-top">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-sm btn-primary">
                                        <em class="icon ni ni-check me-1"></em> Update Stock Count
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Handle tab selection via URL hash (e.g. #tab-warehouse-inventory or #tab-syndication)
        var hash = window.location.hash;
        if (hash) {
            var triggerEl = document.querySelector('a[data-bs-toggle="tab"][href="' + hash + '"]');
            if (triggerEl) {
                var tabInstance = bootstrap.Tab.getOrCreateInstance(triggerEl);
                tabInstance.show();
            }
        }

        // Update URL hash when a tab is clicked so refresh or navigation preserves active tab
        var tabLinks = document.querySelectorAll('a[data-bs-toggle="tab"]');
        tabLinks.forEach(function (tabLink) {
            tabLink.addEventListener('shown.bs.tab', function (event) {
                var targetHash = event.target.getAttribute('href');
                if (targetHash && history.replaceState) {
                    history.replaceState(null, null, targetHash);
                }
            });
        });
    });
</script>
@endpush
