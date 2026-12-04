<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Prospect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProjectProgressTest extends TestCase
{
    use RefreshDatabase;

    private function createProspect(array $overrides = []): Prospect
    {
        return Prospect::create(array_merge([
            'name' => 'Chester Nunez',
            'email' => 'chester@example.com',
            'phone_number' => '08012345678',
            'book_title' => 'Consequat Sit eos',
            'genre' => 'Fiction',
            'stage_of_manuscript' => 'Complete Manuscript',
            'number_of_words' => 42000,
            'agreement_name' => 'Chester Nunez',
            'status' => 'in_editing',
        ], $overrides));
    }

    public function test_project_progress_reflects_live_prospect_workflow_state(): void
    {
        $prospect = $this->createProspect(['status' => 'in_editing']);
        $project = Project::create([
            'prospect_id' => $prospect->id,
            'current_stage' => 'project_recording',
            'status' => 'active',
        ]);

        $this->assertEquals('editing', $project->effective_stage);
        $this->assertEquals(40, $project->progress_percentage);
        $this->assertEquals('Book Editing', $project->stage_label);

        $prospect->update([
            'checklist_progress' => [
                'dummy_copy_editing_3' => ['completed' => true],
            ],
        ]);
        $project->refresh();

        $this->assertEquals('dummy_review', $project->effective_stage);
        $this->assertEquals(60, $project->progress_percentage);

        $prospect->update(['status' => 'ready_for_print']);
        $project->refresh();

        $this->assertEquals('printing', $project->effective_stage);
        $this->assertEquals(75, $project->progress_percentage);

        $prospect->update(['status' => 'published']);
        $project->refresh();

        $this->assertEquals('distribution', $project->effective_stage);
        $this->assertEquals(85, $project->progress_percentage);
    }

    public function test_active_projects_page_renders_effective_progress_instead_of_stale_ten_percent(): void
    {
        $role = Role::firstOrCreate(['name' => 'admin']);
        $admin = User::factory()->create(['email' => 'admin-projects@griotshybrid.com']);
        $admin->assignRole($role);

        $prospect = $this->createProspect(['status' => 'in_editing']);
        Project::create([
            'prospect_id' => $prospect->id,
            'current_stage' => 'project_recording',
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.projects.index'));

        $response->assertStatus(200);
        $response->assertSee('40%');
        $response->assertSee('Book Editing');
        $response->assertDontSee('10%');
    }
}

