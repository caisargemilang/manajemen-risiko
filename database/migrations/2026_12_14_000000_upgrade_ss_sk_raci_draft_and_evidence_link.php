<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('risk_categories', function (Blueprint $table) {
            if (! Schema::hasColumn('risk_categories', 'description')) {
                $table->text('description')->nullable()->after('name');
            }
        });

        Schema::table('risk_objectives', function (Blueprint $table) {
            if (! Schema::hasColumn('risk_objectives', 'ss_short_name')) {
                $table->string('ss_short_name')->nullable()->after('ss_code');
            }
            if (! Schema::hasColumn('risk_objectives', 'strategy')) {
                $table->text('strategy')->nullable()->after('name');
            }
            if (! Schema::hasColumn('risk_objectives', 'source')) {
                $table->string('source', 40)->default('excel_2026')->after('is_active');
            }
        });

        Schema::table('risks', function (Blueprint $table) {
            if (! Schema::hasColumn('risks', 'evidence_url')) {
                $table->string('evidence_url', 1000)->nullable()->after('evidence_original_name');
            }
            if (! Schema::hasColumn('risks', 'submitted_at')) {
                $table->timestamp('submitted_at')->nullable()->after('review_status');
            }
        });

        Schema::table('risk_mitigation_actions', function (Blueprint $table) {
            if (! Schema::hasColumn('risk_mitigation_actions', 'evidence_url')) {
                $table->string('evidence_url', 1000)->nullable()->after('evidence_original_name');
            }
        });

        // Perlebar kolom work_program & kpi_indicator di MySQL/TiDB agar teks RKA panjang tidak terpotong
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE risks MODIFY kpi_indicator TEXT NULL');
            DB::statement('ALTER TABLE risks MODIFY work_program TEXT NULL');
        }

        // Normalisasi format kode SS lama ('SS 01' -> 'SS-01') secara aman tanpa menghapus data risiko/sasaran
        $ssMap = [
            'SS 01' => 'SS-01',
            'SS 02' => 'SS-02',
            'SS 03' => 'SS-03',
            'SS 04' => 'SS-04',
            'SS 05' => 'SS-05',
            'SS 06' => 'SS-06',
            'SS 07' => 'SS-07',
            'SS 08' => 'SS-08',
        ];
        foreach ($ssMap as $old => $new) {
            DB::table('risks')->where('ss_code', $old)->update(['ss_code' => $new]);
            DB::table('risk_objectives')->where('ss_code', $old)->update(['ss_code' => $new]);
        }

        // Backfill submitted_at untuk entri risiko yang sudah ada dan bukan draf
        DB::table('risks')
            ->whereNull('submitted_at')
            ->where('review_status', '!=', 'Draf')
            ->update(['submitted_at' => DB::raw('created_at')]);

        // Sinkronkan definisi 10 Kategori Risiko (KR-01 s/d KR-10) dari Master Kriteria Severity 2026
        $datasetPath = database_path('data/excel_master_2026.php');
        if (is_file($datasetPath)) {
            $dataset = require $datasetPath;
            $now = now();

            foreach (($dataset['official_kr'] ?? []) as $kr) {
                $exists = DB::table('risk_categories')->where('code', $kr['code'])->first();
                if ($exists) {
                    DB::table('risk_categories')->where('id', $exists->id)->update([
                        'name' => $kr['name'],
                        'description' => $kr['description'],
                        'sort_order' => $kr['sort_order'],
                        'updated_at' => $now,
                    ]);
                } else {
                    DB::table('risk_categories')->insert([
                        'code' => $kr['code'],
                        'name' => $kr['name'],
                        'description' => $kr['description'],
                        'sort_order' => $kr['sort_order'],
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            foreach (($dataset['official_ss'] ?? []) as $ssCode => $ss) {
                DB::table('risk_objectives')
                    ->where('ss_code', $ssCode)
                    ->update([
                        'ss_short_name' => $ss['short_name'],
                        'ss_name' => $ss['full_name'],
                    ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('risk_mitigation_actions', function (Blueprint $table) {
            if (Schema::hasColumn('risk_mitigation_actions', 'evidence_url')) {
                $table->dropColumn('evidence_url');
            }
        });

        Schema::table('risks', function (Blueprint $table) {
            $cols = array_filter(
                ['evidence_url', 'submitted_at'],
                fn (string $c) => Schema::hasColumn('risks', $c)
            );
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('risk_objectives', function (Blueprint $table) {
            $cols = array_filter(
                ['ss_short_name', 'strategy', 'source'],
                fn (string $c) => Schema::hasColumn('risk_objectives', $c)
            );
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('risk_categories', function (Blueprint $table) {
            if (Schema::hasColumn('risk_categories', 'description')) {
                $table->dropColumn('description');
            }
        });
    }
};
