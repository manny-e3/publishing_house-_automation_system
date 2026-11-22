<?php

namespace Tests\Feature;

use App\Models\Prospect;
use App\Models\User;
use App\Models\PhysicalInventory;
use App\Enums\WorkflowStatus;
use App\Enums\PublishingModel;
use App\Enums\DistributionChannel;
use App\Mail\ChannelLiveAuthorNotification;
use App\Mail\ChannelLiveMarketingAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DistributionDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'marketing', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'production', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'author_agent', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'prospect', 'guard_name' => 'web']);
    }

    public function test_distribution_dashboard_renders_with_tabbed_tables(): void
    {
        $admin = User::factory()->create(['email' => 'admin_dist@griotshybrid.com']);
        $admin->assignRole('admin');
        $this->actingAs($admin);

        $prospect = Prospect::create([
            'book_title' => 'The African Horizon',
            'name' => 'Chinua Okeke',
            'email' => 'chinua@example.com',
            'phone_number' => '+2348011223344',
            'genre' => 'Fiction',
            'stage_of_manuscript' => 'completed',
            'agreement_name' => 'Chinua Okeke',
            'number_of_words' => 60000,
            'determined_model' => PublishingModel::HybridOsisi->value,
            'status' => WorkflowStatus::ReadyForPrint->value,
            'metadata_file' => ['isbn' => '978-978-1234-56-7'],
        ]);

        PhysicalInventory::create([
            'prospect_id' => $prospect->id,
            'format' => 'paperback',
            'warehouse_location' => 'Lagos Central Hub',
            'quantity_ordered' => 500,
            'quantity_in_stock' => 15, // Below threshold -> low stock alert
            'reorder_threshold' => 20,
        ]);

        $response = $this->get(route('dashboard.distribution.index'));

        $response->assertStatus(200);

        // Assert tabs navigation
        $response->assertSee('href="#tab-syndication"', false);
        $response->assertSee('href="#tab-warehouse-inventory"', false);
        $response->assertSee('Multi-Channel Syndication &amp; Release Validation', false);
        $response->assertSee('Physical Warehouse Inventory Ledger', false);

        // Assert Log Warehouse Stock modal trigger
        $response->assertSee('data-bs-target="#modalAddInventory"', false);
        $response->assertSee('id="modalAddInventory"', false);

        // Assert tab panes
        $response->assertSee('id="tab-syndication"', false);
        $response->assertSee('id="tab-warehouse-inventory"', false);

        // Assert data inside tabs
        $response->assertSee('The African Horizon');
        $response->assertSee('Chinua Okeke');
        $response->assertSee('Lagos Central Hub');
        $response->assertSee('Low Stock');
    }

    public function test_channel_activation_dispatches_alerts_to_author_and_marketing(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['email' => 'admin_act@griotshybrid.com']);
        $admin->assignRole('admin');

        $marketing = User::factory()->create(['email' => 'marketing@griotshybrid.com']);
        $marketing->assignRole('marketing');

        $this->actingAs($admin);

        $prospect = Prospect::create([
            'book_title' => 'Echoes of the Niger',
            'name' => 'Amina Bello',
            'email' => 'amina@example.com',
            'phone_number' => '+2348099887766',
            'genre' => 'Memoir',
            'stage_of_manuscript' => 'completed',
            'agreement_name' => 'Amina Bello',
            'number_of_words' => 45000,
            'determined_model' => PublishingModel::HybridOsisi->value,
            'status' => WorkflowStatus::ReadyForPrint->value,
            'amazon_kdp_ready_url' => 'https://storage.griotshybrid.com/kdp/package.zip',
        ]);

        $response = $this->post(route('dashboard.distribution.channel.update', $prospect->id), [
            'channel' => DistributionChannel::AmazonKdp->value,
            'is_live' => '1',
            'storefront_url' => 'https://amazon.com/dp/B0EXAMPLE',
        ]);

        $response->assertSessionHas('success');

        // Verify Author received celebration email
        Mail::assertSent(ChannelLiveAuthorNotification::class, function ($mail) use ($prospect) {
            return $mail->hasTo('amina@example.com')
                && $mail->prospect->id === $prospect->id
                && $mail->storefrontUrl === 'https://amazon.com/dp/B0EXAMPLE';
        });

        // Verify Marketing received distribution alert
        Mail::assertSent(ChannelLiveMarketingAlert::class, function ($mail) use ($prospect) {
            return $mail->hasTo('marketing@griotshybrid.com')
                && $mail->prospect->id === $prospect->id;
        });

        // Verify database ChannelListing record
        $this->assertDatabaseHas('channel_listings', [
            'prospect_id' => $prospect->id,
            'channel' => 'amazon_kdp',
            'is_live' => 1,
            'storefront_url' => 'https://amazon.com/dp/B0EXAMPLE',
        ]);
    }

    public function test_warehouse_inventory_can_be_logged_via_master_modal(): void
    {
        $admin = User::factory()->create(['email' => 'admin_wh@griotshybrid.com']);
        $admin->assignRole('admin');
        $this->actingAs($admin);

        $prospect = Prospect::create([
            'book_title' => 'Savannah Dreams',
            'name' => 'Kofi Mensah',
            'email' => 'kofi@example.com',
            'phone_number' => '+2348055443322',
            'genre' => 'Fiction',
            'stage_of_manuscript' => 'completed',
            'agreement_name' => 'Kofi Mensah',
            'number_of_words' => 50000,
            'determined_model' => PublishingModel::HybridOsisi->value,
            'status' => WorkflowStatus::ReadyForPrint->value,
        ]);

        $response = $this->post(route('dashboard.distribution.inventory.store'), [
            'prospect_id' => $prospect->id,
            'format' => 'paperback',
            'warehouse_location' => 'Lagos Central Depot - Shelf B4',
            'quantity_ordered' => 1000,
            'quantity_in_stock' => 1000,
            'reorder_threshold' => 25,
        ]);

        $response->assertRedirect(route('dashboard.distribution.index') . '#tab-warehouse-inventory');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('physical_inventory', [
            'prospect_id' => $prospect->id,
            'format' => 'paperback',
            'warehouse_location' => 'Lagos Central Depot - Shelf B4',
            'quantity_ordered' => 1000,
            'quantity_in_stock' => 1000,
            'reorder_threshold' => 25,
        ]);
    }
}
