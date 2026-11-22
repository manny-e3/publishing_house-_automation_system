<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Prospect;
use App\Enums\WorkflowStatus;
use Illuminate\Http\Request;

class AuthorPortalController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        // Get author's manuscripts
        if ($user->hasRole('admin')) {
            $prospects = Prospect::with(['channelListings', 'invoices'])
                ->latest()
                ->get();
        } else {
            $prospects = Prospect::where('user_id', $user->id)
                ->orWhere('email', $user->email)
                ->with(['channelListings', 'invoices'])
                ->latest()
                ->get();
        }

        // Determine activeProspect for Digital Bookshelf
        $activeProspect = null;
        if ($request->has('book')) {
            $activeProspect = $prospects->firstWhere('id', (int) $request->query('book'));
            if ($activeProspect) {
                session(['author_active_book' => $activeProspect->id]);
            }
        } elseif (session()->has('author_active_book')) {
            $activeProspect = $prospects->firstWhere('id', session('author_active_book'));
        }

        // If not explicitly requested, prioritize manuscript with compiled files (e.g. Ancient Trade Routes)
        if (!$activeProspect) {
            $activeProspect = $prospects->first(function ($p) {
                return !empty($p->epub_file_url) || !empty($p->ebook_pdf_url) || !empty($p->print_ready_pdf_url) || !empty($p->amazon_kdp_ready_url);
            });
        }

        // Fallback to active production stages
        if (!$activeProspect) {
            $activeProspect = $prospects->first(function ($p) {
                $status = $p->status?->value ?? $p->status;
                return in_array($status, [
                    'ready_for_print',
                    WorkflowStatus::ReadyForPrint->value,
                    'in_design',
                    WorkflowStatus::InDesign->value,
                    'published',
                    WorkflowStatus::Published->value,
                ]);
            });
        }

        if (!$activeProspect) {
            $activeProspect = $prospects->first();
        }

        // Stepper calculation & Gate 4 status for active prospect
        $currentStep = 1;
        $isGate4Cleared = false;

        if ($activeProspect) {
            $status = $activeProspect->status?->value ?? $activeProspect->status;
            $currentStep = $this->calculateCurrentStep($activeProspect);

            $metadata = $activeProspect->metadata_file ?? [];
            $isGate4Cleared = !empty($metadata['distribution_validated']) || $status === WorkflowStatus::Published->value;
        }

        return view('dashboards.author_portal', compact('prospects', 'activeProspect', 'currentStep', 'isGate4Cleared'));
    }

    public function show(Prospect $prospect)
    {
        $user = auth()->user();

        // Ensure user owns this manuscript or is admin
        if (!$user->hasRole('admin') && $prospect->user_id !== $user->id && $prospect->email !== $user->email) {
            abort(403, 'Unauthorized access to this manuscript.');
        }

        // Determine current 5-stage stepper step
        $status = $prospect->status?->value ?? $prospect->status;
        $currentStep = $this->calculateCurrentStep($prospect);

        // Gate 4: Check if downloads are unlocked
        $metadata = $prospect->metadata_file ?? [];
        $isGate4Cleared = !empty($metadata['distribution_validated']) || $status === WorkflowStatus::Published->value;

        return view('dashboards.author_tracking', compact('prospect', 'currentStep', 'isGate4Cleared'));
    }

    /**
     * Map a prospect or its active project to the 5-stage publishing roadmap.
     */
    public function calculateCurrentStep(Prospect $prospect): int
    {
        $status = $prospect->status?->value ?? $prospect->status;
        $prospect->loadMissing('project');
        $project = $prospect->project;

        // 1. If an active project exists, evaluate from project stage
        if ($project) {
            $stage = $project->current_stage;
            if (in_array($stage, ['distribution', 'sales_promotion', 'reviews']) || $status === 'published' || $status === WorkflowStatus::Published->value) {
                return 5; // Global Release
            }
            if (in_array($stage, ['printing']) || $status === 'ready_for_print' || $status === WorkflowStatus::ReadyForPrint->value) {
                return 4; // Master Compilation & Print
            }
            if (in_array($stage, ['book_cover_isbn', 'formatting', 'dummy_review']) || $status === 'in_design' || $status === WorkflowStatus::InDesign->value) {
                return 3; // Design Studio
            }
            // project_recording, manuscript_review, editing, or project_active
            return 2; // Editorial Review
        }

        // 2. Pre-project workflow status mapping
        return match ($status) {
            'published', WorkflowStatus::Published->value => 5,
            'ready_for_print', WorkflowStatus::ReadyForPrint->value => 4,
            'in_design', WorkflowStatus::InDesign->value => 3,
            'in_editing', WorkflowStatus::InEditing->value, 'under_review', WorkflowStatus::UnderReview->value => 2,
            'accepted', 'contract_pending', 'project_active' => 2,
            default => 1,
        };
    }

    public function postFeedback(Request $request, Prospect $prospect)
    {
        $request->validate([
            'note' => 'required|string|max:1000',
            'page_reference' => 'nullable|string|max:50',
        ]);

        $metadata = $prospect->metadata_file ?? [];
        $annotations = $metadata['proof_annotations'] ?? [];

        $annotations[] = [
            'id' => uniqid('author_note_'),
            'user_id' => auth()->id(),
            'user_name' => auth()->user()->name,
            'role' => 'author',
            'note' => $request->note,
            'page_number' => $request->page_reference,
            'format' => 'author_proof_feedback',
            'created_at' => now()->toIso8601String(),
        ];

        $metadata['proof_annotations'] = $annotations;
        $prospect->metadata_file = $metadata;
        $prospect->save();

        return redirect()->back()->with('success', 'Your feedback has been sent to our design and editorial teams.');
    }
}
