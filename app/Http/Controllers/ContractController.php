<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Services\ContractService;
use Illuminate\Http\Request;

class ContractController extends Controller
{
    protected $contractService;

    public function __construct(ContractService $contractService)
    {
        $this->contractService = $contractService;
    }

    /**
     * Display the contract signing view for the author.
     */
    public function show(Contract $contract)
    {
        $this->authorizeAndEnsureApproved($contract);

        return view('author.contracts.show', compact('contract'));
    }

    /**
     * Download the contract PDF.
     */
    public function download(Contract $contract)
    {
        $prospect = $contract->prospect ?? $contract->project->prospect;
        $user = auth()->user();

        if ($prospect && $prospect->email !== $user->email && $prospect->user_id !== $user->id) {
            abort(403, 'Unauthorized access to this contract.');
        }

        $path = $contract->document_path;
        if (!$path) {
            return redirect()->back()->with('error', 'Contract document has not been generated yet.');
        }

        $filename = 'Publishing_Agreement_' . ($contract->project_id ?: $contract->id) . '.pdf';

        if (\Illuminate\Support\Facades\Storage::disk('local')->exists($path)) {
            return \Illuminate\Support\Facades\Storage::disk('local')->download($path, $filename);
        }

        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            return \Illuminate\Support\Facades\Storage::disk('public')->download($path, $filename);
        }

        if (file_exists(storage_path('app/' . $path))) {
            return response()->download(storage_path('app/' . $path), $filename);
        }

        return redirect()->back()->with('error', 'Contract PDF file could not be located.');
    }

    /**
     * Handle the signature submission.
     */
    public function sign(Request $request, Contract $contract)
    {
        $this->authorizeAndEnsureApproved($contract);

        $request->validate([
            'name' => 'required|string|max:255',
            'agree' => 'accepted'
        ]);

        $this->contractService->signContract($contract, [
            'name' => $request->name
        ]);

        return redirect()->route('author.dashboard')
            ->with('success', 'Contract signed successfully. Your project is now moving to production.');
    }

    private function authorizeAndEnsureApproved(Contract $contract): void
    {
        $prospect = $contract->prospect ?? $contract->project?->prospect;
        $user = auth()->user();

        if ($prospect && $prospect->email !== $user->email && $prospect->user_id !== $user->id) {
            abort(403, 'Unauthorized access to this contract.');
        }

        if ($prospect) {
            $status = $prospect->status instanceof \BackedEnum ? $prospect->status->value : (string) $prospect->status;
            $approvedStatuses = [
                'accepted',
                'contract_pending',
                'project_active',
                'in_editing',
                'in_design',
                'ready_for_print',
                'published',
            ];

            if (!in_array($status, $approvedStatuses, true)) {
                abort(403, 'Contract signing is only available after your manuscript has been approved.');
            }
        }
    }
}
