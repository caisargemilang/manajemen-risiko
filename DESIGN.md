# DESIGN.md: Sistem Manajemen Risiko ITPLN (ISO 31000 & Struktur Organisasi 2026)

## Design Read

Reading this as: Aplikasi tata kelola Enterprise Risk Management berbasis siklus periode tahunan (ISO 31000 dan SK-6/DKU.MBU/10/2023) untuk Administrator Sistem Risiko serta 34 akun Kepala Bagian / Pimpinan Unit Kerja sesuai Bagan Struktur Organisasi ITPLN 2026, dalam bahasa visual korporat editorial (corporate governance ledger), dial ENERGY 2 / RHYTHM 3 / MOTION 2.

Dial: ENERGY 2 / RHYTHM 3 / MOTION 2

## Identitas & Karakter Produk

Sistem ini adalah ruang kendali tata kelola risiko korporasi kampus energi Institut Teknologi PLN. Desain menggunakan logo resmi `public/images/logo_pln.png` (1024x494), layar masuk satu layar penuh berlatar gedung kampus ITPLN, struktur Buku Unit terisolasi untuk 34 unit kerja (Biru, Hijau, Cokelat Muda), standar validasi bernama **Validasi Admin** (PRP berfungsi murni sebagai unit kerja pengisi risiko), formulir identifikasi berbasis `SS 01` s/d `SS 08`, `SK` berjenjang, teks bebas `2C`/`2D` RKA, matriks `RACI`, 5 strategi Risk Treatment (`Avoiding`, `Reducing`, `Transferring`, `Accepting`, `Sharing`), repositori dokumen `Document`, papan informasi `Posts`, Audit Trail permanen dengan pelacakan diff presisi per unit, serta sistem lonceng notifikasi netral berbasis eksekusi aksi dan status baca.

## Palet Warna (2 Warna Inti + 1 Aksen + Skala Semantik Risiko)

### Warna Inti & Netral
1. **ITPLN Corporate Petroleum (`#071B2C` / `#084B66` / `#0B2D48`)**: Selaras langsung dengan sayap kiri logo resmi Institut Teknologi PLN untuk layar masuk kampus, masthead eksekutif, tombol aksi primer (mode terang), dan kop dokumen PDF.
2. **Corporate Ledger Neutral**:
   - Mode Terang: kanvas `#F4F6F8`, permukaan utama `#FFFFFF`, permukaan sekunder `#F8FAFC`, garis struktur `#CBD5E1` / `#E2E8F0`, teks utama `#0F172A` (17.85:1), teks sekunder `#334155` (10.35:1), teks penjelas `#475569` (7.58:1).
   - Mode Gelap: kanvas `#0B121B`, permukaan utama `#0F1824` / `#111B27`, permukaan sekunder `#162232`, garis struktur `#253549`, teks utama `#F1F5F9` (15.84:1), teks sekunder `#CBD5E1` (11.2:1), teks penjelas `#94A3B8` (6.77:1).

### Satu Aksen Sengaja (Deliberate Accent)
- **ITPLN Cyan-Teal (`#0F766E` di mode terang, `#2DD4BF` / `#5EEAD4` di mode gelap)**: Selaras sayap kanan logo resmi ITPLN, dipakai hanya pada indikator tahap aktif, garis panah target pasca-mitigasi, tombol `+ Tambah Risk Baru`, dan fokus keyboard `:focus-visible`.

### Skala Semantik Peta Risiko 5x5 & Gantt Triwulanan (Terverifikasi WCAG AA >= 4.5:1)
- **Rendah / Minor (1-4, Sel `L`)**: Latar `#DCFCE7` (matriks `#86EFAC`), teks `#14532D`.
- **Sedang / Moderat (5-9 dalam appetite, Sel `Mi`)**: Latar `#FEF9C3` (matriks `#FDE047`), teks `#422006`.
- **Tinggi / Major & Batas Me (10-15 serta `(5,1)` dan `(1,5)`, Sel `Me`)**: Latar `#FFEDD5` (matriks `#FDBA74`), teks `#7C2D12`.
- **Ekstrem / Sangat Tinggi (16-25, Sel `H`)**: Latar `#FEE2E2` (matriks `#FCA5A5`), teks `#7F1D1D`.
- **Garis Batas Risk Appetite (`SK-6/DKU.MBU/10/2023`)**: Tangga putus-putus merah tua (`#BE123C` terang / `#FB7185` gelap) pemisah zona dalam appetite (`L`, `Mi`) dan luar appetite (`Me`, `H`).
- **Notifikasi Netral**: Lonceng dan pusat notifikasi tidak membedakan warna merah/kuning; fokus murni pada perilaku otomatis menghilang saat aksi dieksekusi atau informasi dibaca.

## Tipografi & Hierarki Visual

- **Sans Utama (`Figtree`)**: Skala fluid (`clamp()`) pada tajuk utama agar proporsional dari layar ponsel 360px hingga monitor 1440px+.
- **Angka & Kode Tabular (`tabular-nums`, `ui-monospace` khusus kode referensi & skor)**: Menjaga keselarasan vertikal kode risiko, kode `SS`/`SK`, persentase kontrol, tanggal `dd/mm/yyyy`, dan matriks `B1..B12`.

## Motif Identitas & Tujuan Gerak (MOTION 2)

1. **Transisi Masuk Halus pada Layar Login (`/login`)**: Foto gedung kampus ITPLN berlapiskan gradien gelap terukur (`>= 6.88:1` terhadap teks), plakat logo putih di kiri atas, ringkasan 3 pilar Struktur 2026 di kiri, dan kartu autentikasi di kanan dalam satu layar penuh (`100dvh`).
2. **Guliran Native Presisi dengan Bilah Progres Baca (`scroll-padding-top: 5.5rem`)**: Guliran native browser tanpa pembajakan wheel agar setiap kontrol baris di tabel panjang langsung dapat diklik tanpa jeda serta bebas tertutup bilah utilitas atas yang melekat (`sticky`), dengan bilah progres baca tipis yang nonaktif otomatis saat `prefers-reduced-motion: reduce`.
3. **Visualisasi SVG Panah Trajektori pada Matriks 5x5**: Memplot secara interaktif perpindahan eksposur dari `Titik 1 (Inherent)` ke `Titik 2 (Residual)` hingga `Titik 3 (Skor Risk After Mitigation)`.

## Alasan Satu Baris untuk Setiap Keputusan Utama (R-31)

- **Standarisasi Istilah "Validasi Admin" & Pemisahan Peran PRP**: Menghindari konflik peran karena PRP merupakan unit kerja pengisi risiko tersendiri di bawah Struktur Organisasi 2026.
- **Lonceng Notifikasi Berbasis Resolusi Aksi & Tanpa Pembedaan Warna**: Mengurangi kebisingan visual dan memastikan daftar notifikasi selalu mencerminkan tugas yang benar-benar belum diselesaikan.
- **Audit Trail Permanen dengan Diff Elemen Presisi**: Memungkinkan Admin langsung meninjau elemen atau berkas yang baru diperbaiki unit tanpa memeriksa ulang seluruh tabel dari awal.
- **Navigasi Sidebar Vertikal Kiri (`#0B2D48` / `#071624`) dengan Sorotan Aktif Emas (`#F5B700` + Teks `#071B2C`, Rasio 9.70:1)**: Mencegah tabrakan/terpotongnya label `Document` oleh tombol utilitas atas, serta memberi ruang permanen untuk menu `Pusat Notifikasi` beserta lencana jumlah aktif.
- **Bar Interaktif "Tandai telah dibaca" pada Lonceng Notifikasi Informasi**: Memungkinkan unit dan Admin membersihkan pengumuman/informasi satu per satu langsung dari panel lonceng sambil menurunkan counter secara real-time (misal 5 menjadi 4) pada lonceng dan sidebar secara bersamaan.
- **Tombol Validasi "Sudah Sesuai", Filter Cepat Unit di Audit Trail, & Kode Risiko Ringkas Tanpa Awalan `ITPLN-`**: Menyelaraskan bahasa keputusan Admin, mempercepat penyaringan riwayat revisi antar-unit, dan menjaga keterbacaan kode risiko (`2026-KR-01-BPSR-01`).
- **Penghapusan Kolom Status Aktual Redundan pada Tabel Gantt**: Memusatkan pembaruan status pada satu dropdown tunggal `Status Keseluruhan Risiko` agar bebas duplikasi.
- **Watchlist Dashboard Ekspansi In-Place ("Semua")**: Memperluas seluruh risiko terurut milik unit secara langsung pada panel Daftar Pantau tanpa melempar pengguna keluar dari Dashboard.
- **Input Teks Bebas `2C` & `2D` (RKA) + Matriks `RACI` + 5 Strategi Treatment**: Menyesuaikan struktur identifikasi risiko dengan Renstra `SS 01`..`SS 08`, Laporan Triwulan `SK`, dan RKA 2026 menuju otomasi 2027.
- **Repositori `Document` dengan Pratinjau & Unduh Evidence Terisolasi**: Menjamin seluruh bukti pelaksanaan (`Choose File`) dapat dibuka langsung (`?view=1`), diunduh, serta muncul pada ekspor Excel dan PDF.
