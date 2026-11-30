<?php

namespace App\Traits;

use App\Models\EmailTemplate;

trait UsesCustomEmailTemplate
{
    /**
     * Resolve a customized email template from the database if one exists,
     * replacing {placeholder} tokens with the provided values.
     * Returns null when no custom template exists so the mailable falls back to its default view.
     */
    protected function resolveCustomTemplate(string $key, array $placeholders = []): ?array
    {
        $template = EmailTemplate::where('key', $key)->first();

        if (!$template) {
            return null;
        }

        $search = array_map(fn ($k) => '{' . $k . '}', array_keys($placeholders));
        $replace = array_map(fn ($v) => (string) ($v ?? ''), array_values($placeholders));

        return [
            'subject' => str_replace($search, $replace, $template->subject),
            'body' => str_replace($search, $replace, $template->body),
        ];
    }
}

