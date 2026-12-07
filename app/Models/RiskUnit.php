<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RiskUnit extends Model
{
    public const TIER_BIRU = 'biru';
    public const TIER_HIJAU = 'hijau';
    public const TIER_COKELAT_MUDA = 'cokelat_muda';

    /**
     * Struktur Organisasi ITPLN Tahun 2026 (Khusus Pimpinan / Kepala Bagian: Biru, Hijau, Cokelat Muda).
     * Nomenklatur pemilik risiko di bawah PRP menggunakan bagian baru: BPSR, BPK, BPI.
     */
    public const ORG_STRUCTURE_2026 = [
        // LABEL BIRU: Rektorat, Satuan, Pusat, Lembaga
        ['code' => 'REKTORAT', 'name' => 'Rektorat ITPLN', 'parent_group' => 'Rektorat', 'org_tier_color' => self::TIER_BIRU, 'head_title' => 'Sekretaris Institut', 'positions' => ['Sekretaris Institut', 'Kepala Subbagian Tata Usaha Pimpinan', 'Koordinator Protokol Rektorat']],
        ['code' => 'SPI', 'name' => 'Satuan Pengawas Internal (SPI)', 'parent_group' => 'Rektorat', 'org_tier_color' => self::TIER_BIRU, 'head_title' => 'Kepala SPI', 'positions' => ['Kepala SPI', 'Sekretaris SPI', 'Auditor Internal Bidang Keuangan & Aset', 'Auditor Internal Bidang Operasional & SDM']],
        ['code' => 'PJM', 'name' => 'Pusat Jaminan Mutu (PJM)', 'parent_group' => 'Rektorat', 'org_tier_color' => self::TIER_BIRU, 'head_title' => 'Kepala PJM', 'positions' => ['Kepala PJM', 'Kepala Bagian Audit Mutu Internal', 'Kepala Bagian Akreditasi Institusi & Prodi', 'Koordinator Standar Penjaminan Mutu']],
        ['code' => 'PRP', 'name' => 'Pusat Perencanaan dan Pengembangan (PRP)', 'parent_group' => 'Rektorat', 'org_tier_color' => self::TIER_BIRU, 'head_title' => 'Kepala PRP', 'positions' => ['Kepala PRP', 'Kepala Bagian BPSR', 'Kepala Bagian BPK', 'Kepala Bagian BPI']],
        ['code' => 'BPSR', 'name' => 'Bagian Perencanaan Strategis dan Risiko (BPSR - PRP)', 'parent_group' => 'Pusat Perencanaan dan Pengembangan (PRP)', 'org_tier_color' => self::TIER_COKELAT_MUDA, 'head_title' => 'Kepala Bagian BPSR', 'positions' => ['Kepala Bagian BPSR', 'Koordinator Perencanaan Renstra & RKA', 'Koordinator Tata Kelola Risiko Unit']],
        ['code' => 'BPK', 'name' => 'Bagian Pengendalian Kinerja (BPK - PRP)', 'parent_group' => 'Pusat Perencanaan dan Pengembangan (PRP)', 'org_tier_color' => self::TIER_COKELAT_MUDA, 'head_title' => 'Kepala Bagian BPK', 'positions' => ['Kepala Bagian BPK', 'Koordinator Laporan Triwulan & KPI', 'Analis Evaluasi Capaian Kinerja']],
        ['code' => 'BPI', 'name' => 'Bagian Pengembangan Institusi (BPI - PRP)', 'parent_group' => 'Pusat Perencanaan dan Pengembangan (PRP)', 'org_tier_color' => self::TIER_COKELAT_MUDA, 'head_title' => 'Kepala Bagian BPI', 'positions' => ['Kepala Bagian BPI', 'Koordinator Transformasi Organisasi', 'Analis Pengembangan Program Strategis']],
        ['code' => 'LPPM', 'name' => 'Lembaga Penelitian dan Pengabdian Masyarakat (LPPM)', 'parent_group' => 'Wakil Rektor I (Bidang Akademik)', 'org_tier_color' => self::TIER_BIRU, 'head_title' => 'Ketua LPPM', 'positions' => ['Ketua LPPM', 'Sekretaris LPPM', 'Kepala Bagian Penelitian & Publikasi', 'Kepala Bagian Pengabdian Masyarakat & HKI']],
        ['code' => 'LEMTERA', 'name' => 'Lembaga Terapan (LEMTERA)', 'parent_group' => 'Wakil Rektor IV (Bidang Kerjasama & Usaha)', 'org_tier_color' => self::TIER_BIRU, 'head_title' => 'Ketua LEMTERA', 'positions' => ['Ketua LEMTERA', 'Kepala Bagian Kajian & Konsultansi Energi', 'Koordinator Pengujian & Sertifikasi Teknis']],
        ['code' => 'TC', 'name' => 'Training Center', 'parent_group' => 'Wakil Rektor IV (Bidang Kerjasama & Usaha)', 'org_tier_color' => self::TIER_BIRU, 'head_title' => 'Kepala Training Center', 'positions' => ['Kepala Training Center', 'Kepala Bagian Pelatihan & Sertifikasi', 'Koordinator Operasional Pelatihan']],

        // LABEL HIJAU: Fakultas, Sekolah Vokasi, Sekolah Pascasarjana
        ['code' => 'FKET', 'name' => 'Fakultas Ketenagalistrikan dan Energi Terbarukan (FKET)', 'parent_group' => 'Fakultas & Sekolah', 'org_tier_color' => self::TIER_HIJAU, 'head_title' => 'Dekan FKET', 'positions' => ['Dekan FKET', 'Wakil Dekan I FKET', 'Wakil Dekan II FKET', 'Ketua Program Studi FKET', 'Kepala Laboratorium FKET']],
        ['code' => 'FTIK', 'name' => 'Fakultas Teknologi Infrastruktur dan Kewilayahan (FTIK)', 'parent_group' => 'Fakultas & Sekolah', 'org_tier_color' => self::TIER_HIJAU, 'head_title' => 'Dekan FTIK', 'positions' => ['Dekan FTIK', 'Wakil Dekan I FTIK', 'Wakil Dekan II FTIK', 'Ketua Program Studi FTIK', 'Kepala Laboratorium FTIK']],
        ['code' => 'FTEN', 'name' => 'Fakultas Telematika Energi (FTEN)', 'parent_group' => 'Fakultas & Sekolah', 'org_tier_color' => self::TIER_HIJAU, 'head_title' => 'Dekan FTEN', 'positions' => ['Dekan FTEN', 'Wakil Dekan I FTEN', 'Wakil Dekan II FTEN', 'Ketua Program Studi FTEN', 'Kepala Laboratorium FTEN']],
        ['code' => 'FTBE', 'name' => 'Fakultas Teknologi dan Bisnis Energi (FTBE)', 'parent_group' => 'Fakultas & Sekolah', 'org_tier_color' => self::TIER_HIJAU, 'head_title' => 'Dekan FTBE', 'positions' => ['Dekan FTBE', 'Wakil Dekan I FTBE', 'Wakil Dekan II FTBE', 'Ketua Program Studi FTBE', 'Kepala Laboratorium FTBE']],
        ['code' => 'VOKASI', 'name' => 'Sekolah Vokasi', 'parent_group' => 'Fakultas & Sekolah', 'org_tier_color' => self::TIER_HIJAU, 'head_title' => 'Direktur Sekolah Vokasi', 'positions' => ['Direktur Sekolah Vokasi', 'Wakil Direktur Sekolah Vokasi', 'Ketua Program Studi Vokasi', 'Kepala Bengkel & Laboratorium Vokasi']],
        ['code' => 'PASCA', 'name' => 'Sekolah Pascasarjana', 'parent_group' => 'Fakultas & Sekolah', 'org_tier_color' => self::TIER_HIJAU, 'head_title' => 'Direktur Sekolah Pascasarjana', 'positions' => ['Direktur Sekolah Pascasarjana', 'Wakil Direktur Sekolah Pascasarjana', 'Ketua Program Studi Magister', 'Koordinator Akademik Pascasarjana']],

        // LABEL COKELAT MUDA: Kepala Bagian di Bawah Warek I, II, III, dan IV
        ['code' => 'BAA', 'name' => 'Bagian Administrasi Akademik (BAA)', 'parent_group' => 'Wakil Rektor I (Bidang Akademik)', 'org_tier_color' => self::TIER_COKELAT_MUDA, 'head_title' => 'Kepala Bagian BAA', 'positions' => ['Kepala Bagian BAA', 'Kepala Subbagian Registrasi & Perkuliahan', 'Kepala Subbagian Evaluasi Studi & Wisuda', 'Koordinator Pelaporan PDDikti']],
        ['code' => 'BPDSI', 'name' => 'Bagian Pangkalan Data dan Sistem Informasi (BPDSI)', 'parent_group' => 'Wakil Rektor I (Bidang Akademik)', 'org_tier_color' => self::TIER_COKELAT_MUDA, 'head_title' => 'Kepala Bagian BPDSI', 'positions' => ['Kepala Bagian BPDSI', 'Kepala Subbagian Infrastruktur & Keamanan Siber', 'Kepala Subbagian Pengembangan Sistem Informasi', 'Administrator Pangkalan Data']],
        ['code' => 'BPUS', 'name' => 'Bagian Perpustakaan (BPUS)', 'parent_group' => 'Wakil Rektor I (Bidang Akademik)', 'org_tier_color' => self::TIER_COKELAT_MUDA, 'head_title' => 'Kepala Bagian Perpustakaan', 'positions' => ['Kepala Bagian Perpustakaan', 'Koordinator Koleksi & Repositori Digital', 'Koordinator Layanan Sirkulasi']],

        ['code' => 'BSDM', 'name' => 'Bagian Sumber Daya Manusia (BSDM)', 'parent_group' => 'Wakil Rektor II (Bidang SDM, Keuangan & Umum)', 'org_tier_color' => self::TIER_COKELAT_MUDA, 'head_title' => 'Kepala Bagian BSDM', 'positions' => ['Kepala Bagian BSDM', 'Kepala Subbagian Pengembangan Karir & Rekrutmen', 'Kepala Subbagian Kinerja & Remunerasi']],
        ['code' => 'BAG', 'name' => 'Bagian Anggaran (BAG)', 'parent_group' => 'Wakil Rektor II (Bidang SDM, Keuangan & Umum)', 'org_tier_color' => self::TIER_COKELAT_MUDA, 'head_title' => 'Kepala Bagian Anggaran', 'positions' => ['Kepala Bagian Anggaran', 'Kepala Subbagian Penyusunan RKA', 'Kepala Subbagian Pengendalian Anggaran']],
        ['code' => 'BKU', 'name' => 'Bagian Keuangan (BKU)', 'parent_group' => 'Wakil Rektor II (Bidang SDM, Keuangan & Umum)', 'org_tier_color' => self::TIER_COKELAT_MUDA, 'head_title' => 'Kepala Bagian Keuangan', 'positions' => ['Kepala Bagian Keuangan', 'Kepala Subbagian Perbendaharaan', 'Kepala Subbagian Penerimaan & Verifikasi']],
        ['code' => 'BAKT', 'name' => 'Bagian Akuntansi (BAKT)', 'parent_group' => 'Wakil Rektor II (Bidang SDM, Keuangan & Umum)', 'org_tier_color' => self::TIER_COKELAT_MUDA, 'head_title' => 'Kepala Bagian Akuntansi', 'positions' => ['Kepala Bagian Akuntansi', 'Kepala Subbagian Pelaporan Keuangan & Pajak', 'Kepala Subbagian Akuntansi Biaya']],
        ['code' => 'BAUM', 'name' => 'Bagian Administrasi Umum (BAUM)', 'parent_group' => 'Wakil Rektor II (Bidang SDM, Keuangan & Umum)', 'org_tier_color' => self::TIER_COKELAT_MUDA, 'head_title' => 'Kepala Bagian BAUM', 'positions' => ['Kepala Bagian BAUM', 'Kepala Subbagian Tata Persuratan & Arsip', 'Kepala Subbagian Rumah Tangga Kampus']],
        ['code' => 'BSFU', 'name' => 'Bagian Sarana dan Fasilitas Umum (BSFU)', 'parent_group' => 'Wakil Rektor II (Bidang SDM, Keuangan & Umum)', 'org_tier_color' => self::TIER_COKELAT_MUDA, 'head_title' => 'Kepala Bagian BSFU', 'positions' => ['Kepala Bagian BSFU', 'Kepala Subbagian Pemeliharaan Gedung & Utilitas', 'Kepala Subbagian K3 & Keamanan Kampus']],
        ['code' => 'BMA', 'name' => 'Bagian Manajemen Aset (BMA)', 'parent_group' => 'Wakil Rektor II (Bidang SDM, Keuangan & Umum)', 'org_tier_color' => self::TIER_COKELAT_MUDA, 'head_title' => 'Kepala Bagian BMA', 'positions' => ['Kepala Bagian BMA', 'Kepala Subbagian Inventarisasi & Valuasi Aset', 'Kepala Subbagian Pengadaan & Penghapusan Aset']],
        ['code' => 'BHM', 'name' => 'Bagian Hukum (BHM)', 'parent_group' => 'Wakil Rektor II (Bidang SDM, Keuangan & Umum)', 'org_tier_color' => self::TIER_COKELAT_MUDA, 'head_title' => 'Kepala Bagian Hukum', 'positions' => ['Kepala Bagian Hukum', 'Kepala Subbagian Regulasi & Kepatuhan', 'Kepala Subbagian Kontrak & Advokasi']],

        ['code' => 'BPA', 'name' => 'Bagian Pemasaran dan Admisi (BPA)', 'parent_group' => 'Wakil Rektor III (Bidang Kemahasiswaan & Alumni)', 'org_tier_color' => self::TIER_COKELAT_MUDA, 'head_title' => 'Kepala Bagian BPA', 'positions' => ['Kepala Bagian BPA', 'Kepala Subbagian Promosi & Pemasaran', 'Kepala Subbagian Seleksi & Admisi']],
        ['code' => 'BKMK', 'name' => 'Bagian Kegiatan Mahasiswa dan Konseling (BKMK)', 'parent_group' => 'Wakil Rektor III (Bidang Kemahasiswaan & Alumni)', 'org_tier_color' => self::TIER_COKELAT_MUDA, 'head_title' => 'Kepala Bagian BKMK', 'positions' => ['Kepala Bagian BKMK', 'Kepala Subbagian Organisasi & Prestasi Mahasiswa', 'Kepala Subbagian Beasiswa & Konseling']],
        ['code' => 'BLKA', 'name' => 'Bagian Layanan Karir dan Alumni (BLKA)', 'parent_group' => 'Wakil Rektor III (Bidang Kemahasiswaan & Alumni)', 'org_tier_color' => self::TIER_COKELAT_MUDA, 'head_title' => 'Kepala Bagian BLKA', 'positions' => ['Kepala Bagian BLKA', 'Koordinator Pusat Karir & Magang', 'Koordinator Jejaring Alumni & Tracer Study']],

        ['code' => 'BHMS', 'name' => 'Bagian Hubungan Masyarakat dan Stakeholders (BHMS)', 'parent_group' => 'Wakil Rektor IV (Bidang Kerjasama & Usaha)', 'org_tier_color' => self::TIER_COKELAT_MUDA, 'head_title' => 'Kepala Bagian BHMS', 'positions' => ['Kepala Bagian BHMS', 'Kepala Subbagian Komunikasi Korporat', 'Kepala Subbagian Hubungan Pemangku Kepentingan']],
        ['code' => 'BKS', 'name' => 'Bagian Kerja Sama (BKS)', 'parent_group' => 'Wakil Rektor IV (Bidang Kerjasama & Usaha)', 'org_tier_color' => self::TIER_COKELAT_MUDA, 'head_title' => 'Kepala Bagian Kerja Sama', 'positions' => ['Kepala Bagian Kerja Sama', 'Kepala Subbagian Kemitraan Industri', 'Koordinator Monitoring MoU & PKS']],
        ['code' => 'BKI', 'name' => 'Bagian Kerjasama Internasional (BKI)', 'parent_group' => 'Wakil Rektor IV (Bidang Kerjasama & Usaha)', 'org_tier_color' => self::TIER_COKELAT_MUDA, 'head_title' => 'Kepala Bagian BKI', 'positions' => ['Kepala Bagian BKI', 'Koordinator Mobilitas Akademik Internasional', 'Koordinator Kemitraan Global']],
        ['code' => 'BUIB', 'name' => 'Bagian Usaha dan Inkubasi Bisnis (BUIB)', 'parent_group' => 'Wakil Rektor IV (Bidang Kerjasama & Usaha)', 'org_tier_color' => self::TIER_COKELAT_MUDA, 'head_title' => 'Kepala Bagian BUIB', 'positions' => ['Kepala Bagian BUIB', 'Koordinator Unit Usaha Komersial', 'Koordinator Inkubator Bisnis Energi']],
    ];

    // Alias kompatibilitas untuk migrasi sebelumnya
    public const OFFICIAL_UNIT_DEFINITIONS = self::ORG_STRUCTURE_2026;
    public const OFFICIAL_UNITS = [
        'Fakultas Ketenagalistrikan dan Energi Terbarukan (FKET)',
        'Fakultas Teknologi Infrastruktur dan Kewilayahan (FTIK)',
        'Fakultas Telematika Energi (FTEN)',
        'Fakultas Teknologi dan Bisnis Energi (FTBE)',
        'Sekolah Vokasi',
        'Sekolah Pascasarjana',
        'Satuan Pengawas Internal (SPI)',
        'Pusat Jaminan Mutu (PJM)',
        'Pusat Perencanaan dan Pengembangan (PRP)',
        'Bagian Pemasaran dan Admisi (BPA)',
        'Bagian Hubungan Masyarakat dan Stakeholders (BHMS)',
        'Bagian Hukum (BHM)',
        'Bagian Administrasi Umum (BAUM)',
        'Lembaga Penelitian dan Pengabdian Masyarakat (LPPM)',
        'Bagian Administrasi Akademik (BAA)',
        'Bagian Pangkalan Data dan Sistem Informasi (BPDSI)',
        'Bagian Perpustakaan (BPUS)',
        'Bagian Sumber Daya Manusia (BSDM)',
        'Bagian Anggaran (BAG)',
        'Bagian Keuangan (BKU)',
        'Bagian Sarana dan Fasilitas Umum (BSFU)',
        'Bagian Layanan Karir dan Alumni (BLKA)',
        'Bagian Kegiatan Mahasiswa dan Konseling (BKMK)',
        'Lembaga Terapan (LEMTERA)',
        'Training Center',
        'Bagian Kerja Sama (BKS)',
        'Bagian Kerjasama Internasional (BKI)',
        'Bagian Usaha dan Inkubasi Bisnis (BUIB)',
        'Bagian Akuntansi (BAKT)',
        'Bagian Manajemen Aset (BMA)',
    ];

    protected $fillable = ['code', 'name', 'parent_group', 'org_tier_color', 'head_title', 'positions', 'is_active'];

    protected $casts = [
        'positions' => 'array',
        'is_active' => 'boolean',
    ];

    public function risks(): HasMany
    {
        return $this->hasMany(Risk::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function objectives(): HasMany
    {
        return $this->hasMany(RiskObjective::class);
    }

    public function availablePositions(): array
    {
        if (is_array($this->positions) && $this->positions !== []) {
            return array_values(array_filter(array_map('trim', $this->positions)));
        }

        return [
            $this->head_title ?: ('Kepala Bagian ' . $this->name),
            'Kepala Subbagian ' . $this->name,
            'Koordinator Program Kerja ' . $this->name,
        ];
    }

    public function tierLabel(): string
    {
        return match ($this->org_tier_color) {
            self::TIER_BIRU => 'Pimpinan / Pusat / Lembaga (Biru)',
            self::TIER_HIJAU => 'Fakultas / Sekolah (Hijau)',
            default => 'Kepala Bagian / Sub-Bagian (Cokelat Muda)',
        };
    }
}
