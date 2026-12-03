@extends('layouts.admin')

@section('title', 'Customers & Authors')

@section('content')
<div class="nk-block-head nk-block-head-sm">
    <div class="nk-block-between g-3">
        <div class="nk-block-head-content">
            <h3 class="nk-block-title page-title">Customers &amp; Authors</h3>
            <div class="nk-block-des text-soft">
                <p>Directory of authors with portal accounts and prospects who have submitted manuscripts or enquiries (separate from Staff User Management).</p>
            </div>
        </div>
        <div class="nk-block-head-content">
            <form action="{{ route('admin.customers.index') }}" method="GET" class="d-flex align-items-center gap-2">
                <div class="form-control-wrap">
                    <div class="form-icon form-icon-left">
                        <em class="icon ni ni-search"></em>
                    </div>
                    <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Search name, email, book...">
                </div>
                <button type="submit" class="btn btn-primary">Search</button>
                @if($search !== '')
                    <a href="{{ route('admin.customers.index') }}" class="btn btn-outline-light">Clear</a>
                @endif
            </form>
        </div>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-icon alert-dismissible mb-4">
        <em class="icon ni ni-check-circle"></em>
        <strong>Success!</strong> {{ session('success') }}
        <button class="close" data-bs-dismiss="alert"></button>
    </div>
@endif

{{-- Summary Stats --}}
<div class="nk-block">
    <div class="row g-gs">
        <div class="col-sm-6 col-lg-3">
            <div class="card card-bordered">
                <div class="card-inner">
                    <div class="card-title-group align-start mb-2">
                        <div class="card-title"><h6 class="subtitle text-soft">Total Directory</h6></div>
                        <div class="card-tools"><em class="card-hint icon ni ni-users text-primary"></em></div>
                    </div>
                    <div class="align-end flex-sm-wrap g-4 flex-md-nowrap">
                        <div class="nk-sale-data">
                            <span class="amount">{{ number_format($stats['total_directory']) }}</span>
                            <span class="sub-title">Unique customers &amp; prospects</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card card-bordered">
                <div class="card-inner">
                    <div class="card-title-group align-start mb-2">
                        <div class="card-title"><h6 class="subtitle text-soft">Registered Accounts</h6></div>
                        <div class="card-tools"><em class="card-hint icon ni ni-user-check text-success"></em></div>
                    </div>
                    <div class="align-end flex-sm-wrap g-4 flex-md-nowrap">
                        <div class="nk-sale-data">
                            <span class="amount text-success">{{ number_format($stats['registered_accounts']) }}</span>
                            <span class="sub-title">Authors with login accounts</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card card-bordered">
                <div class="card-inner">
                    <div class="card-title-group align-start mb-2">
                        <div class="card-title"><h6 class="subtitle text-soft">Prospects (No Account)</h6></div>
                        <div class="card-tools"><em class="card-hint icon ni ni-user-add text-warning"></em></div>
                    </div>
                    <div class="align-end flex-sm-wrap g-4 flex-md-nowrap">
                        <div class="nk-sale-data">
                            <span class="amount text-warning">{{ number_format($stats['prospects_only']) }}</span>
                            <span class="sub-title">Awaiting portal account</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card card-bordered">
                <div class="card-inner">
                    <div class="card-title-group align-start mb-2">
                        <div class="card-title"><h6 class="subtitle text-soft">Total Submissions</h6></div>
                        <div class="card-tools"><em class="card-hint icon ni ni-book text-info"></em></div>
                    </div>
                    <div class="align-end flex-sm-wrap g-4 flex-md-nowrap">
                        <div class="nk-sale-data">
                            <span class="amount">{{ number_format($stats['total_submissions']) }}</span>
                            <span class="sub-title">Manuscripts &amp; enquiries</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Tabbed Directory --}}
<div class="nk-block">
    <div class="card card-bordered card-stretch">
        <div class="card-inner-group">
            <div class="card-inner p-0">
                <ul class="nav nav-tabs nav-tabs-card">
                    <li class="nav-item">
                        <a class="nav-link active" data-bs-toggle="tab" href="#tab-all-customers">
                            <em class="icon ni ni-list-index"></em>
                            <span>All Customers &amp; Prospects</span>
                            <span class="badge bg-primary ms-1">{{ $directory->count() }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#tab-registered-accounts">
                            <em class="icon ni ni-user-check"></em>
                            <span>Registered Accounts</span>
                            <span class="badge bg-success ms-1">{{ $accounts->count() }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#tab-unregistered-prospects">
                            <em class="icon ni ni-user-add"></em>
                            <span>Prospects (No Account Yet)</span>
                            <span class="badge bg-warning ms-1">{{ $unregisteredProspects->count() }}</span>
                        </a>
                    </li>
                </ul>
            </div>

            <div class="tab-content">
                {{-- Tab 1: Unified Directory --}}
                <div class="tab-pane active" id="tab-all-customers">
                    <div class="card-inner p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Customer / Author</th>
                                        <th>Account Status</th>
                                        <th>Submissions / Books</th>
                                        <th>Total Paid</th>
                                        <th>Joined / Submitted</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($directory as $entry)
                                        <tr>
                                            <td>
                                                <div class="user-card">
                                                    <div class="user-avatar {{ $entry['has_account'] ? 'bg-success-dim text-success' : 'bg-warning-dim text-warning' }}">
                                                        <span>{{ strtoupper(substr($entry['name'], 0, 2)) }}</span>
                                                    </div>
                                                    <div class="user-info">
                                                        <span class="tb-lead">{{ $entry['name'] }}</span>
                                                        <span class="d-block fs-12px text-soft">{{ $entry['email'] }}</span>
                                                        @if($entry['phone'])
                                                            <span class="d-block fs-11px text-muted">{{ $entry['phone'] }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                @if($entry['has_account'])
                                                    <span class="badge bg-success">Account Created</span>
                                                    @foreach($entry['roles'] as $role)
                                                        <span class="badge bg-outline-primary ms-1">{{ ucfirst(str_replace('_', ' ', $role)) }}</span>
                                                    @endforeach
                                                @else
                                                    <span class="badge bg-warning">Prospect Only (No Account)</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($entry['latest_prospect'])
                                                    <span class="fw-medium">{{ $entry['latest_prospect']->book_title }}</span>
                                                    @if($entry['books_count'] > 1)
                                                        <span class="badge bg-light text-dark ms-1">+{{ $entry['books_count'] - 1 }} more</span>
                                                    @endif
                                                @else
                                                    <span class="text-soft">No manuscript submitted yet</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="fw-bold">₦{{ number_format($entry['total_paid'], 2) }}</span>
                                            </td>
                                            <td>
                                                <span class="fs-12px">{{ $entry['created_at']?->format('d M Y') ?? '—' }}</span>
                                            </td>
                                            <td class="text-end">
                                                <div class="d-inline-flex gap-1">
                                                    @if($entry['latest_prospect'])
                                                        <a href="{{ route('admin.prospects.show', $entry['latest_prospect']->id) }}" class="btn btn-sm btn-outline-primary">
                                                            <em class="icon ni ni-eye"></em> <span>View</span>
                                                        </a>
                                                    @endif
                                                    @if(!$entry['has_account'] && $entry['latest_prospect'])
                                                        <form action="{{ route('admin.customers.provision', $entry['latest_prospect']->id) }}" method="POST" class="d-inline">
                                                            @csrf
                                                            <button type="submit" class="btn btn-sm btn-success" title="Create Author Portal Account">
                                                                <em class="icon ni ni-user-add"></em> <span>Create Account</span>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center py-5 text-soft">No customers or prospects found.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Tab 2: Registered Accounts --}}
                <div class="tab-pane" id="tab-registered-accounts">
                    <div class="card-inner p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Author / Customer</th>
                                        <th>Roles</th>
                                        <th>Linked Books</th>
                                        <th>Account Created</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($accounts as $account)
                                        <tr>
                                            <td>
                                                <div class="user-card">
                                                    <div class="user-avatar bg-success-dim text-success">
                                                        <span>{{ strtoupper(substr($account->name, 0, 2)) }}</span>
                                                    </div>
                                                    <div class="user-info">
                                                        <span class="tb-lead">{{ $account->name }}</span>
                                                        <span class="d-block fs-12px text-soft">{{ $account->email }}</span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                @foreach($account->roles as $role)
                                                    <span class="badge bg-outline-primary">{{ ucfirst(str_replace('_', ' ', $role->name)) }}</span>
                                                @endforeach
                                            </td>
                                            <td>
                                                @if($account->prospects->isNotEmpty())
                                                    <span class="fw-medium">{{ $account->prospects->first()->book_title }}</span>
                                                    @if($account->prospects->count() > 1)
                                                        <span class="badge bg-light text-dark ms-1">+{{ $account->prospects->count() - 1 }} more</span>
                                                    @endif
                                                @else
                                                    <span class="text-soft">None linked</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="fs-12px">{{ $account->created_at?->format('d M Y') ?? '—' }}</span>
                                            </td>
                                            <td class="text-end">
                                                @if($account->prospects->isNotEmpty())
                                                    <a href="{{ route('admin.prospects.show', $account->prospects->first()->id) }}" class="btn btn-sm btn-outline-primary">
                                                        <em class="icon ni ni-eye"></em> <span>View Submission</span>
                                                    </a>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center py-5 text-soft">No registered customer/author accounts found.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Tab 3: Prospects Without Account --}}
                <div class="tab-pane" id="tab-unregistered-prospects">
                    <div class="card-inner p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Prospect</th>
                                        <th>Book Title</th>
                                        <th>Stage / Payment</th>
                                        <th>Submitted</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($unregisteredProspects as $prospect)
                                        <tr>
                                            <td>
                                                <div class="user-card">
                                                    <div class="user-avatar bg-warning-dim text-warning">
                                                        <span>{{ strtoupper(substr($prospect->name, 0, 2)) }}</span>
                                                    </div>
                                                    <div class="user-info">
                                                        <span class="tb-lead">{{ $prospect->name }}</span>
                                                        <span class="d-block fs-12px text-soft">{{ $prospect->email }}</span>
                                                        @if($prospect->phone_number)
                                                            <span class="d-block fs-11px text-muted">{{ $prospect->phone_number }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </td>
                                            <td><span class="fw-medium">{{ $prospect->book_title }}</span></td>
                                            <td>
                                                <span class="badge bg-light text-dark">{{ ucfirst(str_replace('_', ' ', $prospect->workflow_status ?? 'new')) }}</span>
                                                <span class="badge {{ $prospect->payment_status === 'paid' ? 'bg-success' : 'bg-warning' }} ms-1">
                                                    {{ ucfirst($prospect->payment_status) }}
                                                </span>
                                            </td>
                                            <td><span class="fs-12px">{{ $prospect->created_at?->format('d M Y') ?? '—' }}</span></td>
                                            <td class="text-end">
                                                <div class="d-inline-flex gap-1">
                                                    <a href="{{ route('admin.prospects.show', $prospect->id) }}" class="btn btn-sm btn-outline-primary">
                                                        <em class="icon ni ni-eye"></em> <span>View</span>
                                                    </a>
                                                    <form action="{{ route('admin.customers.provision', $prospect->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-success">
                                                            <em class="icon ni ni-user-add"></em> <span>Create Account</span>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center py-5 text-soft">All prospects already have portal accounts!</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

