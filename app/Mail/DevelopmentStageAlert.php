<?php

namespace App\Mail;

use App\Models\Project;
use App\Traits\UsesCustomEmailTemplate;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DevelopmentStageAlert extends Mailable
{
    use SerializesModels, UsesCustomEmailTemplate;

    public $project;
    public $stage;
    public $actionRequired;

    public function __construct(Project $project, $stage)
    {
        $this->project = $project;
        $this->stage = $stage;

        $actions = [
            'editing' => 'Please assign an editor to review this manuscript.',
            'formatting' => 'Internal typesetting and layout verification required.',
            'cover_design' => 'Coordinate with the design team for cover options.',
            'printing' => 'Generate print files and coordinate with suppliers.',
            'distribution' => 'Verify stock delivery to retail channels.',
        ];

        $this->actionRequired = $actions[$stage] ?? 'Please review the project status in the dashboard.';
    }

    protected function getCustomTemplate(): ?array
    {
        return $this->resolveCustomTemplate('development_stage_alert', [
            'book_title' => $this->project->prospect->book_title ?? '',
            'stage' => ucwords(str_replace('_', ' ', $this->stage)),
            'action_required' => $this->actionRequired,
        ]);
    }

    public function envelope(): Envelope
    {
        $custom = $this->getCustomTemplate();

        return new Envelope(
            subject: $custom['subject'] ?? ('PIPELINE ALERT: ' . ucwords(str_replace('_', ' ', $this->stage)) . ' - ' . $this->project->prospect->book_title),
        );
    }

    public function content(): Content
    {
        $custom = $this->getCustomTemplate();
        if ($custom) {
            return new Content(view: 'emails.dynamic', with: ['body' => $custom['body']]);
        }

        return new Content(
            view: 'emails.internal_stage_alert',
        );
    }
}