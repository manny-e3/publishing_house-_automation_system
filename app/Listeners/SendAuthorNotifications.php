<?php

namespace App\Listeners;

use App\Events\ProspectSubmitted;
use App\Events\InvoiceGenerated;
use App\Events\ManuscriptAccepted;
use App\Events\ManuscriptRejected;
use App\Events\PaymentSuccessful;
use App\Events\ProjectStageUpdated;
use App\Mail\ProjectStatusUpdated;
use App\Mail\AuthorAcknowledgment;
use App\Mail\ManuscriptAccepted as ManuscriptAcceptedMail;
use App\Mail\TraditionalManuscriptAcceptedMail;
use App\Mail\ManuscriptRejected as ManuscriptRejectedMail;
use App\Models\User;
use App\Models\Project;
use App\Models\Contract;
use App\Services\UserService;
use App\Services\ContractService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Mail\AuthorAccountCreated;
use App\Mail\PaymentSuccessfulMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SendAuthorNotifications
{
    protected UserService $userService;
    protected ContractService $contractService;

    public function __construct(UserService $userService, ContractService $contractService)
    {
        $this->userService = $userService;
        $this->contractService = $contractService;
    }

    /**
     * Handle the events.
     */
    public function handle($event): void
    {
        if ($event instanceof ProspectSubmitted) {
            $this->handleProspectSubmitted($event);
        } elseif ($event instanceof ManuscriptAccepted) {
            $this->handleManuscriptAccepted($event);
        } elseif ($event instanceof InvoiceGenerated) {
            $this->handleInvoiceGenerated($event);
        } elseif ($event instanceof ManuscriptRejected) {
            $this->handleManuscriptRejected($event);
        } elseif ($event instanceof PaymentSuccessful) {
            $this->handlePaymentSuccessful($event);
        } elseif ($event instanceof ProjectStageUpdated) {
            $this->handleProjectStageUpdated($event);
        }
    }

    private function handleProspectSubmitted($event)
    {
        try {
            // Author Acknowledgment
            Mail::to($event->prospect->email)->send(new AuthorAcknowledgment($event->prospect));
            
            // Internal Alert: Acquisitions Team & Admins
            $recipients = $this->emailsForRoles(['acquisition_admin', 'acquisitions', 'admin']);
            
            if ($recipients->isNotEmpty()) {
                Mail::to($recipients)->send(new \App\Mail\NewProspectAlert($event->prospect));
            }
        } catch (\Exception $e) {
            Log::error('Prospect Notification Failed: ' . $e->getMessage());
        }
    }

    private function handleManuscriptAccepted($event)
    {
        try {
            $prospect = $event->prospect;

            if ($prospect->isTraditional()) {
                $accountData = $this->userService->ensureAuthorAccountForProspect($prospect);
                $user = $accountData['user'];
                $password = $accountData['password'];

                // For Traditional Publishing: 100% house-funded
                // Create or retrieve project in editing stage
                $project = Project::firstOrCreate(
                    ['prospect_id' => $prospect->id],
                    [
                        'payment_reference' => 'TRADITIONAL-100-FUNDED',
                        'status' => 'editing',
                    ]
                );

                // Auto-generate publishing contract if not generated
                $contract = $prospect->contracts()->where('contract_type', 'publishing')->latest()->first();
                if (!$contract) {
                    try {
                        $contract = $this->contractService->generateContract($project);
                    } catch (\Exception $e) {
                        Log::error('Traditional contract generation failed: ' . $e->getMessage());
                    }
                }

                $prospect->update(['status' => 'contract_pending']);

                // Send Traditional Acceptance Email with portal credentials and contract link
                Mail::to($prospect->email)->send(
                    new TraditionalManuscriptAcceptedMail($prospect, $user, $password, $contract)
                );
            }
        } catch (\Exception $e) {
            Log::error('Manuscript Accepted Notification Failed: ' . $e->getMessage());
        }
    }

    private function handleInvoiceGenerated($event)
    {
        try {
            $prospect = $event->invoice->prospect;
            $accountData = $this->userService->ensureAuthorAccountForProspect($prospect);

            Mail::to($prospect->email)->send(
                new ManuscriptAcceptedMail($event->invoice, $accountData['user'], $accountData['password'])
            );
        } catch (\Exception $e) {
            Log::error('Acceptance (N-04) Email Failed: ' . $e->getMessage());
        }
    }

    private function handleManuscriptRejected($event)
    {
        try {
            Mail::to($event->prospect->email)->send(new ManuscriptRejectedMail($event->prospect));
        } catch (\Exception $e) {
            Log::error('Rejection Email Failed: ' . $e->getMessage());
        }
    }

    private function handlePaymentSuccessful($event)
    {
        try {
            $prospect = $event->invoice->prospect;
            $accountData = $this->userService->ensureAuthorAccountForProspect($prospect);
            $user = $accountData['user'];
            $newAccount = $accountData['is_new'];
            $randomPassword = $accountData['password'];

            // 1. Notify Author of Payment Success (N-05)
            if ($event->paymentType === 'balance') {
                Mail::to($prospect->email)->send(new \App\Mail\BalancePaymentSuccessfulMail($event->invoice));
            } else {
                Mail::to($prospect->email)->send(new PaymentSuccessfulMail($event->invoice));
            }

            // Fallback: If credentials were not previously dispatched, send credentials
            if ($newAccount && $randomPassword) {
                Mail::to($prospect->email)->send(new AuthorAccountCreated($user, $randomPassword));
            }

            // 2. Notify Finance/Management (N-06)
            $financeRecipients = $this->emailsForRoles(['finance', 'admin']);
            if ($financeRecipients->isNotEmpty()) {
                Mail::to($financeRecipients)->send(new \App\Mail\PaymentReceiptAlert($event->invoice));
            }

            // 3. Notify Editorial Team (N-07)
            $editorialRecipients = $this->emailsForRoles(['editorial', 'admin']);
            if ($editorialRecipients->isNotEmpty()) {
                Mail::to($editorialRecipients)->send(new \App\Mail\NewProjectAlert($event->invoice));
            }

        } catch (\Exception $e) {
            Log::error('Payment Success Internal Notifications Failed: ' . $e->getMessage());
        }
    }

    private function handleProjectStageUpdated($event)
    {
        try {
            // 1. Notify Author
            Mail::to($event->project->prospect->email)->send(new ProjectStatusUpdated($event->project, $event->stage));

            // 2. Route Internal Alert (N-08 to N-12)
            $targetRole = match($event->stage) {
                'editing', 'formatting' => 'editorial',
                'book_cover_isbn'       => 'design',
                'printing', 'distribution', 'sales_promotion' => 'print_distribution',
                default                 => 'admin',
            };

            // Fetch recipients for the specific role + always include admin
            $rolesToNotify = [$targetRole, 'admin'];
            $recipients = $this->emailsForRoles($rolesToNotify);

            if ($recipients->isNotEmpty()) {
                Mail::to($recipients)->send(new \App\Mail\DevelopmentStageAlert($event->project, $event->stage));
            }

        } catch (\Exception $e) {
            Log::error('Pipeline Internal Alert Failed: ' . $e->getMessage());
        }
    }

    private function emailsForRoles(array $roles): \Illuminate\Support\Collection
    {
        return User::whereHas('roles', fn ($q) => $q->whereIn('name', $roles))
            ->pluck('email')
            ->filter()
            ->unique()
            ->values();
    }
}
