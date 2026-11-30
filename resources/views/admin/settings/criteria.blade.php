@extends('layouts.admin')

@section('content')
<div class="nk-content">
    <div class="container-fluid">
        <div class="nk-content-inner">
            <div class="nk-content-body">
                <div class="nk-block-head nk-block-head-sm mb-4">
                    <div class="nk-block-between flex-wrap gap-2">
                        <div class="nk-block-head-content">
                            <h3 class="nk-block-title page-title">Review Criteria &amp; Workflow Checklists</h3>
                            <div class="nk-block-des text-soft">
                                <p>Manage baseline review criteria, Acquisition Checklist gates, and Editorial Checklist gates across the publishing pipeline.</p>
                            </div>
                        </div>
                        <div class="nk-block-head-content d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addCriterion">
                                <em class="icon ni ni-plus me-1"></em><span>Add Criterion</span>
                            </button>
                            <button type="button" class="btn btn-primary" onclick="openAddChecklistModal()">
                                <em class="icon ni ni-plus me-1"></em><span>Add Checklist Gate</span>
                            </button>
                        </div>
                    </div>
                </div>

                @if(session('success'))
                    <div class="alert alert-success alert-icon mb-4">
                        <em class="icon ni ni-check-circle"></em> {{ session('success') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger alert-icon mb-4">
                        <em class="icon ni ni-alert-circle"></em>
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @php $tab = $activeTab ?? 'criteria'; @endphp

                <div class="nk-block">
                    <div class="card card-bordered card-stretch">
                        <ul class="nav nav-tabs nav-tabs-card" role="tablist">
                            <li class="nav-item" role="presentation">
                                <a class="nav-link {{ $tab === 'criteria' ? 'active' : '' }}" data-bs-toggle="tab" href="#tab-criteria" role="tab" aria-selected="{{ $tab === 'criteria' ? 'true' : 'false' }}">
                                    <em class="icon ni ni-list-check"></em>
                                    <span>Review Criteria</span>
                                    <span class="badge bg-primary ms-1">{{ $criteria->count() }}</span>
                                </a>
                            </li>
                            <li class="nav-item" role="presentation">
                                <a class="nav-link {{ $tab === 'acquisition' ? 'active' : '' }}" data-bs-toggle="tab" href="#tab-acquisition" role="tab" aria-selected="{{ $tab === 'acquisition' ? 'true' : 'false' }}">
                                    <em class="icon ni ni-check-circle"></em>
                                    <span>Acquisition Checklist</span>
                                    <span class="badge bg-light text-muted ms-1">{{ $acquisitionItems->count() }}</span>
                                </a>
                            </li>
                            <li class="nav-item" role="presentation">
                                <a class="nav-link {{ $tab === 'editorial' ? 'active' : '' }}" data-bs-toggle="tab" href="#tab-editorial" role="tab" aria-selected="{{ $tab === 'editorial' ? 'true' : 'false' }}">
                                    <em class="icon ni ni-edit-alt"></em>
                                    <span>Editorial Checklist</span>
                                    <span class="badge bg-light text-muted ms-1">{{ $editorialItems->count() }}</span>
                                </a>
                            </li>
                        </ul>

                        <div class="card-inner">
                            <div class="tab-content">
                                <!-- Tab 1: Review Criteria -->
                                <div class="tab-pane {{ $tab === 'criteria' ? 'active' : '' }}" id="tab-criteria" role="tabpanel">
                                    <div class="mb-4 pb-3 border-bottom">
                                        <h6 class="title mb-1">Acquisitions Review Criteria</h6>
                                        <p class="text-soft small mb-0">Used by staff on the Prospect Review page when accepting or rejecting a submission.</p>
                                    </div>
                                    <div class="table-responsive pt-1">
                                        <table class="datatable-init nk-tb-list nk-tb-ulist table" data-auto-responsive="false">
                                            <thead>
                                                <tr class="nk-tb-item nk-tb-head">
                                                    <th class="nk-tb-col"><span class="sub-text">#</span></th>
                                                    <th class="nk-tb-col"><span class="sub-text">Label</span></th>
                                                    <th class="nk-tb-col"><span class="sub-text">Description</span></th>
                                                    <th class="nk-tb-col"><span class="sub-text">Status</span></th>
                                                    <th class="nk-tb-col nk-tb-col-tools text-end"></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($criteria as $item)
                                                <tr class="nk-tb-item">
                                                    <td class="nk-tb-col">
                                                        <span>{{ $loop->iteration }}</span>
                                                    </td>
                                                    <td class="nk-tb-col">
                                                        <div class="user-card">
                                                            <div class="user-info">
                                                                <span class="tb-lead">{{ $item->label }}</span>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="nk-tb-col">
                                                        <span class="text-soft">{{ $item->description }}</span>
                                                    </td>
                                                    <td class="nk-tb-col">
                                                        <span class="badge badge-dot {{ $item->is_active ? 'bg-success' : 'bg-danger' }}">
                                                            {{ $item->is_active ? 'Active' : 'Inactive' }}
                                                        </span>
                                                    </td>
                                                    <td class="nk-tb-col nk-tb-col-tools">
                                                        <ul class="nk-tb-actions gx-1">
                                                            <li>
                                                                <div class="drodown">
                                                                    <a href="#" class="dropdown-toggle btn btn-icon btn-trigger" data-bs-toggle="dropdown"><em class="icon ni ni-more-h"></em></a>
                                                                    <div class="dropdown-menu dropdown-menu-end">
                                                                        <ul class="link-list-opt no-bdr">
                                                                            <li><a href="#" data-bs-toggle="modal" data-bs-target="#editCriterion{{ $item->id }}"><em class="icon ni ni-edit"></em><span>Edit</span></a></li>
                                                                            <li>
                                                                                <form action="{{ route('admin.settings.criteria.delete', $item->id) }}" method="POST" id="delete-form-{{ $item->id }}">
                                                                                    @csrf
                                                                                    @method('DELETE')
                                                                                    <a href="#" onclick="event.preventDefault(); if(confirm('Are you sure?')) document.getElementById('delete-form-{{ $item->id }}').submit();" class="text-danger"><em class="icon ni ni-trash"></em><span>Remove</span></a>
                                                                                </form>
                                                                            </li>
                                                                        </ul>
                                                                    </div>
                                                                </div>
                                                            </li>
                                                        </ul>
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- Tab 2 & 3: Acquisition & Editorial Checklists -->
                                @foreach(['acquisition' => $acquisitionItems, 'editorial' => $editorialItems] as $stageKey => $items)
                                <div class="tab-pane {{ $tab === $stageKey ? 'active' : '' }}" id="tab-{{ $stageKey }}" role="tabpanel">
                                    <div class="mb-4 pb-3 border-bottom">
                                        <h6 class="title mb-1">{{ ucfirst($stageKey) }} Checklist Gates</h6>
                                        <p class="text-soft small mb-0">
                                            {{ $stageKey === 'acquisition' ? 'Core gates checked in the Acquisitions Dashboard before editorial handover.' : 'Editing & proofing gates checked in the Editorial Dashboard before design handover.' }}
                                        </p>
                                    </div>
                                    <div class="table-responsive pt-1">
                                        <table class="nk-tb-list nk-tb-ulist table">
                                            <thead>
                                                <tr class="nk-tb-item nk-tb-head">
                                                    <th class="nk-tb-col"><span class="sub-text">Order</span></th>
                                                    <th class="nk-tb-col"><span class="sub-text">Gate Label</span></th>
                                                    <th class="nk-tb-col"><span class="sub-text">Key</span></th>
                                                    <th class="nk-tb-col"><span class="sub-text">Description</span></th>
                                                    <th class="nk-tb-col"><span class="sub-text">Status</span></th>
                                                    <th class="nk-tb-col nk-tb-col-tools text-end"><span class="sub-text">Actions</span></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($items as $item)
                                                <tr class="nk-tb-item">
                                                    <td class="nk-tb-col">
                                                        <span>{{ $item->sort_order }}</span>
                                                    </td>
                                                    <td class="nk-tb-col">
                                                        <span class="tb-lead">{{ $item->label }}</span>
                                                    </td>
                                                    <td class="nk-tb-col">
                                                        <code class="text-muted">{{ $item->key }}</code>
                                                    </td>
                                                    <td class="nk-tb-col">
                                                        <span class="text-soft">{{ $item->description ?: '—' }}</span>
                                                    </td>
                                                    <td class="nk-tb-col">
                                                        <span class="badge badge-dot {{ $item->is_active ? 'bg-success' : 'bg-danger' }}">
                                                            {{ $item->is_active ? 'Active' : 'Inactive' }}
                                                        </span>
                                                    </td>
                                                    <td class="nk-tb-col nk-tb-col-tools">
                                                        <ul class="nk-tb-actions gx-1">
                                                            <li>
                                                                <div class="drodown">
                                                                    <a href="#" class="dropdown-toggle btn btn-icon btn-trigger" data-bs-toggle="dropdown"><em class="icon ni ni-more-h"></em></a>
                                                                    <div class="dropdown-menu dropdown-menu-end">
                                                                        <ul class="link-list-opt no-bdr">
                                                                            <li><a href="#" data-bs-toggle="modal" data-bs-target="#editChecklistItem{{ $item->id }}"><em class="icon ni ni-edit"></em><span>Edit</span></a></li>
                                                                            <li>
                                                                                <form action="{{ route('admin.settings.checklists.delete', $item->id) }}" method="POST" id="delete-checklist-{{ $item->id }}">
                                                                                    @csrf
                                                                                    @method('DELETE')
                                                                                    <a href="#" onclick="event.preventDefault(); if(confirm('Are you sure you want to remove this checklist gate?')) document.getElementById('delete-checklist-{{ $item->id }}').submit();" class="text-danger"><em class="icon ni ni-trash"></em><span>Remove</span></a>
                                                                                </form>
                                                                            </li>
                                                                        </ul>
                                                                    </div>
                                                                </div>
                                                            </li>
                                                        </ul>
                                                    </td>
                                                </tr>
                                                @empty
                                                <tr>
                                                    <td colspan="6" class="text-center py-4 text-muted">No checklist gates defined for this stage yet.</td>
                                                </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Review Criterion Modal -->
<div class="modal fade" id="addCriterion" tabindex="-1">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Review Criterion</h5>
                <a href="#" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <em class="icon ni ni-cross"></em>
                </a>
            </div>
            <form action="{{ route('admin.settings.criteria.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label class="form-label">Criterion Label</label>
                        <input type="text" name="label" class="form-control" required placeholder="e.g. Grammatical Accuracy">
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control no-resize"></textarea>
                    </div>
                    <div class="form-group">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" name="is_active" value="1" class="custom-control-input" id="activeSwitch" checked>
                            <label class="custom-control-label" for="activeSwitch">Active</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="submit" class="btn btn-primary">Save Criterion</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Review Criterion Modals -->
@foreach($criteria as $item)
<div class="modal fade" id="editCriterion{{ $item->id }}" tabindex="-1">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Review Criterion</h5>
                <a href="#" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <em class="icon ni ni-cross"></em>
                </a>
            </div>
            <form action="{{ route('admin.settings.criteria.update', $item->id) }}" method="POST">
                @csrf
                @method('PATCH')
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label class="form-label">Criterion Label</label>
                        <input type="text" name="label" class="form-control" value="{{ $item->label }}" required>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control no-resize">{{ $item->description }}</textarea>
                    </div>
                    <div class="form-group">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" name="is_active" value="1" class="custom-control-input" id="activeSwitch{{ $item->id }}" {{ $item->is_active ? 'checked' : '' }}>
                            <label class="custom-control-label" for="activeSwitch{{ $item->id }}">Active</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="submit" class="btn btn-primary">Update Criterion</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

<!-- Add Checklist Gate Modal -->
<div class="modal fade" id="addChecklistItem" tabindex="-1">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Checklist Gate</h5>
                <a href="#" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <em class="icon ni ni-cross"></em>
                </a>
            </div>
            <form action="{{ route('admin.settings.checklists.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label class="form-label">Workflow Stage <span class="text-danger">*</span></label>
                        <select name="stage" id="addChecklistStage" class="form-select" required>
                            <option value="acquisition">Acquisition Checklist</option>
                            <option value="editorial">Editorial Checklist</option>
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Gate Label <span class="text-danger">*</span></label>
                        <input type="text" name="label" class="form-control" required placeholder="e.g. Plagiarism Screening">
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Sort Order</label>
                        <input type="number" name="sort_order" class="form-control" min="0" placeholder="Auto-assigned if left blank">
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control no-resize" rows="3" placeholder="Optional guidance for staff"></textarea>
                    </div>
                    <div class="form-group">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" name="is_active" value="1" class="custom-control-input" id="addChecklistActiveSwitch" checked>
                            <label class="custom-control-label" for="addChecklistActiveSwitch">Active on Checklist</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="submit" class="btn btn-primary">Save Gate</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Checklist Gate Modals -->
@foreach($acquisitionItems->merge($editorialItems) as $item)
<div class="modal fade" id="editChecklistItem{{ $item->id }}" tabindex="-1">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Checklist Gate</h5>
                <a href="#" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <em class="icon ni ni-cross"></em>
                </a>
            </div>
            <form action="{{ route('admin.settings.checklists.update', $item->id) }}" method="POST">
                @csrf
                @method('PATCH')
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label class="form-label">Gate Label <span class="text-danger">*</span></label>
                        <input type="text" name="label" class="form-control" value="{{ $item->label }}" required>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Sort Order</label>
                        <input type="number" name="sort_order" class="form-control" value="{{ $item->sort_order }}" min="0">
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control no-resize" rows="3">{{ $item->description }}</textarea>
                    </div>
                    <div class="form-group">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" name="is_active" value="1" class="custom-control-input" id="editChecklistActiveSwitch{{ $item->id }}" {{ $item->is_active ? 'checked' : '' }}>
                            <label class="custom-control-label" for="editChecklistActiveSwitch{{ $item->id }}">Active on Checklist</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="submit" class="btn btn-primary">Update Gate</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var hash = window.location.hash;
        if (hash) {
            var triggerEl = document.querySelector('a[data-bs-toggle="tab"][href="' + hash + '"]');
            if (triggerEl && typeof bootstrap !== 'undefined') {
                bootstrap.Tab.getOrCreateInstance(triggerEl).show();
            }
        }

        document.querySelectorAll('a[data-bs-toggle="tab"]').forEach(function (tabLink) {
            tabLink.addEventListener('shown.bs.tab', function (event) {
                var targetHash = event.target.getAttribute('href');
                if (targetHash && history.replaceState) {
                    history.replaceState(null, null, targetHash);
                }
            });
        });
    });

    function openAddChecklistModal(stage) {
        if (!stage) {
            var hash = window.location.hash;
            stage = (hash === '#tab-editorial') ? 'editorial' : 'acquisition';
        }
        var selectEl = document.getElementById('addChecklistStage');
        if (selectEl) {
            selectEl.value = stage;
        }
        var modalEl = document.getElementById('addChecklistItem');
        if (modalEl && typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    }
</script>
@endpush
