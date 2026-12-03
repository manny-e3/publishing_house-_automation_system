<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\LogsAudit;

class Contract extends Model
{
    use LogsAudit;

    protected $fillable = [
        'project_id',
        'prospect_id',
        'contract_type',
        'status',
        'signed_at',
        'signature_info',
        'document_path',
    ];

    protected $casts = [
        'signed_at' => 'datetime',
        'signature_info' => 'array',
    ];

    /**
     * Get the prospect associated with the contract.
     */
    public function prospect(): BelongsTo
    {
        return $this->belongsTo(Prospect::class);
    }

    /**
     * Get the project associated with the contract.
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Resolve the imprint name for this contract.
     * Traditional contracts fall under Griots Lounge Imprint; Hybrid contracts fall under Osisi Imprint.
     */
    public function imprintName(): string
    {
        $prospect = $this->prospect ?? $this->project?->prospect;

        if ($prospect && $prospect->determined_model instanceof \App\Enums\PublishingModel) {
            return $prospect->determined_model->imprint();
        }

        if ($prospect && $prospect->determined_model === 'traditional') {
            return \App\Enums\PublishingModel::Traditional->imprint();
        }

        return \App\Enums\PublishingModel::HybridOsisi->imprint();
    }

    /**
     * Resolve the imprint name with its publishing model label.
     */
    public function imprintLabel(): string
    {
        $prospect = $this->prospect ?? $this->project?->prospect;

        if ($prospect && $prospect->determined_model instanceof \App\Enums\PublishingModel) {
            return $prospect->determined_model->imprintWithModel();
        }

        if ($prospect && $prospect->determined_model === 'traditional') {
            return \App\Enums\PublishingModel::Traditional->imprintWithModel();
        }

        return \App\Enums\PublishingModel::HybridOsisi->imprintWithModel();
    }
}
