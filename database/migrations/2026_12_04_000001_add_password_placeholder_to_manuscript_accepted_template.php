<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('email_templates')) {
            return;
        }

        $template = DB::table('email_templates')->where('key', 'manuscript_accepted')->first();

        if ($template && !str_contains((string) $template->body, '{password}')) {
            $updatedBody = str_replace(
                '(Email: {user_email})',
                '(Email: {user_email}, Password: {password})',
                (string) $template->body
            );

            if ($updatedBody === $template->body) {
                $updatedBody .= '<p><strong>Temporary Password:</strong> {password}</p>';
            }

            DB::table('email_templates')
                ->where('id', $template->id)
                ->update([
                    'body' => $updatedBody,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Non-destructive: keep {password} placeholder in template body.
    }
};

