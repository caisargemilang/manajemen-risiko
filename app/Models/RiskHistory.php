<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiskHistory extends Model
{
    public const ACTION_DRAFT_SAVED = 'draft_saved';
    public const ACTION_SUBMITTED = 'submitted';
    public const ACTION_REVISED_BY_UNIT = 'revised_by_unit';
    public const ACTION_MONITORING_UPDATED = 'monitoring_updated';
    public const ACTION_EVIDENCE_UPLOADED = 'evidence_uploaded';
    public const ACTION_APPROVED = 'approved';
    public const ACTION_REVISION_REQUESTED = 'revision_requested';
    public const ACTION_REJECTED = 'rejected';
    public const ACTION_UNLOCKED = 'unlocked';

    protected $fillable = [
        'risk_id',
        'risk_unit_id',
        'actor_id',
        'actor_role',
        'action',
        'review_status',
        'note',
        'changed_fields',
    ];

    protected $casts = [
        'changed_fields' => 'array',
    ];

    public function risk(): BelongsTo
    {
        return $this->belongsTo(Risk::class);
    }

    public function riskUnit(): BelongsTo
    {
        return $this->belongsTo(RiskUnit::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            self::ACTION_DRAFT_SAVED => 'Disimpan sebagai Draf oleh Unit',
            self::ACTION_SUBMITTED => 'Dikirim ke Admin oleh Unit',
            self::ACTION_REVISED_BY_UNIT => 'Revisi Dikirim Ulang oleh Unit',
            self::ACTION_MONITORING_UPDATED => 'Pembaruan Monitoring & Realisasi',
            self::ACTION_EVIDENCE_UPLOADED => 'Unggah Dokumen Evidence',
            self::ACTION_APPROVED => 'Sudah Sesuai (Validasi Admin)',
            self::ACTION_REVISION_REQUESTED => 'Dikembalikan untuk Revisi oleh Admin',
            self::ACTION_REJECTED => 'Ditolak oleh Admin',
            self::ACTION_UNLOCKED => 'Kunci Formulir Dibuka oleh Admin',
            default => ucfirst(str_replace('_', ' ', $this->action)),
        };
    }

    /**
     * Menghitung perbedaan elemen yang baru saja diperbaiki unit secara presisi.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array<int, array{field: string, label: string, before: string, after: string}>
     */
    public static function buildDiff(array $before, array $after): array
    {
        $labels = [
            'ss_code' => 'Kode Sasaran Strategis (SS)',
            'sk_code' => 'Kode Sasaran Kinerja (SK)',
            'objective' => 'Sasaran Kinerja',
            'kpi_indicator' => 'Indikator Kinerja Sasaran (2C)',
            'work_program' => 'Program Kerja RKA (2D)',
            'event' => 'Peristiwa Risiko (3)',
            'risk_category_id' => 'Kategori Risiko (4)',
            'cause' => 'Penyebab Risiko (5)',
            'source' => 'Sumber Risiko (6)',
            'impact_desc' => 'Dampak / Konsekuensi (7)',
            'owner' => 'Pemilik Risiko (8A)',
            'related_unit' => 'Unit Kerja Terkait (8B)',
            'raci_r' => 'RACI - Responsible (R)',
            'raci_a' => 'RACI - Accountable (A)',
            'raci_c' => 'RACI - Consulted (C)',
            'raci_i' => 'RACI - Informed (I)',
            'li' => 'Likelihood Inherent',
            'ii' => 'Impact Inherent',
            'control_availability' => 'Keberadaan Kontrol',
            'control_adequacy' => 'Kecukupan Kontrol',
            'control_execution' => 'Persentase Kontrol Dijalankan (%)',
            'control' => 'Uraian Pengendalian (SOP)',
            'lr' => 'Likelihood Residual',
            'ir' => 'Impact Residual',
            'option' => 'Strategi Risk Treatment',
            'action' => 'Rencana Perlakuan / Tindakan Mitigasi',
            'pic' => 'PIC Pelaksanaan',
            'start_date' => 'Tanggal Mulai Target',
            'due' => 'Tanggal Selesai Target',
            'monitoring_media' => 'Media Pemantauan',
            'monitoring_frequency' => 'Frekuensi Pemantauan',
            'lt' => 'Target Likelihood After Mitigation',
            'it' => 'Target Impact After Mitigation',
            'status' => 'Status Keseluruhan Risiko',
            'realization_pct' => 'Realisasi Mitigasi (%)',
            'monitoring_note' => 'Catatan Evaluasi Monitoring',
            'evidence_original_name' => 'Dokumen Bukti (Evidence)',
            'evidence_url' => 'Tautan Dokumen Bukti (Link)',
        ];

        $changes = [];
        foreach ($labels as $field => $label) {
            $oldVal = self::normalizeValue($before[$field] ?? null);
            $newVal = self::normalizeValue($after[$field] ?? null);
            if ($oldVal !== $newVal) {
                $changes[] = [
                    'field' => $field,
                    'label' => $label,
                    'before' => $oldVal === '' ? '(Kosong)' : $oldVal,
                    'after' => $newVal === '' ? '(Kosong)' : $newVal,
                ];
            }
        }

        return $changes;
    }

    private static function normalizeValue(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('d/m/Y');
        }
        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }
        if (is_array($value)) {
            return implode(', ', array_map('strval', $value));
        }

        return trim((string) ($value ?? ''));
    }
}
