<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RiskCategory extends Model
{
    protected $fillable = [
        'code',
        'name',
        'description',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function risks(): HasMany
    {
        return $this->hasMany(Risk::class);
    }

    public function getFullLabelAttribute(): string
    {
        return $this->code . ' - ' . $this->name;
    }
}
