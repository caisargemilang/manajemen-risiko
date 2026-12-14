<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Risk extends Model
{
    protected $guarded = [];

    public const REVIEW_DRAFT = 'Draf';
    public const REVIEW_UNREVIEWED = 'Belum Ditinjau';
    public const REVIEW_PENDING = 'Menunggu Review';
    public const REVIEW_REVISION = 'Perlu Revisi';
    public const REVIEW_APPROVED = 'Disetujui';
    public const REVIEW_REJECTED = 'Ditolak';

    public const PENDING_REVIEW_STATUSES = [
        self::REVIEW_UNREVIEWED,
        self::REVIEW_PENDING,
        self::REVIEW_REVISION,
    ];

    public const STATUS_NOT_STARTED = 'Belum Dilaksanakan';
    public const STATUS_ON_GOING = 'Sedang Dilaksanakan (On Going)';
    public const STATUS_COMPLETED = 'Selesai Dilaksanakan';

    public const EXECUTION_STATUSES = [
        self::STATUS_NOT_STARTED,
        self::STATUS_ON_GOING,
        self::STATUS_COMPLETED,
    ];

    public const CONTROL_AVAILABILITY = [
        'Ada (Formal)',
        'Ada (Informal)',
        'Tidak Ada',
    ];

    public const CONTROL_ADEQUACY = [
        'Memadai',
        'Belum Memadai',
    ];

    // Bagian E.1: 5 Strategi Risk Treatment standar
    public const TREATMENT_OPTIONS = [
        'Avoiding' => 'Avoiding (Menghindari sumber atau aktivitas risiko)',
        'Reducing' => 'Reducing (Mengurangi / mitigasi kemungkinan atau dampak)',
        'Transferring' => 'Transferring (Mengalihkan risiko ke pihak ketiga / asuransi)',
        'Accepting' => 'Accepting (Menerima risiko dan memantau melalui SOP berjalan)',
        'Sharing' => 'Sharing (Berbagi risiko bersama mitra atau lintas unit)',
    ];

    public const MONITORING_FREQUENCIES = [
        'Bulanan',
        'Triwulan',
        'Semester',
        'Tahunan',
    ];

    public const MONTHS = [
        1 => ['short' => 'B1', 'name' => 'Jan', 'quarter' => 1],
        2 => ['short' => 'B2', 'name' => 'Feb', 'quarter' => 1],
        3 => ['short' => 'B3', 'name' => 'Mar', 'quarter' => 1],
        4 => ['short' => 'B4', 'name' => 'Apr', 'quarter' => 2],
        5 => ['short' => 'B5', 'name' => 'Mei', 'quarter' => 2],
        6 => ['short' => 'B6', 'name' => 'Jun', 'quarter' => 2],
        7 => ['short' => 'B7', 'name' => 'Jul', 'quarter' => 3],
        8 => ['short' => 'B8', 'name' => 'Agu', 'quarter' => 3],
        9 => ['short' => 'B9', 'name' => 'Sep', 'quarter' => 3],
        10 => ['short' => 'B10', 'name' => 'Okt', 'quarter' => 4],
        11 => ['short' => 'B11', 'name' => 'Nov', 'quarter' => 4],
        12 => ['short' => 'B12', 'name' => 'Des', 'quarter' => 4],
    ];

    protected $casts = [
        'due' => 'date',
        'start_date' => 'date',
        'next_review_date' => 'date',
        'approved_at' => 'date',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'unlocked_until' => 'datetime',
        'control_execution' => 'integer',
        'realization_pct' => 'integer',
        'residual_skipped' => 'boolean',
        'is_unlocked' => 'boolean',
    ];

    public const CATEGORIES = [
        1 => ['KR-01', 'Strategis & Perencanaan'],
        2 => ['KR-02', 'Akademik & Penjaminan Mutu'],
        3 => ['KR-03', 'Penelitian, PkM & Inovasi'],
        4 => ['KR-04', 'Kemahasiswaan & Lulusan'],
        5 => ['KR-05', 'SDM'],
        6 => ['KR-06', 'Keuangan & Anggaran'],
        7 => ['KR-07', 'Hukum, Kepatuhan & Tata Kelola'],
        8 => ['KR-08', 'Teknologi Informasi & Data'],
        9 => ['KR-09', 'Operasional, Sarpras, K3 & Lingkungan'],
        10 => ['KR-10', 'Reputasi, Stakeholder & Kemitraan'],
    ];

    public const LIKELIHOOD = [
        1 => 'Rare / Sangat tidak mungkin (0-10%)',
        2 => 'Unlikely / Kecil kemungkinan tapi tidak mustahil (10-30%)',
        3 => 'Moderate / Kemungkinan terjadi (30-50%)',
        4 => 'Likely / Sering terjadi (50-90%)',
        5 => 'Almost Certain / Hampir pasti terjadi (>90%)',
    ];

    public const LIKELIHOOD_SHORT = [
        1 => 'R (0-10%)',
        2 => 'U (10-30%)',
        3 => 'M (30-50%)',
        4 => 'L (50-90%)',
        5 => 'AC (>90%)',
    ];

    public const IMPACT = [
        1 => 'Minor / Sangat Rendah',
        2 => 'Moderate / Kecil',
        3 => 'Severe / Menengah',
        4 => 'Major / Besar',
        5 => 'Catastrophic / Katastropik',
    ];

    public const IMPACT_SHORT = [
        1 => 'Minor',
        2 => 'Moderate',
        3 => 'Severe',
        4 => 'Major',
        5 => 'Catastrophic',
    ];

    public const MATRIX_CODES = [
        5 => [1 => 'Me', 2 => 'Me', 3 => 'Me', 4 => 'H', 5 => 'H'],
        4 => [1 => 'L',  2 => 'Mi', 3 => 'Me', 4 => 'H', 5 => 'H'],
        3 => [1 => 'L',  2 => 'Mi', 3 => 'Mi', 4 => 'Me', 5 => 'Me'],
        2 => [1 => 'L',  2 => 'L',  3 => 'Mi', 4 => 'Mi', 5 => 'Me'],
        1 => [1 => 'L',  2 => 'L',  3 => 'L',  4 => 'L',  5 => 'Me'],
    ];

    public const APPETITE_MATRIX = [
        5 => [1 => 'Tinggi', 2 => 'Tinggi', 3 => 'Tinggi', 4 => 'Ekstrem', 5 => 'Ekstrem'],
        4 => [1 => 'Rendah', 2 => 'Moderat', 3 => 'Tinggi', 4 => 'Ekstrem', 5 => 'Ekstrem'],
        3 => [1 => 'Rendah', 2 => 'Moderat', 3 => 'Moderat', 4 => 'Tinggi', 5 => 'Tinggi'],
        2 => [1 => 'Rendah', 2 => 'Rendah', 3 => 'Moderat', 4 => 'Moderat', 5 => 'Tinggi'],
        1 => [1 => 'Rendah', 2 => 'Rendah', 3 => 'Rendah', 4 => 'Rendah', 5 => 'Tinggi'],
    ];

    public const OPTION_SCALE = [
        ['range' => '1 - 5', 'level' => 'Low'],
        ['range' => '6 - 11', 'level' => 'Low to Moderate'],
        ['range' => '12 - 15', 'level' => 'Moderate'],
        ['range' => '16 - 19', 'level' => 'Moderate to High'],
        ['range' => '20 - 25', 'level' => 'High'],
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function riskUnit(): BelongsTo
    {
        return $this->belongsTo(RiskUnit::class);
    }

    public function riskPeriod(): BelongsTo
    {
        return $this->belongsTo(RiskPeriod::class);
    }

    public function riskCategory(): BelongsTo
    {
        return $this->belongsTo(RiskCategory::class);
    }

    public function riskObjective(): BelongsTo
    {
        return $this->belongsTo(RiskObjective::class);
    }

    public function mitigationActions(): HasMany
    {
        return $this->hasMany(RiskMitigationAction::class)->orderBy('sort_order');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(RiskDocument::class)->latest('id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(RiskHistory::class)->latest();
    }

    public function getInherentScoreAttribute(): int
    {
        return (int) $this->li * (int) $this->ii;
    }

    public function getResidualScoreAttribute(): int
    {
        return (int) $this->lr * (int) $this->ir;
    }

    public function getTargetLikelihoodAttribute(): int
    {
        return (int) ($this->lt ?: $this->lr);
    }

    public function getTargetImpactAttribute(): int
    {
        return (int) ($this->it ?: $this->ir);
    }

    public function getTargetScoreAttribute(): int
    {
        return $this->target_likelihood * $this->target_impact;
    }

    public function getInherentAppetiteAttribute(): string
    {
        return self::appetiteLevel((int) $this->li, (int) $this->ii);
    }

    public function getResidualAppetiteAttribute(): string
    {
        return self::appetiteLevel((int) $this->lr, (int) $this->ir);
    }

    public function getTargetAppetiteAttribute(): string
    {
        return self::appetiteLevel($this->target_likelihood, $this->target_impact);
    }

    public function getCategoryCodeAttribute(): string
    {
        if ($this->relationLoaded('riskCategory') && $this->riskCategory) {
            return $this->riskCategory->code;
        }
        if ($this->risk_category_id && ($cat = RiskCategory::find($this->risk_category_id))) {
            return $cat->code;
        }

        return self::CATEGORIES[$this->category][0] ?? sprintf('KR-%02d', (int) $this->category);
    }

    public function getCategoryNameAttribute(): string
    {
        if ($this->relationLoaded('riskCategory') && $this->riskCategory) {
            return $this->riskCategory->code . ' ' . $this->riskCategory->name;
        }
        if ($this->risk_category_id && ($cat = RiskCategory::find($this->risk_category_id))) {
            return $cat->code . ' ' . $cat->name;
        }

        $fallback = self::CATEGORIES[$this->category] ?? null;

        return $fallback
            ? sprintf('%s %s', $fallback[0], $fallback[1])
            : sprintf('KR-%02d Kategori Risiko', (int) $this->category);
    }

    public function isAcceptOption(): bool
    {
        return in_array($this->option, ['Accepting', 'Terima'], true);
    }

    public static function normalizeOption(?string $option): string
    {
        return match ($option) {
            'Mitigasi' => 'Reducing',
            'Alihkan' => 'Transferring',
            'Hindari' => 'Avoiding',
            'Terima' => 'Accepting',
            default => $option ?: 'Reducing',
        };
    }

    public function isCompletedStatus(): bool
    {
        return in_array($this->status, [self::STATUS_COMPLETED, 'Selesai'], true);
    }

    public static function requiresResidualAssessment(int $likelihood, int $impact): bool
    {
        return self::isOutsideAppetite($likelihood, $impact);
    }

    public static function computeTargetMonths(?string $startDate, ?string $dueDate): array
    {
        if (! $startDate || ! $dueDate) {
            return [1, 2, 3];
        }

        try {
            $start = Carbon::parse($startDate)->startOfMonth();
            $end = Carbon::parse($dueDate)->startOfMonth();
            if ($end->lt($start)) {
                return [(int) $start->month];
            }
            $months = [];
            $cursor = $start->copy();
            $guard = 0;
            while ($cursor->lte($end) && $guard < 12) {
                $m = (int) $cursor->month;
                if (! in_array($m, $months, true)) {
                    $months[] = $m;
                }
                $cursor->addMonth();
                $guard++;
            }
            sort($months);

            return $months !== [] ? $months : [1];
        } catch (\Throwable) {
            return [1, 2, 3];
        }
    }

    public static function activeCategories(): Collection
    {
        return RiskCategory::query()->where('is_active', true)->orderBy('sort_order')->orderBy('code')->get();
    }

    public static function level(int $score): array
    {
        return match (true) {
            $score <= 4 => ['Rendah', '#86efac', '#14532d', 'Minor'],
            $score <= 9 => ['Moderat', '#fde047', '#422006', 'Sedang'],
            $score <= 15 => ['Tinggi', '#fdba74', '#7c2d12', 'Major'],
            default => ['Ekstrem', '#fca5a5', '#7f1d1d', 'Sangat Tinggi'],
        };
    }

    public static function response(int $score): string
    {
        return match (true) {
            $score <= 4 => 'Monitoring rutin dan kelola melalui prosedur (SOP) yang berlaku.',
            $score <= 9 => 'Tentukan tanggung jawab manajemen dan jadwal pemantauan spesifik.',
            $score <= 15 => 'Eskalasi kepada manajemen senior dan wajib siapkan tindakan mitigasi.',
            default => 'Tindakan segera wajib dilakukan sesuai protokol darurat/prioritas.',
        };
    }

    public static function matrixCode(int $likelihood, int $impact): string
    {
        return self::MATRIX_CODES[$likelihood][$impact] ?? 'H';
    }

    public static function appetiteLevel(int $likelihood, int $impact): string
    {
        return self::APPETITE_MATRIX[$likelihood][$impact] ?? 'Ekstrem';
    }

    public static function isOutsideAppetite(int $likelihood, int $impact): bool
    {
        return in_array(self::appetiteLevel($likelihood, $impact), ['Tinggi', 'Ekstrem'], true);
    }

    public static function appetiteBoundaryEdges(int $likelihood, int $impact): array
    {
        return [
            'top' => ($likelihood === 4 && in_array($impact, [1, 2], true))
                || ($likelihood === 3 && $impact === 3)
                || ($likelihood === 2 && $impact === 4),
            'right' => ($likelihood === 4 && $impact === 2)
                || ($likelihood === 3 && $impact === 3)
                || ($likelihood === 2 && $impact === 4)
                || ($likelihood === 1 && $impact === 4),
        ];
    }

    public static function appetiteColor(string $level): string
    {
        return match ($level) {
            'Rendah' => '#86efac',
            'Moderat' => '#fde047',
            'Tinggi' => '#fdba74',
            default => '#fca5a5',
        };
    }

    public static function nextCode(int $categoryOrId, ?int $riskUnitId = null, ?int $year = null): string
    {
        $cat = RiskCategory::find($categoryOrId)
            ?? RiskCategory::where('sort_order', $categoryOrId)->first();
        $krCode = $cat?->code ?? (self::CATEGORIES[$categoryOrId][0] ?? sprintf('KR-%02d', $categoryOrId));

        $unitPrefix = '';
        if ($riskUnitId && ($unit = RiskUnit::find($riskUnitId)) && $unit->code) {
            $unitPrefix = '-' . strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $unit->code));
        }
        $yearPrefix = $year ? $year . '-' : '';

        $n = self::query()
            ->when($cat, fn ($q) => $q->where('risk_category_id', $cat->id))
            ->when($riskUnitId, fn ($q) => $q->where('risk_unit_id', $riskUnitId))
            ->count() + 1;

        do {
            $code = sprintf('%s%s%s-%02d', $yearPrefix, $krCode, $unitPrefix, $n++);
        } while (self::where('code', $code)->exists());

        return $code;
    }

    public function isDraft(): bool
    {
        return $this->review_status === self::REVIEW_DRAFT;
    }

    public function isSentToAdmin(): bool
    {
        return ! $this->isDraft();
    }

    public function hasActiveUnlock(): bool
    {
        if (! $this->is_unlocked) {
            return false;
        }

        return $this->unlocked_until === null || now()->lte($this->unlocked_until);
    }

    public function isLockedByApproval(): bool
    {
        if ($this->review_status !== self::REVIEW_APPROVED) {
            return false;
        }

        return ! $this->hasActiveUnlock();
    }

    /**
     * Setelah dikirim ke Admin (Menunggu Review / Belum Ditinjau / Disetujui),
     * unit terkunci dari edit bebas kecuali dikembalikan Admin (Perlu Revisi / Ditolak)
     * atau dibuka kunci secara eksplisit oleh Admin.
     */
    public function isLockedForUnitEdit(): bool
    {
        if ($this->isDraft()) {
            return false;
        }

        if (in_array($this->review_status, [self::REVIEW_REVISION, self::REVIEW_REJECTED], true)) {
            return false;
        }

        return ! $this->hasActiveUnlock();
    }

    public function hasAnyEvidence(): bool
    {
        if (filled($this->evidence_path) || filled($this->evidence_url)) {
            return true;
        }

        if ($this->relationLoaded('documents')) {
            return $this->documents->isNotEmpty();
        }

        return false;
    }

    public function ssDropdownLabel(): string
    {
        return RiskObjective::ssDropdownLabel($this->ss_code);
    }

    public function ssFullDescription(): string
    {
        if ($this->relationLoaded('riskObjective') && $this->riskObjective && filled($this->riskObjective->ss_name)) {
            return (string) $this->riskObjective->ss_name;
        }

        return RiskObjective::ssFullDescription($this->ss_code);
    }
}
