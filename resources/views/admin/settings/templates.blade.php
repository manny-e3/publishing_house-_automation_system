@extends('layouts.admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/editors/summernote.css') }}">
<style>
    .note-editor.note-frame {
        border: 1px solid #dbdfea;
        border-radius: 4px;
    }
    .note-editor .note-toolbar {
        background-color: #f5f6fa;
        border-bottom: 1px solid #dbdfea;
    }
    .placeholder-chip {
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .placeholder-chip:hover {
        background-color: #00382B !important;
        color: #ffffff !important;
        border-color: #00382B !important;
    }
</style>
@endpush

@section('content')
<div class="nk-content">
    <div class="container-fluid">
        <div class="nk-content-inner">
            <div class="nk-content-body">
                <div class="nk-block-head nk-block-head-sm mb-4">
                    <div class="nk-block-between flex-wrap gap-2">
                        <div class="nk-block-head-content">
                            <h3 class="nk-block-title page-title">Email Templates</h3>
                            <div class="nk-block-des text-soft">
                                <p>Add, edit, or delete custom templates for all outgoing system emails. Deleting a custom template automatically reverts that email to its built-in default.</p>
                            </div>
                        </div>
                        <div class="nk-block-head-content">
                            <button type="button" class="btn btn-primary" onclick="openAddTemplateModal()">
                                <em class="icon ni ni-plus me-1"></em><span>Add Email Template</span>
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
                        <div>
                            <strong>Please fix the following errors:</strong>
                            <ul class="mb-0 mt-1 ps-3">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <!-- Active Custom Email Templates -->
                <div class="nk-block">
                    <div class="nk-block-head nk-block-head-sm mb-2">
                        <h6 class="overline-title text-primary">Active Custom Templates ({{ $templates->count() }})</h6>
                    </div>

                    <div class="row g-gs">
                        @forelse($templates as $template)
                        @php $isSystemKey = array_key_exists($template->key, $systemRegistry); @endphp
                        <div class="col-md-6 col-lg-4">
                            <div class="card card-bordered h-100">
                                <div class="card-inner d-flex flex-column justify-content-between h-100">
                                    <div>
                                        <div class="card-title-group align-start mb-2">
                                            <div class="card-title">
                                                <h6 class="title mb-1">{{ $template->name }}</h6>
                                                <span class="badge bg-light text-muted border" style="font-size: 11px;">{{ $template->key }}</span>
                                                @if($isSystemKey)
                                                    <span class="badge bg-success-dim text-success ms-1" style="font-size: 10px;">Custom Override</span>
                                                @else
                                                    <span class="badge bg-info-dim text-info ms-1" style="font-size: 10px;">Custom</span>
                                                @endif
                                            </div>
                                            <div class="card-tools">
                                                <em class="icon ni ni-mail-fill text-primary fs-24px"></em>
                                            </div>
                                        </div>
                                        <p class="text-soft fs-12px mb-4 mt-2"><strong>Subject:</strong> {{ $template->subject }}</p>
                                    </div>

                                    <div class="d-flex align-items-center gap-2 pt-2 border-top">
                                        <button type="button" class="btn btn-outline-primary btn-dim flex-grow-1 d-inline-flex align-items-center justify-content-center py-2 px-3" style="min-height: 38px;" data-bs-toggle="modal" data-bs-target="#editTemplate{{ $template->id }}">
                                            <em class="icon ni ni-edit me-2"></em><span>Edit Content</span>
                                        </button>
                                        <form action="{{ route('admin.settings.templates.destroy', $template->id) }}" method="POST" class="m-0 d-inline-flex"
                                              onsubmit="return confirm('{{ $isSystemKey ? 'Delete this custom template? Outgoing emails for \"' . addslashes($template->name) . '\" will automatically revert to the system default.' : 'Are you sure you want to delete \"' . addslashes($template->name) . '\"?' }}');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-dim d-inline-flex align-items-center justify-content-center px-3" style="min-height: 38px; min-width: 42px;" title="{{ $isSystemKey ? 'Delete & Revert to Default' : 'Delete Template' }}">
                                                <em class="icon ni ni-trash fs-16px"></em>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Edit Modal -->
                            <div class="modal fade" id="editTemplate{{ $template->id }}" tabindex="-1">
                                <div class="modal-dialog modal-lg" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <div>
                                                <h5 class="modal-title">Edit Template: {{ $template->name }}</h5>
                                                <small class="text-muted">Key: <code>{{ $template->key }}</code></small>
                                            </div>
                                            <a href="#" class="close" data-bs-dismiss="modal" aria-label="Close">
                                                <em class="icon ni ni-cross"></em>
                                            </a>
                                        </div>
                                        <form action="{{ route('admin.settings.templates.update', $template->id) }}" method="POST">
                                            @csrf
                                            <div class="modal-body">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Template Name</label>
                                                    <input type="text" name="name" class="form-control" value="{{ $template->name }}" required>
                                                </div>
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Email Subject</label>
                                                    <input type="text" name="subject" class="form-control" value="{{ $template->subject }}" required>
                                                </div>
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Email Body (HTML Editor)</label>
                                                    <textarea name="body" id="editBody{{ $template->id }}" class="form-control summernote-email-editor" rows="10">{{ $template->body }}</textarea>
                                                </div>
                                                <div class="form-group mb-2">
                                                    <label class="form-label">Placeholders <small class="text-muted">(comma-separated)</small></label>
                                                    <input type="text" name="placeholders" class="form-control form-control-sm" value="{{ is_array($template->placeholders) ? implode(', ', $template->placeholders) : '' }}" placeholder="e.g. author_name, book_title">
                                                </div>
                                                @if($template->placeholders)
                                                <div class="alert alert-fill alert-light mt-3 mb-0">
                                                    <h6 class="fs-12px overline-title mb-1">Available Placeholders <small class="text-muted text-lowercase fw-normal">(click to insert)</small></h6>
                                                    <div class="d-flex flex-wrap" style="gap: 5px;">
                                                        @foreach($template->placeholders as $placeholder)
                                                        <code class="px-2 py-1 bg-white border rounded text-primary placeholder-chip" onclick="insertPlaceholder('editBody{{ $template->id }}', '{{ $placeholder }}')">{{ '{' . $placeholder . '}' }}</code>
                                                        @endforeach
                                                    </div>
                                                </div>
                                                @endif
                                            </div>
                                            <div class="modal-footer bg-light d-flex justify-content-between">
                                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-primary">Update Template</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @empty
                        <div class="col-12">
                            <div class="card card-bordered">
                                <div class="card-inner text-center py-4 text-muted">
                                    No custom email templates active. All outgoing emails are currently using their built-in system defaults.
                                </div>
                            </div>
                        </div>
                        @endforelse
                    </div>
                </div>

                <!-- System Emails Using Default Template -->
                @if(count($uncustomizedDefaults) > 0)
                <div class="nk-block nk-block-lg mt-5">
                    <div class="nk-block-head nk-block-head-sm mb-2">
                        <h6 class="overline-title text-muted">System Emails Using Default Template ({{ count($uncustomizedDefaults) }})</h6>
                        <p class="text-soft small mb-0">These outgoing emails currently use the built-in system design. Click <strong>Customize</strong> on any email to override its subject and content.</p>
                    </div>
                    <div class="card card-bordered">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Email Trigger</th>
                                        <th>Key</th>
                                        <th>Default Subject</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($uncustomizedDefaults as $defKey => $defData)
                                    <tr>
                                        <td class="fw-medium text-dark">{{ $defData['name'] }}</td>
                                        <td><code class="text-muted">{{ $defKey }}</code></td>
                                        <td class="text-soft small">{{ $defData['subject'] }}</td>
                                        <td class="text-end">
                                            <button type="button" class="btn btn-xs btn-outline-primary" onclick="openAddTemplateModal('{{ $defKey }}')">
                                                <em class="icon ni ni-edit me-1"></em> Customize
                                            </button>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Add Email Template Modal -->
                <div class="modal fade" id="addTemplateModal" tabindex="-1">
                    <div class="modal-dialog modal-lg" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Add / Customize Email Template</h5>
                                <a href="#" class="close" data-bs-dismiss="modal" aria-label="Close">
                                    <em class="icon ni ni-cross"></em>
                                </a>
                            </div>
                            <form action="{{ route('admin.settings.templates.store') }}" method="POST">
                                @csrf
                                <div class="modal-body">
                                    <div class="form-group mb-3">
                                        <label class="form-label">Select System Email Trigger <small class="text-muted">(or choose Custom Key)</small></label>
                                        <select id="systemTriggerSelect" class="form-select" onchange="applySystemTrigger(this.value)">
                                            <option value="">-- Custom Template Key --</option>
                                            @foreach($uncustomizedDefaults as $defKey => $defData)
                                                <option value="{{ $defKey }}">{{ $defData['name'] }} ({{ $defKey }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="row g-3 mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Template Key <span class="text-danger">*</span></label>
                                            <input type="text" name="key" id="addTemplateKey" class="form-control" placeholder="e.g. channel_live_author" required>
                                            <small class="text-muted">Letters, numbers, dashes, and underscores only.</small>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Display Name <span class="text-danger">*</span></label>
                                            <input type="text" name="name" id="addTemplateName" class="form-control" placeholder="e.g. Book Live on Channel" required>
                                        </div>
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="form-label">Email Subject <span class="text-danger">*</span></label>
                                        <input type="text" name="subject" id="addTemplateSubject" class="form-control" required>
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="form-label">Email Body (HTML Editor) <span class="text-danger">*</span></label>
                                        <textarea name="body" id="addTemplateBody" class="form-control summernote-email-editor" rows="9"></textarea>
                                    </div>
                                    <div class="form-group mb-0">
                                        <label class="form-label">Available Placeholders <small class="text-muted">(comma-separated)</small></label>
                                        <input type="text" name="placeholders" id="addTemplatePlaceholders" class="form-control form-control-sm" placeholder="e.g. author_name, book_title">
                                    </div>
                                </div>
                                <div class="modal-footer bg-light d-flex justify-content-between">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary">Save Template</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/libs/editors/summernote.js') }}"></script>
<script>
    const systemEmailRegistry = @json($systemRegistry);

    document.addEventListener('DOMContentLoaded', function () {
        if (window.jQuery && $.fn.summernote) {
            $('.summernote-email-editor').summernote({
                height: 260,
                dialogsInBody: true,
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'italic', 'underline', 'clear']],
                    ['color', ['color']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['insert', ['link', 'hr']],
                    ['view', ['codeview', 'fullscreen']]
                ]
            });

            // Ensure codeview changes are synced before form submission
            $('form').on('submit', function () {
                $(this).find('.summernote-email-editor').each(function () {
                    if ($(this).summernote('codeview.isActivated')) {
                        $(this).summernote('codeview.deactivate');
                    }
                });
            });
        }
    });

    function insertPlaceholder(editorId, placeholder) {
        const token = '{' + placeholder + '}';
        if (window.jQuery && $.fn.summernote && $('#' + editorId).next('.note-editor').length) {
            $('#' + editorId).summernote('focus');
            $('#' + editorId).summernote('insertText', token);
        } else {
            const el = document.getElementById(editorId);
            if (el) {
                el.value += token;
            }
        }
    }

    function applySystemTrigger(key) {
        const keyInput = document.getElementById('addTemplateKey');
        const nameInput = document.getElementById('addTemplateName');
        const subjectInput = document.getElementById('addTemplateSubject');
        const bodyInput = document.getElementById('addTemplateBody');
        const placeholdersInput = document.getElementById('addTemplatePlaceholders');

        let bodyContent = '';
        if (key && systemEmailRegistry[key]) {
            const def = systemEmailRegistry[key];
            keyInput.value = key;
            nameInput.value = def.name || '';
            subjectInput.value = def.subject || '';
            bodyContent = def.body || '';
            placeholdersInput.value = Array.isArray(def.placeholders) ? def.placeholders.join(', ') : '';
        } else if (!key) {
            keyInput.value = '';
            nameInput.value = '';
            subjectInput.value = '';
            placeholdersInput.value = '';
        }

        bodyInput.value = bodyContent;
        if (window.jQuery && $.fn.summernote && $('#addTemplateBody').next('.note-editor').length) {
            $('#addTemplateBody').summernote('code', bodyContent);
        }
    }

    function openAddTemplateModal(preselectKey = '') {
        const selectEl = document.getElementById('systemTriggerSelect');
        if (selectEl) {
            selectEl.value = preselectKey;
        }
        applySystemTrigger(preselectKey);
        const modalEl = document.getElementById('addTemplateModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    }
</script>
@endpush