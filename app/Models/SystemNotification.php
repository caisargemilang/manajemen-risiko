<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemNotification extends Model
{
    protected $fillable = [
        'recipient_user_id',
        'recipient_risk_unit_id',
        'for_admin',
        'is_broadcast',
        'sender_id',
        'risk_id',
        'type',
        'requires_action',
        'title',
        'message',
        'action_url',
        'read_at',
        'resolved_at',
    ];

    protected $casts = [
        'for_admin' => 'boolean',
        'is_broadcast' => 'boolean',
        'requires_action' => 'boolean',
        'read_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipientUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }

    public function recipientRiskUnit(): BelongsTo
    {
        return $this->belongsTo(RiskUnit::class, 'recipient_risk_unit_id');
    }

    public function risk(): BelongsTo
    {
        return $this->belongsTo(Risk::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query->where(function (Builder $q) use ($user) {
                $q->where('for_admin', true)->orWhere('recipient_user_id', $user->id);
            });
        }

        return $query->where('for_admin', false)->where(function (Builder $q) use ($user) {
            $q->where('recipient_user_id', $user->id);
            if ($user->risk_unit_id) {
                $q->orWhere('recipient_risk_unit_id', $user->risk_unit_id);
            }
        });
    }

    /**
     * Lonceng notifikasi hanya menampilkan:
     * 1. Notifikasi membutuhkan aksi (requires_action = true) yang belum diselesaikan (resolved_at IS NULL).
     * 2. Notifikasi informasi (requires_action = false) yang belum diklik/dibaca (read_at IS NULL).
     */
    public function scopeActiveInBell(Builder $query, User $user): Builder
    {
        return $query->visibleTo($user)->where(function (Builder $q) {
            $q->where(function (Builder $act) {
                $act->where('requires_action', true)->whereNull('resolved_at');
            })->orWhere(function (Builder $info) {
                $info->where('requires_action', false)->whereNull('read_at');
            });
        });
    }

    public static function resolveAdminActionsForRisk(int $riskId): void
    {
        self::where('for_admin', true)
            ->where('risk_id', $riskId)
            ->where('requires_action', true)
            ->whereNull('resolved_at')
            ->update([
                'resolved_at' => now(),
                'read_at' => now(),
            ]);
    }

    public static function resolveUnitActionsForRisk(int $riskId): void
    {
        self::where('for_admin', false)
            ->where('risk_id', $riskId)
            ->where('requires_action', true)
            ->whereNull('resolved_at')
            ->update([
                'resolved_at' => now(),
                'read_at' => now(),
            ]);
    }
}
