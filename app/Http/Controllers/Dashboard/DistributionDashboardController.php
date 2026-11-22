<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Prospect;
use App\Models\ChannelListing;
use App\Models\PhysicalInventory;
use App\Models\User;
use App\Models\AuditLog;
use App\Enums\DistributionChannel;
use App\Enums\WorkflowStatus;
use App\Mail\ChannelLiveAuthorNotification;
use App\Mail\ChannelLiveMarketingAlert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class DistributionDashboardController extends Controller
{
    public function index(Request $request)
    {
        $query = Prospect::whereIn('status', [
                WorkflowStatus::ReadyForPrint->value,
                WorkflowStatus::Published->value,
                'ready_for_print', 'published', 'in_design'
            ])
            ->with(['channelListings', 'physicalInventory']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('book_title', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Prioritize titles awaiting Gate 4 release validation at the top
        $manuscripts = $query
            ->orderByRaw("CASE WHEN status = 'ready_for_print' THEN 0 WHEN status = 'in_design' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate(20)
            ->withQueryString();

        // Low stock physical inventory records (less than or equal to reorder threshold)
        $lowStockItems = PhysicalInventory::with('prospect')
            ->where('quantity_in_stock', '<=', 20)
            ->get();

        $inventories = PhysicalInventory::with('prospect')->latest()->get();

        // Eligible books for logging warehouse inventory
        $eligibleBooks = Prospect::whereIn('status', [
                WorkflowStatus::ReadyForPrint->value,
                WorkflowStatus::Published->value,
                'ready_for_print', 'published', 'in_design'
            ])
            ->orderBy('book_title')
            ->get();

        $channels = DistributionChannel::cases();

        return view('dashboards.distribution', compact('manuscripts', 'lowStockItems', 'channels', 'inventories', 'eligibleBooks'));
    }

    /**
     * Activate or update a channel listing for a manuscript.
     * Enforces Gate 3: File-to-Channel Access Gate!
     */
    public function updateChannel(Request $request, Prospect $prospect)
    {
        $request->validate([
            'channel' => 'required|string',
            'is_live' => 'required|boolean',
            'listing_url' => 'nullable|url',
            'storefront_url' => 'nullable|url',
            'retail_price' => 'nullable|numeric',
        ]);

        $channelSlug = $request->channel;
        $isLive = $request->boolean('is_live');
        $storefrontUrl = $request->listing_url ?? $request->storefront_url;

        // =========================================================================
        // Gate 3: Channel Listing Gate
        // Cannot activate Selar without verified ePub file
        // Cannot activate Amazon KDP without verified Amazon Ready KDP package
        // =========================================================================
        if ($isLive) {
            if ($channelSlug === DistributionChannel::Selar->value && empty($prospect->epub_file_url)) {
                return redirect()->back()->with('error', 'Gate 3 Access Gate: You cannot activate Selar storefront without a verified ePub file upload.');
            }

            if ($channelSlug === DistributionChannel::AmazonKdp->value && empty($prospect->amazon_kdp_ready_url)) {
                return redirect()->back()->with('error', 'Gate 3 Access Gate: You cannot activate Amazon KDP distribution without a verified Amazon Ready KDP package upload.');
            }
        }

        ChannelListing::updateOrCreate(
            [
                'prospect_id' => $prospect->id,
                'channel' => $channelSlug,
            ],
            [
                'is_live' => $isLive,
                'storefront_url' => $storefrontUrl,
                'verified_by_user_id' => auth()->id(),
                'live_at' => $isLive ? now() : null,
            ]
        );

        AuditLog::record('gate3_channel_updated', $prospect, [
            'channel' => $channelSlug,
            'is_live' => $isLive,
            'book_title' => $prospect->book_title,
            'storefront_url' => $storefrontUrl,
        ]);

        $channelNames = [
            'amazon_kdp' => 'Amazon KDP',
            'selar' => 'Selar Storefront',
            'african_book_collective' => 'African Book Collective (ABC)',
            'ingram_spark' => 'IngramSpark',
        ];
        $formattedChannel = $channelNames[$channelSlug] ?? ucfirst(str_replace('_', ' ', $channelSlug));

        // When a channel is toggled ON (Live), dispatch notifications to Author and Marketing
        if ($isLive) {
            // 1. Author Notification
            if (!empty($prospect->email)) {
                try {
                    Mail::to($prospect->email)
                        ->send(new ChannelLiveAuthorNotification($prospect, $formattedChannel, $storefrontUrl));
                } catch (\Throwable $e) {
                    Log::warning("ChannelLiveAuthorNotification failed for {$prospect->email}: " . $e->getMessage());
                }
            }

            // 2. Marketing & Sales Team Alert
            try {
                $marketingUsers = User::role(['marketing', 'admin'])->get();
                if ($marketingUsers->isNotEmpty()) {
                    foreach ($marketingUsers as $marketer) {
                        if (!empty($marketer->email)) {
                            Mail::to($marketer->email)
                                ->send(new ChannelLiveMarketingAlert($prospect, $formattedChannel, $storefrontUrl, auth()->user()));
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("ChannelLiveMarketingAlert failed: " . $e->getMessage());
            }
        }

        $actionWord = $isLive ? 'activated as LIVE' : 'deactivated';
        return redirect()->back()->with('success', "Channel {$formattedChannel} {$actionWord} successfully for {$prospect->book_title}. Notifications dispatched.");
    }

    /**
     * Log new physical warehouse inventory from the master Tab 2 modal
     */
    public function storeInventory(Request $request)
    {
        $request->validate([
            'prospect_id' => 'required|exists:prospects,id',
            'format' => 'required|string|in:paperback,hardcover',
            'quantity_ordered' => 'required|integer|min:1',
            'quantity_in_stock' => 'required|integer|min:0',
            'warehouse_location' => 'required|string|max:150',
            'reorder_threshold' => 'nullable|integer|min:1',
        ]);

        $prospect = Prospect::findOrFail($request->prospect_id);
        $format = $request->input('format', 'paperback');

        PhysicalInventory::updateOrCreate(
            [
                'prospect_id' => $prospect->id,
                'format' => $format,
            ],
            [
                'quantity_ordered' => $request->quantity_ordered,
                'quantity_in_stock' => $request->quantity_in_stock,
                'warehouse_location' => $request->warehouse_location,
                'reorder_threshold' => $request->input('reorder_threshold', 20),
            ]
        );

        AuditLog::record('warehouse_inventory_logged', $prospect, [
            'format' => $format,
            'quantity_in_stock' => $request->quantity_in_stock,
            'warehouse_location' => $request->warehouse_location,
        ]);

        return redirect(route('dashboard.distribution.index') . '#tab-warehouse-inventory')
            ->with('success', "Warehouse batch recorded for {$prospect->book_title} (" . ucfirst($format) . "): {$request->quantity_in_stock} copies stored at {$request->warehouse_location}.");
    }

    /**
     * Record or update physical inventory for a specific manuscript
     */
    public function addInventory(Request $request, Prospect $prospect)
    {
        $request->validate([
            'format' => 'nullable|string|in:paperback,hardcover',
            'quantity_ordered' => 'required|integer|min:1',
            'quantity_in_stock' => 'required|integer|min:0',
            'warehouse_location' => 'required|string|max:150',
            'reorder_threshold' => 'nullable|integer|min:1',
        ]);

        $format = $request->input('format', 'paperback');

        PhysicalInventory::updateOrCreate(
            [
                'prospect_id' => $prospect->id,
                'format' => $format,
            ],
            [
                'quantity_ordered' => $request->quantity_ordered,
                'quantity_in_stock' => $request->quantity_in_stock,
                'warehouse_location' => $request->warehouse_location,
                'reorder_threshold' => $request->input('reorder_threshold', 20),
            ]
        );

        AuditLog::record('warehouse_inventory_updated', $prospect, [
            'format' => $format,
            'quantity_in_stock' => $request->quantity_in_stock,
            'warehouse_location' => $request->warehouse_location,
        ]);

        return redirect(route('dashboard.distribution.index') . '#tab-warehouse-inventory')
            ->with('success', "Inventory for {$prospect->book_title} (" . ucfirst($format) . ") updated: {$request->quantity_in_stock} copies in stock.");
    }

    /**
     * Release validation toggle: Marks global release validation, clearing Gate 4
     * for Author Portal Digital Bookshelf downloads.
     */
    public function releaseValidation(Request $request, Prospect $prospect)
    {
        $metadata = $prospect->metadata_file ?? [];
        $validated = $request->boolean('validated', true);

        $metadata['distribution_validated'] = $validated;
        $metadata['distribution_validated_at'] = $validated ? now()->toIso8601String() : null;
        $metadata['distribution_validated_by'] = auth()->id();

        if ($validated) {
            $prospect->status = WorkflowStatus::Published->value;
        }

        $prospect->metadata_file = $metadata;
        $prospect->save();

        \App\Models\AuditLog::record($validated ? 'gate4_distribution_release_validated' : 'gate4_distribution_release_revoked', $prospect, [
            'book_title' => $prospect->book_title,
            'validated' => $validated,
            'author_id' => $prospect->user_id,
        ]);

        $statusText = $validated ? 'validated and unlocked for Author downloads (Gate 4 Cleared)' : 'locked';
        return redirect()->back()->with('success', "Global release for {$prospect->book_title} has been {$statusText}.");
    }
}

