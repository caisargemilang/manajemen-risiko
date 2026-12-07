<?php

use App\Models\RiskObjective;
use App\Models\RiskPeriod;
use App\Models\RiskUnit;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Perluas system_notifications untuk perilaku hilang otomatis (aksi vs informasi) & broadcast global
        Schema::table('system_notifications', function (Blueprint $table) {
            if (! Schema::hasColumn('system_notifications', 'requires_action')) {
                $table->boolean('requires_action')->default(false)->after('type');
            }
            if (! Schema::hasColumn('system_notifications', 'resolved_at')) {
                $table->dateTime('resolved_at')->nullable()->after('read_at');
            }
            if (! Schema::hasColumn('system_notifications', 'is_broadcast')) {
                $table->boolean('is_broadcast')->default(false)->after('for_admin');
            }
        });

        // Bersihkan notifikasi monitoring pasif lama dari lonceng notifikasi
        DB::table('system_notifications')
            ->where('title', 'like', 'Laporan Monitoring Masuk%')
            ->delete();

        // Tandai notifikasi lama yang bersifat actionable
        DB::table('system_notifications')
            ->whereIn('type', ['submission', 'unlock_request', 'revision', 'rejected', 'unlocked'])
            ->update(['requires_action' => true]);

        // 2. Tabel Riwayat Evaluasi / Audit Trail Permanen & Diff Presisi (Bagian C)
        if (! Schema::hasTable('risk_histories')) {
            Schema::create('risk_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('risk_id')->constrained('risks')->cascadeOnDelete();
                $table->foreignId('risk_unit_id')->nullable()->constrained('risk_units')->nullOnDelete();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('actor_role', 20)->default('unit'); // admin | unit
                $table->string('action', 40); // submitted | revised_by_unit | monitoring_updated | evidence_uploaded | approved | revision_requested | rejected | unlocked
                $table->string('review_status', 40)->nullable();
                $table->text('note')->nullable();
                $table->json('changed_fields')->nullable();
                $table->timestamps();
            });
        }

        // 3. Perluas risk_units sesuai Bagan Struktur Organisasi ITPLN 2026 (biru, hijau, cokelat muda)
        Schema::table('risk_units', function (Blueprint $table) {
            if (! Schema::hasColumn('risk_units', 'parent_group')) {
                $table->string('parent_group', 120)->nullable()->after('name');
            }
            if (! Schema::hasColumn('risk_units', 'org_tier_color')) {
                $table->string('org_tier_color', 30)->default('cokelat_muda')->after('parent_group');
            }
            if (! Schema::hasColumn('risk_units', 'head_title')) {
                $table->string('head_title', 180)->nullable()->after('org_tier_color');
            }
        });

        $now = now();
        foreach (RiskUnit::ORG_STRUCTURE_2026 as $def) {
            $existing = DB::table('risk_units')
                ->where('code', $def['code'])
                ->orWhere('name', $def['name'])
                ->first();

            if ($existing) {
                DB::table('risk_units')->where('id', $existing->id)->update([
                    'code' => $def['code'],
                    'name' => $def['name'],
                    'parent_group' => $def['parent_group'],
                    'org_tier_color' => $def['org_tier_color'],
                    'head_title' => $def['head_title'],
                    'positions' => json_encode($def['positions'], JSON_UNESCAPED_UNICODE),
                    'is_active' => true,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('risk_units')->insert([
                    'code' => $def['code'],
                    'name' => $def['name'],
                    'parent_group' => $def['parent_group'],
                    'org_tier_color' => $def['org_tier_color'],
                    'head_title' => $def['head_title'],
                    'positions' => json_encode($def['positions'], JSON_UNESCAPED_UNICODE),
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // 4. Perluas risk_objectives untuk struktur SS 01 s/d SS 08 dan SK berjenjang (SS01-SK01, dst.)
        Schema::table('risk_objectives', function (Blueprint $table) {
            if (! Schema::hasColumn('risk_objectives', 'ss_code')) {
                $table->string('ss_code', 20)->nullable()->after('id');
            }
            if (! Schema::hasColumn('risk_objectives', 'ss_name')) {
                $table->string('ss_name')->nullable()->after('ss_code');
            }
            if (! Schema::hasColumn('risk_objectives', 'sk_code')) {
                $table->string('sk_code', 40)->nullable()->after('ss_name');
            }
        });

        // Nonaktifkan format lama SK-ITPLN-* dan isi Master SS 01 s/d SS 08 + turunan SK
        DB::table('risk_objectives')->where('code', 'like', 'SK-ITPLN-%')->update([
            'is_active' => false,
            'updated_at' => $now,
        ]);

        $activePeriodId = DB::table('risk_periods')->where('is_active', true)->value('id')
            ?? DB::table('risk_periods')->orderByDesc('year')->value('id');

        foreach (RiskObjective::DEFAULT_SS_SK_2026 as $item) {
            $exists = DB::table('risk_objectives')->where('sk_code', $item['sk_code'])->exists();
            if (! $exists) {
                DB::table('risk_objectives')->insert([
                    'risk_unit_id' => null,
                    'risk_period_id' => $activePeriodId,
                    'ss_code' => $item['ss_code'],
                    'ss_name' => $item['ss_name'],
                    'sk_code' => $item['sk_code'],
                    'code' => $item['sk_code'],
                    'name' => $item['sk_name'],
                    'kpi_indicator' => $item['kpi_hint'],
                    'work_programs' => json_encode([], JSON_UNESCAPED_UNICODE),
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // 5. Perluas tabel risks untuk SS/SK, Matriks RACI, Strategi Treatment baru, Media & Frekuensi Pemantauan, serta Catatan Admin Permanen
        Schema::table('risks', function (Blueprint $table) {
            if (! Schema::hasColumn('risks', 'ss_code')) {
                $table->string('ss_code', 20)->nullable()->after('risk_objective_id');
            }
            if (! Schema::hasColumn('risks', 'sk_code')) {
                $table->string('sk_code', 40)->nullable()->after('ss_code');
            }
            if (! Schema::hasColumn('risks', 'raci_r')) {
                $table->string('raci_r')->nullable()->after('related_unit');
            }
            if (! Schema::hasColumn('risks', 'raci_a')) {
                $table->string('raci_a')->nullable()->after('raci_r');
            }
            if (! Schema::hasColumn('risks', 'raci_c')) {
                $table->string('raci_c')->nullable()->after('raci_a');
            }
            if (! Schema::hasColumn('risks', 'raci_i')) {
                $table->string('raci_i')->nullable()->after('raci_c');
            }
            if (! Schema::hasColumn('risks', 'monitoring_media')) {
                $table->string('monitoring_media')->nullable()->after('due');
            }
            if (! Schema::hasColumn('risks', 'monitoring_frequency')) {
                $table->string('monitoring_frequency', 40)->default('Triwulan')->after('monitoring_media');
            }
            if (! Schema::hasColumn('risks', 'last_admin_note')) {
                $table->text('last_admin_note')->nullable()->after('review_note');
            }
        });

        // Migrasi opsi perlakuan lama ke 5 opsi standar baru (Avoiding, Reducing, Transferring, Accepting, Sharing)
        DB::table('risks')->where('option', 'Mitigasi')->update(['option' => 'Reducing']);
        DB::table('risks')->where('option', 'Alihkan')->update(['option' => 'Transferring']);
        DB::table('risks')->where('option', 'Hindari')->update(['option' => 'Avoiding']);
        DB::table('risks')->where('option', 'Terima')->update(['option' => 'Accepting']);
        DB::table('risks')
            ->whereNotNull('review_note')
            ->whereNull('last_admin_note')
            ->update(['last_admin_note' => DB::raw('review_note')]);
    }

    public function down(): void
    {
        Schema::table('risks', function (Blueprint $table) {
            $cols = array_filter([
                'ss_code', 'sk_code', 'raci_r', 'raci_a', 'raci_c', 'raci_i',
                'monitoring_media', 'monitoring_frequency', 'last_admin_note',
            ], fn (string $c) => Schema::hasColumn('risks', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('risk_objectives', function (Blueprint $table) {
            $cols = array_filter(['ss_code', 'ss_name', 'sk_code'], fn (string $c) => Schema::hasColumn('risk_objectives', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('risk_units', function (Blueprint $table) {
            $cols = array_filter(['parent_group', 'org_tier_color', 'head_title'], fn (string $c) => Schema::hasColumn('risk_units', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::dropIfExists('risk_histories');

        Schema::table('system_notifications', function (Blueprint $table) {
            $cols = array_filter(['requires_action', 'resolved_at', 'is_broadcast'], fn (string $c) => Schema::hasColumn('system_notifications', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
