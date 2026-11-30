<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ReviewCriterion;
use App\Services\SettingsService;

class SettingsController extends Controller
{
    protected $settingsService;

    public function __construct(SettingsService $settingsService)
    {
        $this->settingsService = $settingsService;
    }

    // Pricing Matrix
    public function pricingIndex()
    {
        $rates = $this->settingsService->getPricingRates();
        return view('admin.settings.pricing', compact('rates'));
    }

    public function pricingUpdate(Request $request)
    {
        $data = $request->validate([
            'rates.*' => 'required|numeric|min:0'
        ]);

        $this->settingsService->updatePricingRates($data['rates']);

        return back()->with('success', 'Pricing matrix updated successfully.');
    }

    // Review Criteria & Workflow Checklists (Unified Tabbed View)
    public function criteriaIndex()
    {
        $criteria = $this->settingsService->getReviewCriteria();
        $acquisitionItems = \App\Models\WorkflowChecklistItem::forStage('acquisition')->get();
        $editorialItems = \App\Models\WorkflowChecklistItem::forStage('editorial')->get();
        $activeTab = request('tab', 'criteria');

        return view('admin.settings.criteria', compact('criteria', 'acquisitionItems', 'editorialItems', 'activeTab'));
    }

    public function criteriaStore(Request $request)
    {
        $data = $request->validate([
            'label' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_active' => 'boolean'
        ]);

        if (!$request->has('is_active')) {
            $data['is_active'] = 1;
        }

        $this->settingsService->createReviewCriterion($data);

        return back()->with('success', 'Review criterion added successfully.');
    }

    public function criteriaUpdate(Request $request, ReviewCriterion $criterion)
    {
        $data = $request->validate([
            'label' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_active' => 'boolean'
        ]);

        if (!$request->has('is_active')) {
            $data['is_active'] = 0;
        }

        $this->settingsService->updateReviewCriterion($criterion, $data);

        return back()->with('success', 'Review criterion updated successfully.');
    }

    public function criteriaDelete(ReviewCriterion $criterion)
    {
        $this->settingsService->deleteReviewCriterion($criterion);
        return back()->with('success', 'Review criterion removed.');
    }

    // Global Settings
    public function globalIndex()
    {
        $settings = $this->settingsService->getGlobalSettings();
        return view('admin.settings.global', compact('settings'));
    }

    public function globalUpdate(Request $request)
    {
        $data = $request->except('_token');

        $this->settingsService->updateGlobalSettings($data);

        return back()->with('success', 'System settings updated successfully.');
    }

    // Email Templates
    public function templatesIndex()
    {
        $templates = \App\Models\EmailTemplate::orderBy('name')->get();
        $systemRegistry = \App\Models\EmailTemplate::systemRegistry();
        $existingKeys = $templates->pluck('key')->toArray();

        $uncustomizedDefaults = collect($systemRegistry)
            ->reject(fn ($item, $key) => in_array($key, $existingKeys, true))
            ->all();

        return view('admin.settings.templates', compact('templates', 'systemRegistry', 'uncustomizedDefaults'));
    }

    public function templatesStore(Request $request)
    {
        $data = $request->validate([
            'key' => 'required|string|max:100|alpha_dash|unique:email_templates,key',
            'name' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
            'placeholders' => 'nullable|string',
        ]);

        $placeholders = $this->parsePlaceholders($data['placeholders'] ?? '');
        if (empty($placeholders)) {
            $registry = \App\Models\EmailTemplate::systemRegistry();
            if (isset($registry[$data['key']]['placeholders'])) {
                $placeholders = $registry[$data['key']]['placeholders'];
            }
        }

        \App\Models\EmailTemplate::create([
            'key' => $data['key'],
            'name' => $data['name'],
            'subject' => $data['subject'],
            'body' => $data['body'],
            'placeholders' => $placeholders,
        ]);

        return back()->with('success', 'Email template "' . $data['name'] . '" created successfully.');
    }

    public function templatesUpdate(Request $request, \App\Models\EmailTemplate $template)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
            'placeholders' => 'nullable|string',
        ]);

        $updateData = [
            'name' => $data['name'],
            'subject' => $data['subject'],
            'body' => $data['body'],
        ];

        if (array_key_exists('placeholders', $data) && $data['placeholders'] !== null) {
            $updateData['placeholders'] = $this->parsePlaceholders($data['placeholders']);
        }

        $template->update($updateData);

        return back()->with('success', 'Email template updated successfully.');
    }

    public function templatesDestroy(\App\Models\EmailTemplate $template)
    {
        $name = $template->name;
        $isSystem = array_key_exists($template->key, \App\Models\EmailTemplate::systemRegistry());
        $template->delete();

        $message = $isSystem
            ? "Custom template \"{$name}\" deleted. Outgoing emails for this trigger have reverted to the system default."
            : "Email template \"{$name}\" deleted successfully.";

        return back()->with('success', $message);
    }

    protected function parsePlaceholders(?string $raw): array
    {
        if (empty(trim((string) $raw))) {
            return [];
        }

        return collect(explode(',', $raw))
            ->map(fn ($p) => trim(str_replace(['{', '}'], '', $p)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    // Workflow Checklists (Acquisition & Editorial Gates) - renders unified tabbed view
    public function checklistsIndex()
    {
        $criteria = $this->settingsService->getReviewCriteria();
        $acquisitionItems = \App\Models\WorkflowChecklistItem::forStage('acquisition')->get();
        $editorialItems = \App\Models\WorkflowChecklistItem::forStage('editorial')->get();
        $activeTab = request('tab', 'acquisition');

        return view('admin.settings.criteria', compact('criteria', 'acquisitionItems', 'editorialItems', 'activeTab'));
    }

    public function checklistsStore(Request $request)
    {
        $data = $request->validate([
            'stage' => 'required|in:acquisition,editorial',
            'label' => 'required|string|max:255',
            'key' => 'nullable|string|max:100|alpha_dash',
            'description' => 'nullable|string',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $key = !empty($data['key'])
            ? \Illuminate\Support\Str::slug($data['key'], '_')
            : \Illuminate\Support\Str::slug($data['label'], '_');

        // Ensure unique key within the stage
        $baseKey = $key ?: 'task';
        $counter = 1;
        while (\App\Models\WorkflowChecklistItem::where('stage', $data['stage'])->where('key', $key)->exists()) {
            $key = $baseKey . '_' . $counter++;
        }

        $nextOrder = (\App\Models\WorkflowChecklistItem::where('stage', $data['stage'])->max('sort_order') ?? 0) + 1;

        \App\Models\WorkflowChecklistItem::create([
            'stage' => $data['stage'],
            'key' => $key,
            'label' => $data['label'],
            'description' => $data['description'] ?? null,
            'sort_order' => $data['sort_order'] ?? $nextOrder,
            'is_active' => $request->has('is_active') ? (bool) $request->is_active : true,
        ]);

        return redirect(route('admin.settings.criteria') . '#tab-' . $data['stage'])
            ->with('success', 'Checklist gate "' . $data['label'] . '" added successfully.');
    }

    public function checklistsUpdate(Request $request, \App\Models\WorkflowChecklistItem $item)
    {
        $data = $request->validate([
            'label' => 'required|string|max:255',
            'description' => 'nullable|string',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $item->update([
            'label' => $data['label'],
            'description' => $data['description'] ?? null,
            'sort_order' => $data['sort_order'] ?? $item->sort_order,
            'is_active' => $request->has('is_active'),
        ]);

        return redirect(route('admin.settings.criteria') . '#tab-' . $item->stage)
            ->with('success', 'Checklist gate updated successfully.');
    }

    public function checklistsDelete(\App\Models\WorkflowChecklistItem $item)
    {
        $stage = $item->stage;
        $item->delete();
        return redirect(route('admin.settings.criteria') . '#tab-' . $stage)
            ->with('success', 'Checklist gate removed.');
    }
}
