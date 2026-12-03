<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\UserWelcomeMail;
use App\Models\AuditLog;
use App\Models\Prospect;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CustomerController extends Controller
{
    private const CUSTOMER_ROLES = ['author_agent', 'prospect', 'author'];

    /**
     * Display the Customers & Authors directory (registered customer accounts + prospects).
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));

        $accountsQuery = User::with(['roles', 'prospects.invoices', 'prospects.project'])
            ->where(function ($query) {
                $query->whereHas('roles', fn ($q) => $q->whereIn('name', self::CUSTOMER_ROLES))
                    ->orWhereHas('prospects');
            })
            ->latest();

        if ($search !== '') {
            $accountsQuery->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('prospects', function ($q) use ($search) {
                        $q->where('book_title', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    });
            });
        }

        $accounts = $accountsQuery->get();

        $existingUserEmails = User::pluck('email')
            ->map(fn ($email) => strtolower((string) $email))
            ->toArray();

        $prospectsQuery = Prospect::with(['invoices', 'project'])
            ->whereNull('user_id')
            ->latest();

        if ($search !== '') {
            $prospectsQuery->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('book_title', 'like', "%{$search}%");
            });
        }

        $unregisteredProspects = $prospectsQuery->get()
            ->filter(fn ($prospect) => !in_array(strtolower((string) $prospect->email), $existingUserEmails, true))
            ->values();

        $directory = $this->buildUnifiedDirectory($accounts, $unregisteredProspects);

        $stats = [
            'total_directory' => $directory->count(),
            'registered_accounts' => $accounts->count(),
            'prospects_only' => $unregisteredProspects->groupBy(fn ($p) => strtolower((string) $p->email))->count(),
            'total_submissions' => Prospect::count(),
        ];

        return view('admin.customers.index', compact(
            'directory',
            'accounts',
            'unregisteredProspects',
            'stats',
            'search'
        ));
    }

    /**
     * Provision or link an author portal account for an unregistered prospect.
     */
    public function provisionAccount(Prospect $prospect, UserService $userService)
    {
        $result = $userService->ensureAuthorAccountForProspect($prospect);
        $user = $result['user'];

        // Link any other unlinked submissions from the same email address.
        Prospect::where('email', $prospect->email)
            ->whereNull('user_id')
            ->update(['user_id' => $user->id]);

        if ($result['is_new'] && !empty($result['password'])) {
            try {
                Mail::to($user->email)->send(new UserWelcomeMail($user, $result['password']));
            } catch (\Throwable $e) {
                Log::warning('Failed to send welcome email after provisioning customer account: ' . $e->getMessage());
            }
        }

        AuditLog::record('customer_account_provisioned', $user, [
            'prospect_id' => $prospect->id,
            'email' => $user->email,
            'is_new' => $result['is_new'],
        ]);

        $message = $result['is_new']
            ? "Author portal account created for {$user->name} ({$user->email})."
            : "Existing account linked to {$prospect->name} ({$user->email}).";

        return redirect()->route('admin.customers.index')->with('success', $message);
    }

    /**
     * Build a deduplicated directory combining registered customer accounts and unregistered prospects.
     */
    private function buildUnifiedDirectory(Collection $accounts, Collection $unregisteredProspects): Collection
    {
        $accountEntries = $accounts->map(function (User $user) {
            $prospects = $user->prospects->sortByDesc('created_at')->values();
            $totalPaid = $prospects->sum(fn ($p) => $p->invoices->where('status', 'paid')->sum('amount'));

            return [
                'type' => 'account',
                'has_account' => true,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $prospects->first()?->phone_number,
                'user' => $user,
                'prospects' => $prospects,
                'latest_prospect' => $prospects->first(),
                'books_count' => $prospects->count(),
                'total_paid' => $totalPaid,
                'roles' => $user->roles->pluck('name')->toArray(),
                'created_at' => $user->created_at,
            ];
        });

        $prospectEntries = $unregisteredProspects
            ->groupBy(fn ($prospect) => strtolower((string) $prospect->email))
            ->map(function (Collection $group) {
                $sorted = $group->sortByDesc('created_at')->values();
                $latest = $sorted->first();
                $totalPaid = $sorted->sum(fn ($p) => $p->invoices->where('status', 'paid')->sum('amount'));

                return [
                    'type' => 'prospect',
                    'has_account' => false,
                    'name' => $latest->name,
                    'email' => $latest->email,
                    'phone' => $latest->phone_number,
                    'user' => null,
                    'prospects' => $sorted,
                    'latest_prospect' => $latest,
                    'books_count' => $sorted->count(),
                    'total_paid' => $totalPaid,
                    'roles' => [],
                    'created_at' => $latest->created_at,
                ];
            })
            ->values();

        return $accountEntries
            ->concat($prospectEntries)
            ->sortByDesc('created_at')
            ->values();
    }
}

