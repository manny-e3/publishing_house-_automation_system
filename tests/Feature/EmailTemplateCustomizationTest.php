<?php

namespace Tests\Feature;

use App\Mail\AuthorAcknowledgment;
use App\Mail\ChannelLiveAuthorNotification;
use App\Models\EmailTemplate;
use App\Models\Prospect;
use App\Models\User;
use App\Enums\PublishingModel;
use App\Enums\WorkflowStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EmailTemplateCustomizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
    }

    public function test_admin_can_add_edit_and_delete_email_templates_with_default_fallback(): void
    {
        $admin = User::factory()->create(['email' => 'admin_tpl@griotshybrid.com']);
        $admin->assignRole('admin');
        $this->actingAs($admin);

        // 1. Admin views templates page
        $indexResponse = $this->get(route('admin.settings.templates'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('System Emails Using Default Template');
        $indexResponse->assertSee('channel_live_author');

        // 2. Admin adds a custom template for channel_live_author
        $storeResponse = $this->post(route('admin.settings.templates.store'), [
            'key' => 'channel_live_author',
            'name' => 'Book Live Custom',
            'subject' => 'CUSTOM SUBJECT: {book_title} is on {channel_name}',
            'body' => '<p>Custom hello {author_name}, your book {book_title} is live at {storefront_url}!</p>',
            'placeholders' => 'author_name, book_title, channel_name, storefront_url',
        ]);
        $storeResponse->assertSessionHas('success');

        $template = EmailTemplate::where('key', 'channel_live_author')->first();
        $this->assertNotNull($template);

        $prospect = Prospect::create([
            'book_title' => 'Golden Sunset',
            'name' => 'Adaeze Okafor',
            'email' => 'adaeze@example.com',
            'phone_number' => '+2348011223344',
            'genre' => 'Fiction',
            'stage_of_manuscript' => 'completed',
            'agreement_name' => 'Adaeze Okafor',
            'number_of_words' => 45000,
            'determined_model' => PublishingModel::HybridOsisi->value,
            'status' => WorkflowStatus::Published->value,
        ]);

        // 3. Mailable renders custom subject and body when template exists
        $mailable = new ChannelLiveAuthorNotification($prospect, 'Amazon KDP', 'https://amazon.com/dp/B0123');
        $mailable->assertHasSubject('CUSTOM SUBJECT: Golden Sunset is on Amazon KDP');
        $mailable->assertSeeInHtml('Custom hello Adaeze Okafor, your book Golden Sunset is live at https://amazon.com/dp/B0123!');

        // 4. Admin edits the template
        $updateResponse = $this->post(route('admin.settings.templates.update', $template->id), [
            'name' => 'Book Live Updated',
            'subject' => 'UPDATED SUBJECT: {book_title}',
            'body' => '<p>Updated body for {author_name}</p>',
            'placeholders' => 'author_name, book_title',
        ]);
        $updateResponse->assertSessionHas('success');

        $updatedMailable = new ChannelLiveAuthorNotification($prospect, 'Selar', 'https://selar.co/p/123');
        $updatedMailable->assertHasSubject('UPDATED SUBJECT: Golden Sunset');
        $updatedMailable->assertSeeInHtml('Updated body for Adaeze Okafor');

        // 5. Admin deletes the template -> Mailable automatically falls back to default
        $deleteResponse = $this->delete(route('admin.settings.templates.destroy', $template->id));
        $deleteResponse->assertSessionHas('success');
        $this->assertDatabaseMissing('email_templates', ['key' => 'channel_live_author']);

        $fallbackMailable = new ChannelLiveAuthorNotification($prospect, 'Amazon KDP', 'https://amazon.com/dp/B0123');
        $fallbackMailable->assertHasSubject('🎉 Congratulations! "Golden Sunset" is now LIVE on Amazon KDP');
        $fallbackMailable->assertSeeInHtml('Congratulations, Adaeze Okafor!');
    }

    public function test_author_acknowledgment_supports_custom_template_and_default_fallback(): void
    {
        $prospect = Prospect::create([
            'book_title' => 'River of Dreams',
            'name' => 'Tunde Bakare',
            'email' => 'tunde@example.com',
            'phone_number' => '+2348099887766',
            'genre' => 'Poetry',
            'stage_of_manuscript' => 'completed',
            'agreement_name' => 'Tunde Bakare',
            'number_of_words' => 25000,
            'determined_model' => PublishingModel::Traditional->value,
            'status' => WorkflowStatus::Submitted->value,
        ]);

        // Without custom template -> default view
        $defaultMail = new AuthorAcknowledgment($prospect);
        $defaultMail->assertHasSubject('Manuscript Excerpt Received: River of Dreams — Griots Hybrid');

        // With custom template -> custom subject & body
        EmailTemplate::create([
            'key' => 'prospect_submitted',
            'name' => 'Manuscript Enquiry Received',
            'subject' => 'Custom Ack: {book_title}',
            'body' => '<p>Hi {author_name}, we got {book_title} ({word_count} words).</p>',
            'placeholders' => ['author_name', 'book_title', 'word_count'],
        ]);

        $customMail = new AuthorAcknowledgment($prospect);
        $customMail->assertHasSubject('Custom Ack: River of Dreams');
        $customMail->assertSeeInHtml('Hi Tunde Bakare, we got River of Dreams (25,000 words).');
    }
}

