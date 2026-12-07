<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Announcement extends Model
{
    public const SCOPE_GLOBAL = 'global';
    public const SCOPE_TARGETED = 'targeted';

    protected $fillable = [
        'title',
        'body',
        'scope',
        'label',
        'is_active',
        'expires_at',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'expires_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function riskUnits(): BelongsToMany
    {
        return $this->belongsToMany(RiskUnit::class, 'announcement_risk_unit');
    }

    public function scopeActiveForUser(Builder $query, User $user): Builder
    {
        $query->where('is_active', true)
            ->where(function (Builder $q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            });

        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('scope', self::SCOPE_GLOBAL);
            if ($user->risk_unit_id) {
                $q->orWhere(function (Builder $sub) use ($user) {
                    $sub->where('scope', self::SCOPE_TARGETED)
                        ->whereHas('riskUnits', fn (Builder $ru) => $ru->where('risk_units.id', $user->risk_unit_id));
                });
            }
        });
    }
}
