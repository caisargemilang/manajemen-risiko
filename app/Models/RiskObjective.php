<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RiskObjective extends Model
{
    public const SS_CATALOG = [
        'SS 01' => 'Terwujudnya lulusan unggul, berdaya saing global, dan selaras dengan transisi energi',
        'SS 02' => 'Meningkatnya mutu pembelajaran, kurikulum OBE, dan pengakuan akreditasi nasional/internasional',
        'SS 03' => 'Meningkatnya produktivitas riset terapan, publikasi bereputasi, dan hilirisasi inovasi energi',
        'SS 04' => 'Terbangunnya tata kelola perguruan tinggi yang transparan, akuntabel, dan patuh regulasi',
        'SS 05' => 'Tercapainya kemandirian finansial, ketertiban RKA, dan optimalisasi pengelolaan aset',
        'SS 06' => 'Meningkatnya kapasitas SDM unggul, budaya kinerja, dan keselamatan kerja (K3) kampus',
        'SS 07' => 'Terwujudnya transformasi digital terpadu, keandalan infrastruktur TI, dan keamanan informasi',
        'SS 08' => 'Meluasnya jejaring kemitraan strategis industri, internasionalisasi, dan reputasi institusi',
    ];

    public const DEFAULT_SS_SK_2026 = [
        ['ss_code' => 'SS 01', 'ss_name' => self::SS_CATALOG['SS 01'], 'sk_code' => 'SS01-SK01', 'sk_name' => 'Peningkatan kualitas input calon mahasiswa dan rasio keketatan admisi', 'kpi_hint' => 'Persentase pemenuhan kuota mahasiswa baru dan rasio keketatan (%)'],
        ['ss_code' => 'SS 01', 'ss_name' => self::SS_CATALOG['SS 01'], 'sk_code' => 'SS01-SK02', 'sk_name' => 'Peningkatan keterserapan lulusan di industri energi dan prestasi mahasiswa', 'kpi_hint' => 'Persentase lulusan bekerja <= 6 bulan sesuai bidang (%)'],
        ['ss_code' => 'SS 02', 'ss_name' => self::SS_CATALOG['SS 02'], 'sk_code' => 'SS02-SK01', 'sk_name' => 'Pencapaian status akreditasi Unggul / Internasional seluruh program studi', 'kpi_hint' => 'Persentase program studi terakreditasi Unggul / Internasional (%)'],
        ['ss_code' => 'SS 02', 'ss_name' => self::SS_CATALOG['SS 02'], 'sk_code' => 'SS02-SK02', 'sk_name' => 'Kepatuhan pelaksanaan pembelajaran OBE, AMI, dan pelaporan akademik PDDikti', 'kpi_hint' => 'Persentase ketepatan pelaporan PDDikti dan tindak lanjut AMI (%)'],
        ['ss_code' => 'SS 03', 'ss_name' => self::SS_CATALOG['SS 03'], 'sk_code' => 'SS03-SK01', 'sk_name' => 'Peningkatan jumlah publikasi ilmiah terindeks bereputasi dan sitasi dosen', 'kpi_hint' => 'Jumlah publikasi Scopus/WoS per tahun'],
        ['ss_code' => 'SS 03', 'ss_name' => self::SS_CATALOG['SS 03'], 'sk_code' => 'SS03-SK02', 'sk_name' => 'Hilirisasi inovasi ketenagalistrikan, perolehan HKI/Paten, dan pengabdian masyarakat', 'kpi_hint' => 'Jumlah produk inovasi, HKI terdaftar, dan mitra PkM'],
        ['ss_code' => 'SS 04', 'ss_name' => self::SS_CATALOG['SS 04'], 'sk_code' => 'SS04-SK01', 'sk_name' => 'Kepatuhan tata kelola, regulasi hukum, dan tindak lanjut pengawasan internal', 'kpi_hint' => 'Persentase ketuntasan tindak lanjut rekomendasi SPI & kepatuhan hukum (%)'],
        ['ss_code' => 'SS 04', 'ss_name' => self::SS_CATALOG['SS 04'], 'sk_code' => 'SS04-SK02', 'sk_name' => 'Efektivitas pengendalian kinerja triwulanan dan penerapan manajemen risiko ISO 31000', 'kpi_hint' => 'Persentase unit kerja dengan kepatuhan laporan triwulan & mitigasi risiko (%)'],
        ['ss_code' => 'SS 05', 'ss_name' => self::SS_CATALOG['SS 05'], 'sk_code' => 'SS05-SK01', 'sk_name' => 'Ketertiban perencanaan RKA, akuntabilitas laporan keuangan, dan opini WTP', 'kpi_hint' => 'Persentase realisasi RKA tepat sasaran dan capaian opini WTP'],
        ['ss_code' => 'SS 05', 'ss_name' => self::SS_CATALOG['SS 05'], 'sk_code' => 'SS05-SK02', 'sk_name' => 'Optimalisasi pendapatan non-UKT, unit usaha kampus, dan pengelolaan aset tetap', 'kpi_hint' => 'Pertumbuhan pendapatan kerja sama/unit usaha dan tertib inventarisasi aset (%)'],
        ['ss_code' => 'SS 06', 'ss_name' => self::SS_CATALOG['SS 06'], 'sk_code' => 'SS06-SK01', 'sk_name' => 'Peningkatan kualifikasi doktor, jabatan fungsional dosen, dan kompetensi tendik', 'kpi_hint' => 'Persentase dosen berkualifikasi S3/sertifikasi dan capaian pelatihan SDM (%)'],
        ['ss_code' => 'SS 06', 'ss_name' => self::SS_CATALOG['SS 06'], 'sk_code' => 'SS06-SK02', 'sk_name' => 'Keandalan sarana prasarana pembelajaran dan pemenuhan standar K3 kampus', 'kpi_hint' => 'Indeks kelayakan fasilitas kampus dan nihil kecelakaan fatal (Zero Fatality)'],
        ['ss_code' => 'SS 07', 'ss_name' => self::SS_CATALOG['SS 07'], 'sk_code' => 'SS07-SK01', 'sk_name' => 'Ketersediaan layanan sistem informasi utama dan integrasi pangkalan data kampus', 'kpi_hint' => 'Tingkat ketersediaan SLA aplikasi utama (>= 99,5%)'],
        ['ss_code' => 'SS 07', 'ss_name' => self::SS_CATALOG['SS 07'], 'sk_code' => 'SS07-SK02', 'sk_name' => 'Penguatan keamanan siber, pencadangan data, dan perlindungan privasi informasi', 'kpi_hint' => 'Nihil insiden kebocoran data kritis dan kepatuhan backup berkala'],
        ['ss_code' => 'SS 08', 'ss_name' => self::SS_CATALOG['SS 08'], 'sk_code' => 'SS08-SK01', 'sk_name' => 'Implementasi kerja sama strategis industri energi, pemerintah, dan mitra global', 'kpi_hint' => 'Jumlah MoU/PKS aktif berimplementasi nyata'],
        ['ss_code' => 'SS 08', 'ss_name' => self::SS_CATALOG['SS 08'], 'sk_code' => 'SS08-SK02', 'sk_name' => 'Penguatan citra institusi, komunikasi publik, dan layanan pemangku kepentingan', 'kpi_hint' => 'Indeks kepuasan pemangku kepentingan dan sentimen publik positif'],
    ];

    protected $fillable = [
        'risk_unit_id',
        'risk_period_id',
        'ss_code',
        'ss_name',
        'sk_code',
        'code',
        'name',
        'kpi_indicator',
        'work_programs',
        'is_active',
    ];

    protected $casts = [
        'work_programs' => 'array',
        'is_active' => 'boolean',
    ];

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
