<?php

namespace Tests\Feature;

use App\Models\Prospect;
use App\Models\ProspectEvaluation;
use App\Models\ReviewCriterion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EditorialAcquisitionContributionTest extends TestCase
{
    use RefreshDatabase;

    private function createEditorialUser(): User
    {
        $role = Role::firstOrCreate(['name' => 'editorial']);
        $user = User::factory()->create(['name' => 'Editor User', 'email' => 'editor-test@griotshybrid.com']);
        $user->assignRole($role);

        return $user;
    }

    private function createProspect(): Prospect
    {
        return Prospect::create([
            'name' => 'Chinedu Author',
            'email' => 'chinedu@example.com',
            'phone_number' => '08011112222',
            'book_title' => 'Rivers of Gold',
            'genre' => 'Fiction',
            'stage_of_manuscript' => 'Complete Manuscript',
            'number_of_words' => 52000,
            'agreement_name' => 'Chinedu Author',
            'status' => 'submitted',
        ]);
    }

    public function test_editorial_user_can_view_criteria_without_financial_or_isbn_controls(): void
    {
        $editor = $this->createEditorialUser();
        $prospect = $this->createProspect();

        ReviewCriterion::create([
            'label' => 'Grammatical Accuracy',
            'description' => 'Free of major typos.',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($editor)->get(route('dashboard.acquisition.show', $prospect));

        $response->assertStatus(200);
        $response->assertSee('Grammatical Accuracy');
        $response->assertSee('Save Criteria Assessment');
        $response->assertDontSee('Payment Status:');
        $response->assertDontSee('Assign International Standard Book Number');
        $response->assertDontSee('Accept Manuscript');
    }

    public function test_editorial_user_can_save_criteria_evaluation_without_changing_status(): void
    {
        $editor = $this->createEditorialUser();
        $prospect = $this->createProspect();

        $criterion = ReviewCriterion::create([
            'label' => 'Story Originality',
            'description' => 'Fresh narrative perspective.',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($editor)->post(route('dashboard.acquisition.criteria.save', $prospect), [
            'evaluation' => [
                $criterion->id => ['passed' => 'on'],
            ],
            'reviewer_notes' => 'Strong opening chapters.',
        ]);

        $response->assertRedirect();

        $prospect->refresh();
        $this->assertEquals('submitted', $prospect->status);

        $eval = ProspectEvaluation::where('prospect_id', $prospect->id)
            ->where('review_criterion_id', $criterion->id)
            ->first();

        $this->assertNotNull($eval);
        $this->assertTrue((bool) $eval->passed);
        $this->assertEquals('Strong opening chapters.', $eval->notes);
    }

    public function test_editorial_user_is_blocked_from_checklist_toggle_and_isbn_assignment(): void
    {
        $editor = $this->createEditorialUser();
        $prospect = $this->createProspect();

        $this->actingAs($editor)
            ->postJson(route('dashboard.acquisition.task.toggle', $prospect), [
                'task_key' => 'basic_content_vetting',
                'completed' => true,
            ])
            ->assertStatus(403);

        $this->actingAs($editor)
            ->post(route('dashboard.acquisition.isbn.assign', $prospect), [
                'isbn' => '978-978-000-000-1',
            ])
            ->assertStatus(403);
    }
}

