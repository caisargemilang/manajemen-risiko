<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class AdminActivityLog extends Model
{
    protected $fillable = [
        'risk_unit_id',
        'actor_id',
        'actor_role',
        'entity_type',
        'entity_code',
        'action',
        'status_label',
        'note',
        'changed_fields',
    ];

    protected $casts = [
        'changed_fields' => 'array',
    ];

    public function riskUnit(): BelongsTo
    {
        return $this->belongsTo(RiskUnit::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public static function record(
        string $action,
        string $entityType,
        ?string $entityCode = null,
        ?string $note = null,
        ?int $riskUnitId = null,
        ?string $statusLabel = null,
        array $changedFields = [],
        ?User $actor = null
    ): void {
        if (! Schema::hasTable('admin_activity_logs')) {
            return;
        }

        $resolvedActor = $actor ?? auth()->user();

        static::create([
            'risk_unit_id' => $riskUnitId,
            'actor_id' => $resolvedActor?->id,
            'actor_role' => $resolvedActor?->isAdmin() ? 'admin' : 'unit',
            'entity_type' => $entityType,
            'entity_code' => $entityCode,
            'action' => $action,
            'status_label' => $statusLabel,
            'note' => $note,
            'changed_fields' => $changedFields,
        ]);
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            'category_created' => 'Kategori Risiko Ditambahkan',
            'category_updated' => 'Kategori Risiko Diperbarui',
            'category_deleted' => 'Kategori Risiko Dihapus Permanen',
            'objective_created' => 'Master Sasaran Ditambahkan',
            'objective_updated' => 'Master Sasaran Diperbarui',
            'objective_deleted' => 'Master Sasaran Dihapus Permanen',
            'unit_created' => 'Unit Kerja Ditambahkan',
            'unit_updated' => 'Unit Kerja Diperbarui',
            'unit_deleted' => 'Unit Kerja Dihapus Permanen',
            'period_created' => 'Periode Tahun Dibuka',
            'period_updated' => 'Pengaturan Periode Diperbarui',
            'period_toggled' => 'Status Sesi Periode Diubah',
            'period_deleted' => 'Periode Kosong Dihapus Permanen',
            'unlock_reviewed' => 'Permohonan Buka Kunci Ditinjau',
            'announcement_created' => 'Pengumuman / Post Diterbitkan',
            'announcement_toggled' => 'Status Pengumuman Diubah',
            'announcement_deleted' => 'Pengumuman Dihapus Permanen',
            'account_created' => 'Akun Unit Kerja Dibuat',
            'account_updated' => 'Tautan Unit Akun Diperbarui',
            'password_reset' => 'Kata Sandi Akun Unit Diatur Ulang',
            'maintenance_updated' => 'Status Mode Maintenance Diubah',
            'risk_deleted' => 'Entri Risiko Dihapus oleh Unit',
            'notification_sent' => 'Notifikasi Admin Dikirim',
            'notification_deleted' => 'Notifikasi Dihapus oleh Admin',
            default => ucfirst(str_replace('_', ' ', $this->action)),
        };
    }
}
