<?php

namespace Database\Seeders;

use App\Models\WorkflowChecklistItem;
use App\Services\WorkflowChecklistService;
use Illuminate\Database\Seeder;

class WorkflowChecklistSeeder extends Seeder
{
    public function run(): void
    {
        $order = 1;
        foreach (WorkflowChecklistService::ACQUISITION_TASKS as $key => $label) {
            WorkflowChecklistItem::firstOrCreate(
                ['stage' => 'acquisition', 'key' => $key],
                [
                    'label' => $label,
                    'description' => null,
                    'sort_order' => $order++,
                    'is_active' => true,
                ]
            );
        }

        $order = 1;
        foreach (WorkflowChecklistService::EDITORIAL_TASKS as $key => $label) {
            WorkflowChecklistItem::firstOrCreate(
                ['stage' => 'editorial', 'key' => $key],
                [
                    'label' => $label,
                    'description' => null,
                    'sort_order' => $order++,
                    'is_active' => true,
                ]
            );
        }
    }
}

