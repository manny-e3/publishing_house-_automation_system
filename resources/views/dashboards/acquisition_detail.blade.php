@extends('layouts.admin')

@section('title', 'Vetting: ' . $prospect->book_title)

@section('content')
<div class="nk-content">
    <div class="container-fluid">
        <div class="nk-content-inner">
            <div class="nk-content-body">
        <div class="nk-block-head nk-block-head-sm">
            <div class="nk-block-between">
                <div class="nk-block-head-content">
                    <a href="{{ route('dashboard.acquisition.index') }}" class="text-muted small">&larr; Back to Acquisition Queue</a>
                    <h3 class="nk-block-title page-title mt-1">{{ $prospect->book_title }}</h3>
                    <div class="nk-block-des text-soft">
                        <p>Submitted by <strong>{{ $prospect->name }}</strong> ({{ $prospect->email }}) &bull; Classified under <strong>{{ $prospect->isTraditional() ? 'Traditional Model' : 'Osisi Hybrid Publishing' }}</strong></p>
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

        <div class="row g-gs">
            <!-- Left Column: Unified Acquisitions Review, Checklist & Post-Payment ISBN -->
            <div class="col-lg-7">
                @include('partials.acquisition_review_and_checklist')

                @if(!empty($canManageFullAcquisition))
                <!-- ISBN Assignment Card (Unlocked only after Author Payment) -->
                <div class="card card-bordered">
                    <div class="card-inner">
                        <h5 class="title mb-2">Assign International Standard Book Number (ISBN)</h5>
                        @if($isPaid)
                            <p class="text-muted small mb-3">
                                Payment verified. Once assigned by the National Library or publishing registrar, enter the official 13-digit ISBN. This completes both the ISBN application and registry checklist tasks.
                            </p>
                            <form action="{{ route('dashboard.acquisition.isbn.assign', $prospect->id) }}" method="POST">
                                @csrf
                                <div class="input-group">
                                    <span class="input-group-text"><em class="icon ni ni-property-add"></em></span>
                                    <input type="text" name="isbn" class="form-control" placeholder="e.g. 978-978-789-012-3" value="{{ $prospect->metadata_file['isbn'] ?? '' }}" required>
                                    <button type="submit" class="btn btn-primary">Save & Register ISBN</button>
                                </div>
                            </form>
                        @else
                            <div class="alert alert-light border text-muted small mb-0">
                                <em class="icon ni ni-lock me-1"></em>
                                <strong>Awaiting Author Payment:</strong> ISBN application and metadata registration will unlock automatically once the author's payment is confirmed.
                            </div>
                        @endif
                    </div>
                </div>
                @endif
            </div>

            <!-- Right Column: Metadata & Raw Manuscript -->
            <div class="col-lg-5">
                <div class="card card-bordered mb-4">
                    <div class="card-inner">
                        <h5 class="title mb-3">Author & Triage Profile</h5>
                        <table class="table table-sm">
                            <tr>
                                <td class="text-muted">Author Name:</td>
                                <td class="fw-bold">{{ $prospect->name }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Author Age:</td>
                                <td class="fw-bold">{{ $prospect->author_age ?? 'Not specified' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Marketing Source:</td>
                                <td><span class="badge bg-outline-primary">{{ ucfirst($prospect->marketing_source ?: 'direct') }}</span></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Social Media Presence:</td>
                                <td class="fw-bold">{{ $prospect->has_social_presence ? 'Yes' : 'No' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Established Author:</td>
                                <td class="fw-bold">{{ $prospect->is_established_author ? 'Yes' : 'No' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Assigned Model:</td>
                                <td>
                                    <span class="badge {{ $prospect->isTraditional() ? 'bg-success' : 'bg-primary' }}">
                                        {{ $prospect->isTraditional() ? 'Traditional' : 'Osisi Hybrid' }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted">Word Count:</td>
                                <td class="fw-bold">{{ number_format($prospect->number_of_words) }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Genre:</td>
                                <td class="fw-bold">{{ $prospect->genre }}</td>
                            </tr>
                            @if(!empty($canManageFullAcquisition))
                            <tr>
                                <td class="text-muted">Payment Status:</td>
                                <td>
                                    @php
                                        $isPaid = ($prospect->payment_status === 'paid') || $prospect->invoices()->where('status', 'paid')->exists();
                                        $paidInvoice = $prospect->invoices()->where('status', 'paid')->latest()->first();
                                    @endphp
                                    <span class="badge {{ $isPaid ? 'bg-success' : 'bg-warning' }}">
                                        {{ $isPaid ? 'Paid' : 'Unpaid' }}
                                    </span>
                                    @if($paidInvoice)
                                        <span class="small text-muted ms-1">({{ $paidInvoice->currency_symbol }}{{ number_format($paidInvoice->is_installment ? $paidInvoice->total_paid : $paidInvoice->amount, 2) }})</span>
                                    @endif
                                </td>
                            </tr>
                            @endif
                        </table>

                        <hr>

                        <h6 class="title mb-2">Protected Manuscript Access</h6>
                        @if($prospect->manuscript_file_path || $prospect->excerpt_file_path)
                            @php
                                $canDownloadRaw = \App\Http\Controllers\ManuscriptViewerController::canDownloadRaw($prospect);
                                $staffUnlocked = !empty($prospect->metadata_file['allow_staff_raw_download']);
                            @endphp
                            <a href="{{ route('manuscripts.viewer', $prospect->id) }}" class="btn btn-primary w-100 mb-2">
                                <em class="icon ni ni-eye me-1"></em> Open Secure Manuscript
                            </a>

                            @if($canDownloadRaw)
                                <a href="{{ route('dashboard.acquisition.download_manuscript', $prospect->id) }}" class="btn btn-outline-secondary btn-sm w-100 mb-2">
                                    <em class="icon ni ni-download me-1"></em> Download Raw Manuscript
                                </a>
                            @else
                                <div class="text-center small text-muted mb-2">
                                    <em class="icon ni ni-lock me-1"></em> Raw file download locked by IP protection policy.
                                </div>
                            @endif

                            @if(auth()->user()?->hasRole('admin'))
                                <form action="{{ route('manuscripts.toggle_download', $prospect->id) }}" method="POST" class="m-0">
                                    @csrf
                                    <input type="hidden" name="allow" value="{{ $staffUnlocked ? '0' : '1' }}">
                                    <button type="submit" class="btn btn-xs w-100 {{ $staffUnlocked ? 'btn-outline-danger' : 'btn-outline-warning' }}">
                                        <em class="icon ni {{ $staffUnlocked ? 'ni-lock' : 'ni-unlock' }} me-1"></em>
                                        {{ $staffUnlocked ? 'Lock Staff Raw Download' : 'Unlock Staff Raw Download' }}
                                    </button>
                                </form>
                            @endif
                        @else
                            <div class="alert alert-light text-center small text-muted">
                                No raw document file uploaded yet.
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

