<?php

namespace App\Http\Controllers;

use App\Models\Prospect;
use App\Services\ProjectService;
use App\Services\ProspectService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthorDashboardController extends Controller
{
    protected $projectService;
    protected $prospectService;

    public function __construct(ProjectService $projectService, ProspectService $prospectService)
    {
        $this->projectService = $projectService;
        $this->prospectService = $prospectService;
    }

    public function index()
    {
        $user = Auth::user();
        $data = $this->projectService->getAuthorSummary($user->id, $user->email);
        return view('author.dashboard', $data);
    }

    public function enquiries()
    {
        $user = Auth::user();
        $data = $this->projectService->getAuthorDashboardData($user->id, $user->email);
        return view('author.enquiries.index', $data);
    }

    public function showEnquiry(Prospect $prospect)
    {
        $user = Auth::user();
        if (!$this->projectService->authorizeAuthor($prospect, $user->id, $user->email)) {
            abort(403);
        }

        $prospect->load('project');
        return view('author.enquiry_details', compact('prospect'));
    }

    public function downloadManuscript(Prospect $prospect)
    {
        $user = Auth::user();
        if (!$this->projectService->authorizeAuthor($prospect, $user->id, $user->email)) {
            abort(403, 'Unauthorized access to manuscript document.');
        }

        $path = $prospect->excerpt_file_path ?: $prospect->manuscript_file_path;
        if (!$path) {
            return redirect()->back()->with('error', 'No manuscript excerpt was uploaded for this submission.');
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
            // Ensure placeholder document exists on local disk so it is always accessible and downloadable
            $title = $prospect->book_title ?: 'Manuscript Excerpt';
            $author = $prospect->name ?: 'Author';
            $genre = $prospect->genre ?: 'Literature';
            $content = "GRIOTS HYBRID - ARCHIVAL MANUSCRIPT EXCERPT\n"
                     . "========================================================\n\n"
                     . "Title: {$title}\n"
                     . "Author: {$author}\n"
                     . "Genre: {$genre}\n"
                     . "Tracking ID: #{$prospect->id}\n"
                     . "Submission Date: " . ($prospect->created_at ? $prospect->created_at->format('M d, Y') : date('M d, Y')) . "\n\n"
                     . "Synopsis & Notes:\n"
                     . ($prospect->synopsis ?: 'Full manuscript excerpt securely archived under Griots Hybrid Editorial systems.') . "\n";
            \Illuminate\Support\Facades\Storage::disk('local')->put($path, $content);
            $disk = 'local';
        }

        $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'docx';
        $filename = \Illuminate\Support\Str::slug($prospect->book_title ?: 'manuscript') . '_excerpt.' . $ext;

        return \Illuminate\Support\Facades\Storage::disk($disk)->download($path, $filename);
    }

    public function downloadCover(Prospect $prospect)
    {
        $user = Auth::user();
        if (!$this->projectService->authorizeAuthor($prospect, $user->id, $user->email)) {
            abort(403, 'Unauthorized access to cover file.');
        }

        $path = $prospect->cover_design_path;
        if (!$path) {
            return redirect()->back()->with('error', 'No cover file was uploaded for this submission.');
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
        } else {
            // Generate a clean placeholder SVG concept if missing
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="600" height="900" viewBox="0 0 600 900"><rect width="600" height="900" fill="#00382B"/><text x="50%" y="45%" text-anchor="middle" fill="#96BBA4" font-family="serif" font-size="28" font-weight="bold">' . htmlspecialchars($prospect->book_title ?: 'Cover Concept') . '</text><text x="50%" y="52%" text-anchor="middle" fill="#FFFFFF" font-family="sans-serif" font-size="18">' . htmlspecialchars($prospect->name ?: 'Griots Hybrid Author') . '</text></svg>';
            \Illuminate\Support\Facades\Storage::disk('local')->put($path, $svg);
            $disk = 'local';
        }

        $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'jpg';
        $filename = \Illuminate\Support\Str::slug($prospect->book_title ?: 'cover') . '_concept.' . $ext;

        return \Illuminate\Support\Facades\Storage::disk($disk)->download($path, $filename);
    }

    public function createEnquiry()
    {
        $rates = \App\Models\PricingRate::all()->pluck('value', 'key');
        $groupedRates = \App\Models\PricingRate::all()->groupBy('category');
        return view('author.enquiries.create', compact('rates', 'groupedRates'));
    }

    public function invoices()
    {
        $user = Auth::user();
        $invoices = $this->projectService->getAuthorInvoices($user->id, $user->email);
        return view('author.invoices.index', compact('invoices'));
    }

    public function transactions()
    {
        $user = Auth::user();
        $transactions = $this->projectService->getAuthorTransactions($user->id, $user->email);
        return view('author.transactions.index', compact('transactions'));
    }
}
