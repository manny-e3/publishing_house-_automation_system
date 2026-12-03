@extends('layouts.admin')

@section('title', 'Secure Manuscript Reader: ' . ($prospect->book_title ?? 'Manuscript'))

@push('styles')
<style>
    @media print {
        body * {
            display: none !important;
        }
        body::after {
            content: "Printing is disabled to protect author intellectual property.";
            display: block;
            padding: 40px;
            font-size: 20px;
            font-weight: bold;
        }
    }

    .secure-reader-shell {
        position: relative;
        background: #eef1f6;
        border: 1px solid #dbdfea;
        border-radius: 6px;
        min-height: 75vh;
        max-height: 82vh;
        overflow-y: auto;
        padding: 2rem 1rem;
        user-select: none;
        -webkit-user-select: none;
        -moz-user-select: none;
        -ms-user-select: none;
    }

    .secure-watermark-overlay {
        position: fixed;
        inset: 0;
        pointer-events: none;
        z-index: 1050;
        overflow: hidden;
        opacity: 0.14;
        display: flex;
        flex-wrap: wrap;
        align-content: space-around;
        justify-content: space-around;
        gap: 60px;
    }

    .secure-watermark-stamp {
        transform: rotate(-28deg);
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 0.08em;
        color: #00382B;
        white-space: nowrap;
        font-family: monospace;
    }

    .docx-paper-sheet {
        max-width: 820px;
        margin: 0 auto;
        background: #ffffff;
        padding: 3rem 3.5rem;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.08);
        border-radius: 4px;
        font-family: 'EB Garamond', Georgia, serif;
        font-size: 18px;
        line-height: 1.75;
        color: #1e293b;
        position: relative;
        z-index: 1;
    }

    .docx-paper-sheet h1, .docx-paper-sheet h2, .docx-paper-sheet h3 {
        color: #00382B;
        margin-top: 1.5rem;
        margin-bottom: 0.75rem;
    }

    .docx-paper-sheet p {
        margin-bottom: 1rem;
    }

    .pdf-canvas-stack {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 1.5rem;
        position: relative;
        z-index: 1;
    }

    .pdf-canvas-page {
        background: #ffffff;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.12);
        max-width: 100%;
        height: auto !important;
    }
</style>
@endpush

@section('content')
<div class="nk-content">
    <div class="container-fluid">
        <div class="nk-content-inner">
            <div class="nk-content-body">
                <!-- Top Security & Action Header -->
                <div class="nk-block-head nk-block-head-sm mb-3">
                    <div class="nk-block-between flex-wrap gap-2">
                        <div class="nk-block-head-content">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('dashboard.acquisition.show', $prospect->id) }}" class="btn btn-sm btn-outline-light bg-white text-dark border">
                                    <em class="icon ni ni-arrow-left me-1"></em> Back
                                </a>
                                @if(!empty($prospect->metadata_file['allow_staff_raw_download']))
                                    <span class="badge bg-warning-dim text-warning border border-warning">
                                        <em class="icon ni ni-unlock me-1"></em> Staff Raw Download Unlocked
                                    </span>
                                @else
                                    <span class="badge bg-success-dim text-success border border-success">
                                        <em class="icon ni ni-shield-check me-1"></em> Protected In-Portal Reader (Downloads Locked)
                                    </span>
                                @endif
                            </div>
                            <h4 class="nk-block-title page-title mb-0">{{ $prospect->book_title ?? 'Untitled Manuscript' }}</h4>
                            <div class="nk-block-des text-soft small">
                                Author: <strong>{{ $prospect->name }}</strong> &bull; Format: <strong class="text-uppercase">{{ $extension }}</strong> &bull; Viewing session logged for IP protection
                            </div>
                        </div>

                        <div class="nk-block-head-content d-flex flex-wrap align-items-center gap-2">
                            @if($extension === 'pdf')
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button" class="btn btn-outline-secondary bg-white" id="zoomOutBtn" title="Zoom Out"><em class="icon ni ni-minus"></em></button>
                                <span class="btn btn-outline-secondary bg-white disabled" id="zoomLevelLabel">120%</span>
                                <button type="button" class="btn btn-outline-secondary bg-white" id="zoomInBtn" title="Zoom In"><em class="icon ni ni-plus"></em></button>
                            </div>
                            @endif

                            @if(auth()->user()->hasRole('admin'))
                                <form action="{{ route('manuscripts.toggle_download', $prospect->id) }}" method="POST" class="m-0">
                                    @csrf
                                    @php $staffUnlocked = !empty($prospect->metadata_file['allow_staff_raw_download']); @endphp
                                    <input type="hidden" name="allow" value="{{ $staffUnlocked ? '0' : '1' }}">
                                    <button type="submit" class="btn btn-sm {{ $staffUnlocked ? 'btn-outline-danger' : 'btn-outline-warning' }}">
                                        <em class="icon ni {{ $staffUnlocked ? 'ni-lock' : 'ni-unlock' }} me-1"></em>
                                        <span>{{ $staffUnlocked ? 'Lock Staff Downloads' : 'Unlock Staff Download' }}</span>
                                    </button>
                                </form>

                                <a href="{{ route('admin.prospects.download_manuscript', $prospect->id) }}" class="btn btn-sm btn-primary">
                                    <em class="icon ni ni-download me-1"></em> Admin Raw Download
                                </a>
                            @elseif($canDownloadRaw)
                                <a href="{{ route('dashboard.acquisition.download_manuscript', $prospect->id) }}" class="btn btn-sm btn-primary">
                                    <em class="icon ni ni-download me-1"></em> Download Raw File
                                </a>
                            @endif
                        </div>
                    </div>
                </div>

                @if(session('success'))
                    <div class="alert alert-success alert-icon mb-3">
                        <em class="icon ni ni-check-circle"></em> {{ session('success') }}
                    </div>
                @endif

                <!-- Protected Reading Stage -->
                <div class="secure-reader-shell" id="secureManuscriptStage" oncontextmenu="return false;">
                    <div id="readerLoading" class="text-center py-5">
                        <div class="spinner-border text-primary mb-2" role="status"></div>
                        <p class="text-muted small mb-0">Decrypting and rendering protected manuscript view...</p>
                    </div>
                    <div id="readerError" class="alert alert-danger d-none mx-auto" style="max-width: 640px;"></div>
                    <div id="pdfContainer" class="pdf-canvas-stack d-none"></div>
                    <div id="docxContainer" class="docx-paper-sheet d-none"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Repeating Confidential Watermark Overlay -->
<div class="secure-watermark-overlay" aria-hidden="true">
    @for($i = 0; $i < 16; $i++)
        <div class="secure-watermark-stamp">
            CONFIDENTIAL &bull; {{ auth()->user()->name }} ({{ auth()->user()->email }}) &bull; {{ request()->ip() }} &bull; {{ now()->format('Y-m-d H:i') }}
        </div>
    @endfor
</div>
@endsection

@push('scripts')
@if($extension === 'pdf')
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
@elseif(in_array($extension, ['docx', 'doc']))
<script src="https://cdnjs.cloudflare.com/ajax/libs/mammoth/1.6.0/mammoth.browser.min.js"></script>
@endif

<script>
    (function () {
        const streamUrl = @json(route('manuscripts.stream', $prospect->id));
        const ext = @json($extension);
        const loadingEl = document.getElementById('readerLoading');
        const errorEl = document.getElementById('readerError');
        const pdfContainer = document.getElementById('pdfContainer');
        const docxContainer = document.getElementById('docxContainer');

        // Deter copy, print, save, and right-click shortcuts
        document.addEventListener('contextmenu', function (e) {
            if (e.target.closest('#secureManuscriptStage')) {
                e.preventDefault();
            }
        });

        document.addEventListener('keydown', function (e) {
            const key = (e.key || '').toLowerCase();
            if ((e.ctrlKey || e.metaKey) && ['s', 'p', 'c', 'u'].includes(key)) {
                e.preventDefault();
            }
        });

        document.addEventListener('copy', function (e) {
            if (e.target.closest('#secureManuscriptStage')) {
                e.preventDefault();
            }
        });

        function showError(msg) {
            loadingEl.classList.add('d-none');
            errorEl.textContent = msg;
            errorEl.classList.remove('d-none');
        }

        if (ext === 'pdf' && window.pdfjsLib) {
            pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
            let currentScale = 1.2;
            let loadedPdf = null;

            function renderAllPages() {
                if (!loadedPdf) return;
                pdfContainer.innerHTML = '';
                document.getElementById('zoomLevelLabel').textContent = Math.round(currentScale * 100) + '%';

                for (let pageNum = 1; pageNum <= loadedPdf.numPages; pageNum++) {
                    loadedPdf.getPage(pageNum).then(function (page) {
                        const viewport = page.getViewport({ scale: currentScale });
                        const canvas = document.createElement('canvas');
                        canvas.className = 'pdf-canvas-page';
                        canvas.height = viewport.height;
                        canvas.width = viewport.width;
                        pdfContainer.appendChild(canvas);

                        page.render({
                            canvasContext: canvas.getContext('2d'),
                            viewport: viewport
                        });
                    });
                }
            }

            fetch(streamUrl, { credentials: 'same-origin' })
                .then(res => {
                    if (!res.ok) throw new Error('Unable to load manuscript stream.');
                    return res.arrayBuffer();
                })
                .then(buffer => pdfjsLib.getDocument({ data: buffer }).promise)
                .then(pdf => {
                    loadedPdf = pdf;
                    loadingEl.classList.add('d-none');
                    pdfContainer.classList.remove('d-none');
                    renderAllPages();
                })
                .catch(err => showError('Could not render PDF manuscript: ' + err.message));

            document.getElementById('zoomInBtn')?.addEventListener('click', function () {
                if (currentScale < 2.2) {
                    currentScale += 0.2;
                    renderAllPages();
                }
            });

            document.getElementById('zoomOutBtn')?.addEventListener('click', function () {
                if (currentScale > 0.6) {
                    currentScale -= 0.2;
                    renderAllPages();
                }
            });
        } else if (ext === 'docx' && window.mammoth) {
            fetch(streamUrl, { credentials: 'same-origin' })
                .then(res => {
                    if (!res.ok) throw new Error('Unable to load manuscript stream.');
                    return res.arrayBuffer();
                })
                .then(arrayBuffer => mammoth.convertToHtml({ arrayBuffer: arrayBuffer }))
                .then(result => {
                    loadingEl.classList.add('d-none');
                    docxContainer.innerHTML = result.value || '<p class="text-muted">Document appears empty.</p>';
                    docxContainer.classList.remove('d-none');
                })
                .catch(err => {
                    // Fallback to plain text if file is an archival placeholder
                    fetch(streamUrl, { credentials: 'same-origin' })
                        .then(r => r.text())
                        .then(txt => {
                            loadingEl.classList.add('d-none');
                            docxContainer.innerHTML = '<pre style="white-space: pre-wrap; font-family: inherit;">' +
                                txt.replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</pre>';
                            docxContainer.classList.remove('d-none');
                        })
                        .catch(() => showError('Could not render DOCX manuscript: ' + err.message));
                });
        } else {
            fetch(streamUrl, { credentials: 'same-origin' })
                .then(res => {
                    if (!res.ok) throw new Error('Unable to load manuscript stream.');
                    return res.text();
                })
                .then(txt => {
                    loadingEl.classList.add('d-none');
                    docxContainer.innerHTML = '<pre style="white-space: pre-wrap; font-family: inherit;">' +
                        txt.replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</pre>';
                    docxContainer.classList.remove('d-none');
                })
                .catch(err => showError('Could not display manuscript: ' + err.message));
        }
    })();
</script>
@endpush

