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
        Schema::table('risks', function (Blueprint $table) {
            if (! Schema::hasColumn('risks', 'control_availability')) {
                $table->string('control_availability')->default('Ada (Formal)')->after('source');
            }
            if (! Schema::hasColumn('risks', 'control_adequacy')) {
                $table->string('control_adequacy')->default('Memadai')->after('control_availability');
            }
            if (! Schema::hasColumn('risks', 'control_execution')) {
                $table->unsignedTinyInteger('control_execution')->default(100)->after('control_adequacy');
            }
            if (! Schema::hasColumn('risks', 'lt')) {
                $table->unsignedTinyInteger('lt')->nullable()->after('ir');
            }
            if (! Schema::hasColumn('risks', 'it')) {
                $table->unsignedTinyInteger('it')->nullable()->after('lt');
            }
            if (! Schema::hasColumn('risks', 'realization_pct')) {
                $table->unsignedTinyInteger('realization_pct')->default(0)->after('status');
            }
            if (! Schema::hasColumn('risks', 'approved_by_name')) {
                $table->string('approved_by_name')->nullable()->after('monitoring_note');
            }
            if (! Schema::hasColumn('risks', 'approved_at')) {
                $table->date('approved_at')->nullable()->after('approved_by_name');
            }
        });

        DB::table('risks')->whereNull('lt')->update([
            'lt' => DB::raw('lr'),
            'it' => DB::raw('ir'),
        ]);

        // Selaraskan penamaan unit lama ke nomenklatur resmi Bab 2.6 tanpa memutus relasi foreign key
        $renames = [
            'Rektorat' => 'Bagian Pemasaran dan Admisi (BPA)',
            'Pusat Perencanaan dan Pengembangan (PPP)' => 'Pusat Perencanaan dan Pengembangan (PRP)',
            'Pusat Penjaminan Mutu (PJM)' => 'Pusat Jaminan Mutu (PJM)',
            'Satuan Pengawasan Internal (SPI)' => 'Satuan Pengawas Internal (SPI)',
            'Fakultas Teknologi dan Infrastruktur Kewilayahan (FTIK)' => 'Fakultas Teknologi Infrastruktur dan Kewilayahan (FTIK)',
            'Fakultas Teknologi Energi (FTEN)' => 'Fakultas Telematika Energi (FTEN)',
        ];

        $timestamp = now();
        foreach ($renames as $oldName => $newName) {
            $oldExists = DB::table('risk_units')->where('name', $oldName)->exists();
            $newExists = DB::table('risk_units')->where('name', $newName)->exists();
            if ($oldExists && ! $newExists) {
                DB::table('risk_units')->where('name', $oldName)->update([
                    'name' => $newName,
                    'updated_at' => $timestamp,
                ]);
            }
        }

        foreach (RiskUnit::OFFICIAL_UNITS as $officialName) {
            if (! DB::table('risk_units')->where('name', $officialName)->exists()) {
                DB::table('risk_units')->insert([
                    'name' => $officialName,
                    'is_active' => true,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('risks', function (Blueprint $table) {
            $columns = array_filter(
                ['control_availability', 'control_adequacy', 'control_execution', 'lt', 'it', 'realization_pct', 'approved_by_name', 'approved_at'],
                fn (string $column): bool => Schema::hasColumn('risks', $column)
            );
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
