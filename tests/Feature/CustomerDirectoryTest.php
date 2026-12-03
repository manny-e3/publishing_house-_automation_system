<?php

namespace Tests\Feature;

use App\Mail\UserWelcomeMail;
use App\Models\Prospect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomerDirectoryTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $role = Role::firstOrCreate(['name' => 'admin']);
        $admin = User::factory()->create(['name' => 'Portal Admin', 'email' => 'portal-admin@griotshybrid.com']);
        $admin->assignRole($role);

        return $admin;
    }

    private function createProspect(array $overrides = []): Prospect
    {
        return Prospect::create(array_merge([
            'name' => 'Sample Author',
            'email' => 'sample@example.com',
            'phone_number' => '08010000000',
            'book_title' => 'Sample Book',
            'genre' => 'Fiction',
            'stage_of_manuscript' => 'Complete Manuscript',
            'number_of_words' => 45000,
            'agreement_name' => 'Sample Author',
        ], $overrides));
    }

    public function test_customers_directory_lists_registered_authors_and_unregistered_prospects_excluding_staff(): void
    {
        $admin = $this->createAdmin();

        $editorialRole = Role::firstOrCreate(['name' => 'editorial']);
        $staff = User::factory()->create(['name' => 'Staff Editor', 'email' => 'staff-editor@griotshybrid.com']);
        $staff->assignRole($editorialRole);

        $authorRole = Role::firstOrCreate(['name' => 'author_agent']);
        $author = User::factory()->create(['name' => 'Ada Author', 'email' => 'ada@example.com']);
        $author->assignRole($authorRole);

        $this->createProspect([
            'user_id' => $author->id,
            'name' => 'Ada Author',
            'email' => 'ada@example.com',
            'phone_number' => '08010000001',
            'book_title' => 'Echoes of Lagos',
        ]);

        $this->createProspect([
            'name' => 'Bola Prospect',
            'email' => 'bola@example.com',
            'phone_number' => '08010000002',
            'book_title' => 'Palm Wine Chronicles',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.customers.index'));

        $response->assertStatus(200);
        $response->assertSee('Ada Author');
        $response->assertSee('Echoes of Lagos');
        $response->assertSee('Bola Prospect');
        $response->assertSee('Palm Wine Chronicles');
        $response->assertDontSee('Staff Editor');
    }

    public function test_customers_directory_search_filters_by_name_email_or_book(): void
    {
        $admin = $this->createAdmin();

        $this->createProspect([
            'name' => 'Chidi Writer',
            'email' => 'chidi@example.com',
            'phone_number' => '08010000003',
            'book_title' => 'Sunset Over Enugu',
        ]);

        $this->createProspect([
            'name' => 'Damilola Poet',
            'email' => 'damilola@example.com',
            'phone_number' => '08010000004',
            'book_title' => 'Verses of Ibadan',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.customers.index', ['search' => 'Enugu']));

        $response->assertStatus(200);
        $response->assertSee('Chidi Writer');
        $response->assertDontSee('Damilola Poet');
    }

    public function test_admin_can_provision_account_for_unregistered_prospect(): void
    {
        Mail::fake();
        $admin = $this->createAdmin();
        Role::firstOrCreate(['name' => 'author_agent']);

        $prospect = $this->createProspect([
            'name' => 'Kemi Novelist',
            'email' => 'kemi@example.com',
            'phone_number' => '08010000005',
            'book_title' => 'The Copper Gate',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.customers.provision', $prospect));

        $response->assertRedirect(route('admin.customers.index'));

        $prospect->refresh();
        $this->assertNotNull($prospect->user_id);

        $user = User::find($prospect->user_id);
        $this->assertNotNull($user);
        $this->assertEquals('kemi@example.com', $user->email);
        $this->assertTrue($user->hasRole('author_agent'));

        Mail::assertSent(UserWelcomeMail::class, function ($mail) use ($user) {
            return $mail->hasTo($user->email);
        });
    }
}
