<?php

namespace Tests\Feature;

use App\Models\Prospect;
use App\Models\User;
use App\Enums\PublishingModel;
use App\Enums\WorkflowStatus;
use App\Enums\DesignStatus;
use App\Mail\ProductionReadyAuthorMail;
use App\Mail\ProductionReadyInternalAlert;
use App\Services\WorkflowChecklistService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductionHandoverAlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_completed_dispatches_author_and_internal_handover_alerts(): void
    {
        Mail::fake();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'print_distribution', 'guard_name' => 'web']);

        $admin = User::firstOrCreate(
            ['email' => 'admin_handover@griotslounge.ca'],
            ['name' => 'Admin Handover', 'password' => bcrypt('password123')]
        );
        $admin->assignRole('admin');

        $printHead = User::firstOrCreate(
            ['email' => 'print_handover@griotslounge.ca'],
            ['name' => 'Print Head', 'password' => bcrypt('password123')]
        );
        $printHead->assignRole('print_distribution');

        $this->actingAs($admin);

        $prospect = Prospect::create([
            'book_title' => 'Echoes of the Savannah',
            'name' => 'Tariq Al-Mansoor',
            'email' => 'tariq@example.com',
            'phone_number' => '+2348033445566',
            'genre' => 'Literary Fiction',
            'stage_of_manuscript' => 'completed',
            'agreement_name' => 'Tariq Al-Mansoor',
            'number_of_words' => 88000,
            'determined_model' => PublishingModel::HybridOsisi->value,
            'status' => WorkflowStatus::InDesign->value,
            'design_phase' => DesignStatus::InProgress->value,
        ]);

        $service = app(WorkflowChecklistService::class);
        $service->handleProductionCompleted($prospect);

        // 1. Verify Author received ProductionReadyAuthorMail
        Mail::assertSent(ProductionReadyAuthorMail::class, function ($mail) use ($prospect) {
            return $mail->hasTo('tariq@example.com') && $mail->prospect->id === $prospect->id;
        });

        // 2. Verify Internal Team received ProductionReadyInternalAlert
        Mail::assertSent(ProductionReadyInternalAlert::class, function ($mail) use ($admin, $printHead, $prospect) {
            $hasAdmin = $mail->hasTo($admin->email);
            $hasPrint = $mail->hasTo($printHead->email);
            $hasCorrectProspect = $mail->prospect->id === $prospect->id;

            return ($hasAdmin || $hasPrint) && $hasCorrectProspect;
        });

        // 3. Verify metadata recorded alert timestamp
        $this->assertNotNull($prospect->fresh()->metadata_file['production_ready_alert_sent']);

        // 4. Verify duplicate prevention
        Mail::fake();
        $service->handleProductionCompleted($prospect->fresh());
        Mail::assertNothingSent();
    }

    public function test_production_mailables_render_cleanly_with_griots_lounge_branding(): void
    {
        $prospect = new Prospect([
            'id' => 777,
            'book_title' => 'The Calabash Weaver',
            'name' => 'Nnedi Okoye',
            'email' => 'nnedi@example.com',
            'genre' => 'Contemporary African Fiction',
            'number_of_words' => 64000,
            'determined_model' => PublishingModel::Traditional->value,
        ]);

        // Render author email
        $authorMail = new ProductionReadyAuthorMail($prospect);
        $authorHtml = $authorMail->render();

        $this->assertStringContainsString('The Calabash Weaver', $authorHtml);
        $this->assertStringContainsString('Nnedi Okoye', $authorHtml);
        $this->assertStringContainsString('GRIOTS HYBRID', $authorHtml);
        $this->assertStringContainsString('Printing & Distribution', $authorHtml);

        // Render internal email
        $internalMail = new ProductionReadyInternalAlert($prospect);
        $internalHtml = $internalMail->render();

        $this->assertStringContainsString('The Calabash Weaver', $internalHtml);
        $this->assertStringContainsString('Nnedi Okoye', $internalHtml);
        $this->assertStringContainsString('GRIOTS HYBRID', $internalHtml);
        $this->assertStringContainsString('Print & Distribution Handover Alert', $internalHtml);
    }
}
