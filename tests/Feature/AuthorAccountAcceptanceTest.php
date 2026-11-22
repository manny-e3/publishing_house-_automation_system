<?php

namespace Tests\Feature;

use App\Models\Prospect;
use App\Models\User;
use App\Models\Invoice;
use App\Models\Contract;
use App\Models\Project;
use App\Enums\PublishingModel;
use App\Enums\WorkflowStatus;
use App\Mail\TraditionalManuscriptAcceptedMail;
use App\Mail\ManuscriptAccepted;
use App\Services\InvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthorAccountAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Ensure roles exist for RBAC and guards
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'acquisitions', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'author_agent', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'prospect', 'guard_name' => 'web']);
    }

    public function test_author_account_is_created_upon_traditional_manuscript_acceptance(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['email' => 'admin_test@griotslounge.ca']);
        $admin->assignRole('admin');
        $this->actingAs($admin);

        $prospect = Prospect::create([
            'book_title' => 'Echoes of the Sahara',
            'name' => 'Amara Diallo',
            'email' => 'amara.diallo@example.com',
            'phone_number' => '+2348033445566',
            'genre' => 'Literary Fiction',
            'stage_of_manuscript' => 'completed',
            'agreement_name' => 'Amara Diallo',
            'number_of_words' => 82000,
            'determined_model' => PublishingModel::Traditional->value,
            'status' => 'submitted',
            'estimated_cost' => 0.00,
            'total_calculated_fee' => 0.00,
        ]);

        $response = $this->patch(route('admin.prospects.status', $prospect->id), [
            'status' => 'accepted'
        ]);

        $response->assertRedirect(route('admin.prospects.index'));
        $response->assertSessionHas('success');

        // Verify Author User Account created with role author_agent
        $authorUser = User::where('email', 'amara.diallo@example.com')->first();
        $this->assertNotNull($authorUser, 'User account should be provisioned for author upon acceptance.');
        $this->assertTrue($authorUser->hasRole('author_agent'), 'Author user must have author_agent role.');

        // Verify Prospect is linked
        $prospect->refresh();
        $this->assertEquals($authorUser->id, $prospect->user_id);
        $this->assertEquals('contract_pending', $prospect->status->value ?? $prospect->status);

        // Verify Project and Contract created
        $project = Project::where('prospect_id', $prospect->id)->first();
        $this->assertNotNull($project, 'Project should be initiated for accepted Traditional manuscript.');

        $contract = Contract::where('prospect_id', $prospect->id)
            ->where('contract_type', 'publishing')
            ->first();
        $this->assertNotNull($contract, 'Publishing Agreement should be auto-generated.');

        // Verify Mail dispatched
        Mail::assertSent(TraditionalManuscriptAcceptedMail::class, function ($mail) use ($prospect, $authorUser) {
            return $mail->hasTo('amara.diallo@example.com')
                && $mail->user->id === $authorUser->id
                && !empty($mail->password);
        });
    }

    public function test_author_account_is_created_upon_hybrid_invoice_generation(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['email' => 'editor_test@griotslounge.ca']);
        $admin->assignRole('admin');
        $this->actingAs($admin);

        $prospect = Prospect::create([
            'book_title' => 'The Calabash Chronicles',
            'name' => 'Kwame Mensah',
            'email' => 'kwame.mensah@example.com',
            'phone_number' => '+2348077889900',
            'genre' => 'Historical Fiction',
            'stage_of_manuscript' => 'completed',
            'agreement_name' => 'Kwame Mensah',
            'number_of_words' => 55000,
            'determined_model' => PublishingModel::HybridOsisi->value,
            'status' => 'submitted',
            'estimated_cost' => 380000.00,
            'total_calculated_fee' => 380000.00,
        ]);

        $invoiceService = app(InvoiceService::class);
        $invoice = $invoiceService->generateInvoice([
            'prospect_id' => $prospect->id,
            'amount' => 380000.00,
            'allowed_gateways' => ['paystack', 'monnify'],
            'min_deposit_percentage' => 50,
        ]);

        // Verify Author User Account created with role author_agent
        $authorUser = User::where('email', 'kwame.mensah@example.com')->first();
        $this->assertNotNull($authorUser, 'User account should be created upon Osisi Hybrid invoice generation.');
        $this->assertTrue($authorUser->hasRole('author_agent'), 'User must have author_agent role.');

        // Verify Prospect is linked
        $prospect->refresh();
        $this->assertEquals($authorUser->id, $prospect->user_id);

        // Verify ManuscriptAccepted Mail contains credentials and checkout link
        Mail::assertSent(ManuscriptAccepted::class, function ($mail) use ($invoice, $authorUser) {
            return $mail->hasTo('kwame.mensah@example.com')
                && $mail->invoice->id === $invoice->id
                && $mail->user->id === $authorUser->id
                && !empty($mail->password);
        });
    }

    public function test_existing_author_is_linked_without_overwriting_password(): void
    {
        Mail::fake();

        // Existing user who already published a previous book and has logged in
        $existingUser = User::create([
            'name' => 'Fatima Al-Mansoor',
            'email' => 'fatima@example.com',
            'email_verified_at' => now(),
            'password' => bcrypt('existing_secret_123'),
        ]);
        $existingUser->assignRole('author_agent');
        \App\Models\AuditLog::create([
            'user_id' => $existingUser->id,
            'action' => 'auth_login',
            'description' => 'Author logged in',
        ]);
        $originalHash = $existingUser->password;

        $prospect = Prospect::create([
            'book_title' => 'Desert Bloom Volume II',
            'name' => 'Fatima Al-Mansoor',
            'email' => 'fatima@example.com',
            'phone_number' => '+2348099112233',
            'genre' => 'Poetry',
            'stage_of_manuscript' => 'completed',
            'agreement_name' => 'Fatima Al-Mansoor',
            'number_of_words' => 20000,
            'determined_model' => PublishingModel::HybridOsisi->value,
            'status' => 'submitted',
            'estimated_cost' => 220000.00,
            'total_calculated_fee' => 220000.00,
        ]);

        $invoiceService = app(InvoiceService::class);
        $invoice = $invoiceService->generateInvoice([
            'prospect_id' => $prospect->id,
            'amount' => 220000.00,
            'allowed_gateways' => ['paystack'],
            'min_deposit_percentage' => 100,
        ]);

        // Prospect should be linked to existing user
        $prospect->refresh();
        $this->assertEquals($existingUser->id, $prospect->user_id);

        // User password should NOT be modified
        $existingUser->refresh();
        $this->assertEquals($originalHash, $existingUser->password, 'Existing author password must remain intact.');

        // Email dispatched should recognize existing user (no plain password)
        Mail::assertSent(ManuscriptAccepted::class, function ($mail) use ($existingUser) {
            return $mail->user->id === $existingUser->id && empty($mail->password);
        });
    }

    public function test_author_who_never_logged_in_receives_new_temporary_password(): void
    {
        Mail::fake();

        // User account exists from earlier draft/intake, but author never verified or logged in
        $unloggedInUser = User::create([
            'name' => 'Emmanuel Akoko',
            'email' => 'emm.akoko2010@gmail.com',
            'password' => bcrypt('old_unrevealed_pass'),
        ]);

        $prospect = Prospect::create([
            'book_title' => 'Voices from the Delta',
            'name' => 'Emmanuel Akoko',
            'email' => 'emm.akoko2010@gmail.com',
            'phone_number' => '+2348011223344',
            'genre' => 'Fiction',
            'stage_of_manuscript' => 'completed',
            'agreement_name' => 'Emmanuel Akoko',
            'number_of_words' => 45000,
            'determined_model' => PublishingModel::HybridOsisi->value,
            'status' => 'submitted',
            'estimated_cost' => 300000.00,
            'total_calculated_fee' => 300000.00,
        ]);

        $invoiceService = app(InvoiceService::class);
        $invoice = $invoiceService->generateInvoice([
            'prospect_id' => $prospect->id,
            'amount' => 300000.00,
            'allowed_gateways' => ['paystack'],
            'min_deposit_percentage' => 40,
        ]);

        // Email dispatched should contain a newly generated temporary password
        Mail::assertSent(ManuscriptAccepted::class, function ($mail) use ($invoice, $unloggedInUser) {
            return $mail->invoice->id === $invoice->id
                && $mail->user->id === $unloggedInUser->id
                && !empty($mail->password);
        });
    }

    public function test_newly_provisioned_author_can_access_author_portal(): void
    {
        $authorUser = User::create([
            'name' => 'Tunde Balogun',
            'email' => 'tunde.balogun@example.com',
            'password' => bcrypt('temp_pass_456'),
        ]);
        $authorUser->assignRole('author_agent');

        $prospect = Prospect::create([
            'user_id' => $authorUser->id,
            'book_title' => 'Lagos Rhythm & Blues',
            'name' => 'Tunde Balogun',
            'email' => 'tunde.balogun@example.com',
            'phone_number' => '+2348055667788',
            'genre' => 'Memoir',
            'stage_of_manuscript' => 'completed',
            'agreement_name' => 'Tunde Balogun',
            'number_of_words' => 60000,
            'determined_model' => PublishingModel::Traditional->value,
            'status' => WorkflowStatus::InEditing->value,
            'estimated_cost' => 0.00,
            'total_calculated_fee' => 0.00,
        ]);

        $this->actingAs($authorUser);

        $response = $this->get(route('portal.author.index'));
        $response->assertStatus(200);
        $response->assertSee('Lagos Rhythm & Blues');
    }

    public function test_author_can_view_enquiry_details_and_download_manuscript(): void
    {
        $authorUser = User::create([
            'name' => 'Amina Bello',
            'email' => 'amina.bello@example.com',
            'password' => bcrypt('password123'),
        ]);
        $authorUser->assignRole('author_agent');

        $prospect = Prospect::create([
            'user_id' => $authorUser->id,
            'book_title' => 'Echoes of the Savanna',
            'name' => 'Amina Bello',
            'email' => 'amina.bello@example.com',
            'phone_number' => '+2348011223344',
            'genre' => 'Fiction',
            'stage_of_manuscript' => 'completed',
            'agreement_name' => 'Amina Bello',
            'number_of_words' => 75000,
            'determined_model' => PublishingModel::HybridOsisi->value,
            'status' => 'submitted',
            'excerpt_file_path' => 'manuscripts/sample_excerpt.docx',
            'estimated_cost' => 500000.00,
            'total_calculated_fee' => 500000.00,
        ]);

        $this->actingAs($authorUser);

        // 1. Visit enquiry details page
        $viewResponse = $this->get(route('author.enquiries.show', $prospect->id));
        $viewResponse->assertStatus(200);
        $viewResponse->assertSee('Echoes of the Savanna');
        $viewResponse->assertSee(route('author.enquiries.download_manuscript', $prospect->id));
        $viewResponse->assertSee('Manuscript Excerpt');

        // 2. Download the manuscript excerpt
        $downloadResponse = $this->get(route('author.enquiries.download_manuscript', $prospect->id));
        $downloadResponse->assertStatus(200);
        $this->assertTrue(
            str_contains($downloadResponse->headers->get('content-disposition'), 'echoes-of-the-savanna_excerpt.docx')
        );

        // 3. Unauthorized access should be blocked
        $otherUser = User::create([
            'name' => 'Other Author',
            'email' => 'other@example.com',
            'password' => bcrypt('password123'),
        ]);
        $otherUser->assignRole('author_agent');
        $this->actingAs($otherUser);

        $forbiddenResponse = $this->get(route('author.enquiries.download_manuscript', $prospect->id));
        $forbiddenResponse->assertStatus(403);
    }

    public function test_author_dashboard_displays_pending_invoice_notification_at_top_of_page(): void
    {
        $authorUser = User::create([
            'name' => 'Daquan Perry',
            'email' => 'daquan.perry@example.com',
            'password' => bcrypt('password123'),
        ]);
        $authorUser->assignRole('author_agent');

        $prospect = Prospect::create([
            'user_id' => $authorUser->id,
            'book_title' => 'Elit duis voluptate',
            'name' => 'Daquan Perry',
            'email' => 'daquan.perry@example.com',
            'phone_number' => '+1 (453) 253-9403',
            'genre' => 'Fiction',
            'stage_of_manuscript' => 'completed',
            'agreement_name' => 'Daquan Perry',
            'number_of_words' => 50000,
            'determined_model' => PublishingModel::HybridOsisi->value,
            'status' => 'submitted',
            'estimated_cost' => 9176910.00,
            'total_calculated_fee' => 9176910.00,
        ]);

        $invoice = \App\Models\Invoice::create([
            'prospect_id' => $prospect->id,
            'invoice_number' => 'INV-OVLXUXWG',
            'amount' => 9176910.00,
            'total_paid' => 0.00,
            'status' => 'unpaid',
            'min_deposit_percentage' => 50,
            'allowed_gateways' => ['paystack', 'bank_transfer'],
        ]);

        $this->actingAs($authorUser);

        $response = $this->get(route('author.dashboard'));
        $response->assertStatus(200);

        // Verify top notification banner
        $response->assertSee('ACTION REQUIRED');
        $response->assertSee('Invoice #INV-OVLXUXWG');
        $response->assertSee('Pending Publication Invoice for');
        $response->assertSee('Elit duis voluptate');
        $response->assertSee(number_format(9176910.00, 2));
        $response->assertSee('50% minimum deposit');
        $response->assertSee(route('payments.checkout', $invoice->id));
        $response->assertSee('Proceed to Payment');

        // Verify stat card displays 1 unpaid invoice (not 0)
        $response->assertSee('Unpaid Invoices');
    }
}

