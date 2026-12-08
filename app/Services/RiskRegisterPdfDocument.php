<?php

namespace App\Services;

use App\Models\Risk;
use Illuminate\Support\Collection;

class RiskRegisterPdfDocument
{
    private const PAGE_WIDTH = 841.89;   // A4 Landscape width in points
    private const PAGE_HEIGHT = 595.28;  // A4 Landscape height in points
    private const MARGIN_X = 28.0;
    private const MARGIN_TOP = 26.0;
    private const MARGIN_BOTTOM = 28.0;

    /**
     * Menghasilkan dokumen biner PDF 1.4 resmi (A4 Landscape) siap unduh tanpa dependensi eksternal.
     *
     * @param  Collection<int, Risk>  $risks
     */
    public function generate(
        Collection $risks,
        int $periodYear,
        string $scopeLabel,
        bool $isAdmin
    ): string {
        $sorted = $risks->sortBy([
            fn (Risk $a, Risk $b) => strcmp($a->category_code, $b->category_code),
            fn (Risk $a, Risk $b) => strcmp($a->riskUnit?->name ?? '', $b->riskUnit?->name ?? ''),
            fn (Risk $a, Risk $b) => strcmp($a->code, $b->code),
        ])->values();

        $totalRisks = $sorted->count();
        $completedRisks = $sorted->filter(fn (Risk $r) => $r->isCompletedStatus())->count();
        $approvedRisks = $sorted->where('review_status', Risk::REVIEW_APPROVED)->count();
        $outsideAppetite = $sorted->filter(fn (Risk $r) => Risk::isOutsideAppetite((int) $r->lr, (int) $r->ir))->count();
        $avgInherent = $totalRisks > 0 ? round($sorted->avg('inherent_score'), 1) : 0.0;
        $avgResidual = $totalRisks > 0 ? round($sorted->avg('residual_score'), 1) : 0.0;
        $avgTarget = $totalRisks > 0 ? round($sorted->avg('target_score'), 1) : 0.0;

        $logoImage = $this->loadLogoImage();
        $pages = [];
        $pageNum = 1;
        $stream = '';
        $y = self::PAGE_HEIGHT - self::MARGIN_TOP;

        $startPage = function (bool $isFirst) use (&$stream, &$y, &$pageNum, $periodYear, $scopeLabel, $isAdmin, $logoImage, $totalRisks, $completedRisks, $approvedRisks, $outsideAppetite, $avgInherent, $avgResidual, $avgTarget): void {
            $stream = '';
            $y = self::PAGE_HEIGHT - self::MARGIN_TOP;
            $usableW = self::PAGE_WIDTH - (self::MARGIN_X * 2);

            $headerH = $isFirst ? 56.0 : 34.0;
            $topY = $y;
            $botY = $topY - $headerH;

            $stream .= "0.031 0.227 0.322 rg\n";
            $stream .= sprintf("%.2f %.2f %.2f %.2f re f\n", self::MARGIN_X, $botY, $usableW, $headerH);

            if ($isFirst && $logoImage !== null) {
                $boxX = self::MARGIN_X + 8;
                $boxY = $botY + 8;
                $boxW = 92.0;
                $boxH = 40.0;
                $stream .= "1 1 1 rg\n";
                $stream .= sprintf("%.2f %.2f %.2f %.2f re f\n", $boxX, $boxY, $boxW, $boxH);

                $ratio = $logoImage['width'] / max(1, $logoImage['height']);
                $drawH = 30.0;
                $drawW = min($boxW - 10, $drawH * $ratio);
                $drawH = $drawW / max(0.1, $ratio);
                $imgX = $boxX + (($boxW - $drawW) / 2);
                $imgY = $boxY + (($boxH - $drawH) / 2);
                $stream .= sprintf("q %.2f 0 0 %.2f %.2f %.2f cm /Im1 Do Q\n", $drawW, $drawH, $imgX, $imgY);
            }

            $textX = ($isFirst && $logoImage !== null) ? self::MARGIN_X + 112 : self::MARGIN_X + 12;
            $stream .= "1 1 1 rg\n";
            if ($isFirst) {
                $stream .= $this->textCmd('F2', 11.5, $textX, $topY - 19, 'DOKUMEN KERTAS KERJA RISK REGISTER 1, RISK REGISTER 2 & MONITORING');
                $stream .= $this->textCmd('F1', 8.2, $textX, $topY - 33, 'Institut Teknologi PLN (ITPLN) | ISO 31000 & SK-6/DKU.MBU/10/2023 | Periode ' . $periodYear);
                $stream .= $this->textCmd('F1', 7.6, $textX, $topY - 46, 'No. Dokumen: FM-ITPLN-RR-' . $periodYear . '  |  Cakupan: ' . $this->truncate($scopeLabel, 55) . '  |  ' . ($isAdmin ? 'Konsolidasi Institusi (Admin)' : 'Buku Unit Internal') . '  |  Cetak: ' . now()->format('d/m/Y H:i') . ' WIB');
            } else {
                $stream .= $this->textCmd('F2', 9.5, $textX, $topY - 15, 'LAMPIRAN RISK REGISTER ITPLN PERIODE ' . $periodYear . ' (LANJUTAN)');
                $stream .= $this->textCmd('F1', 7.5, $textX, $topY - 27, 'Cakupan: ' . $this->truncate($scopeLabel, 70) . '  |  Halaman ' . $pageNum);
            }

            $y = $botY - 8.0;

            if ($isFirst) {
                $kpiH = 30.0;
                $kpiBot = $y - $kpiH;
                $colW = $usableW / 4.0;
                $kpis = [
                    ['TOTAL & REALISASI', $totalRisks . ' Risiko (' . $completedRisks . ' Selesai)'],
                    ['SKOR RATA-RATA (1-25)', 'Inh ' . number_format($avgInherent, 1) . ' -> Res ' . number_format($avgResidual, 1) . ' -> Tgt ' . number_format($avgTarget, 1)],
                    ['KEPATUHAN APPETITE', $outsideAppetite . ' Luar / ' . max(0, $totalRisks - $outsideAppetite) . ' Dalam Appetite'],
                    ['VALIDASI ADMIN', $approvedRisks . ' Sudah Sesuai / ' . max(0, $totalRisks - $approvedRisks) . ' Antrean'],
                ];

                for ($i = 0; $i < 4; $i++) {
                    $kx = self::MARGIN_X + ($i * $colW);
                    $stream .= "0.973 0.980 0.988 rg\n";
                    $stream .= sprintf("%.2f %.2f %.2f %.2f re f\n", $kx, $kpiBot, $colW - 3, $kpiH);
                    $stream .= "0.580 0.639 0.722 RG 0.6 w\n";
                    $stream .= sprintf("%.2f %.2f %.2f %.2f re S\n", $kx, $kpiBot, $colW - 3, $kpiH);
                    $stream .= "0.278 0.333 0.412 rg\n";
                    $stream .= $this->textCmd('F2', 6.8, $kx + 6, $y - 10, $kpis[$i][0]);
                    $stream .= "0.059 0.090 0.165 rg\n";
                    $stream .= $this->textCmd('F2', 8.4, $kx + 6, $y - 23, $kpis[$i][1]);
                }

                $y = $kpiBot - 8.0;
            }

            $stream .= $this->drawTableHeader($y);
            $y -= 22.0;
        };

        $finishPage = function () use (&$pages, &$stream, &$pageNum, $periodYear): void {
            $stream .= "0.392 0.455 0.545 rg\n";
            $stream .= $this->textCmd('F1', 7.0, self::MARGIN_X, 14.0, 'Dokumen Terkendali Sistem Manajemen Risiko ISO 31000 - Institut Teknologi PLN (ITPLN) - Periode ' . $periodYear);
            $stream .= $this->textCmd('F1', 7.0, self::PAGE_WIDTH - self::MARGIN_X - 52, 14.0, 'Halaman ' . $pageNum);
            $pages[] = $stream;
            $pageNum++;
        };

        $startPage(true);

        $columns = $this->columns();
        if ($sorted->isEmpty()) {
            $rowH = 28.0;
            $usableW = self::PAGE_WIDTH - (self::MARGIN_X * 2);
            $stream .= "0.980 0.984 0.992 rg\n";
            $stream .= sprintf("%.2f %.2f %.2f %.2f re f\n", self::MARGIN_X, $y - $rowH, $usableW, $rowH);
            $stream .= "0.580 0.639 0.722 RG 0.5 w\n";
            $stream .= sprintf("%.2f %.2f %.2f %.2f re S\n", self::MARGIN_X, $y - $rowH, $usableW, $rowH);
            $stream .= "0.278 0.333 0.412 rg\n";
            $stream .= $this->textCmd('F1', 8.5, self::MARGIN_X + 12, $y - 17, 'Belum terdapat entri risiko pada cakupan filter periode ' . $periodYear . '.');
            $y -= $rowH;
        } else {
            foreach ($sorted as $idx => $r) {
                [$inhLvl] = Risk::level($r->inherent_score);
                [$resLvl] = Risk::level($r->residual_score);
                [$tarLvl] = Risk::level($r->target_score);

                $cells = [
                    (string) ($idx + 1),
                    $r->code . "\n" . $r->category_code,
                    ($r->riskUnit?->code ?: '-') . ' - ' . ($r->riskUnit?->name ?? '-') . "\n8A: " . ($r->owner ?: '-'),
                    ($r->ss_code ?: 'SS 01') . ' / ' . ($r->sk_code ?: $r->objective_code ?: '-') . "\n" . $r->event,
                    'Sebab: ' . ($r->cause ?: '-') . "\nDampak: " . ($r->impact_desc ?: '-'),
                    $r->inherent_score . ' ' . $inhLvl . "\nL=" . $r->li . ' I=' . $r->ii,
                    ($r->control_availability ?? 'Ada') . ' (' . (int) ($r->control_execution ?? 0) . "%)\n" . ($r->control ?: '-'),
                    Risk::matrixCode((int) $r->lr, (int) $r->ir) . ' ' . $r->residual_score . ' ' . $resLvl . "\nL=" . $r->lr . ' I=' . $r->ir,
                    Risk::normalizeOption($r->option) . "\n" . ($r->action ?: 'SOP berjalan') . "\nPIC: " . ($r->pic ?: '-'),
                    Risk::matrixCode($r->target_likelihood, $r->target_impact) . ' ' . $r->target_score . ' ' . $tarLvl . "\nL=" . $r->target_likelihood . ' I=' . $r->target_impact,
                    ($r->status ?? Risk::STATUS_NOT_STARTED) . ' (' . (int) ($r->realization_pct ?? 0) . "%)\n" . $r->review_status,
                ];

                $wrapped = [];
                $maxLines = 1;
                foreach ($columns as $ci => $col) {
                    $charsPerLine = max(6, (int) floor(($col['w'] - 6) / 3.7));
                    $lines = $this->wrapText($cells[$ci], $charsPerLine, 6);
                    $wrapped[$ci] = $lines;
                    $maxLines = max($maxLines, count($lines));
                }

                $rowH = max(22.0, ($maxLines * 9.0) + 7.0);
                if (($y - $rowH) < (self::MARGIN_BOTTOM + 16)) {
                    $finishPage();
                    $startPage(false);
                }

                $rowBot = $y - $rowH;
                $usableW = self::PAGE_WIDTH - (self::MARGIN_X * 2);
                if ($idx % 2 === 1) {
                    $stream .= "0.973 0.980 0.988 rg\n";
                    $stream .= sprintf("%.2f %.2f %.2f %.2f re f\n", self::MARGIN_X, $rowBot, $usableW, $rowH);
                }

                $cx = self::MARGIN_X;
                $stream .= "0.580 0.639 0.722 RG 0.45 w\n";
                foreach ($columns as $ci => $col) {
                    $stream .= sprintf("%.2f %.2f %.2f %.2f re S\n", $cx, $rowBot, $col['w'], $rowH);
                    $stream .= "0.059 0.090 0.165 rg\n";
                    $ty = $y - 10.0;
                    foreach ($wrapped[$ci] as $li => $lineText) {
                        $font = ($ci === 1 && $li === 0) ? 'F2' : 'F1';
                        $stream .= $this->textCmd($font, 6.7, $cx + 3.0, $ty, $lineText);
                        $ty -= 9.0;
                    }
                    $cx += $col['w'];
                }

                $y = $rowBot;
            }
        }

        // Tiga Peta Matriks Risiko 5x5 SK-6 + Blok Tanda Tangan Pengesahan
        $matrixBlockH = 114.0;
        $signH = 60.0;
        $neededH = $matrixBlockH + $signH + 24.0;
        if (($y - $neededH) < self::MARGIN_BOTTOM) {
            $finishPage();
            $startPage(false);
        }

        $y -= 10.0;
        $stream .= $this->drawThreeMatrices($sorted, $y, $matrixBlockH);
        $y -= ($matrixBlockH + 10.0);

        $usableW = self::PAGE_WIDTH - (self::MARGIN_X * 2);
        $halfW = ($usableW - 14.0) / 2.0;
        $signBot = $y - $signH;

        $approverName = $sorted->firstWhere('approved_by_name', '!=', null)?->approved_by_name ?? '...............................................';
        $reviewerName = $sorted->firstWhere('reviewer', '!=', null)?->reviewer?->name ?? '...............................................';

        $boxes = [
            [self::MARGIN_X, 'Disetujui oleh (Pimpinan Unit Pemilik Risiko):', 'Nama / Jabatan: ' . $this->truncate($approverName, 44)],
            [self::MARGIN_X + $halfW + 14.0, 'Validasi Admin (Administrator Sistem Manajemen Risiko ITPLN):', 'Nama / Jabatan: ' . $this->truncate($reviewerName, 44)],
        ];

        foreach ($boxes as [$bx, $bTitle, $bLine]) {
            $stream .= "0.580 0.639 0.722 RG 0.6 w\n";
            $stream .= sprintf("%.2f %.2f %.2f %.2f re S\n", $bx, $signBot, $halfW, $signH);
            $stream .= "0.031 0.227 0.322 rg\n";
            $stream .= $this->textCmd('F2', 7.6, $bx + 8, $y - 13, $bTitle);
            $stream .= "0.278 0.333 0.412 rg\n";
            $stream .= $this->textCmd('F1', 7.0, $bx + 8, $y - 24, 'Telah ditelaah sesuai standar ISO 31000 & SK-6/DKU.MBU/10/2023.');
            $stream .= "0.059 0.090 0.165 rg\n";
            $stream .= $this->textCmd('F1', 7.4, $bx + 8, $signBot + 9, $bLine . '   Tanggal: ..../..../' . $periodYear);
        }

        $finishPage();

        return $this->compilePdf($pages, $logoImage);
    }

    /**
     * Menggambar tiga peta matriks risiko 5x5 SK-6 (Inherent, Residual, After Mitigation) berdampingan.
     *
     * @param  Collection<int, Risk>  $risks
     */
    private function drawThreeMatrices(Collection $risks, float $topY, float $blockH): string
    {
        $usableW = self::PAGE_WIDTH - (self::MARGIN_X * 2);
        $gap = 10.0;
        $cardW = ($usableW - ($gap * 2)) / 3.0;
        $botY = $topY - $blockH;
        $cmd = '';

        $stages = [
            ['1. PETA SCORE INHERENT RISK', 'li', 'ii'],
            ['2. PETA SCORE RESIDUAL RISK', 'lr', 'ir'],
            ['3. PETA SKOR RISK AFTER MITIGATION', 'target_likelihood', 'target_impact'],
        ];

        foreach ($stages as $sIdx => [$title, $lKey, $iKey]) {
            $x0 = self::MARGIN_X + ($sIdx * ($cardW + $gap));
            $cmd .= "1 1 1 rg\n";
            $cmd .= sprintf("%.2f %.2f %.2f %.2f re f\n", $x0, $botY, $cardW, $blockH);
            $cmd .= "0.580 0.639 0.722 RG 0.6 w\n";
            $cmd .= sprintf("%.2f %.2f %.2f %.2f re S\n", $x0, $botY, $cardW, $blockH);

            $cmd .= "0.031 0.227 0.322 rg\n";
            $cmd .= $this->textCmd('F2', 6.8, $x0 + 6, $topY - 11.5, $title);
            $cmd .= "0.745 0.071 0.235 rg\n";
            $cmd .= $this->textCmd('F2', 5.8, $x0 + $cardW - 64, $topY - 11.5, '-- Batas Appetite');

            $gridX = $x0 + 6;
            $gridW = $cardW - 12;
            $axisW = 24.0;
            $cellW = ($gridW - $axisW) / 5.0;
            $headH = 12.0;
            $cellH = 16.0;
            $gridTop = $topY - 16.0;

            // Baris header kolom I=1..I=5
            $cmd .= "0.945 0.961 0.976 rg\n";
            $cmd .= sprintf("%.2f %.2f %.2f %.2f re f\n", $gridX, $gridTop - $headH, $gridW, $headH);
            $cmd .= "0.580 0.639 0.722 RG 0.4 w\n";
            $cmd .= sprintf("%.2f %.2f %.2f %.2f re S\n", $gridX, $gridTop - $headH, $axisW, $headH);
            $cmd .= "0.059 0.090 0.165 rg\n";
            $cmd .= $this->textCmd('F2', 5.8, $gridX + 4, $gridTop - 8.5, 'P\\I');

            for ($imp = 1; $imp <= 5; $imp++) {
                $cx = $gridX + $axisW + (($imp - 1) * $cellW);
                $cmd .= "0.580 0.639 0.722 RG 0.4 w\n";
                $cmd .= sprintf("%.2f %.2f %.2f %.2f re S\n", $cx, $gridTop - $headH, $cellW, $headH);
                $cmd .= "0.059 0.090 0.165 rg\n";
                $cmd .= $this->textCmd('F2', 5.8, $cx + ($cellW / 2) - 6, $gridTop - 8.5, 'I=' . $imp);
            }

            // 5 baris P=5..P=1
            for ($rowIdx = 0; $rowIdx < 5; $rowIdx++) {
                $prob = 5 - $rowIdx;
                $cyBot = $gridTop - $headH - (($rowIdx + 1) * $cellH);

                $cmd .= "0.945 0.961 0.976 rg\n";
                $cmd .= sprintf("%.2f %.2f %.2f %.2f re f\n", $gridX, $cyBot, $axisW, $cellH);
                $cmd .= "0.580 0.639 0.722 RG 0.4 w\n";
                $cmd .= sprintf("%.2f %.2f %.2f %.2f re S\n", $gridX, $cyBot, $axisW, $cellH);
                $cmd .= "0.059 0.090 0.165 rg\n";
                $cmd .= $this->textCmd('F2', 5.8, $gridX + 4, $cyBot + 5.5, 'P=' . $prob);

                for ($imp = 1; $imp <= 5; $imp++) {
                    $cx = $gridX + $axisW + (($imp - 1) * $cellW);
                    $sc = $prob * $imp;
                    $mCode = Risk::matrixCode($prob, $imp);
                    $edges = Risk::appetiteBoundaryEdges($prob, $imp);
                    $cnt = $risks->filter(fn (Risk $item) => (int) $item->$lKey === $prob && (int) $item->$iKey === $imp)->count();

                    [$bgRgb, $fgRgb] = $this->scorePdfColors($sc);
                    $cmd .= $bgRgb . " rg\n";
                    $cmd .= sprintf("%.2f %.2f %.2f %.2f re f\n", $cx, $cyBot, $cellW, $cellH);
                    $cmd .= "0.580 0.639 0.722 RG 0.35 w\n";
                    $cmd .= sprintf("%.2f %.2f %.2f %.2f re S\n", $cx, $cyBot, $cellW, $cellH);

                    if ($edges['top'] || $edges['right']) {
                        $cmd .= "q 0.745 0.071 0.235 RG 1.1 w [2 1.2] 0 d\n";
                        if ($edges['top']) {
                            $cmd .= sprintf("%.2f %.2f m %.2f %.2f l S\n", $cx, $cyBot + $cellH, $cx + $cellW, $cyBot + $cellH);
                        }
                        if ($edges['right']) {
                            $cmd .= sprintf("%.2f %.2f m %.2f %.2f l S\n", $cx + $cellW, $cyBot, $cx + $cellW, $cyBot + $cellH);
                        }
                        $cmd .= "Q\n";
                    }

                    $cmd .= $fgRgb . " rg\n";
                    $cmd .= $this->textCmd('F2', 5.6, $cx + 3.0, $cyBot + 9.2, $mCode . ' ' . $sc);
                    $cmd .= $this->textCmd($cnt > 0 ? 'F2' : 'F1', 5.3, $cx + 3.0, $cyBot + 2.5, $cnt > 0 ? $cnt . ' item' : '-');
                }
            }
        }

        return $cmd;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function scorePdfColors(int $score): array
    {
        if ($score <= 4) {
            return ['0.863 0.988 0.906', '0.078 0.325 0.176'];
        }
        if ($score <= 9) {
            return ['0.996 0.976 0.765', '0.259 0.125 0.024'];
        }
        if ($score <= 15) {
            return ['1.000 0.929 0.835', '0.486 0.176 0.071'];
        }

        return ['0.996 0.886 0.886', '0.498 0.114 0.114'];
    }

    /**
     * @return array<int, array{title: string, w: float}>
     */
    private function columns(): array
    {
        return [
            ['title' => 'No', 'w' => 22.0],
            ['title' => 'Kode & KR', 'w' => 76.0],
            ['title' => '1. Unit Kerja & 8A', 'w' => 86.0],
            ['title' => '2. SS/SK & 3. Peristiwa', 'w' => 112.0],
            ['title' => '5. Penyebab & 7. Dampak', 'w' => 104.0],
            ['title' => 'Inheren', 'w' => 46.0],
            ['title' => 'Existing Control', 'w' => 82.0],
            ['title' => 'Residual', 'w' => 52.0],
            ['title' => 'Risk Treatment & PIC', 'w' => 98.0],
            ['title' => 'After Mit.', 'w' => 48.0],
            ['title' => 'Status & Validasi', 'w' => 59.89],
        ];
    }

    private function drawTableHeader(float $topY): string
    {
        $h = 22.0;
        $botY = $topY - $h;
        $cx = self::MARGIN_X;
        $cmd = '';

        foreach ($this->columns() as $col) {
            $cmd .= "0.043 0.176 0.282 rg\n";
            $cmd .= sprintf("%.2f %.2f %.2f %.2f re f\n", $cx, $botY, $col['w'], $h);
            $cmd .= "0.580 0.639 0.722 RG 0.5 w\n";
            $cmd .= sprintf("%.2f %.2f %.2f %.2f re S\n", $cx, $botY, $col['w'], $h);
            $cmd .= "1 1 1 rg\n";
            $cmd .= $this->textCmd('F2', 6.8, $cx + 3.0, $topY - 13.5, $col['title']);
            $cx += $col['w'];
        }

        return $cmd;
    }

    /**
     * @param  array<int, string>  $pageStreams
     * @param  array{type: string, data: string, width: int, height: int, palette?: string, palette_max?: int, bits?: int, colors?: int}|null  $logoImage
     */
    private function compilePdf(array $pageStreams, ?array $logoImage): string
    {
        $objects = [];
        $objects[1] = '';
        $objects[2] = '';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $nextId = 5;
        $logoObjId = null;
        if ($logoImage !== null) {
            if ($logoImage['type'] === 'jpeg') {
                $logoObjId = $nextId++;
                $objects[$logoObjId] = sprintf(
                    "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>\nstream\n%s\nendstream",
                    $logoImage['width'],
                    $logoImage['height'],
                    strlen($logoImage['data']),
                    $logoImage['data']
                );
            } elseif ($logoImage['type'] === 'png_indexed') {
                $paletteObjId = $nextId++;
                $paletteData = $logoImage['palette'] ?? '';
                $objects[$paletteObjId] = sprintf(
                    "<< /Length %d >>\nstream\n%s\nendstream",
                    strlen($paletteData),
                    $paletteData
                );

                $logoObjId = $nextId++;
                $objects[$logoObjId] = sprintf(
                    "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace [/Indexed /DeviceRGB %d %d 0 R] /BitsPerComponent %d /Filter /FlateDecode /DecodeParms << /Predictor 15 /Colors 1 /BitsPerComponent %d /Columns %d >> /Length %d >>\nstream\n%s\nendstream",
                    $logoImage['width'],
                    $logoImage['height'],
                    (int) ($logoImage['palette_max'] ?? 255),
                    $paletteObjId,
                    (int) ($logoImage['bits'] ?? 8),
                    (int) ($logoImage['bits'] ?? 8),
                    $logoImage['width'],
                    strlen($logoImage['data']),
                    $logoImage['data']
                );
            } elseif ($logoImage['type'] === 'png_rgb') {
                $logoObjId = $nextId++;
                $objects[$logoObjId] = sprintf(
                    "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent %d /Filter /FlateDecode /DecodeParms << /Predictor 15 /Colors 3 /BitsPerComponent %d /Columns %d >> /Length %d >>\nstream\n%s\nendstream",
                    $logoImage['width'],
                    $logoImage['height'],
                    (int) ($logoImage['bits'] ?? 8),
                    (int) ($logoImage['bits'] ?? 8),
                    $logoImage['width'],
                    strlen($logoImage['data']),
                    $logoImage['data']
                );
            }
        }

        $pageObjIds = [];
        foreach ($pageStreams as $content) {
            $compressed = function_exists('gzcompress') ? gzcompress($content, 6) : false;
            $contentObjId = $nextId++;
            if ($compressed !== false) {
                $objects[$contentObjId] = sprintf("<< /Filter /FlateDecode /Length %d >>\nstream\n%s\nendstream", strlen($compressed), $compressed);
            } else {
                $objects[$contentObjId] = sprintf("<< /Length %d >>\nstream\n%s\nendstream", strlen($content), $content);
            }

            $xObjRef = $logoObjId !== null ? sprintf(' /XObject << /Im1 %d 0 R >>', $logoObjId) : '';
            $pageObjId = $nextId++;
            $pageObjIds[] = $pageObjId;
            $objects[$pageObjId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 3 0 R /F2 4 0 R >>%s >> /Contents %d 0 R >>',
                self::PAGE_WIDTH,
                self::PAGE_HEIGHT,
                $xObjRef,
                $contentObjId
            );
        }

        $kids = implode(' ', array_map(fn (int $id) => $id . ' 0 R', $pageObjIds));
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = sprintf('<< /Type /Pages /Kids [%s] /Count %d >>', $kids, count($pageObjIds));

        ksort($objects);
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 " . $count . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size " . $count . " /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF";

        return $pdf;
    }

    /**
     * Memuat logo ITPLN melalui parser PNG murni PHP terlebih dulu agar berjalan identik di Vercel tanpa GD,
     * dengan fallback GD JPEG bila format logo berubah.
     *
     * @return array{type: string, data: string, width: int, height: int, palette?: string, palette_max?: int, bits?: int}|null
     */
    public function loadLogoImage(bool $allowGd = true): ?array
    {
        $candidates = [
            public_path('images/logo_pln.png'),
            base_path('public/images/logo_pln.png'),
        ];
        $path = null;
        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                $path = $candidate;
                break;
            }
        }
        if ($path === null) {
            return null;
        }

        $purePng = $this->parsePngNative($path);
        if ($purePng !== null) {
            return $purePng;
        }

        if (! $allowGd || ! function_exists('imagecreatefrompng') || ! function_exists('imagejpeg')) {
            return null;
        }

        $src = @imagecreatefrompng($path);
        if (! $src) {
            return null;
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $canvas = imagecreatetruecolor($w, $h);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $w, $h, $white);
        imagecopy($canvas, $src, 0, 0, 0, 0, $w, $h);

        ob_start();
        imagejpeg($canvas, null, 88);
        $jpeg = ob_get_clean();

        imagedestroy($src);
        imagedestroy($canvas);

        if (! is_string($jpeg) || $jpeg === '') {
            return null;
        }

        return ['type' => 'jpeg', 'data' => $jpeg, 'width' => $w, 'height' => $h];
    }

    /**
     * Membaca berkas PNG non-interlaced (Indexed ColorType 3 / RGB ColorType 2) secara murni PHP
     * sehingga stream IDAT dapat langsung disematkan ke XObject PDF tanpa ekstensi GD.
     *
     * @return array{type: string, data: string, width: int, height: int, palette?: string, palette_max?: int, bits?: int}|null
     */
    private function parsePngNative(string $path): ?array
    {
        $raw = @file_get_contents($path);
        if (! is_string($raw) || strlen($raw) < 33 || ! str_starts_with($raw, "\x89PNG\r\n\x1A\n")) {
            return null;
        }

        $pos = 8;
        $len = strlen($raw);
        $width = 0;
        $height = 0;
        $bits = 8;
        $colorType = -1;
        $interlace = 0;
        $plte = '';
        $trns = '';
        $idat = '';

        while ($pos + 12 <= $len) {
            $chunkLen = unpack('N', substr($raw, $pos, 4))[1];
            $chunkType = substr($raw, $pos + 4, 4);
            $chunkData = substr($raw, $pos + 8, $chunkLen);
            $pos += 12 + $chunkLen;

            if ($chunkType === 'IHDR' && $chunkLen >= 13) {
                $ihdr = unpack('Nwidth/Nheight/Cbits/Ccolor/Ccomp/Cfilter/Cinterlace', $chunkData);
                $width = (int) $ihdr['width'];
                $height = (int) $ihdr['height'];
                $bits = (int) $ihdr['bits'];
                $colorType = (int) $ihdr['color'];
                $interlace = (int) $ihdr['interlace'];
            } elseif ($chunkType === 'PLTE') {
                $plte = $chunkData;
            } elseif ($chunkType === 'tRNS') {
                $trns = $chunkData;
            } elseif ($chunkType === 'IDAT') {
                $idat .= $chunkData;
            } elseif ($chunkType === 'IEND') {
                break;
            }
        }

        if ($width <= 0 || $height <= 0 || $interlace !== 0 || $idat === '') {
            return null;
        }

        if ($colorType === 3 && $plte !== '' && strlen($plte) % 3 === 0) {
            $numColors = intdiv(strlen($plte), 3);
            $blendedPalette = '';
            $trnsLen = strlen($trns);
            for ($i = 0; $i < $numColors; $i++) {
                $r = ord($plte[$i * 3]);
                $g = ord($plte[$i * 3 + 1]);
                $b = ord($plte[$i * 3 + 2]);
                $a = $i < $trnsLen ? ord($trns[$i]) : 255;
                if ($a < 255) {
                    $r = (int) round((($r * $a) + (255 * (255 - $a))) / 255);
                    $g = (int) round((($g * $a) + (255 * (255 - $a))) / 255);
                    $b = (int) round((($b * $a) + (255 * (255 - $a))) / 255);
                }
                $blendedPalette .= chr($r) . chr($g) . chr($b);
            }

            return [
                'type' => 'png_indexed',
                'data' => $idat,
                'width' => $width,
                'height' => $height,
                'bits' => $bits,
                'palette' => $blendedPalette,
                'palette_max' => max(0, $numColors - 1),
            ];
        }

        if ($colorType === 2 && $bits === 8) {
            return [
                'type' => 'png_rgb',
                'data' => $idat,
                'width' => $width,
                'height' => $height,
                'bits' => $bits,
            ];
        }

        return null;
    }

    private function textCmd(string $font, float $size, float $x, float $y, string $text): string
    {
        return sprintf("BT /%s %.2f Tf %.2f %.2f Td (%s) Tj ET\n", $font, $size, $x, $y, $this->escapePdfText($text));
    }

    private function escapePdfText(string $text): string
    {
        $clean = str_replace(["\r", "\n", "\t"], ' ', $text);
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $clean);
            if ($converted !== false) {
                $clean = $converted;
            }
        }
        $clean = preg_replace('/[^\x20-\x7E\xA0-\xFF]/', ' ', $clean) ?? $clean;

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $clean);
    }

    /**
     * @return array<int, string>
     */
    private function wrapText(string $text, int $maxChars, int $maxLines): array
    {
        $paragraphs = preg_split('/\r\n|\r|\n/', trim($text)) ?: [];
        $lines = [];

        foreach ($paragraphs as $para) {
            $para = trim($para);
            if ($para === '') {
                continue;
            }
            $wrapped = wordwrap($para, $maxChars, "\n", true);
            foreach (explode("\n", $wrapped) as $line) {
                $lines[] = trim($line);
                if (count($lines) >= $maxLines) {
                    $lines[$maxLines - 1] = $this->truncate($lines[$maxLines - 1], max(4, $maxChars - 2));

                    return $lines;
                }
            }
        }

        return $lines !== [] ? $lines : ['-'];
    }

    private function truncate(string $text, int $limit): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', $text) ?? $text);
        if (strlen($clean) <= $limit) {
            return $clean;
        }

        return substr($clean, 0, max(1, $limit - 3)) . '...';
    }
}
