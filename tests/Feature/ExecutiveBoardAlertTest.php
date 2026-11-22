<?php

namespace Tests\Feature;

use App\Models\Prospect;
use App\Models\User;
use App\Enums\PublishingModel;
use App\Enums\WorkflowStatus;
use App\Mail\ExecutiveBoardAlertMail;
use App\Services\WorkflowChecklistService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExecutiveBoardAlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_executive_alert_mail_is_dispatched_when_osisi_manuscript_is_rated_excellent(): void
    {
        Mail::fake();

        // Ensure roles exist
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'acquisitions', 'guard_name' => 'web']);

        $admin = User::firstOrCreate(
            ['email' => 'admin_test_exec@griotslounge.ca'],
            ['name' => 'Admin Test Exec', 'password' => bcrypt('password123')]
        );
        $admin->assignRole('admin');
        $this->actingAs($admin);

        $acquisitions = User::firstOrCreate(
            ['email' => 'acq_test_exec@griotslounge.ca'],
            ['name' => 'Acquisitions Test Exec', 'password' => bcrypt('password123')]
        );
        $acquisitions->assignRole('acquisitions');

        $prospect = Prospect::create([
            'book_title' => 'Voices from the River Niger',
            'name' => 'Chinonso Okafor',
            'email' => 'chinonso@example.com',
            'phone_number' => '+2348011223344',
            'genre' => 'Historical Fiction',
            'stage_of_manuscript' => 'completed',
            'agreement_name' => 'Chinonso Okafor',
            'number_of_words' => 75000,
            'determined_model' => PublishingModel::HybridOsisi->value,
            'status' => WorkflowStatus::InEditing->value,
            'estimated_cost' => 450000.00,
            'total_calculated_fee' => 450000.00,
        ]);

        $service = app(WorkflowChecklistService::class);
        $service->updateRating($prospect, 'excellent', 'Masterful storytelling with vivid prose and deep emotional resonance.');

        Mail::assertSent(ExecutiveBoardAlertMail::class, function ($mail) use ($admin, $acquisitions, $prospect) {
            $hasAdmin = $mail->hasTo($admin->email);
            $hasAcq = $mail->hasTo($acquisitions->email);
            $hasCorrectProspect = $mail->prospect->id === $prospect->id;
            $hasNotes = str_contains($mail->notes, 'Masterful storytelling');

            return ($hasAdmin || $hasAcq) && $hasCorrectProspect && $hasNotes;
        });

        $this->assertTrue($prospect->fresh()->metadata_file['recommended_for_traditional']);
    }

    public function test_executive_alert_mail_renders_without_blade_errors(): void
    {
        $prospect = new Prospect([
            'id' => 9999,
            'book_title' => 'The Whispering Calabash',
            'name' => 'Amara Nnadi',
            'email' => 'amara@example.com',
            'genre' => 'Folklore',
            'number_of_words' => 50000,
            'determined_model' => PublishingModel::HybridOsisi->value,
        ]);

        $mail = new ExecutiveBoardAlertMail($prospect, 'Exceptional prose craft and cultural significance.');
        $rendered = $mail->render();

        $this->assertStringContainsString('The Whispering Calabash', $rendered);
        $this->assertStringContainsString('Amara Nnadi', $rendered);
        $this->assertStringContainsString('⭐ EXCELLENT', $rendered);
        $this->assertStringContainsString('Exceptional prose craft and cultural significance.', $rendered);
        $this->assertStringContainsString('GRIOTS HYBRID', $rendered);
    }

    public function test_non_osisi_or_non_excellent_rating_does_not_dispatch_executive_mail(): void
    {
        Mail::fake();

        $user = User::factory()->create();
        $this->actingAs($user);

        $prospect = Prospect::create([
            'book_title' => 'Standard Project',
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone_number' => '+2348000000000',
            'genre' => 'Memoir',
            'stage_of_manuscript' => 'completed',
            'agreement_name' => 'John Doe',
            'number_of_words' => 30000,
            'determined_model' => PublishingModel::HybridOsisi->value,
            'status' => WorkflowStatus::InEditing->value,
        ]);

        $service = app(WorkflowChecklistService::class);
        $service->updateRating($prospect, 'promising', 'Good potential but needs edits.');

        Mail::assertNotSent(ExecutiveBoardAlertMail::class);
    }
}
