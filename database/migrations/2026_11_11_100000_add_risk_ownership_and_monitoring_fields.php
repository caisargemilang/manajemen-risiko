<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_units', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $timestamp = now();
        DB::table('risk_units')->insert(array_map(
            fn (string $name): array => [
                'name' => $name,
                'is_active' => true,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
            [
                'Rektorat',
                'Pusat Perencanaan dan Pengembangan (PPP)',
                'Pusat Penjaminan Mutu (PJM)',
                'Satuan Pengawasan Internal (SPI)',
                'Fakultas Ketenagalistrikan dan Energi Terbarukan (FKET)',
                'Fakultas Teknologi dan Bisnis Energi (FTBE)',
                'Fakultas Teknologi dan Infrastruktur Kewilayahan (FTIK)',
                'Fakultas Teknologi Energi (FTEN)',
                'Sekolah Pascasarjana',
                'Sekolah Vokasi',
            ],
        ));

        Schema::table('risks', function (Blueprint $table) {
            $table->foreignId('risk_unit_id')->nullable()->after('user_id')->constrained('risk_units')->nullOnDelete();
            $table->date('next_review_date')->nullable()->after('due');
            $table->text('monitoring_note')->nullable()->after('next_review_date');
        });
    }

    public function down(): void
    {
        Schema::table('risks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('risk_unit_id');
            $table->dropColumn(['next_review_date', 'monitoring_note']);
        });

        Schema::dropIfExists('risk_units');
    }
};