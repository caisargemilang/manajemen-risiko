<?php

namespace App\Services;

use App\Models\Risk;
use App\Models\RiskCategory;
use App\Models\RiskObjective;
use App\Models\RiskUnit;
use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

class RiskRegisterSpreadsheet
{
    /**
     * Menghasilkan biner file .xlsx resmi Report Rekapitulasi Tahunan (diurutkan berdasarkan Kategori Risiko KR & Unit Kerja).
     *
     * @param  Collection<int, Risk>  $risks
     */
    public function generate(
        Collection $risks,
        bool $blankTemplate = false,
        string $contextLabel = 'Institut Teknologi PLN',
        int $periodYear = 2026
    ): string {
        $sortedRisks = $risks->sortBy([
            fn (Risk $a, Risk $b) => strcmp($a->category_code, $b->category_code),
            fn (Risk $a, Risk $b) => strcmp($a->riskUnit?->name ?? '', $b->riskUnit?->name ?? ''),
            fn (Risk $a, Risk $b) => strcmp($a->code, $b->code),
        ])->values();

        $tempFile = tempnam(sys_get_temp_dir(), 'itpln_xlsx_');
        if ($tempFile === false) {
            throw new RuntimeException('Gagal menyiapkan berkas sementara untuk ekspor Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tempFile, ZipArchive::OVERWRITE) !== true) {
            @unlink($tempFile);
            throw new RuntimeException('Gagal membuat arsip OpenXML Excel.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml($periodYear));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildMainRegisterSheet($sortedRisks, $blankTemplate, $contextLabel, $periodYear));
        $zip->addFromString('xl/worksheets/sheet2.xml', $this->buildMonitoringSheet($sortedRisks, $blankTemplate, $contextLabel, $periodYear));
        $zip->addFromString('xl/worksheets/sheet3.xml', $this->buildReferenceSheet());
        $zip->close();

        $binary = file_get_contents($tempFile);
        @unlink($tempFile);

        if ($binary === false) {
            throw new RuntimeException('Gagal membaca hasil berkas Excel.');
        }

        return $binary;
    }

    private function buildMainRegisterSheet(Collection $risks, bool $blankTemplate, string $contextLabel, int $periodYear): string
    {
        $cols = [
            1 => 6, 2 => 18, 3 => 30, 4 => 14, 5 => 16, 6 => 28, 7 => 28, 8 => 28,
            9 => 30, 10 => 24, 11 => 28, 12 => 14, 13 => 28, 14 => 24, 15 => 24, 16 => 30,
            17 => 13, 18 => 13, 19 => 18,
            20 => 18, 21 => 18, 22 => 22, 23 => 28,
            24 => 13, 25 => 13, 26 => 18, 27 => 20,
            28 => 20, 29 => 34, 30 => 22, 31 => 22, 32 => 24, 33 => 16, 34 => 20,
            35 => 13, 36 => 13, 37 => 20, 38 => 26, 39 => 20,
        ];

        $rowsXml = [];
        $merges = [
            'A1:AM1',
            'A2:AM2',
            'A4:P4',
            'Q4:S4',
            'T4:W4',
            'X4:AA4',
            'AB4:AH4',
            'AI4:AM4',
        ];

        $title = "REPORT REKAPITULASI MANAJEMEN RISIKO ISO 31000 TAHUN {$periodYear} - INSTITUT TEKNOLOGI PLN";
        $subtitle = $blankTemplate
            ? "TABEL OUTPUT KOSONG: RISK REGISTER 1 & RISK REGISTER 2 (PERIODE {$periodYear})"
            : "REKAPITULASI BUKU UNIT BERDASARKAN KATEGORI RISIKO (KR) & UNIT KERJA - " . strtoupper($contextLabel) . ' (DICETAK ' . now()->format('d/m/Y H:i') . ')';

        $rowsXml[] = $this->rowXml(1, [$this->cellXml(1, 1, $title, 1)], 28);
        $rowsXml[] = $this->rowXml(2, [$this->cellXml(1, 2, $subtitle, 2)], 20);

        $groupCells = [];
        for ($c = 1; $c <= 39; $c++) {
            $style = $c <= 16 ? 3 : 4;
            $label = match ($c) {
                1 => 'RISK REGISTER 1: PENETAPAN KONTEKS, SS/SK, RKA, IDENTIFIKASI & RACI (NOMOR 1 s/d 9)',
                17 => '1. SCORE INHERENT RISK',
                20 => '2. EXISTING CONTROL (PENGENDALIAN YANG ADA)',
                24 => '3. SCORE RESIDUAL RISK',
                28 => '4. RISK TREATMENT & RENCANA PEMANTAUAN',
                35 => '5. SKOR RISK AFTER MITIGATION, EVIDENCE & VALIDASI ADMIN',
                default => '',
            };
            $groupCells[] = $this->cellXml($c, 4, $label, $style);
        }
        $rowsXml[] = $this->rowXml(4, $groupCells, 26);

        $headers = [
            'No',
            'Kode Risiko',
            '1. Unit Kerja',
            '2A. Kode SS',
            '2B. Kode SK',
            'Uraian Sasaran',
            '2C. Indikator Kinerja Sasaran',
            '2D. Program Kerja (RKA)',
            '3. Peristiwa Risiko (Risk Event)',
            '4. Kategori Risiko (KR)',
            '5. Penyebab Risiko (Risk Cause)',
            '6. Sumber Risiko',
            '7. Dampak / Konsekuensi (Risk Impact)',
            '8A. Unit Pemilik Risiko (2026)',
            '8B. Unit Kerja Terkait',
            '9. Matriks RACI (R/A/C/I)',
            'Likelihood (1-5)',
            'Impact (1-5)',
            'Tingkat Inherent Risk',
            'Keberadaan Kontrol',
            'Kecukupan Kontrol',
            'Dijalankan (Skala %)',
            'Uraian Pengendalian / SOP',
            'Likelihood (1-5)',
            'Impact (1-5)',
            'Tingkat Residual Risk',
            'Posisi Risk Appetite (SK-6)',
            'Strategi Risk Treatment',
            'Rencana Perlakuan / Tindakan Mitigasi',
            'PIC Pelaksanaan',
            'Target Waktu (dd/mm/yyyy)',
            'Media Pemantauan',
            'Frekuensi Pemantauan',
            'Status Keseluruhan Risiko',
            'Likelihood (1-5)',
            'Impact (1-5)',
            'Skor Risk After Mitigation',
            'Bukti Dokumen (Evidence)',
            'Status Validasi Admin',
        ];

        $headerCells = [];
        foreach ($headers as $idx => $text) {
            $headerCells[] = $this->cellXml($idx + 1, 5, $text, 5);
        }
        $rowsXml[] = $this->rowXml(5, $headerCells, 36);

        $rowNum = 6;
        if ($blankTemplate || $risks->isEmpty()) {
            $blankCount = $blankTemplate ? 15 : 8;
            for ($i = 1; $i <= $blankCount; $i++, $rowNum++) {
                $cells = [$this->cellXml(1, $rowNum, (string) $i, 7, true)];
                for ($c = 2; $c <= 39; $c++) {
                    $cells[] = $this->cellXml($c, $rowNum, '', 6);
                }
                $rowsXml[] = $this->rowXml($rowNum, $cells, 24);
            }
        } else {
            foreach ($risks as $idx => $r) {
                [$inhLevel] = Risk::level($r->inherent_score);
                [$resLevel] = Risk::level($r->residual_score);
                [$tarLevel] = Risk::level($r->target_score);

                $schedule = ($r->start_date || $r->due)
                    ? trim(($r->start_date?->format('d/m/Y') ?? '-') . ' s/d ' . ($r->due?->format('d/m/Y') ?? '-'))
                    : '-';
                $pctVal = (int) ($r->control_execution ?? 0);
                $execPct = ($r->control_availability === 'Tidak Ada' || $pctVal === 0)
                    ? 'Tidak Dijalankan / Belum Dijalankan (0%)'
                    : 'Dijalankan (' . $pctVal . '%)';

                $appetiteCode = Risk::matrixCode((int) $r->lr, (int) $r->ir);
                $appetiteLabel = $appetiteCode . ' - ' . (Risk::isOutsideAppetite((int) $r->lr, (int) $r->ir) ? 'Di Luar Appetite' : 'Dalam Appetite');

                $actionItems = $r->relationLoaded('mitigationActions') ? $r->mitigationActions : $r->mitigationActions()->get();
                $actionText = $actionItems->isNotEmpty()
                    ? $actionItems->values()->map(fn ($item, $i) => ($i + 1) . '. ' . $item->description)->implode("\n")
                    : ($r->action ?: '-');

                $raciText = sprintf(
                    'R: %s | A: %s | C: %s | I: %s',
                    $r->raci_r ?: '-',
                    $r->raci_a ?: '-',
                    $r->raci_c ?: '-',
                    $r->raci_i ?: '-'
                );

                $evidenceList = collect([$r->evidence_original_name, $r->evidence_url])
                    ->merge($actionItems->pluck('evidence_original_name'))
                    ->merge($actionItems->pluck('evidence_url'))
                    ->filter()
                    ->unique()
                    ->implode(', ');

                $values = [
                    1 => [(string) ($idx + 1), 7, true],
                    2 => [$r->code, 7, false],
                    3 => [$r->riskUnit?->name ?? '-', 6, false],
                    4 => [$r->ssDropdownLabel(), 6, false],
                    5 => [$r->sk_code ?: ($r->objective_code ?: '-'), 7, false],
                    6 => [$r->objective ?: '-', 6, false],
                    7 => [$r->kpi_indicator ?: '-', 6, false],
                    8 => [$r->work_program ?: '-', 6, false],
                    9 => [$r->event, 6, false],
                    10 => [$r->category_name, 6, false],
                    11 => [$r->cause, 6, false],
                    12 => [$r->source ?: 'Internal', 7, false],
                    13 => [$r->impact_desc ?: '-', 6, false],
                    14 => [$r->owner ?: '-', 6, false],
                    15 => [$r->related_unit ?: 'Internal Unit Sendiri', 6, false],
                    16 => [$raciText, 6, false],
                    17 => [(string) $r->li, 7, true],
                    18 => [(string) $r->ii, 7, true],
                    19 => [$r->inherent_score . ' - ' . $inhLevel, $this->scoreStyleId($r->inherent_score), false],
                    20 => [$r->control_availability ?? 'Ada (Formal)', 7, false],
                    21 => [$r->control_adequacy ?? 'Memadai', 7, false],
                    22 => [$execPct, 7, false],
                    23 => [$r->control ?: '-', 6, false],
                    24 => [(string) $r->lr, 7, true],
                    25 => [(string) $r->ir, 7, true],
                    26 => [$r->residual_skipped ? ('Auto-Skip (' . $r->residual_score . ' - ' . $resLevel . ')') : ($r->residual_score . ' - ' . $resLevel), $this->scoreStyleId($r->residual_score), false],
                    27 => [$appetiteLabel, Risk::isOutsideAppetite((int) $r->lr, (int) $r->ir) ? 10 : 8, false],
                    28 => [Risk::normalizeOption($r->option), 7, false],
                    29 => [$actionText, 6, false],
                    30 => [$r->pic ?: '-', 6, false],
                    31 => [$schedule, 7, false],
                    32 => [$r->monitoring_media ?: '-', 6, false],
                    33 => [$r->monitoring_frequency ?: 'Triwulan', 7, false],
                    34 => [$r->status ?: Risk::STATUS_NOT_STARTED, 7, false],
                    35 => [(string) $r->target_likelihood, 7, true],
                    36 => [(string) $r->target_impact, 7, true],
                    37 => [$r->target_score . ' - ' . $tarLevel, $this->scoreStyleId($r->target_score), false],
                    38 => [$evidenceList ?: 'Belum diunggah', 6, false],
                    39 => [$r->review_status, 7, false],
                ];

                $cells = [];
                foreach ($values as $colIdx => [$val, $styleId, $isNumeric]) {
                    $cells[] = $this->cellXml($colIdx, $rowNum, $val, $styleId, $isNumeric);
                }
                $rowsXml[] = $this->rowXml($rowNum, $cells, 34);
                $rowNum++;
            }
        }

        $signStart = $rowNum + 2;
        $merges[] = "C{$signStart}:K{$signStart}";
        $merges[] = "C" . ($signStart + 1) . ":K" . ($signStart + 3);
        $merges[] = "C" . ($signStart + 4) . ":K" . ($signStart + 4);
        $merges[] = "X{$signStart}:AJ{$signStart}";
        $merges[] = "X" . ($signStart + 1) . ":AJ" . ($signStart + 3);
        $merges[] = "X" . ($signStart + 4) . ":AJ" . ($signStart + 4);

        $rowsXml[] = $this->rowXml($signStart, [
            $this->cellXml(3, $signStart, 'Approved by / Disetujui oleh (Pimpinan Unit Pemilik Risiko):', 5),
            $this->cellXml(24, $signStart, 'Validasi Admin / Administrator Sistem Manajemen Risiko ITPLN:', 5),
        ], 22);
        $rowsXml[] = $this->rowXml($signStart + 4, [
            $this->cellXml(3, $signStart + 4, 'Nama / Jabatan & Tanggal: ................................................', 6),
            $this->cellXml(24, $signStart + 4, 'Nama / Jabatan & Tanggal: ................................................', 6),
        ], 22);

        return $this->worksheetEnvelope($cols, $rowsXml, $merges, 'A6');
    }

    private function buildMonitoringSheet(Collection $risks, bool $blankTemplate, string $contextLabel, int $periodYear): string
    {
        $cols = [
            1 => 6, 2 => 18, 3 => 28, 4 => 22, 5 => 34, 6 => 22,
            7 => 7, 8 => 7, 9 => 7,
            10 => 7, 11 => 7, 12 => 7,
            13 => 7, 14 => 7, 15 => 7,
            16 => 7, 17 => 7, 18 => 7,
            19 => 22, 20 => 14, 21 => 26, 22 => 20,
        ];

        $merges = [
            'A1:V1',
            'A2:V2',
            'G4:I4',
            'J4:L4',
            'M4:O4',
            'P4:R4',
        ];
        $rowsXml = [];
        $rowsXml[] = $this->rowXml(1, [$this->cellXml(1, 1, "MATRIKS MONITORING & EVALUASI BULANAN (GANTT RAB B1-B12) TAHUN {$periodYear}", 1)], 28);
        $rowsXml[] = $this->rowXml(2, [$this->cellXml(1, 2, $blankTemplate ? 'TABEL OUTPUT KOSONG MONITORING 12 BULAN' : 'LAPORAN REALISASI MITIGASI PER TRIWULAN - ' . strtoupper($contextLabel), 2)], 20);

        $quarterCells = [];
        for ($c = 1; $c <= 22; $c++) {
            $qLabel = match ($c) {
                1 => 'IDENTITAS TINDAKAN MITIGASI',
                7 => 'TRIWULAN I (B1 - B3)',
                10 => 'TRIWULAN II (B4 - B6)',
                13 => 'TRIWULAN III (B7 - B9)',
                16 => 'TRIWULAN IV (B10 - B12)',
                19 => 'EVALUASI KESELURUHAN, EVIDENCE & VALIDASI ADMIN',
                default => '',
            };
            $quarterCells[] = $this->cellXml($c, 4, $qLabel, ($c >= 7 && $c <= 18) ? 4 : 3);
        }
        $rowsXml[] = $this->rowXml(4, $quarterCells, 24);

        $headers = [
            'No', 'Kode Risiko', 'Unit Kerja', 'Kategori KR', 'Butir Rincian Tindakan Mitigasi', 'PIC Pelaksana',
            'B1', 'B2', 'B3', 'B4', 'B5', 'B6', 'B7', 'B8', 'B9', 'B10', 'B11', 'B12',
            'Status Keseluruhan Risiko', 'Realisasi (%)', 'Bukti Dokumen (Evidence)', 'Status Validasi Admin',
        ];
        $headerCells = [];
        foreach ($headers as $idx => $h) {
            $headerCells[] = $this->cellXml($idx + 1, 5, $h, 5);
        }
        $rowsXml[] = $this->rowXml(5, $headerCells, 28);

        $rowNum = 6;
        if ($blankTemplate || $risks->isEmpty()) {
            for ($i = 1; $i <= 10; $i++, $rowNum++) {
                $cells = [$this->cellXml(1, $rowNum, (string) $i, 7, true)];
                for ($c = 2; $c <= 22; $c++) {
                    $cells[] = $this->cellXml($c, $rowNum, '', 7);
                }
                $rowsXml[] = $this->rowXml($rowNum, $cells, 22);
            }
        } else {
            $seq = 1;
            foreach ($risks as $r) {
                $items = $r->relationLoaded('mitigationActions') ? $r->mitigationActions : $r->mitigationActions()->get();
                if ($items->isEmpty()) {
                    $defaultMonths = Risk::computeTargetMonths($r->start_date?->format('Y-m-d'), $r->due?->format('Y-m-d'));
                    $items = collect([(object) [
                        'description' => $r->action ?: 'Pemantauan berkala melalui SOP berjalan',
                        'pic' => $r->pic ?: $r->owner,
                        'target_months' => $defaultMonths,
                        'actual_months' => [],
                        'realization_pct' => $r->realization_pct ?? 0,
                        'evidence_original_name' => $r->evidence_original_name ?: $r->evidence_url,
                        'evidence_url' => $r->evidence_url,
                    ]]);
                }

                foreach ($items as $item) {
                    $targetM = array_map('intval', (array) ($item->target_months ?? []));
                    $actualM = array_map('intval', (array) ($item->actual_months ?? []));
                    $cells = [
                        $this->cellXml(1, $rowNum, (string) ($seq++), 7, true),
                        $this->cellXml(2, $rowNum, $r->code, 7),
                        $this->cellXml(3, $rowNum, $r->riskUnit?->name ?? '-', 6),
                        $this->cellXml(4, $rowNum, $r->category_code, 7),
                        $this->cellXml(5, $rowNum, $item->description, 6),
                        $this->cellXml(6, $rowNum, $item->pic ?: ($r->pic ?: '-'), 6),
                    ];
                    for ($m = 1; $m <= 12; $m++) {
                        $inTarget = in_array($m, $targetM, true);
                        $inActual = in_array($m, $actualM, true);
                        $mark = $inActual ? 'R' : ($inTarget ? 'P' : '');
                        $style = $inActual ? 8 : ($inTarget ? 9 : 7);
                        $cells[] = $this->cellXml(6 + $m, $rowNum, $mark, $style);
                    }
                    $evidenceName = collect([
                        $item->evidence_original_name ?? null,
                        $item->evidence_url ?? null,
                        $r->evidence_original_name,
                        $r->evidence_url,
                    ])->filter()->unique()->implode(' | ') ?: 'Belum diunggah';
                    $cells[] = $this->cellXml(19, $rowNum, $r->status ?: Risk::STATUS_NOT_STARTED, 7);
                    $cells[] = $this->cellXml(20, $rowNum, ($r->realization_pct ?? 0) . '%', 7);
                    $cells[] = $this->cellXml(21, $rowNum, $evidenceName, 6);
                    $cells[] = $this->cellXml(22, $rowNum, $r->review_status, 7);

                    $rowsXml[] = $this->rowXml($rowNum, $cells, 26);
                    $rowNum++;
                }
            }
        }

        return $this->worksheetEnvelope($cols, $rowsXml, $merges, 'A6');
    }

    private function buildReferenceSheet(): string
    {
        $cols = [1 => 14, 2 => 44, 3 => 46, 4 => 36];
        $rowsXml = [];
        $r = 1;

        $rowsXml[] = $this->rowXml($r++, [$this->cellXml(1, 1, 'REFERENSI SKALA SK-6/DKU.MBU/10/2023, STRUKTUR ORGANISASI 2026 & SS 01-SS 08 ITPLN', 1)], 26);
        $r++;

        $rowsXml[] = $this->rowXml($r, [
            $this->cellXml(1, $r, 'Skala', 3),
            $this->cellXml(2, $r, 'Kriteria Kemungkinan (Likelihood)', 3),
            $this->cellXml(3, $r, 'Kriteria Dampak (Impact)', 3),
            $this->cellXml(4, $r, 'Option Scale (SK-6)', 3),
        ], 24);
        $r++;

        foreach (range(1, 5) as $idx => $scale) {
            $opt = Risk::OPTION_SCALE[$idx];
            $rowsXml[] = $this->rowXml($r, [
                $this->cellXml(1, $r, (string) $scale, 7, true),
                $this->cellXml(2, $r, Risk::LIKELIHOOD[$scale], 6),
                $this->cellXml(3, $r, Risk::IMPACT[$scale], 6),
                $this->cellXml(4, $r, 'SR ' . $opt['range'] . ' : ' . $opt['level'], 6),
            ], 22);
            $r++;
        }

        $r++;
        $categories = RiskCategory::query()->orderBy('sort_order')->orderBy('code')->get();
        $units = RiskUnit::query()->where('is_active', true)->orderBy('name')->get();
        $ssRows = array_values(array_map(
            fn (array $ss) => $ss['code'] . ' - ' . $ss['short_name'] . ': ' . $ss['full_name'],
            RiskObjective::OFFICIAL_SS_2026
        ));
        $maxCount = max($categories->count(), $units->count(), count($ssRows));

        $rowsXml[] = $this->rowXml($r, [
            $this->cellXml(1, $r, 'No', 3),
            $this->cellXml(2, $r, 'Unit Kerja Struktur Organisasi 2026', 3),
            $this->cellXml(3, $r, 'Master Kategori Risiko Dinamis (KR)', 3),
            $this->cellXml(4, $r, 'Sasaran Strategis (SS-01 s/d SS-08)', 3),
        ], 24);
        $r++;

        for ($i = 0; $i < $maxCount; $i++) {
            $unitName = isset($units[$i]) ? (($units[$i]->code ? $units[$i]->code . ' - ' : '') . $units[$i]->name) : '';
            $catLabel = isset($categories[$i]) ? ($categories[$i]->code . ' - ' . $categories[$i]->name) : '';
            $rowsXml[] = $this->rowXml($r, [
                $this->cellXml(1, $r, (string) ($i + 1), 7, true),
                $this->cellXml(2, $r, $unitName, 6),
                $this->cellXml(3, $r, $catLabel, 6),
                $this->cellXml(4, $r, $ssRows[$i] ?? '', 6),
            ], 20);
            $r++;
        }

        return $this->worksheetEnvelope($cols, $rowsXml, ['A1:D1'], null);
    }

    private function scoreStyleId(int $score): int
    {
        return match (true) {
            $score <= 4 => 8,
            $score <= 9 => 9,
            $score <= 15 => 10,
            default => 11,
        };
    }

    private function worksheetEnvelope(array $cols, array $rowsXml, array $merges, ?string $freezeCell): string
    {
        $colsXml = '<cols>';
        foreach ($cols as $idx => $width) {
            $colsXml .= sprintf('<col min="%d" max="%d" width="%d" customWidth="1"/>', $idx, $idx, $width);
        }
        $colsXml .= '</cols>';

        $sheetViews = '<sheetViews><sheetView workbookViewId="0">';
        if ($freezeCell !== null) {
            $rowOffset = (int) preg_replace('/\D+/', '', $freezeCell) - 1;
            $sheetViews .= sprintf(
                '<pane ySplit="%d" topLeftCell="%s" activePane="bottomLeft" state="frozen"/>',
                $rowOffset,
                $freezeCell
            );
        }
        $sheetViews .= '</sheetView></sheetViews>';

        $mergeXml = '';
        if ($merges !== []) {
            $mergeXml = '<mergeCells count="' . count($merges) . '">';
            foreach ($merges as $ref) {
                $mergeXml .= '<mergeCell ref="' . $ref . '"/>';
            }
            $mergeXml .= '</mergeCells>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $sheetViews
            . $colsXml
            . '<sheetData>' . implode('', $rowsXml) . '</sheetData>'
            . $mergeXml
            . '<pageSetup paperSize="8" orientation="landscape"/>'
            . '</worksheet>';
    }

    private function rowXml(int $rowNumber, array $cellsXml, int $height = 20): string
    {
        return sprintf(
            '<row r="%d" ht="%d" customHeight="1">%s</row>',
            $rowNumber,
            $height,
            implode('', $cellsXml)
        );
    }

    private function cellXml(int $colIndex, int $rowNumber, string $value, int $styleIndex = 0, bool $isNumeric = false): string
    {
        $ref = $this->colLetters($colIndex) . $rowNumber;
        if ($isNumeric && is_numeric($value)) {
            return sprintf('<c r="%s" s="%d"><v>%s</v></c>', $ref, $styleIndex, $value);
        }

        $escaped = htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return sprintf('<c r="%s" s="%d" t="inlineStr"><is><t xml:space="preserve">%s</t></is></c>', $ref, $styleIndex, $escaped);
    }

    private function colLetters(int $index): string
    {
        $letters = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letters = chr(65 + $mod) . $letters;
            $index = intdiv($index - $mod, 26);
        }

        return $letters;
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet3.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function workbookXml(int $periodYear): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . '<sheet name="1. Risk Register 1 dan 2" sheetId="1" r:id="rId1"/>'
            . '<sheet name="2. Monitoring Risiko" sheetId="2" r:id="rId2"/>'
            . '<sheet name="3. Referensi ' . $periodYear . '" sheetId="3" r:id="rId3"/>'
            . '</sheets>'
            . '</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet3.xml"/>'
            . '<Relationship Id="rId4" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="6">'
            . '<font><sz val="10"/><color rgb="FF0F172A"/><name val="Segoe UI"/></font>'
            . '<font><b/><sz val="13"/><color rgb="FF0B2D48"/><name val="Segoe UI"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF334155"/><name val="Segoe UI"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Segoe UI"/></font>'
            . '<font><b/><sz val="9"/><color rgb="FF0F172A"/><name val="Segoe UI"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF0F172A"/><name val="Segoe UI"/></font>'
            . '</fonts>'
            . '<fills count="9">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0B2D48"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0F766E"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE2E8F0"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFDCFCE7"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEF9C3"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFFEDD5"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEE2E2"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FF94A3B8"/></left>'
            . '<right style="thin"><color rgb="FF94A3B8"/></right>'
            . '<top style="thin"><color rgb="FF94A3B8"/></top>'
            . '<bottom style="thin"><color rgb="FF94A3B8"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="12">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="top" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="5" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="5" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="5" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="5" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }
}
