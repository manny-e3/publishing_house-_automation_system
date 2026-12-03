<?php

namespace Tests\Feature;

use App\Enums\PublishingModel;
use App\Enums\WorkflowStatus;
use App\Models\AuditLog;
use App\Models\Prospect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SecureManuscriptViewerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'acquisitions', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'editorial', 'guard_name' => 'web']);
    }

    public function test_staff_can_open_watermarked_viewer_but_cannot_download_raw_until_admin_unlocks(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('manuscripts/sample_book.pdf', '%PDF-1.4 fake pdf content');

        $acqUser = User::factory()->create(['email' => 'acq@griotshybrid.com', 'name' => 'Acq Officer']);
        $acqUser->assignRole('acquisitions');

        $admin = User::factory()->create(['email' => 'admin_sec@griotshybrid.com', 'name' => 'Chief Admin']);
        $admin->assignRole('admin');

        $prospect = Prospect::create([
            'book_title' => 'Protected Manuscript',
            'name' => 'Wole Adeyemi',
            'email' => 'wole@example.com',
            'phone_number' => '+2348011223344',
            'genre' => 'Fiction',
            'stage_of_manuscript' => 'completed',
            'agreement_name' => 'Wole Adeyemi',
            'number_of_words' => 45000,
            'determined_model' => PublishingModel::HybridOsisi->value,
            'status' => WorkflowStatus::Submitted->value,
            'manuscript_file_path' => 'manuscripts/sample_book.pdf',
        ]);

        // 1. Acquisitions staff opens Secure In-Portal Reader -> 200 OK with watermark & audit log
        $this->actingAs($acqUser);
        $viewerRes = $this->get(route('manuscripts.viewer', $prospect->id));
        $viewerRes->assertStatus(200);
        $viewerRes->assertSee('Protected In-Portal Reader');
        $viewerRes->assertSee('Acq Officer (acq@griotshybrid.com)');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'manuscript_viewed_in_portal',
            'model_id' => $prospect->id,
            'user_id' => $acqUser->id,
        ]);

        // 2. Acquisitions staff can stream inline for PDF.js
        $streamRes = $this->get(route('manuscripts.stream', $prospect->id));
        $streamRes->assertStatus(200);
        $this->assertStringContainsString('inline;', $streamRes->headers->get('Content-Disposition'));

        // 3. Acquisitions staff is BLOCKED (403) from raw download by default
        $downloadRes = $this->get(route('dashboard.acquisition.download_manuscript', $prospect->id));
        $downloadRes->assertStatus(403);

        // 4. Non-admin cannot toggle download lock (403)
        $this->post(route('manuscripts.toggle_download', $prospect->id), ['allow' => '1'])
             ->assertStatus(403);

        // 5. Admin unlocks staff raw download
        $this->actingAs($admin);
        $this->post(route('manuscripts.toggle_download', $prospect->id), ['allow' => '1'])
             ->assertSessionHas('success');

        $prospect->refresh();
        $this->assertTrue($prospect->metadata_file['allow_staff_raw_download']);

        // 6. Now Acquisitions staff CAN download raw manuscript
        $this->actingAs($acqUser);
        $this->get(route('dashboard.acquisition.download_manuscript', $prospect->id))
             ->assertStatus(200);

        // 7. Admin re-locks staff raw download -> Acquisitions staff is blocked again
        $this->actingAs($admin);
        $this->post(route('manuscripts.toggle_download', $prospect->id), ['allow' => '0'])
             ->assertSessionHas('success');

        $this->actingAs($acqUser);
        $this->get(route('dashboard.acquisition.download_manuscript', $prospect->id))
             ->assertStatus(403);
    }
}

