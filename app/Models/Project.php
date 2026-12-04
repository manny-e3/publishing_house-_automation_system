<?php

namespace App\Models;

use App\Traits\LogsAudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Project extends Model
{
    use LogsAudit;
    protected $fillable = [
        'prospect_id',
        'status',
        'current_stage',
        'payment_reference',
        'estimated_completion_date'
    ];

    const STAGES = [
        'project_recording' => 'Project Recording',
        'manuscript_review' => 'Manuscript Review',
        'book_cover_isbn' => 'Book Cover / ISBN Application',
        'editing' => 'Book Editing',
        'formatting' => 'Formatting',
        'dummy_review' => 'Dummy Copy Review',
        'printing' => 'Printing',
        'distribution' => 'Distribution',
        'sales_promotion' => 'Sales & Promotion',
        'reviews' => 'Final Reviews'
    ];

    const STAGE_PROGRESS = [
        'project_recording' => 10,
        'manuscript_review' => 20,
        'book_cover_isbn' => 30,
        'editing' => 40,
        'formatting' => 50,
        'dummy_review' => 60,
        'printing' => 75,
        'distribution' => 85,
        'sales_promotion' => 95,
        'reviews' => 100,
    ];

    public function getStageLabelAttribute()
    {
        return self::STAGES[$this->effective_stage] ?? 'Unknown Stage';
    }

    public function getProgressPercentageAttribute()
    {
        return self::STAGE_PROGRESS[$this->effective_stage] ?? 0;
    }

    /**
     * Resolve the project's true stage from both stored current_stage and the linked prospect's live workflow state.
     */
    public function getEffectiveStageAttribute(): string
    {
        $stored = $this->current_stage ?: 'project_recording';
        $derived = $this->deriveStageFromProspect();

        $storedScore = self::STAGE_PROGRESS[$stored] ?? 0;
        $derivedScore = self::STAGE_PROGRESS[$derived] ?? 0;

        return $derivedScore > $storedScore ? $derived : $stored;
    }

    /**
     * Persist the derived stage if the prospect has progressed further than current_stage.
     */
    public function syncStageFromProspect(): void
    {
        $effective = $this->effective_stage;
        if ($this->current_stage !== $effective) {
            $this->update(['current_stage' => $effective]);
        }
    }

    private function deriveStageFromProspect(): string
    {
        $prospect = $this->prospect;
        if (!$prospect) {
            return 'project_recording';
        }

        $status = $prospect->status instanceof \BackedEnum ? $prospect->status->value : (string) $prospect->status;
        $designPhase = $prospect->design_phase instanceof \BackedEnum ? $prospect->design_phase->value : (string) $prospect->design_phase;
        $checklist = is_array($prospect->checklist_progress) ? $prospect->checklist_progress : [];
        $metadata = is_array($prospect->metadata_file) ? $prospect->metadata_file : [];

        if ($status === 'published') {
            return !empty($metadata['distribution_channels']) ? 'sales_promotion' : 'distribution';
        }

        if ($status === 'ready_for_print') {
            return 'printing';
        }

        if (
            in_array($designPhase, ['approved', 'interior_pending_review'], true)
            || !empty($checklist['dummy_copy_editing_1']['completed'])
            || !empty($checklist['dummy_copy_editing_2']['completed'])
            || !empty($checklist['dummy_copy_editing_3']['completed'])
        ) {
            return !empty($checklist['dummy_copy_editing_3']['completed']) ? 'dummy_review' : 'formatting';
        }

        if ($status === 'in_design' || in_array($designPhase, ['in_progress', 'cover_pending_review'], true)) {
            return 'formatting';
        }

        if (
            $status === 'in_editing'
            || !empty($checklist['first_compulsory_editing']['completed'])
            || !empty($checklist['second_compulsory_editing']['completed'])
            || !empty($checklist['professional_proofreading']['completed'])
            || !empty($checklist['author_final_reading']['completed'])
        ) {
            return 'editing';
        }

        if (!empty($metadata['isbn']) || !empty($checklist['application_for_isbn']['completed']) || !empty($checklist['log_acquired_isbn']['completed'])) {
            return 'book_cover_isbn';
        }

        if (
            in_array($status, ['under_review', 'accepted', 'contract_pending', 'project_active'], true)
            || !empty($checklist['basic_content_vetting']['completed'])
            || !empty($checklist['author_background_check']['completed'])
        ) {
            return 'manuscript_review';
        }

        return 'project_recording';
    }


    protected $casts = [
        'estimated_completion_date' => 'date',
    ];

    public function prospect(): BelongsTo
    {
        return $this->belongsTo(Prospect::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class, 'payment_reference', 'payment_reference');
    }

    public function contracts()
    {
        return $this->hasMany(Contract::class);
    }

    public function latestContract()
    {
        return $this->hasOne(Contract::class)->latestOfMany();
    }
}
