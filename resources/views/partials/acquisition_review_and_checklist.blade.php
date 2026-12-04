<!-- Unified Acquisition Checklist & Acquisitions Review Card -->
<div class="card card-bordered shadow-sm mb-4">
    <div class="card-inner">
        <!-- Section 1: Acquisition Checklist -->
        <div class="card-title-group mb-3">
            <div class="card-title">
                <h5 class="title mb-1">Acquisition Checklist ({{ count($acquisitionTasks) }} Core Gates)</h5>
            </div>
            <div class="card-tools">
                <span class="badge bg-primary">{{ $progress['completed'] }} of {{ $progress['total'] }} Done ({{ $progress['percentage'] }}%)</span>
            </div>
        </div>

        <div class="progress progress-sm mb-3">
            <div class="progress-bar bg-primary" data-progress="{{ $progress['percentage'] }}" style="width: {{ $progress['percentage'] }}%;"></div>
        </div>

        <div class="list-group list-group-flush border rounded mb-3" x-data="{
            toggleTask(key, checked) {
                fetch('{{ route('dashboard.acquisition.task.toggle', $prospect->id) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ task_key: key, completed: checked })
                }).then(r => r.json()).then(data => {
                    window.location.reload();
                });
            }
        }">
            @foreach($acquisitionTasks as $key => $title)
                @php $isDone = !empty($prospect->checklist_progress[$key]['completed']); @endphp
                <div class="list-group-item d-flex justify-content-between align-items-center py-2.5">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="unified_task_{{ $key }}"
                            {{ $isDone ? 'checked' : '' }}
                            {{ empty($canManageFullAcquisition) ? 'disabled' : '' }}
                            @if(!empty($canManageFullAcquisition))
                                @change="toggleTask('{{ $key }}', $event.target.checked)"
                            @endif>
                        <label class="custom-control-label fw-bold {{ $isDone ? 'text-decoration-line-through text-muted' : '' }}" for="unified_task_{{ $key }}">
                            {{ $title }}
                        </label>
                    </div>
                    @if($isDone)
                        <span class="badge bg-success-dim text-success">
                            <em class="icon ni ni-check"></em> Verified
                        </span>
                    @else
                        <span class="badge bg-light text-muted">Pending</span>
                    @endif
                </div>
            @endforeach
        </div>

        @if(empty($isPaid))
            <div class="alert alert-light border small text-muted py-2 px-3 mb-4">
                <em class="icon ni ni-lock me-1"></em>
                <strong>ISBN Gates Locked:</strong> <em>Application for ISBN</em> and <em>Log Acquired ISBN into Metadata Registry</em> will unlock automatically once the author completes payment.
            </div>
        @endif

        <hr class="my-4">

        <!-- Section 2: Acquisitions Review & Decision -->
        <div class="card-head mb-2">
            <h6 class="title text-soft uppercase tracking-wider">Acquisitions Review &amp; Decision</h6>
        </div>
        <p class="text-soft small mb-3">Evaluate the manuscript excerpt against our baseline review criteria before issuing an acceptance or rejection.</p>

        @php
            $currentStatus = $prospect->status?->value ?? $prospect->status;
            $isReviewable = in_array($currentStatus, ['prospect', 'submitted', 'lead_captured', 'under_review']);
        @endphp

        @if($isReviewable)
            <form action="{{ !empty($canManageFullAcquisition) ? route('admin.prospects.status', $prospect->id) : route('dashboard.acquisition.criteria.save', $prospect->id) }}" method="POST">
                @csrf
                @if(!empty($canManageFullAcquisition))
                    @method('PATCH')
                @endif
                <ul class="custom-control-group g-3 mb-4">
                    @foreach($criteria as $item)
                    @php
                        $savedEval = isset($evaluations) ? $evaluations->get($item->id) : null;
                    @endphp
                    <li class="w-100">
                        <div class="custom-control custom-checkbox custom-control-pro w-100">
                            <input type="checkbox" name="evaluation[{{ $item->id }}][passed]" class="custom-control-input" id="chk-{{ $item->id }}" autocomplete="off" {{ $savedEval?->passed ? 'checked' : '' }}>
                            <label class="custom-control-label w-100" for="chk-{{ $item->id }}">
                                <div class="d-block">
                                    <span class="fw-bold text-dark d-block">{{ $item->label }}</span>
                                    @if($item->description)
                                        <small class="text-soft d-block mt-1">{{ $item->description }}</small>
                                    @endif
                                </div>
                            </label>
                        </div>
                    </li>
                    @endforeach
                </ul>

                @if($criteria->isEmpty())
                    <p class="text-soft italic fs-13px mb-4">No specific criteria configured. You may proceed with the decision below.</p>
                @endif

                <div class="form-group mb-4">
                    <label class="form-label" for="reviewer_notes">Internal Notes (Optional)</label>
                    <div class="form-control-wrap">
                        <textarea class="form-control no-resize" name="reviewer_notes" id="reviewer_notes" placeholder="Internal remarks..." rows="3">{{ isset($evaluations) ? ($evaluations->first()?->notes ?? '') : '' }}</textarea>
                    </div>
                </div>

                @if(!empty($canManageFullAcquisition))
                    <div class="d-flex" style="gap: 0.5rem;">
                        <button type="submit" name="status" value="accepted" class="btn btn-success fw-bold flex-grow-1">
                            <em class="icon ni ni-check-circle me-1"></em><span>Accept Manuscript</span>
                        </button>
                        <button type="button" class="btn btn-outline-danger btn-icon" data-bs-toggle="modal" data-bs-target="#rejectModal" title="Reject Manuscript">
                            <em class="icon ni ni-cross-circle"></em>
                        </button>
                    </div>
                @else
                    <div class="alert alert-light border small text-muted mb-3">
                        <em class="icon ni ni-info me-1"></em>
                        <strong>Editorial Contribution Mode:</strong> You can evaluate and save the review criteria above. Final acceptance/rejection and financial actions remain restricted to Acquisitions &amp; Admin.
                    </div>
                    <button type="submit" class="btn btn-primary fw-bold w-100">
                        <em class="icon ni ni-save me-1"></em><span>Save Criteria Assessment</span>
                    </button>
                @endif
            </form>
        @else
            @php
                $isPositive = in_array($currentStatus, ['accepted', 'published', 'project_active', 'in_editing', 'in_design', 'ready_for_print', 'contract_pending']);
            @endphp
            <div class="alert alert-{{ $isPositive ? 'success' : 'danger' }} alert-icon mb-0">
                <em class="icon ni ni-{{ $isPositive ? 'check' : 'cross' }}-circle"></em>
                This manuscript status is <strong>{{ strtoupper(str_replace('_', ' ', $currentStatus)) }}</strong>.
            </div>
        @endif

        <!-- Modal Alert Reject -->
        <div class="modal fade" tabindex="-1" id="rejectModal">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title text-danger">Reject Manuscript?</h5>
                        <a href="#" class="close" data-bs-dismiss="modal" aria-label="Close">
                            <em class="icon ni ni-cross"></em>
                        </a>
                    </div>
                    <form action="{{ route('admin.prospects.status', $prospect->id) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="rejected">
                        <div class="modal-body">
                            <p>Are you sure you want to reject <strong>{{ $prospect->book_title }}</strong>? This will send a polite rejection notification to the author.</p>
                        </div>
                        <div class="modal-footer bg-light">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger">Confirm Rejection</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

