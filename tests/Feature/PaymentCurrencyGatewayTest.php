<?php

namespace Tests\Feature;

use App\Models\Prospect;
use App\Models\Invoice;
use App\Models\User;
use App\Models\PaymentGateway;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PaymentCurrencyGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

        // Seed payment gateways
        PaymentGateway::firstOrCreate(['slug' => 'paystack'], [
            'name' => 'Paystack',
            'is_active' => true,
            'config' => ['secret_key' => 'sk_test_123']
        ]);
        PaymentGateway::firstOrCreate(['slug' => 'stripe'], [
            'name' => 'Stripe',
            'is_active' => true,
            'config' => ['secret_key' => 'sk_test_stripe_123']
        ]);
        PaymentGateway::firstOrCreate(['slug' => 'bank_transfer'], [
            'name' => 'Bank Transfer',
            'is_active' => true,
            'config' => []
        ]);
    }

    public function test_stripe_is_excluded_when_creating_invoice_for_naira_prospect(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);

        $prospect = Prospect::create([
            'book_title' => 'Lagos City Nights',
            'name' => 'Babajide Cole',
            'email' => 'babajide@example.com',
            'phone_number' => '+2348011223344',
            'genre' => 'Urban Fiction',
            'stage_of_manuscript' => 'completed',
            'agreement_name' => 'Babajide Cole',
            'number_of_words' => 45000,
            'payment_merchant' => 'paystack',
            'metadata_file' => ['pricing_quote' => ['currency' => 'NGN']],
            'status' => 'submitted',
            'estimated_cost' => 350000.00,
        ]);

        $response = $this->get(route('admin.invoices.create', ['prospect_id' => $prospect->id]));
        $response->assertStatus(200);
        $response->assertSee('Paystack');
        $response->assertDontSee('value="stripe"', false);
    }

    public function test_paystack_is_excluded_when_creating_invoice_for_usd_prospect(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);

        $prospect = Prospect::create([
            'book_title' => 'Across the Atlantic',
            'name' => 'Sarah Jenkins',
            'email' => 'sarah@example.com',
            'phone_number' => '+14165551234',
            'genre' => 'Memoir',
            'stage_of_manuscript' => 'completed',
            'agreement_name' => 'Sarah Jenkins',
            'number_of_words' => 50000,
            'payment_merchant' => 'stripe',
            'metadata_file' => ['pricing_quote' => ['currency' => 'USD']],
            'status' => 'submitted',
            'estimated_cost' => 1200.00,
        ]);

        $response = $this->get(route('admin.invoices.create', ['prospect_id' => $prospect->id]));
        $response->assertStatus(200);
        $response->assertSee('Stripe');
        $response->assertDontSee('value="paystack"', false);
    }

    public function test_stripe_is_not_displayed_on_checkout_for_naira_invoice(): void
    {
        $prospect = Prospect::create([
            'book_title' => 'Riverside Whispers',
            'name' => 'Emeka Okafor',
            'email' => 'emeka@example.com',
            'phone_number' => '+2348099887766',
            'genre' => 'Fiction',
            'stage_of_manuscript' => 'completed',
            'agreement_name' => 'Emeka Okafor',
            'number_of_words' => 40000,
            'payment_merchant' => 'paystack',
            'metadata_file' => ['pricing_quote' => ['currency' => 'NGN']],
            'status' => 'submitted',
            'estimated_cost' => 280000.00,
        ]);

        $invoice = Invoice::create([
            'prospect_id' => $prospect->id,
            'invoice_number' => 'INV-TEST-NGN',
            'amount' => 280000.00,
            'allowed_gateways' => ['paystack', 'stripe', 'bank_transfer'],
            'min_deposit_percentage' => 40,
            'status' => 'unpaid'
        ]);

        $response = $this->get(route('payments.checkout', ['invoice' => $invoice->id]));
        $response->assertStatus(200);
        $response->assertSee('id="gw_paystack"', false);
        $response->assertDontSee('id="gw_stripe"', false);
    }

    public function test_stripe_rejects_initialization_for_naira_invoice(): void
    {
        $prospect = Prospect::create([
            'book_title' => 'Savannah Sun',
            'name' => 'Zainab Ahmed',
            'email' => 'zainab@example.com',
            'phone_number' => '+2348077665544',
            'genre' => 'Poetry',
            'stage_of_manuscript' => 'completed',
            'agreement_name' => 'Zainab Ahmed',
            'number_of_words' => 20000,
            'payment_merchant' => 'paystack',
            'metadata_file' => ['pricing_quote' => ['currency' => 'NGN']],
            'status' => 'submitted',
            'estimated_cost' => 150000.00,
        ]);

        $invoice = Invoice::create([
            'prospect_id' => $prospect->id,
            'invoice_number' => 'INV-TEST-STRIPE-NGN',
            'amount' => 150000.00,
            'allowed_gateways' => ['stripe'],
            'min_deposit_percentage' => 50,
            'status' => 'unpaid'
        ]);

        $paymentService = app(PaymentService::class);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Stripe cannot process NGN transactions');

        $paymentService->initializePayment($invoice, 'stripe', 75000.00);
    }
}
