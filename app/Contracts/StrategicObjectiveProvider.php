<?php

namespace App\Contracts;

use App\Models\RiskObjective;
use Illuminate\Support\Collection;

interface StrategicObjectiveProvider
{
    /**
     * Daftar 8 Sasaran Strategis (SS-01 s/d SS-08) resmi.
     *
     * @return array<string, array{code: string, short_name: string, full_name: string, dropdown_label: string}>
     */
    public function getStrategicObjectives(): array;

    /**
     * Seluruh Sasaran Kinerja (SK) aktif milik suatu unit kerja pada periode tertentu.
     *
     * @return Collection<int, RiskObjective>
     */
    public function getUnitObjectives(?int $unitId, ?int $periodId = null): Collection;

    /**
     * Daftar kode SK yang sudah dipakai oleh entri risiko milik unit tersebut pada periode yang sama.
     *
     * @return array<int, string>
     */
    public function getUsedSkCodes(?int $unitId, ?int $periodId, ?int $ignoreRiskId = null): array;

    /**
     * Daftar SK yang tersedia untuk dipilih unit (menyaring SK yang sudah dipakai,
     * kecuali SK milik risiko yang sedang diedit).
     *
     * @return Collection<int, RiskObjective>
     */
    public function getAvailableUnitObjectives(
        ?int $unitId,
        ?int $periodId = null,
        ?int $ignoreRiskId = null,
        ?string $alwaysIncludeSkCode = null
    ): Collection;

    /**
     * Validasi backend: memastikan satu SK tidak dipakai dua kali oleh unit yang sama pada periode yang sama.
     */
    public function isSkCodeUsed(?int $unitId, ?int $periodId, string $skCode, ?int $ignoreRiskId = null): bool;

    /**
     * Mencari objek RiskObjective yang valid untuk unit berdasarkan ID atau kode SK.
     */
    public function findObjectiveForUnit(?int $unitId, ?int $periodId, ?string $skCode, ?int $objectiveId = null): ?RiskObjective;

    /**
     * Katalog pilihan Indikator Kinerja (2C) dikelompokkan per SS-01 s/d SS-08.
     *
     * @return array<string, array<int, string>>
     */
    public function getKpiCatalogBySs(): array;
}
