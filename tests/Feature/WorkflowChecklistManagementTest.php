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

    public function test_admin_can_manage_workflow_checklist_items_and_isbn_unlocks_only_after_payment(): void
    {
        $this->seed(WorkflowChecklistSeeder::class);

        $admin = User::factory()->create(['email' => 'admin_chk@griotshybrid.com']);
        $admin->assignRole('admin');
        $this->actingAs($admin);

        // 1. View unified Criteria & Checklists manager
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

        // 3. Unpaid prospect: ISBN gates are hidden; unified Acquisitions Review & Checklist (3 Core Gates) shown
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
            'payment_status' => 'unpaid',
        ]);

        $detailResponse = $this->get(route('dashboard.acquisition.show', $prospect->id));
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('Acquisition Checklist (3 Core Gates)');
        $detailResponse->assertSee('Plagiarism Screening');
        $detailResponse->assertSee('Acquisitions Review &amp; Decision', false);
        $detailResponse->assertSee('ISBN Gates Locked:');
        $detailResponse->assertDontSee('id="unified_task_application_for_isbn"', false);

        // Admin prospect show also renders the unified card
        $adminShow = $this->get(route('admin.prospects.show', $prospect->id));
        $adminShow->assertStatus(200);
        $adminShow->assertSee('Acquisition Checklist (3 Core Gates)');
        $adminShow->assertSee('Acquisitions Review &amp; Decision', false);

        // Cannot toggle ISBN task or assign ISBN while unpaid
        $this->postJson(route('dashboard.acquisition.task.toggle', $prospect->id), [
            'task_key' => 'application_for_isbn',
            'completed' => true,
        ])->assertStatus(400);

        $this->post(route('dashboard.acquisition.isbn.assign', $prospect->id), [
            'isbn' => '978-978-000-111-2',
        ])->assertSessionHas('error');

        // 4. Toggle the newly added vetting gate
        $toggleResponse = $this->postJson(route('dashboard.acquisition.task.toggle', $prospect->id), [
            'task_key' => $newItem->key,
            'completed' => true,
        ]);
        $toggleResponse->assertStatus(200);
        $this->assertTrue($prospect->fresh()->checklist_progress[$newItem->key]['completed']);

        // 5. Deactivate & delete the custom gate -> back to 2 Core Gates before payment
        $this->patch(route('admin.settings.checklists.update', $newItem->id), [
            'label' => 'Plagiarism Screening Updated',
            'sort_order' => 5,
        ])->assertSessionHas('success');

        $detailAfterDeactivate = $this->get(route('dashboard.acquisition.show', $prospect->id));
        $detailAfterDeactivate->assertSee('Acquisition Checklist (2 Core Gates)');
        $detailAfterDeactivate->assertDontSee('Plagiarism Screening Updated');

        $this->delete(route('admin.settings.checklists.delete', $newItem->id))
             ->assertSessionHas('success');
        $this->assertDatabaseMissing('workflow_checklist_items', ['id' => $newItem->id]);

        // 6. Once author makes payment -> ISBN gates (4 Core Gates) and ISBN assignment unlock!
        $prospect->update(['payment_status' => 'paid']);

        $paidDetail = $this->get(route('dashboard.acquisition.show', $prospect->id));
        $paidDetail->assertStatus(200);
        $paidDetail->assertSee('Acquisition Checklist (4 Core Gates)');
        $paidDetail->assertSee('Application for ISBN');
        $paidDetail->assertSee('Log Acquired ISBN into Metadata Registry');

        $this->post(route('dashboard.acquisition.isbn.assign', $prospect->id), [
            'isbn' => '978-978-000-111-2',
        ])->assertSessionHas('success');

        $prospect->refresh();
        $this->assertEquals('978-978-000-111-2', $prospect->metadata_file['isbn']);
        $this->assertTrue($prospect->checklist_progress['application_for_isbn']['completed']);
        $this->assertTrue($prospect->checklist_progress['log_acquired_isbn']['completed']);
    }
}
