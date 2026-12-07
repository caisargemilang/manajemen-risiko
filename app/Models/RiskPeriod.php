<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RiskPeriod extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';

    public const PHASE_PLANNING = 'planning';
    public const PHASE_MONITORING = 'monitoring';

    protected $fillable = [
        'year',
        'name',
        'status',
        'active_phase',
        'active_quarter',
        'is_active',
        'planning_deadline',
        'monitoring_deadline',
        'notes',
    ];

    protected $casts = [
        'year' => 'integer',
        'active_quarter' => 'integer',
        'is_active' => 'boolean',
        'planning_deadline' => 'datetime',
        'monitoring_deadline' => 'datetime',
    ];

    public function risks(): HasMany
    {
        return $this->hasMany(Risk::class);
    }

    public function unlockRequests(): HasMany
    {
        return $this->hasMany(UnlockRequest::class);
    }

    public static function current(): self
    {
        $active = self::query()->where('is_active', true)->orderByDesc('year')->first()
            ?? self::query()->orderByDesc('year')->first();

        if ($active) {
            return $active;
        }

        return self::create([
            'year' => (int) date('Y'),
            'name' => 'Periode Tahun Anggaran ' . date('Y'),
            'status' => self::STATUS_OPEN,
            'active_phase' => self::PHASE_PLANNING,
            'active_quarter' => 1,
            'is_active' => true,
        ]);
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function isPlanningDeadlinePassed(): bool
    {
        return $this->planning_deadline !== null && now()->gt($this->planning_deadline);
    }

    public function isMonitoringDeadlinePassed(): bool
    {
        return $this->monitoring_deadline !== null && now()->gt($this->monitoring_deadline);
    }

    public function hasActiveUnlockForUnit(?int $riskUnitId, string $phase): bool
    {
        if (! $riskUnitId) {
            return false;
        }

        return $this->unlockRequests()
            ->where('risk_unit_id', $riskUnitId)
            ->where('phase', $phase)
            ->where('status', UnlockRequest::STATUS_APPROVED)
            ->where(function ($q) {
                $q->whereNull('unlocked_until')->orWhere('unlocked_until', '>=', now());
            })
            ->exists();
    }

    public function canEditPlanning(?int $riskUnitId = null): bool
    {
        if (! $this->isOpen()) {
            return false;
        }

        if ($this->hasActiveUnlockForUnit($riskUnitId, self::PHASE_PLANNING)) {
            return true;
        }

        if ($this->active_phase !== self::PHASE_PLANNING) {
            return false;
        }

        return ! $this->isPlanningDeadlinePassed();
    }

    public function canEditMonitoring(?int $riskUnitId = null): bool
    {
        if (! $this->isOpen()) {
            return false;
        }

        if ($this->hasActiveUnlockForUnit($riskUnitId, self::PHASE_MONITORING)) {
            return true;
        }

        if ($this->active_phase !== self::PHASE_MONITORING) {
            return false;
        }

        return ! $this->isMonitoringDeadlinePassed();
    }

    public function phaseLabel(): string
    {
        return $this->active_phase === self::PHASE_MONITORING
            ? 'Fase Monitoring Triwulan ' . $this->active_quarter . ' (Tahap 6 Aktif, Tahap 1 s/d 5 Read-Only)'
            : 'Fase Perencanaan Awal Tahun (Tahap 1 s/d 5 Aktif)';
    }
}
