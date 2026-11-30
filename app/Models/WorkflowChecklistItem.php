<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkflowChecklistItem extends Model
{
    protected $fillable = [
        'stage',
        'key',
        'label',
        'description',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function scopeForStage($query, string $stage)
    {
        return $query->where('stage', $stage)
                     ->orderBy('sort_order')
                     ->orderBy('id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}

