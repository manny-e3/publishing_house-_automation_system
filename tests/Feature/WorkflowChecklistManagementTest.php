<?php

namespace Tests\Feature;

use App\Enums\PublishingModel;
use App\Enums\WorkflowStatus;
use App\Models\Prospect;
use App\Models\User;
use App\Models\WorkflowChecklistItem;
use Database\Seeders\WorkflowChecklistSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WorkflowChecklistManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'acquisitions', 'guard_name' => 'web']);
    }

    public function test_admin_can_manage_workflow_checklist_items_and_acquisition_uses_db(): void
    {
        $this->seed(WorkflowChecklistSeeder::class);

        $admin = User::factory()->create(['email' => 'admin_chk@griotshybrid.com']);
        $admin->assignRole('admin');
        $this->actingAs($admin);

        // 1. View checklists manager
        $indexResponse = $this->get(route('admin.settings.checklists'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Basic Content Vetting');
        $indexResponse->assertSee('1st Compulsory Editing');

        // 2. Add a new Acquisition checklist gate
        $storeResponse = $this->post(route('admin.settings.checklists.store'), [
            'stage' => 'acquisition',
            'label' => 'Plagiarism Screening',
            'description' => 'Verify manuscript originality.',
            'sort_order' => 5,
            'is_active' => 1,
        ]);
        $storeResponse->assertSessionHas('success');

        $newItem = WorkflowChecklistItem::where('stage', 'acquisition')
            ->where('label', 'Plagiarism Screening')
            ->first();
        $this->assertNotNull($newItem);

        // 3. Acquisition Detail page shows 5 Core Gates including the new DB gate
        $prospect = Prospect::create([
            'book_title' => 'Horizon of Light',
            'name' => 'Ngozi Eze',
            'email' => 'ngozi@example.com',
            'phone_number' => '+2348011223344',
            'genre' => 'Fiction',
            'stage_of_manuscript' => 'completed',
            'agreement_name' => 'Ngozi Eze',
            'number_of_words' => 42000,
            'determined_model' => PublishingModel::HybridOsisi->value,
            'status' => WorkflowStatus::Submitted->value,
        ]);

        $detailResponse = $this->get(route('dashboard.acquisition.show', $prospect->id));
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('Acquisition Checklist (5 Core Gates)');
        $detailResponse->assertSee('Plagiarism Screening');

        // 4. Toggle the newly added gate
        $toggleResponse = $this->postJson(route('dashboard.acquisition.task.toggle', $prospect->id), [
            'task_key' => $newItem->key,
            'completed' => true,
        ]);
        $toggleResponse->assertStatus(200);
        $this->assertTrue($prospect->fresh()->checklist_progress[$newItem->key]['completed']);

        // 5. Deactivate the gate via Update -> no longer shown on Acquisition Detail
        $this->patch(route('admin.settings.checklists.update', $newItem->id), [
            'label' => 'Plagiarism Screening Updated',
            'sort_order' => 5,
        ])->assertSessionHas('success');

        $detailAfterDeactivate = $this->get(route('dashboard.acquisition.show', $prospect->id));
        $detailAfterDeactivate->assertSee('Acquisition Checklist (4 Core Gates)');
        $detailAfterDeactivate->assertDontSee('Plagiarism Screening Updated');

        // 6. Delete the gate
        $this->delete(route('admin.settings.checklists.delete', $newItem->id))
             ->assertSessionHas('success');
        $this->assertDatabaseMissing('workflow_checklist_items', ['id' => $newItem->id]);
    }
}

