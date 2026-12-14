<?php

namespace App\Services;

use App\Contracts\StrategicObjectiveProvider;
use App\Models\Risk;
use App\Models\RiskObjective;
use App\Models\RiskPeriod;
use App\Models\RiskUnit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LocalExcelObjectiveProvider implements StrategicObjectiveProvider
{
    /** @var array<string, mixed>|null */
    private static ?array $datasetCache = null;

    public function getStrategicObjectives(): array
    {
        $dataset = $this->dataset();
        $official = $dataset['official_ss'] ?? RiskObjective::OFFICIAL_SS_2026;
        $result = [];

        foreach ($official as $code => $meta) {
            $normalized = RiskObjective::normalizeSsCode($code);
            $short = (string) ($meta['short_name'] ?? RiskObjective::ssShortName($normalized));
            $full = (string) ($meta['full_name'] ?? RiskObjective::ssFullDescription($normalized));
            $result[$normalized] = [
                'code' => $normalized,
                'short_name' => $short,
                'full_name' => $full,
                'dropdown_label' => $normalized . ' - ' . $short,
            ];
        }

        return $result;
    }

    public function getUnitObjectives(?int $unitId, ?int $periodId = null): Collection
    {
        if (! $unitId) {
            return RiskObjective::query()
                ->where('is_active', true)
                ->orderBy('ss_code')
                ->orderBy('id')
                ->get();
        }

        $unit = RiskUnit::find($unitId);
        if ($unit) {
            $this->ensureUnitSeeded($unit, $periodId);
        }

        $unitRows = RiskObjective::query()
            ->where('is_active', true)
            ->where('risk_unit_id', $unitId)
            ->orderBy('ss_code')
            ->orderBy('id')
            ->get();

        if ($unitRows->isNotEmpty()) {
            return $unitRows;
        }

        // Fallback aman hanya untuk unit kustom baru yang belum memiliki daftar RKA di Excel 2026
        return RiskObjective::query()
            ->where('is_active', true)
            ->whereNull('risk_unit_id')
            ->orderBy('ss_code')
            ->orderBy('id')
            ->get();
    }

    public function getUsedSkCodes(?int $unitId, ?int $periodId, ?int $ignoreRiskId = null): array
    {
        if (! $unitId) {
            return [];
        }

        return Risk::query()
            ->where('risk_unit_id', $unitId)
            ->when($periodId, fn ($q) => $q->where('risk_period_id', $periodId))
            ->when($ignoreRiskId, fn ($q) => $q->where('id', '!=', $ignoreRiskId))
            ->whereNotNull('sk_code')
            ->where('sk_code', '!=', '')
            ->pluck('sk_code')
            ->map(fn ($code) => strtoupper(trim((string) $code)))
            ->unique()
            ->values()
            ->all();
    }

    public function getAvailableUnitObjectives(
        ?int $unitId,
        ?int $periodId = null,
        ?int $ignoreRiskId = null,
        ?string $alwaysIncludeSkCode = null
    ): Collection {
        $all = $this->getUnitObjectives($unitId, $periodId);
        $used = array_flip($this->getUsedSkCodes($unitId, $periodId, $ignoreRiskId));
        $keepCode = strtoupper(trim((string) ($alwaysIncludeSkCode ?? '')));

        $filtered = $all->filter(function (RiskObjective $obj) use ($used, $keepCode): bool {
            $sk = strtoupper(trim((string) ($obj->sk_code ?: $obj->code)));
            if ($keepCode !== '' && $sk === $keepCode) {
                return true;
            }

            return ! isset($used[$sk]);
        })->values();

        // Bila risiko lama merujuk ke SK non-aktif/lama saat mode edit, tetap sertakan agar prefill utuh
        if ($keepCode !== '' && ! $filtered->contains(fn (RiskObjective $o) => strtoupper(trim((string) ($o->sk_code ?: $o->code))) === $keepCode)) {
            $legacy = RiskObjective::query()
                ->where(function ($q) use ($keepCode): void {
                    $q->where('sk_code', $keepCode)->orWhere('code', $keepCode);
                })
                ->when($unitId, fn ($q) => $q->where(function ($inner) use ($unitId): void {
                    $inner->where('risk_unit_id', $unitId)->orWhereNull('risk_unit_id');
                }))
                ->first();

            if ($legacy) {
                $filtered->prepend($legacy);
            }
        }

        return $filtered;
    }

    public function isSkCodeUsed(?int $unitId, ?int $periodId, string $skCode, ?int $ignoreRiskId = null): bool
    {
        $normalized = strtoupper(trim($skCode));
        if (! $unitId || $normalized === '') {
            return false;
        }

        return Risk::query()
            ->where('risk_unit_id', $unitId)
            ->when($periodId, fn ($q) => $q->where('risk_period_id', $periodId))
            ->when($ignoreRiskId, fn ($q) => $q->where('id', '!=', $ignoreRiskId))
            ->whereNotNull('sk_code')
            ->whereRaw('UPPER(TRIM(sk_code)) = ?', [$normalized])
            ->exists();
    }

    public function findObjectiveForUnit(?int $unitId, ?int $periodId, ?string $skCode, ?int $objectiveId = null): ?RiskObjective
    {
        $unit = $unitId ? RiskUnit::find($unitId) : null;
        if ($unit) {
            $this->ensureUnitSeeded($unit, $periodId);
        }

        if ($objectiveId) {
            $found = RiskObjective::query()
                ->where('id', $objectiveId)
                ->when($unitId, fn ($q) => $q->where(function ($inner) use ($unitId): void {
                    $inner->where('risk_unit_id', $unitId)->orWhereNull('risk_unit_id');
                }))
                ->first();

            if ($found) {
                return $found;
            }
        }

        $normalizedSk = strtoupper(trim((string) ($skCode ?? '')));
        if ($normalizedSk === '') {
            return null;
        }

        if ($unitId) {
            $unitMatch = RiskObjective::query()
                ->where('risk_unit_id', $unitId)
                ->where(function ($q) use ($normalizedSk): void {
                    $q->whereRaw('UPPER(TRIM(sk_code)) = ?', [$normalizedSk])
                        ->orWhereRaw('UPPER(TRIM(code)) = ?', [$normalizedSk]);
                })
                ->first();

            if ($unitMatch) {
                return $unitMatch;
            }
        }

        return RiskObjective::query()
            ->whereNull('risk_unit_id')
            ->where(function ($q) use ($normalizedSk): void {
                $q->whereRaw('UPPER(TRIM(sk_code)) = ?', [$normalizedSk])
                    ->orWhereRaw('UPPER(TRIM(code)) = ?', [$normalizedSk]);
            })
            ->first();
    }

    public function getKpiCatalogBySs(): array
    {
        $dataset = $this->dataset();

        return (array) ($dataset['ss_kpi_catalog'] ?? []);
    }

    private function ensureUnitSeeded(RiskUnit $unit, ?int $periodId = null): void
    {
        $unitCode = strtoupper(trim((string) $unit->code));
        if ($unitCode === '') {
            return;
        }

        $alreadyExists = RiskObjective::query()
            ->where('risk_unit_id', $unit->id)
            ->exists();

        if ($alreadyExists) {
            return;
        }

        $dataset = $this->dataset();
        $rows = $dataset['unit_objectives'][$unitCode] ?? null;
        if (! is_array($rows) || $rows === []) {
            return;
        }

        $officialSs = $dataset['official_ss'] ?? RiskObjective::OFFICIAL_SS_2026;
        $targetPeriodId = $periodId
            ?? RiskPeriod::where('year', 2026)->value('id')
            ?? RiskPeriod::current()?->id;
        $now = now();

        $inserts = [];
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

            $inserts[] = [
                'risk_unit_id' => $unit->id,
                'risk_period_id' => $targetPeriodId,
                'ss_code' => $ssCode,
                'ss_short_name' => $ssMeta['short_name'],
                'ss_name' => $ssMeta['full_name'],
                'sk_code' => $skCode,
                'code' => $skCode,
                'name' => (string) ($row['name'] ?? $skCode),
                'strategy' => $row['strategy'] ?? null,
                'kpi_indicator' => (string) ($row['kpi_indicator'] ?? ''),
                'work_programs' => json_encode($workProgram !== '' ? [$workProgram] : [], JSON_UNESCAPED_UNICODE),
                'is_active' => true,
                'source' => 'excel_2026',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($inserts !== []) {
            DB::table('risk_objectives')->insert($inserts);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function dataset(): array
    {
        if (self::$datasetCache !== null) {
            return self::$datasetCache;
        }

        $path = database_path('data/excel_master_2026.php');
        self::$datasetCache = is_file($path) ? (array) require $path : [];

        return self::$datasetCache;
    }
}
