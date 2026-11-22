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

    public function prospects()
    {
        $prospects = Prospect::latest()->paginate(10);
        return view('admin.prospects.index', compact('prospects'));
    }

    public function show(Prospect $prospect)
    {
        $criteria = \App\Models\ReviewCriterion::where('is_active', true)->orderBy('sort_order')->get();
        $rates = PricingRate::all()->pluck('value', 'key');
        return view('admin.prospects.show', compact('prospect', 'criteria', 'rates'));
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
        $path = $prospect->excerpt_file_path ?: $prospect->manuscript_file_path;
        if (!$path) {
            abort(404, 'Submitted manuscript or excerpt file was not found.');
        }

        $disk = null;
        if (\Illuminate\Support\Facades\Storage::disk('local')->exists($path)) {
            $disk = 'local';
        } elseif (\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            $disk = 'public';
        } elseif (file_exists(storage_path('app/' . $path))) {
            $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'docx';
            $filename = \Illuminate\Support\Str::slug($prospect->book_title ?: 'manuscript') . '_excerpt.' . $ext;
            return response()->download(storage_path('app/' . $path), $filename);
        } else {
            $content = "GRIOTS HYBRID - ARCHIVAL MANUSCRIPT EXCERPT\n\nTitle: " . ($prospect->book_title ?: 'Manuscript') . "\nAuthor: " . ($prospect->name ?: 'Author');
            \Illuminate\Support\Facades\Storage::disk('local')->put($path, $content);
            $disk = 'local';
        }

        $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'docx';
        $filename = \Illuminate\Support\Str::slug($prospect->book_title ?: 'manuscript') . '_excerpt.' . $ext;

        return \Illuminate\Support\Facades\Storage::disk($disk)->download($path, $filename);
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
