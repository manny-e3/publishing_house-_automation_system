<?php

namespace App\Http\Controllers;

use App\Models\Prospect;
use App\Models\PricingRate;
use App\Services\AdminService;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    protected $adminService;

    public function __construct(AdminService $adminService)
    {
        $this->adminService = $adminService;
    }

    public function dashboard()
    {
        $data = $this->adminService->getDashboardData();
        return view('admin.dashboard', $data);
    }

    public function prospects(\Illuminate\Http\Request $request)
    {
        $request->merge(['tab' => $request->input('tab', 'all-submissions')]);
        return app(\App\Http\Controllers\Dashboard\AcquisitionDashboardController::class)->index($request);
    }

    public function show(Prospect $prospect)
    {
        $criteria = \App\Models\ReviewCriterion::where('is_active', true)->orderBy('sort_order')->get();
        $rates = PricingRate::all()->pluck('value', 'key');
        $checklistService = app(\App\Services\WorkflowChecklistService::class);
        $acquisitionTasks = $checklistService->getTasksForStage('acquisition', $prospect);
        $progress = $checklistService->calculateProgress($prospect, $acquisitionTasks);
        $isPaid = $checklistService->isProspectPaid($prospect);

        return view('admin.prospects.show', compact('prospect', 'criteria', 'rates', 'acquisitionTasks', 'progress', 'isPaid'));
    }

    public function updateStatus(Request $request, Prospect $prospect)
    {
        $request->validate([
            'status' => 'required|in:accepted,rejected',
            'evaluation' => 'nullable|array'
        ]);

        $this->adminService->updateProspectStatus($prospect, $request->status, $request->evaluation);

        if ($request->status === 'accepted') {
            if ($prospect->isTraditional()) {
                return redirect()->route('admin.prospects.index')
                    ->with('success', 'Traditional manuscript accepted! Author account provisioned and publishing agreement issued.');
            }
            return redirect()->route('admin.invoices.create', ['prospect_id' => $prospect->id])
                ->with('success', 'Manuscript accepted! Author account provisioned. Generate the invoice to proceed.');
        }

        return redirect()->route('admin.prospects.index')->with('success', 'Manuscript rejected and archived.');
    }

    public function updateEstimate(Request $request, Prospect $prospect)
    {
        $request->validate([
            'estimated_cost' => 'required|numeric|min:0'
        ]);

        $this->adminService->updateProspectEstimate($prospect, (float) $request->estimated_cost);

        return response()->json(['success' => true, 'message' => 'Estimate updated successfully.']);
    }

    public function downloadManuscript(Prospect $prospect)
    {
        if (!\App\Http\Controllers\ManuscriptViewerController::canDownloadRaw($prospect)) {
            abort(403, 'Raw manuscript download is locked to protect author IP. Please use the Secure In-Portal Reader.');
        }

        $file = \App\Http\Controllers\ManuscriptViewerController::resolveManuscriptFile($prospect);
        $ext = pathinfo($file['path'], PATHINFO_EXTENSION) ?: 'docx';
        $filename = \Illuminate\Support\Str::slug($prospect->book_title ?: 'manuscript') . '_excerpt.' . $ext;

        \App\Models\AuditLog::record('manuscript_raw_downloaded', $prospect, [
            'book_title' => $prospect->book_title,
            'source' => 'admin',
        ]);

        return response()->download($file['absolute'], $filename);
    }

    public function downloadCover(Prospect $prospect)
    {
        $path = $prospect->cover_design_path;
        if (!$path) {
            abort(404, 'Cover concept file was not found.');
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

        abort(404, 'Cover concept file was not found.');
    }
}
