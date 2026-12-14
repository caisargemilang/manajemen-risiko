<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RiskObjective extends Model
{
    /**
     * 8 Sasaran Strategis (SS) resmi dari sheet "Sasaran Strategis" Risk_Register_I_Tahun_2026.xlsx.
     */
    public const OFFICIAL_SS_2026 = [
        'SS-01' => [
            'code' => 'SS-01',
            'short_name' => 'Academic Excellence',
            'full_name' => 'Terwujudnya pendidikan bermutu dan relevan yang menghasilkan lulusan kompeten dan berdaya saing nasional serta internasional di bidang energi.',
        ],
        'SS-02' => [
            'code' => 'SS-02',
            'short_name' => 'Research & Publication',
            'full_name' => 'Meningkatnya keunggulan riset, publikasi, inovasi, dan hilirisasi bidang energi dan teknologi berkelanjutan.',
        ],
        'SS-03' => [
            'code' => 'SS-03',
            'short_name' => 'Community Engagement',
            'full_name' => 'Meningkatnya dampak pengabdian kepada masyarakat melalui penerapan riset, inovasi, dan teknologi di bidang energi yang berkelanjutan.',
        ],
        'SS-04' => [
            'code' => 'SS-04',
            'short_name' => 'Culture, Innovation & Competitiveness',
            'full_name' => 'Meningkatnya reputasi, rekognisi, budaya mutu, inovasi, dan daya saing ITPLN pada tingkat nasional dan internasional.',
        ],
        'SS-05' => [
            'code' => 'SS-05',
            'short_name' => 'Global Strategic Partnership',
            'full_name' => 'Terwujudnya kemitraan strategis nasional dan internasional yang produktif dan berkelanjutan dalam mendukung tridharma.',
        ],
        'SS-06' => [
            'code' => 'SS-06',
            'short_name' => 'Good University Governance',
            'full_name' => 'Terwujudnya tata kelola institusi yang adaptif, terintegrasi, berbasis data, risiko, mutu, dan teknologi digital.',
        ],
        'SS-07' => [
            'code' => 'SS-07',
            'short_name' => 'Independence & Sustainable',
            'full_name' => 'Meningkatnya kapasitas, ketahanan, dan kemandirian sumber daya institusi untuk menjamin keberlanjutan tridharma.',
        ],
        'SS-08' => [
            'code' => 'SS-08',
            'short_name' => 'Integrated Smart & Green Campus',
            'full_name' => 'Terwujudnya Integrated Smart & Green Campus sebagai Living Laboratory energi dan teknologi yang berkelanjutan.',
        ],
    ];

    public const SS_CATALOG = [
        'SS-01' => 'Terwujudnya pendidikan bermutu dan relevan yang menghasilkan lulusan kompeten dan berdaya saing nasional serta internasional di bidang energi.',
        'SS-02' => 'Meningkatnya keunggulan riset, publikasi, inovasi, dan hilirisasi bidang energi dan teknologi berkelanjutan.',
        'SS-03' => 'Meningkatnya dampak pengabdian kepada masyarakat melalui penerapan riset, inovasi, dan teknologi di bidang energi yang berkelanjutan.',
        'SS-04' => 'Meningkatnya reputasi, rekognisi, budaya mutu, inovasi, dan daya saing ITPLN pada tingkat nasional dan internasional.',
        'SS-05' => 'Terwujudnya kemitraan strategis nasional dan internasional yang produktif dan berkelanjutan dalam mendukung tridharma.',
        'SS-06' => 'Terwujudnya tata kelola institusi yang adaptif, terintegrasi, berbasis data, risiko, mutu, dan teknologi digital.',
        'SS-07' => 'Meningkatnya kapasitas, ketahanan, dan kemandirian sumber daya institusi untuk menjamin keberlanjutan tridharma.',
        'SS-08' => 'Terwujudnya Integrated Smart & Green Campus sebagai Living Laboratory energi dan teknologi yang berkelanjutan.',
    ];

    public const DEFAULT_SS_SK_2026 = [
        ['ss_code' => 'SS-01', 'ss_name' => self::SS_CATALOG['SS-01'], 'sk_code' => 'SS01-SK01', 'sk_name' => 'Peningkatan kualitas input calon mahasiswa dan rasio keketatan admisi', 'kpi_hint' => 'Persentase pemenuhan kuota mahasiswa baru dan rasio keketatan (%)'],
        ['ss_code' => 'SS-01', 'ss_name' => self::SS_CATALOG['SS-01'], 'sk_code' => 'SS01-SK02', 'sk_name' => 'Peningkatan keterserapan lulusan di industri energi dan prestasi mahasiswa', 'kpi_hint' => 'Persentase lulusan bekerja <= 6 bulan sesuai bidang (%)'],
        ['ss_code' => 'SS-02', 'ss_name' => self::SS_CATALOG['SS-02'], 'sk_code' => 'SS02-SK01', 'sk_name' => 'Peningkatan jumlah publikasi ilmiah terindeks bereputasi dan sitasi dosen', 'kpi_hint' => 'Jumlah publikasi Scopus/WoS per tahun'],
        ['ss_code' => 'SS-02', 'ss_name' => self::SS_CATALOG['SS-02'], 'sk_code' => 'SS02-SK02', 'sk_name' => 'Hilirisasi inovasi ketenagalistrikan dan perolehan HKI/Paten', 'kpi_hint' => 'Jumlah produk inovasi dan HKI terdaftar per tahun'],
        ['ss_code' => 'SS-03', 'ss_name' => self::SS_CATALOG['SS-03'], 'sk_code' => 'SS03-SK01', 'sk_name' => 'Peningkatan dampak pengabdian kepada masyarakat bidang energi berkelanjutan', 'kpi_hint' => 'Jumlah program PkM berdampak dan desa/mitra binaan'],
        ['ss_code' => 'SS-03', 'ss_name' => self::SS_CATALOG['SS-03'], 'sk_code' => 'SS03-SK02', 'sk_name' => 'Penerapan riset dan teknologi tepat guna bagi masyarakat dan UMKM', 'kpi_hint' => 'Persentase program PkM berbasis hasil riset dosen (%)'],
        ['ss_code' => 'SS-04', 'ss_name' => self::SS_CATALOG['SS-04'], 'sk_code' => 'SS04-SK01', 'sk_name' => 'Pencapaian status akreditasi Unggul / Internasional dan reputasi institusi', 'kpi_hint' => 'Persentase program studi terakreditasi Unggul / Internasional (%)'],
        ['ss_code' => 'SS-04', 'ss_name' => self::SS_CATALOG['SS-04'], 'sk_code' => 'SS04-SK02', 'sk_name' => 'Penguatan budaya mutu, citra publik, dan daya saing ITPLN', 'kpi_hint' => 'Indeks kepuasan pemangku kepentingan dan rekognisi nasional/internasional'],
        ['ss_code' => 'SS-05', 'ss_name' => self::SS_CATALOG['SS-05'], 'sk_code' => 'SS05-SK01', 'sk_name' => 'Implementasi kerja sama strategis industri energi dan mitra global', 'kpi_hint' => 'Jumlah MoU/PKS aktif berimplementasi nyata'],
        ['ss_code' => 'SS-05', 'ss_name' => self::SS_CATALOG['SS-05'], 'sk_code' => 'SS05-SK02', 'sk_name' => 'Penguatan mobilitas akademik internasional dan kemitraan tridharma', 'kpi_hint' => 'Jumlah program kolaborasi internasional aktif per tahun'],
        ['ss_code' => 'SS-06', 'ss_name' => self::SS_CATALOG['SS-06'], 'sk_code' => 'SS06-SK01', 'sk_name' => 'Kepatuhan tata kelola, regulasi hukum, dan tindak lanjut pengawasan internal', 'kpi_hint' => 'Persentase ketuntasan tindak lanjut rekomendasi SPI & kepatuhan hukum (%)'],
        ['ss_code' => 'SS-06', 'ss_name' => self::SS_CATALOG['SS-06'], 'sk_code' => 'SS06-SK02', 'sk_name' => 'Efektivitas pengendalian kinerja triwulanan, manajemen risiko ISO 31000, dan TI', 'kpi_hint' => 'Persentase kepatuhan laporan triwulan, mitigasi risiko, dan SLA TI (%)'],
        ['ss_code' => 'SS-07', 'ss_name' => self::SS_CATALOG['SS-07'], 'sk_code' => 'SS07-SK01', 'sk_name' => 'Ketertiban perencanaan RKA, akuntabilitas laporan keuangan, dan kemandirian finansial', 'kpi_hint' => 'Persentase realisasi RKA tepat sasaran dan opini WTP'],
        ['ss_code' => 'SS-07', 'ss_name' => self::SS_CATALOG['SS-07'], 'sk_code' => 'SS07-SK02', 'sk_name' => 'Optimalisasi kapasitas SDM unggul, pendapatan non-UKT, dan aset tetap', 'kpi_hint' => 'Pertumbuhan pendapatan usaha dan indeks kompetensi SDM (%)'],
        ['ss_code' => 'SS-08', 'ss_name' => self::SS_CATALOG['SS-08'], 'sk_code' => 'SS08-SK01', 'sk_name' => 'Pengembangan infrastruktur Integrated Smart & Green Campus dan Living Laboratory', 'kpi_hint' => 'Persentase pemenuhan standar Smart & Green Campus dan efisiensi energi (%)'],
        ['ss_code' => 'SS-08', 'ss_name' => self::SS_CATALOG['SS-08'], 'sk_code' => 'SS08-SK02', 'sk_name' => 'Keandalan sarana prasarana pembelajaran dan pemenuhan standar K3 kampus', 'kpi_hint' => 'Indeks kelayakan fasilitas kampus dan nihil kecelakaan kerja fatal (Zero Fatality)'],
    ];

    protected $fillable = [
        'risk_unit_id',
        'risk_period_id',
        'ss_code',
        'ss_short_name',
        'ss_name',
        'sk_code',
        'code',
        'name',
        'strategy',
        'kpi_indicator',
        'work_programs',
        'is_active',
        'source',
    ];

    protected $casts = [
        'work_programs' => 'array',
        'is_active' => 'boolean',
    ];

    public static function normalizeSsCode(?string $code): string
    {
        $raw = strtoupper(trim((string) $code));
        if ($raw === '') {
            return '';
        }

        if (preg_match('/^SS[\s\-_]*0?([1-8])$/', $raw, $m)) {
            return sprintf('SS-%02d', (int) $m[1]);
        }

        return $raw;
    }

    public static function ssShortName(?string $code): string
    {
        $normalized = self::normalizeSsCode($code);

        return self::OFFICIAL_SS_2026[$normalized]['short_name'] ?? '';
    }

    public static function ssFullDescription(?string $code): string
    {
        $normalized = self::normalizeSsCode($code);

        return self::OFFICIAL_SS_2026[$normalized]['full_name'] ?? '';
    }

    public static function ssDropdownLabel(?string $code): string
    {
        $normalized = self::normalizeSsCode($code);
        if ($normalized === '') {
            return '-';
        }
        $short = self::ssShortName($normalized);

        return $short !== '' ? ($normalized . ' - ' . $short) : $normalized;
    }

    public function riskUnit(): BelongsTo
    {
        return $this->belongsTo(RiskUnit::class);
    }

    public function riskPeriod(): BelongsTo
    {
        return $this->belongsTo(RiskPeriod::class);
    }

    public function risks(): HasMany
    {
        return $this->hasMany(Risk::class);
    }

    public function programOptions(): array
    {
        return array_values(array_filter(array_map('trim', (array) ($this->work_programs ?? []))));
    }
}
