<?php

use App\Models\RiskUnit;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Master Kategori Risiko Dinamis (KR-01 s/d KR-10+)
        if (! Schema::hasTable('risk_categories')) {
            Schema::create('risk_categories', function (Blueprint $table) {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name');
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 2. Perluas risk_units dengan kode singkatan & daftar jabatan resmi PIC di bawah unit
        Schema::table('risk_units', function (Blueprint $table) {
            if (! Schema::hasColumn('risk_units', 'code')) {
                $table->string('code', 24)->nullable()->after('id');
            }
            if (! Schema::hasColumn('risk_units', 'positions')) {
                $table->json('positions')->nullable()->after('name');
            }
        });

        // 3. Kunci akun pengguna berdasarkan Unit Kerja (users.risk_unit_id)
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'risk_unit_id')) {
                $table->foreignId('risk_unit_id')
                    ->nullable()
                    ->after('role')
                    ->constrained('risk_units')
                    ->nullOnDelete();
            }
        });

        // 4. Pengelolaan Periode Tahunan, Fase Pengisian, & Tenggat Waktu (Deadline)
        if (! Schema::hasTable('risk_periods')) {
            Schema::create('risk_periods', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('year')->unique();
                $table->string('name');
                $table->string('status', 20)->default('open'); // open | closed
                $table->string('active_phase', 20)->default('planning'); // planning | monitoring
                $table->unsignedTinyInteger('active_quarter')->default(1); // 1..4
                $table->boolean('is_active')->default(false);
                $table->dateTime('planning_deadline')->nullable();
                $table->dateTime('monitoring_deadline')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 5. Master Sasaran / Proses Kerja (2A, 2B, 2C, 2D 3-5 opsi Program Kerja)
        if (! Schema::hasTable('risk_objectives')) {
            Schema::create('risk_objectives', function (Blueprint $table) {
                $table->id();
                $table->foreignId('risk_unit_id')->nullable()->constrained('risk_units')->nullOnDelete();
                $table->foreignId('risk_period_id')->nullable()->constrained('risk_periods')->nullOnDelete();
                $table->string('code', 50);
                $table->string('name');
                $table->string('kpi_indicator');
                $table->json('work_programs');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 6. Perluas tabel risks untuk RR-1 bernomor, logika skip Residual, pembatalan validasi, & bukti dokumen
        Schema::table('risks', function (Blueprint $table) {
            if (! Schema::hasColumn('risks', 'risk_period_id')) {
                $table->foreignId('risk_period_id')->nullable()->after('user_id')->constrained('risk_periods')->nullOnDelete();
            }
            if (! Schema::hasColumn('risks', 'risk_category_id')) {
                $table->foreignId('risk_category_id')->nullable()->after('category')->constrained('risk_categories')->nullOnDelete();
            }
            if (! Schema::hasColumn('risks', 'risk_objective_id')) {
                $table->foreignId('risk_objective_id')->nullable()->after('risk_unit_id')->constrained('risk_objectives')->nullOnDelete();
            }
            if (! Schema::hasColumn('risks', 'objective_code')) {
                $table->string('objective_code', 60)->nullable()->after('objective');
            }
            if (! Schema::hasColumn('risks', 'kpi_indicator')) {
                $table->string('kpi_indicator')->nullable()->after('objective_code');
            }
            if (! Schema::hasColumn('risks', 'work_program')) {
                $table->string('work_program')->nullable()->after('kpi_indicator');
            }
            if (! Schema::hasColumn('risks', 'related_unit')) {
                $table->string('related_unit')->nullable()->after('owner');
            }
            if (! Schema::hasColumn('risks', 'control_execution_status')) {
                $table->string('control_execution_status', 60)->default('Dijalankan')->after('control_execution');
            }
            if (! Schema::hasColumn('risks', 'residual_skipped')) {
                $table->boolean('residual_skipped')->default(false)->after('ir');
            }
            if (! Schema::hasColumn('risks', 'is_unlocked')) {
                $table->boolean('is_unlocked')->default(false)->after('reviewed_at');
            }
            if (! Schema::hasColumn('risks', 'unlocked_until')) {
                $table->dateTime('unlocked_until')->nullable()->after('is_unlocked');
            }
            if (! Schema::hasColumn('risks', 'evidence_path')) {
                $table->string('evidence_path', 500)->nullable()->after('monitoring_note');
            }
            if (! Schema::hasColumn('risks', 'evidence_original_name')) {
                $table->string('evidence_original_name')->nullable()->after('evidence_path');
            }
        });

        // 7. Rincian Tindakan Mitigasi Dinamis ([+ Tambah Tindakan]) & Matriks Monitoring 12 Bulan
        if (! Schema::hasTable('risk_mitigation_actions')) {
            Schema::create('risk_mitigation_actions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('risk_id')->constrained('risks')->cascadeOnDelete();
                $table->unsignedSmallInteger('sort_order')->default(1);
                $table->text('description');
                $table->string('pic')->nullable();
                $table->json('target_months')->nullable(); // [1..12]
                $table->json('actual_months')->nullable(); // [1..12]
                $table->string('status', 60)->default('Belum Dilaksanakan');
                $table->unsignedTinyInteger('realization_pct')->default(0);
                $table->text('monitoring_note')->nullable();
                $table->string('evidence_path', 500)->nullable();
                $table->string('evidence_original_name')->nullable();
                $table->timestamps();
            });
        }

        // 8. Permohonan Pembukaan Kunci (Request Unlock) saat melewati tenggat waktu
        if (! Schema::hasTable('unlock_requests')) {
            Schema::create('unlock_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('risk_period_id')->constrained('risk_periods')->cascadeOnDelete();
                $table->foreignId('risk_unit_id')->constrained('risk_units')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('risk_id')->nullable()->constrained('risks')->nullOnDelete();
                $table->string('phase', 20)->default('planning'); // planning | monitoring
                $table->text('reason');
                $table->string('status', 20)->default('pending'); // pending | approved | rejected
                $table->text('admin_note')->nullable();
                $table->dateTime('unlocked_until')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('reviewed_at')->nullable();
                $table->timestamps();
            });
        }

        // 9. Sistem Notifikasi & Komunikasi Dua Arah Real-Time
        if (! Schema::hasTable('system_notifications')) {
            Schema::create('system_notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('recipient_user_id')->nullable()->constrained('users')->cascadeOnDelete();
                $table->foreignId('recipient_risk_unit_id')->nullable()->constrained('risk_units')->cascadeOnDelete();
                $table->boolean('for_admin')->default(false)->index();
                $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('risk_id')->nullable()->constrained('risks')->nullOnDelete();
                $table->string('type', 40);
                $table->string('title');
                $table->text('message');
                $table->string('action_url', 500)->nullable();
                $table->dateTime('read_at')->nullable();
                $table->timestamps();
            });
        }

        // 10. Pengumuman / Broadcast (Global & Tertarget per Unit Kerja)
        if (! Schema::hasTable('announcements')) {
            Schema::create('announcements', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->text('body');
                $table->string('scope', 20)->default('global'); // global | targeted
                $table->string('label', 60)->default('Kebijakan Risiko');
                $table->boolean('is_active')->default(true);
                $table->dateTime('expires_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('announcement_risk_unit')) {
            Schema::create('announcement_risk_unit', function (Blueprint $table) {
                $table->foreignId('announcement_id')->constrained('announcements')->cascadeOnDelete();
                $table->foreignId('risk_unit_id')->constrained('risk_units')->cascadeOnDelete();
                $table->primary(['announcement_id', 'risk_unit_id']);
            });
        }

        $now = now();

        // Seed Master Kategori Risiko KR-01 s/d KR-10
        $defaultCategories = [
            1 => ['KR-01', 'Strategis & Perencanaan'],
            2 => ['KR-02', 'Akademik & Penjaminan Mutu'],
            3 => ['KR-03', 'Penelitian, PkM & Inovasi'],
            4 => ['KR-04', 'Kemahasiswaan & Lulusan'],
            5 => ['KR-05', 'SDM'],
            6 => ['KR-06', 'Keuangan & Anggaran'],
            7 => ['KR-07', 'Hukum, Kepatuhan & Tata Kelola'],
            8 => ['KR-08', 'Teknologi Informasi & Data'],
            9 => ['KR-09', 'Operasional, Sarpras & K3'],
            10 => ['KR-10', 'Reputasi, Stakeholder & Kemitraan'],
        ];
        foreach ($defaultCategories as $order => [$code, $name]) {
            if (! DB::table('risk_categories')->where('code', $code)->exists()) {
                DB::table('risk_categories')->insert([
                    'code' => $code,
                    'name' => $name,
                    'sort_order' => $order,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Seed kode unit & daftar jabatan resmi PIC untuk 30 Unit Kerja Bab 2.6
        foreach (RiskUnit::OFFICIAL_UNIT_DEFINITIONS as $def) {
            $existing = DB::table('risk_units')->where('name', $def['name'])->first();
            if ($existing) {
                DB::table('risk_units')->where('id', $existing->id)->update([
                    'code' => $existing->code ?: $def['code'],
                    'positions' => $existing->positions ?: json_encode($def['positions'], JSON_UNESCAPED_UNICODE),
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('risk_units')->insert([
                    'code' => $def['code'],
                    'name' => $def['name'],
                    'positions' => json_encode($def['positions'], JSON_UNESCAPED_UNICODE),
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Seed Periode Arsip 2025 (Closed) & Periode Aktif 2026 (Open)
        if (! DB::table('risk_periods')->where('year', 2025)->exists()) {
            DB::table('risk_periods')->insert([
                'year' => 2025,
                'name' => 'Arsip Periode Tahunan 2025',
                'status' => 'closed',
                'active_phase' => 'monitoring',
                'active_quarter' => 4,
                'is_active' => false,
                'planning_deadline' => '2025-02-28 23:59:59',
                'monitoring_deadline' => '2025-12-20 23:59:59',
                'notes' => 'Arsip historis permanen tahun anggaran 2025 (hanya baca).',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (! DB::table('risk_periods')->where('year', 2026)->exists()) {
            DB::table('risk_periods')->insert([
                'year' => 2026,
                'name' => 'Periode Tahun Anggaran 2026',
                'status' => 'open',
                'active_phase' => 'planning',
                'active_quarter' => 1,
                'is_active' => true,
                'planning_deadline' => '2026-12-31 23:59:59',
                'monitoring_deadline' => '2026-12-31 23:59:59',
                'notes' => 'Siklus aktif pengisian Risk Register ITPLN Tahun Anggaran 2026.',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $period2026Id = DB::table('risk_periods')->where('year', 2026)->value('id');

        // Seed Master Sasaran & 3-5 Opsi Program Kerja Pencapaian
        $defaultObjectives = [
            [
                'code' => 'SK-ITPLN-01',
                'name' => 'Peningkatan Mutu Pembelajaran, Kurikulum, dan Akreditasi Program Studi',
                'kpi_indicator' => 'Persentase program studi terakreditasi Unggul / Internasional (%)',
                'work_programs' => [
                    'Pemutakhiran kurikulum berbasis Outcome-Based Education (OBE) dan kebutuhan transisi energi',
                    'Pendampingan penyusunan dokumen LED & LKPS akreditasi nasional/internasional',
                    'Audit Mutu Internal (AMI) siklus semester berjalan dan tindak lanjut temuan',
                    'Peningkatan kompetensi pedagogik dosen dan sertifikasi keahlian industri',
                ],
            ],
            [
                'code' => 'SK-ITPLN-02',
                'name' => 'Penguatan Kinerja Penelitian Terapan, Publikasi Bereputasi, dan Hilirisasi Inovasi',
                'kpi_indicator' => 'Jumlah publikasi terindeks bereputasi dan produk inovasi yang dihilirisasi',
                'work_programs' => [
                    'Hibah internal penelitian terapan ketenagalistrikan dan energi terbarukan',
                    'Klinik penulisan artikel ilmiah bereputasi internasional dan pendaftaran HKI/Paten',
                    'Kolaborasi riset bersama PLN Group dan mitra industri energi',
                    'Pengabdian kepada masyarakat berbasis solusi elektrifikasi dan efisiensi energi',
                ],
            ],
            [
                'code' => 'SK-ITPLN-03',
                'name' => 'Keandalan Infrastruktur Teknologi Informasi, Keamanan Siber, dan Integrasi Data Kampus',
                'kpi_indicator' => 'Tingkat ketersediaan layanan sistem informasi utama (SLA Uptime >= 99,5%)',
                'work_programs' => [
                    'Pencadangan terjadwal (automated backup) dan uji pemulihan bencana pusat data',
                    'Audit keamanan aplikasi (vulnerability assessment) dan penguatan kontrol akses',
                    'Sinkronisasi pangkalan data akademik, keuangan, dan pelaporan PDDikti tepat waktu',
                    'Peremajaan perangkat jaringan inti dan redundansi konektivitas internet kampus',
                ],
            ],
            [
                'code' => 'SK-ITPLN-04',
                'name' => 'Ketertiban Perencanaan Anggaran, Akuntabilitas Keuangan, dan Optimalisasi Pendapatan',
                'kpi_indicator' => 'Persentase serapan anggaran tepat sasaran dan opini audit keuangan Wajar Tanpa Pengecualian',
                'work_programs' => [
                    'Penyusunan dan pengendalian RKAT berbasis kinerja unit kerja',
                    'Verifikasi kepatuhan dokumen pertanggungjawaban keuangan dan pajak bulanan',
                    'Rekonsiliasi penerimaan pendidikan, kerja sama, dan pencatatan aset tetap',
                    'Pengembangan unit usaha, pelatihan profesional, dan inkubasi bisnis kampus',
                ],
            ],
            [
                'code' => 'SK-ITPLN-05',
                'name' => 'Pengembangan Kompetensi SDM, Budaya Kinerja, dan Keselamatan Kerja (K3) Lingkungan Kampus',
                'kpi_indicator' => 'Indeks kepuasan & kompetensi SDM serta nihil kecelakaan kerja fatal (Zero Fatality K3)',
                'work_programs' => [
                    'Perencanaan pemenuhan kualifikasi studi lanjut dan jabatan fungsional dosen/tendik',
                    'Evaluasi beban kerja, penilaian KPI individu berkala, dan program retensi talenta',
                    'Inspeksi berkala sarana laboratorium, kelistrikan gedung, APAR, dan jalur evakuasi K3',
                    'Pemeliharaan preventif fasilitas perkuliahan dan utilitas gedung kampus',
                ],
            ],
            [
                'code' => 'SK-ITPLN-06',
                'name' => 'Peningkatan Daya Tarik Admisi, Prestasi Mahasiswa, dan Keterserapan Lulusan',
                'kpi_indicator' => 'Rasio keketatan pendaftar mahasiswa baru dan persentase lulusan bekerja <= 6 bulan',
                'work_programs' => [
                    'Kampanye pemasaran admisi terpadu dan kemitraan sekolah menengah unggulan',
                    'Pembinaan kompetisi mahasiswa tingkat nasional/internasional dan layanan konseling',
                    'Penyelenggaraan bursa karir, magang industri terstruktur, dan penelusuran alumni (tracer study)',
                    'Perluasan kerja sama dalam negeri dan internasional (joint program & sertifikasi profesi)',
                ],
            ],
            [
                'code' => 'SK-ITPLN-07',
                'name' => 'Penguatan Tata Kelola Institusi, Kepatuhan Hukum, dan Manajemen Risiko Terpadu',
                'kpi_indicator' => 'Persentase kepatuhan regulasi internal/eksternal dan ketuntasan tindak lanjut evaluasi risiko',
                'work_programs' => [
                    'Harmonisasi peraturan rektor, SOP lintas bagian, dan penelaahan dokumen perjanjian hukum',
                    'Penyusunan, peninjauan, dan pemantauan triwulanan Risk Register ISO 31000 seluruh unit',
                    'Pelaksanaan pengawasan internal berbasis risiko dan pemantauan tindak lanjut rekomendasi SPI',
                    'Pengelolaan komunikasi publik, reputasi institusi, dan layanan keterbukaan pemangku kepentingan',
                ],
            ],
        ];

        foreach ($defaultObjectives as $obj) {
            if (! DB::table('risk_objectives')->where('code', $obj['code'])->exists()) {
                DB::table('risk_objectives')->insert([
                    'risk_unit_id' => null,
                    'risk_period_id' => $period2026Id,
                    'code' => $obj['code'],
                    'name' => $obj['name'],
                    'kpi_indicator' => $obj['kpi_indicator'],
                    'work_programs' => json_encode($obj['work_programs'], JSON_UNESCAPED_UNICODE),
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Selaraskan data risiko eksisting agar kompatibel penuh
        if ($period2026Id) {
            DB::table('risks')->whereNull('risk_period_id')->update(['risk_period_id' => $period2026Id]);
        }

        $catMap = DB::table('risk_categories')->pluck('id', 'sort_order');
        foreach ($catMap as $catNumber => $catId) {
            DB::table('risks')
                ->where('category', $catNumber)
                ->whereNull('risk_category_id')
                ->update(['risk_category_id' => $catId]);
        }

        DB::table('risks')->where('status', 'Rencana')->update(['status' => 'Belum Dilaksanakan']);
        DB::table('risks')->where('status', 'On Progress')->update(['status' => 'Sedang Dilaksanakan (On Going)']);
        DB::table('risks')->where('status', 'Selesai')->update(['status' => 'Selesai Dilaksanakan']);
        DB::table('risks')->where('control_execution', 0)->update([
            'control_execution_status' => 'Tidak Dijalankan / Belum Dijalankan',
        ]);

        // Konversi action teks lama ke tabel risk_mitigation_actions bila belum ada baris rincian
        $existingRisks = DB::table('risks')->whereNotNull('action')->where('action', '!=', '')->get();
        foreach ($existingRisks as $row) {
            $hasItems = DB::table('risk_mitigation_actions')->where('risk_id', $row->id)->exists();
            if (! $hasItems) {
                DB::table('risk_mitigation_actions')->insert([
                    'risk_id' => $row->id,
                    'sort_order' => 1,
                    'description' => $row->action,
                    'pic' => $row->pic,
                    'target_months' => json_encode([1, 2, 3]),
                    'actual_months' => json_encode([]),
                    'status' => $row->status ?: 'Belum Dilaksanakan',
                    'realization_pct' => $row->realization_pct ?? 0,
                    'monitoring_note' => $row->monitoring_note,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_risk_unit');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('system_notifications');
        Schema::dropIfExists('unlock_requests');
        Schema::dropIfExists('risk_mitigation_actions');

        Schema::table('risks', function (Blueprint $table) {
            foreach (['risk_period_id', 'risk_category_id', 'risk_objective_id'] as $fk) {
                if (Schema::hasColumn('risks', $fk)) {
                    $table->dropConstrainedForeignId($fk);
                }
            }
            $cols = array_filter([
                'objective_code', 'kpi_indicator', 'work_program', 'related_unit',
                'control_execution_status', 'residual_skipped', 'is_unlocked', 'unlocked_until',
                'evidence_path', 'evidence_original_name',
            ], fn (string $c) => Schema::hasColumn('risks', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::dropIfExists('risk_objectives');
        Schema::dropIfExists('risk_periods');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'risk_unit_id')) {
                $table->dropConstrainedForeignId('risk_unit_id');
            }
        });

        Schema::table('risk_units', function (Blueprint $table) {
            $cols = array_filter(['code', 'positions'], fn (string $c) => Schema::hasColumn('risk_units', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::dropIfExists('risk_categories');
    }
};
