<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\Project;
use App\Models\Prospect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PreApprovalSigningTest extends TestCase
{
    use RefreshDatabase;

    public function test_enquiry_submission_does_not_require_signature_or_create_contract(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Event::fake();

        $response = $this->post(route('enquiry.store'), [
            'publishing_option' => 'hybrid',
            'name' => 'Amaka Okafor',
            'email' => 'amaka@example.com',
            'phone_number' => '+2348012345678',
            'author_location' => 'Lagos, Nigeria',
            'author_bio' => 'Novelist and essayist based in West Africa.',
            'book_title' => 'Tides of Victoria Island',
            'genre' => 'Fiction',
            'synopsis' => 'A sweeping contemporary novel set across Lagos Lagoon.',
            'stage_of_manuscript' => 'Complete Manuscript',
            'number_of_words' => 45000,
            'manuscript_file' => UploadedFile::fake()->create('excerpt.pdf', 100, 'application/pdf'),
            'agreement_terms' => '1',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertDatabaseHas('prospects', [
            'email' => 'amaka@example.com',
            'book_title' => 'Tides of Victoria Island',
        ]);
        $this->assertEquals(0, Contract::count());
    }

    public function test_unapproved_author_cannot_view_or_sign_contract(): void
    {
        $role = Role::firstOrCreate(['name' => 'author_agent']);
        $author = User::factory()->create(['email' => 'unapproved@example.com']);
        $author->assignRole($role);

        $prospect = Prospect::create([
            'user_id' => $author->id,
            'name' => 'Unapproved Author',
            'email' => 'unapproved@example.com',
            'phone_number' => '08011112222',
            'book_title' => 'Draft Manuscript',
            'genre' => 'Fiction',
            'stage_of_manuscript' => 'Draft',
            'number_of_words' => 20000,
            'agreement_name' => 'Unapproved Author',
            'status' => 'submitted',
        ]);

        $project = Project::create([
            'prospect_id' => $prospect->id,
            'status' => 'active',
        ]);

        $contract = Contract::create([
            'project_id' => $project->id,
            'prospect_id' => $prospect->id,
            'contract_type' => 'publishing',
            'status' => 'sent',
            'document_path' => 'contracts/test.pdf',
        ]);

        $this->actingAs($author)
            ->get(route('author.contracts.show', $contract))
            ->assertStatus(403);

        $this->actingAs($author)
            ->post(route('author.contracts.sign', $contract), [
                'name' => 'Unapproved Author',
                'agree' => '1',
            ])
            ->assertStatus(403);
    }

    public function test_approved_author_can_view_and_sign_contract(): void
    {
        $role = Role::firstOrCreate(['name' => 'author_agent']);
        $author = User::factory()->create(['email' => 'approved@example.com']);
        $author->assignRole($role);

        $prospect = Prospect::create([
            'user_id' => $author->id,
            'name' => 'Approved Author',
            'email' => 'approved@example.com',
            'phone_number' => '08011113333',
            'book_title' => 'Approved Manuscript',
            'genre' => 'Fiction',
            'stage_of_manuscript' => 'Complete Manuscript',
            'number_of_words' => 50000,
            'agreement_name' => 'Approved Author',
            'status' => 'contract_pending',
        ]);

        $project = Project::create([
            'prospect_id' => $prospect->id,
            'status' => 'active',
        ]);

        $contract = Contract::create([
            'project_id' => $project->id,
            'prospect_id' => $prospect->id,
            'contract_type' => 'publishing',
            'status' => 'sent',
            'document_path' => 'contracts/test.pdf',
        ]);

        $this->actingAs($author)
            ->get(route('author.contracts.show', $contract))
            ->assertStatus(200);

        $this->actingAs($author)
            ->post(route('author.contracts.sign', $contract), [
                'name' => 'Approved Author',
                'agree' => '1',
            ])
            ->assertRedirect(route('author.dashboard'));

        $contract->refresh();
        $this->assertEquals('signed', $contract->status);
    }
}
