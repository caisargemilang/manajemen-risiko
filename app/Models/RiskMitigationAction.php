<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiskMitigationAction extends Model
{
    protected $fillable = [
        'risk_id',
        'sort_order',
        'description',
        'pic',
        'target_months',
        'actual_months',
        'status',
        'realization_pct',
        'monitoring_note',
        'evidence_path',
        'evidence_original_name',
        'evidence_url',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'target_months' => 'array',
        'actual_months' => 'array',
        'realization_pct' => 'integer',
    ];

    public function risk(): BelongsTo
    {
        return $this->belongsTo(Risk::class);
    }
}
