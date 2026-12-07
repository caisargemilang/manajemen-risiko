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
     * Menghasilkan dokumen biner PDF 1.4 resmi (A4 Landscape) siap unduh tanpa dependensi biner eksternal.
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

        $logoImage = $this->loadLogoJpeg();
        $pages = [];
        $pageNum = 1;
        $stream = '';
        $y = self::PAGE_HEIGHT - self::MARGIN_TOP;

        $startPage = function (bool $isFirst) use (&$stream, &$y, &$pageNum, $periodYear, $scopeLabel, $isAdmin, $logoImage, $totalRisks, $completedRisks, $approvedRisks, $outsideAppetite, $avgInherent, $avgResidual, $avgTarget): void {
            $stream = '';
            $y = self::PAGE_HEIGHT - self::MARGIN_TOP;
            $usableW = self::PAGE_WIDTH - (self::MARGIN_X * 2);

            // Header Kop Dokumen Korporat ITPLN
            $headerH = $isFirst ? 56.0 : 34.0;
            $topY = $y;
            $botY = $topY - $headerH;

            $stream .= "0.031 0.227 0.322 rg\n";
            $stream .= sprintf("%.2f %.2f %.2f %.2f re f\n", self::MARGIN_X, $botY, $usableW, $headerH);

            if ($isFirst && $logoImage !== null) {
                // Kotak putih latar logo agar logo ITPLN tampil jelas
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

            // Strip KPI Eksekutif pada halaman pertama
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

            // Header Tabel Ledger Risk Register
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

        // Blok Tanda Tangan Pengesahan
        $signH = 62.0;
        if (($y - $signH - 12) < self::MARGIN_BOTTOM) {
            $finishPage();
            $startPage(false);
        }

        $y -= 12.0;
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
     * @param  array{data: string, width: int, height: int}|null  $logoImage
     */
    private function compilePdf(array $pageStreams, ?array $logoImage): string
    {
        $objects = [];
        // 1: Catalog, 2: Pages, 3: Font Helvetica, 4: Font Helvetica-Bold
        $objects[1] = '';
        $objects[2] = '';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $nextId = 5;
        $logoObjId = null;
        if ($logoImage !== null) {
            $logoObjId = $nextId++;
            $objects[$logoObjId] = sprintf(
                "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>\nstream\n%s\nendstream",
                $logoImage['width'],
                $logoImage['height'],
                strlen($logoImage['data']),
                $logoImage['data']
            );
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
     * @return array{data: string, width: int, height: int}|null
     */
    private function loadLogoJpeg(): ?array
    {
        $path = public_path('images/logo_pln.png');
        if (! is_file($path) || ! function_exists('imagecreatefrompng') || ! function_exists('imagejpeg')) {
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

        return ['data' => $jpeg, 'width' => $w, 'height' => $h];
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
