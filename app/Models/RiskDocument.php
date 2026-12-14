<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiskDocument extends Model
{
    protected $fillable = [
        'risk_id',
        'uploaded_by',
        'label',
        'file_path',
        'original_name',
        'external_url',
        'file_size',
    ];

    protected $casts = [
        'file_size' => 'integer',
    ];

    public function risk(): BelongsTo
    {
        return $this->belongsTo(Risk::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isLink(): bool
    {
        return ! empty($this->external_url) && empty($this->file_path);
    }

    public function displayName(): string
    {
        if (! empty($this->file_path)) {
            return $this->original_name ?: basename($this->file_path);
        }

        return (string) ($this->external_url ?: $this->label ?: 'Dokumen Pendukung');
    }
}
