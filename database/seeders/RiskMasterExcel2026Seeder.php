<?php

namespace Database\Seeders;

use App\Models\RiskCategory;
use App\Models\RiskObjective;
use App\Models\RiskPeriod;
use App\Models\RiskUnit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RiskMasterExcel2026Seeder extends Seeder
{
    public function run(): void
    {
        $datasetPath = database_path('data/excel_master_2026.php');
        if (! is_file($datasetPath)) {
            $this->command?->error('Berkas dataset Excel master tidak ditemukan: ' . $datasetPath);

            return;
        }

        $dataset = require $datasetPath;
        $officialSs = $dataset['official_ss'] ?? [];
        $officialKr = $dataset['official_kr'] ?? [];
        $unitObjectives = $dataset['unit_objectives'] ?? [];

        DB::transaction(function () use ($officialSs, $officialKr, $unitObjectives): void {
            // 1. Pastikan seluruh 34 unit kerja tersedia (tanpa mengubah akun atau kata sandi)
            $unitsByCode = [];
            foreach (RiskUnit::ORG_STRUCTURE_2026 as $def) {
                $unit = RiskUnit::firstOrCreate(
                    ['code' => $def['code']],
                    [
                        'name' => $def['name'],
                        'parent_group' => $def['parent_group'],
                        'org_tier_color' => $def['org_tier_color'],
                        'head_title' => $def['head_title'],
                        'positions' => $def['positions'],
                        'is_active' => true,
                    ]
                );
                $unitsByCode[$def['code']] = $unit;
            }

            // 2. Sinkronkan Master Kategori Risiko KR-01 s/d KR-10 beserta definisi dari Master Kriteria Severity
            foreach ($officialKr as $kr) {
                RiskCategory::updateOrCreate(
                    ['code' => $kr['code']],
                    [
                        'name' => $kr['name'],
                        'description' => $kr['description'],
                        'sort_order' => $kr['sort_order'],
                        'is_active' => true,
                    ]
                );
            }

            $period2026 = RiskPeriod::where('year', 2026)->first()
                ?? RiskPeriod::current();
            $periodId = $period2026?->id;

            // 3. Nonaktifkan (JANGAN hapus) baris sasaran generik lama yang tidak tertaut risiko
            RiskObjective::query()
                ->whereNull('risk_unit_id')
                ->whereDoesntHave('risks')
                ->update(['is_active' => false]);

            // 4. Upsert seluruh SK per unit kerja dari dataset Excel 2026 (tanpa angka anggaran RKA)
            $now = now();
            foreach ($unitObjectives as $unitCode => $rows) {
                $unit = $unitsByCode[$unitCode] ?? RiskUnit::where('code', $unitCode)->first();
                if (! $unit) {
                    continue;
                }

                $existingBySk = RiskObjective::query()
                    ->where('risk_unit_id', $unit->id)
                    ->get()
                    ->keyBy('sk_code');

                $toInsert = [];
                foreach ($rows as $row) {
                    $ssCode = RiskObjective::normalizeSsCode($row['ss_code'] ?? 'SS-06');
                    $ssMeta = $officialSs[$ssCode] ?? [
                        'short_name' => RiskObjective::ssShortName($ssCode),
                        'full_name' => RiskObjective::ssFullDescription($ssCode),
                    ];
                    $skCode = (string) ($row['sk_code'] ?? '');
                    if ($skCode === '') {
                        continue;
                    }

                    $workProgram = trim((string) ($row['work_program'] ?? ''));
                    $workPrograms = $workProgram !== '' ? [$workProgram] : [];

                    $payload = [
                        'risk_unit_id' => $unit->id,
                        'risk_period_id' => $periodId,
                        'ss_code' => $ssCode,
                        'ss_short_name' => $ssMeta['short_name'],
                        'ss_name' => $ssMeta['full_name'],
                        'sk_code' => $skCode,
                        'code' => $skCode,
                        'name' => (string) ($row['name'] ?? $skCode),
                        'strategy' => $row['strategy'] ?? null,
                        'kpi_indicator' => (string) ($row['kpi_indicator'] ?? ''),
                        'work_programs' => json_encode($workPrograms, JSON_UNESCAPED_UNICODE),
                        'is_active' => true,
                        'source' => 'excel_2026',
                        'updated_at' => $now,
                    ];

                    if ($existingBySk->has($skCode)) {
                        $existingModel = $existingBySk->get($skCode);
                        DB::table('risk_objectives')
                            ->where('id', $existingModel->id)
                            ->update($payload);
                    } else {
                        $payload['created_at'] = $now;
                        $toInsert[] = $payload;
                    }
                }

                if ($toInsert !== []) {
                    foreach (array_chunk($toInsert, 100) as $chunk) {
                        DB::table('risk_objectives')->insert($chunk);
                    }
                }
            }
        });

        $totalUnitSk = RiskObjective::whereNotNull('risk_unit_id')->where('is_active', true)->count();
        $this->command?->info("Master Excel 2026 tersinkron: 8 SS resmi, 10 Kategori Risiko (KR-01 s/d KR-10), dan {$totalUnitSk} Sasaran Kinerja unit aktif.");
    }
}
