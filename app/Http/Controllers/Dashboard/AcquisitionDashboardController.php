<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Prospect;
use App\Services\WorkflowChecklistService;
use App\Enums\WorkflowStatus;
use App\Enums\PublishingModel;
use Illuminate\Http\Request;

class AcquisitionDashboardController extends Controller
{
    protected $checklistService;

    public function __construct(WorkflowChecklistService $checklistService)
    {
        $this->checklistService = $checklistService;
    }

    public function index(Request $request)
    {
        // 1. Pending Acquisition Vetting Queue (ordered with paid/escalated at top)
        $vettingQueue = Prospect::whereIn('status', [
                WorkflowStatus::Submitted->value, 
                'submitted', 
                'under_review',
                'project_active',
                WorkflowStatus::InEditing->value,
                'in_editing'
            ])
            ->orderByDesc('metadata_file->escalated_acquisition')
            ->orderBy('updated_at', 'desc')
            ->paginate(15, ['*'], 'vetting_page');

        // 2. Pending Follow-Up Pipeline (Bright Red Alerts from 24hr abandonment)
        $abandonedFollowups = Prospect::where(function ($q) {
                $q->where('metadata_file->flag_red', true)
                  ->orWhere('metadata_file->pending_followup', true);
            })
            ->where('payment_status', 'unpaid')
            ->orderBy('created_at', 'desc')
            ->get();

        // 3. All Prospect Submissions (complete intake ledger)
        $prospects = Prospect::latest()->paginate(15, ['*'], 'prospects_page');

        // 4. Traditional Candidates vs Osisi Hybrid stats
        $stats = [
            'total_prospects' => Prospect::count(),
            'traditional_candidates' => Prospect::where('determined_model', PublishingModel::Traditional->value)->count(),
            'osisi_hybrid' => Prospect::where('determined_model', PublishingModel::HybridOsisi->value)->count(),
            'pending_review' => Prospect::whereIn('status', [
                WorkflowStatus::Submitted->value, 
                'submitted', 
                'project_active', 
                'under_review'
            ])->count(),
            'critical_followups' => $abandonedFollowups->count(),
        ];

        $activeTab = $request->input('tab', 'vetting-queue');

        return view('dashboards.acquisition', compact('vettingQueue', 'abandonedFollowups', 'prospects', 'stats', 'activeTab'));
    }

    public function show(Prospect $prospect)
    {
        $acquisitionTasks = $this->checklistService->getTasksForStage('acquisition', $prospect);
        $progress = $this->checklistService->calculateProgress($prospect, $acquisitionTasks);
        $isPaid = $this->checklistService->isProspectPaid($prospect);
        $criteria = \App\Models\ReviewCriterion::where('is_active', true)->orderBy('sort_order')->get();
        $evaluations = $prospect->evaluations()->get()->keyBy('review_criterion_id');
        $canManageFullAcquisition = $this->canManageFullAcquisition();
        $isEditorialOnly = !$canManageFullAcquisition && (auth()->user()?->hasRole('editorial') ?? false);

        return view('dashboards.acquisition_detail', compact(
            'prospect',
            'acquisitionTasks',
            'progress',
            'isPaid',
            'criteria',
            'evaluations',
            'canManageFullAcquisition',
            'isEditorialOnly'
        ));
    }

    public function toggleTask(Request $request, Prospect $prospect)
    {
        abort_unless($this->canManageFullAcquisition(), 403, 'Only Acquisitions or Admin can modify acquisition checklist gates.');

        $taskKey = $request->input('task_key');
        $completed = $request->boolean('completed');
        $acquisitionTasks = $this->checklistService->getTasksForStage('acquisition', $prospect);

        if (!array_key_exists($taskKey, $acquisitionTasks)) {
            return response()->json(['error' => 'Invalid or locked acquisition task key'], 400);
        }

        $result = $this->checklistService->setTaskStatus($prospect, $taskKey, $completed);
        return response()->json($result);
    }

    /**
     * Allow Editorial (as well as Acquisitions/Admin) to evaluate and save baseline review criteria
     * without issuing a final acceptance/rejection or accessing financial functions.
     */
    public function saveCriteria(Request $request, Prospect $prospect)
    {
        $user = auth()->user();
        abort_unless(
            $user && $user->hasAnyRole(['admin', 'acquisition_admin', 'acquisitions', 'editorial']),
            403,
            'Unauthorized to evaluate acquisition criteria.'
        );

        $criteriaIds = \App\Models\ReviewCriterion::where('is_active', true)->pluck('id');
        $submitted = $request->input('evaluation', []);
        $notes = $request->input('reviewer_notes');

        foreach ($criteriaIds as $criterionId) {
            $passed = isset($submitted[$criterionId]['passed']);
            \App\Models\ProspectEvaluation::updateOrCreate(
                ['prospect_id' => $prospect->id, 'review_criterion_id' => $criterionId],
                ['passed' => $passed, 'notes' => $notes]
            );
        }

        \App\Models\AuditLog::record('acquisition_criteria_evaluated', $prospect, [
            'evaluated_by' => $user->name,
            'role' => $user->roles->pluck('name')->implode(', '),
            'passed_count' => collect($submitted)->filter(fn ($item) => isset($item['passed']))->count(),
        ]);

        return redirect()->back()->with('success', 'Acquisitions review criteria assessment saved.');
    }

    public function assignIsbn(Request $request, Prospect $prospect)
    {
        abort_unless($this->canManageFullAcquisition(), 403, 'Only Acquisitions or Admin can assign ISBNs.');

        if (!$this->checklistService->isProspectPaid($prospect)) {
            return redirect()->back()->with('error', 'ISBN cannot be assigned until the author has completed payment.');
        }

        $request->validate([
            'isbn' => 'required|string|max:50',
        ]);

        $metadata = $prospect->metadata_file ?? [];
        $metadata['isbn'] = $request->isbn;
        $metadata['isbn_assigned_at'] = now()->toIso8601String();
        $metadata['isbn_assigned_by'] = auth()->id();

        $prospect->metadata_file = $metadata;
        $prospect->save();

        // Mark 'application_for_isbn' and 'log_acquired_isbn' as completed
        $this->checklistService->setTaskStatus($prospect, 'application_for_isbn', true);
        $this->checklistService->setTaskStatus($prospect, 'log_acquired_isbn', true);

        return redirect()->back()->with('success', "ISBN {$request->isbn} successfully registered for {$prospect->book_title}.");
    }

    public function downloadManuscript(Prospect $prospect)
    {
        if (!\App\Http\Controllers\ManuscriptViewerController::canDownloadRaw($prospect)) {
            abort(403, 'Raw manuscript download is locked to protect author IP. Please use the Secure In-Portal Reader.');
        }

        $file = \App\Http\Controllers\ManuscriptViewerController::resolveManuscriptFile($prospect);
        $ext = pathinfo($file['path'], PATHINFO_EXTENSION) ?: 'docx';
        $filename = \Illuminate\Support\Str::slug($prospect->book_title ?: 'manuscript') . '_raw.' . $ext;

        \App\Models\AuditLog::record('manuscript_raw_downloaded', $prospect, [
            'book_title' => $prospect->book_title,
            'source' => 'acquisitions',
        ]);

        return response()->download($file['absolute'], $filename);
    }

    public function downloadCover(Prospect $prospect)
    {
        $path = $prospect->cover_design_path;
        if (!$path) {
            abort(404, 'No cover file uploaded.');
        }

        $disk = null;
        if (\Illuminate\Support\Facades\Storage::disk('local')->exists($path)) {
            $disk = 'local';
        } elseif (\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            $disk = 'public';
        } elseif (file_exists(storage_path('app/' . $path))) {
            $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'jpg';
            $filename = \Illuminate\Support\Str::slug($prospect->book_title ?: 'cover') . '_concept.' . $ext;
            return response()->download(storage_path('app/' . $path), $filename);
        }

        abort(404, 'Cover file not found.');
    }

    private function canManageFullAcquisition(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->hasAnyRole(['admin', 'acquisition_admin', 'acquisitions']);
    }
}

