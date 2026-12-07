<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnlockRequest extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'risk_period_id',
        'risk_unit_id',
        'user_id',
        'risk_id',
        'phase',
        'reason',
        'status',
        'admin_note',
        'unlocked_until',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'unlocked_until' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function riskPeriod(): BelongsTo
    {
        return $this->belongsTo(RiskPeriod::class);
    }

    public function riskUnit(): BelongsTo
    {
        return $this->belongsTo(RiskUnit::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function risk(): BelongsTo
    {
        return $this->belongsTo(Risk::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
