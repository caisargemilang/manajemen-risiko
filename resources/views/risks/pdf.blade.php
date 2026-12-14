@php
    use App\Models\Risk;

    $docYear = $selectedPeriod->year ?? 2026;
    $printedAt = now()->format('d/m/Y H:i');
    $reductionPct = $avgInherent > 0 ? max(0, round((($avgInherent - $avgTarget) / $avgInherent) * 100)) : 0;
    $logoFile = public_path('images/logo_pln.png');
    $logoSrc = is_file($logoFile)
        ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoFile))
        : '/images/logo_pln.png';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dokumen Risk Register ITPLN {{ $docYear }} - {{ now()->format('d-m-Y') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css'])
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm 9mm;
        }

        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            box-sizing: border-box;
        }

        body {
            font-family: 'Figtree', 'Segoe UI', ui-sans-serif, system-ui, sans-serif;
            font-variant-numeric: tabular-nums;
            color: #0f172a;
            background-color: #cbd5e1;
            margin: 0;
            padding: 0;
        }

        .pdf-sheet {
            width: 100%;
            max-width: 297mm;
            margin: 18px auto 24px;
            background: #ffffff;
            padding: 9mm 10mm;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.16);
        }

        .doc-header {
            width: 100%;
            border-collapse: collapse;
            border: 1.5px solid #083a52;
            margin-bottom: 7px;
        }

        .doc-header td {
            vertical-align: middle;
        }

        .kpi-strip {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }

        .kpi-strip td {
            border: 1px solid #94a3b8;
            background-color: #f8fafc;
            padding: 5px 8px;
            vertical-align: top;
        }

        .pdf-ledger {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            font-size: 7.3pt;
            line-height: 1.3;
            border: 1.2px solid #083a52;
        }

        .pdf-ledger thead {
            display: table-header-group;
        }

        .pdf-ledger tbody tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .pdf-ledger tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .pdf-ledger th,
        .pdf-ledger td {
            border: 0.8px solid #64748b;
            padding: 4px 4.5px;
            vertical-align: top;
            word-break: break-word;
            overflow-wrap: anywhere;
        }

        .score-pill {
            display: inline-block;
            width: 100%;
            border: 0.8px solid rgba(15, 23, 42, 0.3);
            border-radius: 3px;
            padding: 2px 3px;
            font-weight: 700;
            font-size: 7pt;
            text-align: center;
            line-height: 1.2;
        }

        .field-label {
            font-weight: 700;
            color: #1e293b;
        }

        .pdf-matrix {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 7pt;
            text-align: center;
        }

        .pdf-matrix th,
        .pdf-matrix td {
            border: 0.8px solid #64748b;
            padding: 2.5px 2px;
            line-height: 1.15;
        }

        .pdf-appetite-top {
            border-top: 2.2px dashed #be123c !important;
        }

        .pdf-appetite-right {
            border-right: 2.2px dashed #be123c !important;
        }

        .sign-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.8pt;
            margin-top: 8px;
        }

        @media print {
            body {
                background: #ffffff !important;
            }

            .no-print {
                display: none !important;
            }

            .pdf-sheet {
                max-width: none !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body>
    <header class="no-print sticky top-0 z-30 border-b border-slate-700 bg-[#083A52] text-white">
        <nav aria-label="Utilitas pratinjau cetak PDF" class="mx-auto flex max-w-[297mm] flex-wrap items-center justify-between gap-3 px-4 py-2.5">
            <div class="flex items-center gap-3">
                <a href="{{ route('risks.index', array_merge(request()->except('preview'), ['period_year' => $docYear])) }}" class="inline-flex min-h-[2.75rem] items-center rounded-md border border-white/30 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white hover:bg-white/20">
                    Kembali ke Risk Register
                </a>
                <div>
                    <p class="text-sm font-bold">Pratinjau Cetak PDF Resmi Periode {{ $docYear }} (A4 Landscape)</p>
                    <p class="text-xs text-slate-200">Pilih Destination: "Save as PDF / Simpan sebagai PDF".</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('risks.pdf.download', array_merge(request()->except(['preview', 'autoprint']), ['period_year' => $docYear])) }}"
                   download="report-risk-register-itpln-{{ $docYear }}.pdf"
                   class="inline-flex min-h-[2.75rem] items-center gap-2 rounded-md border border-white/40 bg-white px-4 py-2 text-xs font-bold text-[#083A52] hover:bg-slate-100">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                    <span>Unduh File PDF (.pdf)</span>
                </a>
                <button type="button" onclick="window.print()" class="inline-flex min-h-[2.75rem] items-center gap-2 rounded-md bg-[#0F766E] px-4 py-2 text-xs font-bold text-white hover:bg-teal-600">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V4h12v5M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v6H6v-6Z"/></svg>
                    <span>Cetak / Simpan PDF</span>
                </button>
            </div>
        </nav>
    </header>

    <main id="main-content" class="pdf-sheet">
        <table class="doc-header">
            <tr>
                <td style="width:24%;border-right:1px solid #64748b;padding:7px 10px;">
                    <img src="{{ $logoSrc }}"
                         alt="Logo Resmi Institut Teknologi PLN"
                         width="1024"
                         height="494"
                         fetchpriority="high"
                         style="height:38px;width:auto;display:block;object-fit:contain;">
                    <div style="font-size:7pt;font-weight:700;color:#334155;margin-top:3px;">
                        Institut Teknologi PLN (ITPLN)
                    </div>
                </td>
                <td style="width:48%;border-right:1px solid #64748b;padding:7px 12px;text-align:center;">
                    <div style="font-size:7pt;font-weight:700;letter-spacing:0.08em;color:#0F766E;text-transform:uppercase;">
                        SISTEM MANAJEMEN RISIKO KORPORAT BERBASIS ISO 31000 · PERIODE {{ $docYear }}
                    </div>
                    <h1 style="margin:3px 0;font-size:11.2pt;font-weight:700;color:#083a52;line-height:1.18;letter-spacing:-0.01em;">
                        DOKUMEN KERTAS KERJA RISK REGISTER 1, RISK REGISTER 2 &amp; MONITORING
                    </h1>
                    <div style="font-size:7.2pt;color:#475569;">
                        Standar Matriks &amp; Batas Risk Appetite: <strong>SK-6/DKU.MBU/10/2023</strong> · Struktur Organisasi {{ $docYear }}
                    </div>
                </td>
                <td style="width:28%;padding:0;vertical-align:top;font-size:7.2pt;">
                    <table style="width:100%;border-collapse:collapse;">
                        <tr style="border-bottom:0.8px solid #cbd5e1;">
                            <td style="padding:3px 7px;font-weight:700;color:#334155;width:37%;background:#f8fafc;">No. Dokumen</td>
                            <td style="padding:3px 7px;font-family:ui-monospace,Consolas,monospace;font-weight:700;color:#0f172a;">FM-ITPLN-RR-{{ $docYear }}</td>
                        </tr>
                        <tr style="border-bottom:0.8px solid #cbd5e1;">
                            <td style="padding:3px 7px;font-weight:700;color:#334155;background:#f8fafc;">Cakupan Unit</td>
                            <td style="padding:3px 7px;font-weight:600;color:#0f172a;">{{ $scopeLabel }}</td>
                        </tr>
                        <tr style="border-bottom:0.8px solid #cbd5e1;">
                            <td style="padding:3px 7px;font-weight:700;color:#334155;background:#f8fafc;">Klasifikasi</td>
                            <td style="padding:3px 7px;color:#0f172a;">{{ $isAdmin ? 'Konsolidasi Institusi (Admin)' : 'Buku Unit Internal' }}</td>
                        </tr>
                        <tr>
                            <td style="padding:3px 7px;font-weight:700;color:#334155;background:#f8fafc;">Waktu Cetak</td>
                            <td style="padding:3px 7px;font-family:ui-monospace,Consolas,monospace;color:#0f172a;">{{ $printedAt }} WIB</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <table class="kpi-strip">
            <tr>
                <td style="width:23%;">
                    <div style="font-size:6.8pt;font-weight:700;color:#475569;text-transform:uppercase;">Total &amp; Realisasi Mitigasi</div>
                    <div style="font-size:9.5pt;font-weight:700;color:#0f172a;margin-top:1px;">
                        {{ $totalRisks }} Risiko Tercatat <span style="font-weight:600;color:#0F766E;">({{ $completedRisks }} Selesai)</span>
                    </div>
                </td>
                <td style="width:31%;">
                    <div style="font-size:6.8pt;font-weight:700;color:#475569;text-transform:uppercase;">Trajektori Skor Rata-Rata (Skala 1-25)</div>
                    <div style="font-size:9.5pt;font-weight:700;color:#083a52;margin-top:1px;">
                        Inheren {{ number_format($avgInherent, 1) }} &rarr; Residual {{ number_format($avgResidual, 1) }} &rarr; After Mitigation {{ number_format($avgTarget, 1) }} ({{ $reductionPct }}%)
                    </div>
                </td>
                <td style="width:24%;">
                    <div style="font-size:6.8pt;font-weight:700;color:#475569;text-transform:uppercase;">Kepatuhan Batas Risk Appetite</div>
                    <div style="font-size:9.5pt;font-weight:700;color:{{ $outsideAppetiteRisks > 0 ? '#be123c' : '#14532d' }};margin-top:1px;">
                        {{ $outsideAppetiteRisks }} Di Luar · {{ max(0, $totalRisks - $outsideAppetiteRisks) }} Dalam Appetite
                    </div>
                </td>
                <td style="width:22%;">
                    <div style="font-size:6.8pt;font-weight:700;color:#475569;text-transform:uppercase;">Status Validasi Admin</div>
                    <div style="font-size:9.5pt;font-weight:700;color:#0f172a;margin-top:1px;">
                        {{ $approvedRisks }} Disahkan · {{ max(0, $totalRisks - $approvedRisks) }} Antrean/Revisi
                    </div>
                </td>
            </tr>
        </table>

        <table class="pdf-ledger">
            <colgroup>
                <col style="width:2.4%">
                <col style="width:7.4%">
                <col style="width:10.6%">
                <col style="width:13.6%">
                <col style="width:12.6%">
                <col style="width:5.6%">
                <col style="width:11.6%">
                <col style="width:6.8%">
                <col style="width:12.6%">
                <col style="width:5.6%">
                <col style="width:6.2%">
                <col style="width:5.0%">
            </colgroup>
            <thead>
                <tr>
                    <th colspan="5" style="background:#083a52;color:#ffffff;font-size:7pt;font-weight:700;text-transform:uppercase;text-align:center;padding:4.5px;">
                        I. RISK REGISTER 1 · KONTEKS, SS/SK, RKA, RACI &amp; IDENTIFIKASI RISIKO
                    </th>
                    <th colspan="5" style="background:#0f5257;color:#ffffff;font-size:7pt;font-weight:700;text-transform:uppercase;text-align:center;padding:4.5px;">
                        II. RISK REGISTER 2 · SCORE INHERENT, EXISTING CONTROL, RESIDUAL, TREATMENT &amp; AFTER MITIGATION
                    </th>
                    <th colspan="2" style="background:#1e3a5f;color:#ffffff;font-size:7pt;font-weight:700;text-transform:uppercase;text-align:center;padding:4.5px;">
                        III. MONITORING &amp; VALIDASI ADMIN
                    </th>
                </tr>
                <tr style="background:#e2e8f0;color:#0f172a;font-size:6.8pt;font-weight:700;text-align:center;">
                    <th>No</th>
                    <th>Kode &amp; 4. KR</th>
                    <th>1. Unit Kerja, 8A/8B &amp; RACI</th>
                    <th>2. SS/SK, RKA &amp; 3. Peristiwa</th>
                    <th>5. Penyebab, 6. Sumber &amp; 7. Dampak</th>
                    <th>1. Inheren</th>
                    <th>2. Existing Control</th>
                    <th>3. Residual</th>
                    <th>4. Risk Treatment &amp; Pemantauan</th>
                    <th>5. After Mitigation</th>
                    <th>Status &amp; Evidence</th>
                    <th>Validasi Admin</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($risks->values() as $idx => $r)
                    @php
                        [$inhLvl, $inhBg, $inhFg] = Risk::level($r->inherent_score);
                        [$resLvl, $resBg, $resFg] = Risk::level($r->residual_score);
                        [$tarLvl, $tarBg, $tarFg] = Risk::level($r->target_score);
                        $resCode = Risk::matrixCode((int) $r->lr, (int) $r->ir);
                        $tarCode = Risk::matrixCode($r->target_likelihood, $r->target_impact);
                        $outside = Risk::isOutsideAppetite((int) $r->lr, (int) $r->ir);
                        $execPct = (int) ($r->control_execution ?? 0);
                        $docNames = collect([$r->evidence_original_name, $r->evidence_url])
                            ->merge($r->mitigationActions->pluck('evidence_original_name'))
                            ->merge($r->mitigationActions->pluck('evidence_url'))
                            ->filter()
                            ->unique()
                            ->implode(', ');
                    @endphp
                    <tr>
                        <td style="text-align:center;font-weight:700;">{{ $idx + 1 }}</td>
                        <td>
                            <div style="font-family:ui-monospace,Consolas,monospace;font-weight:700;color:#083a52;font-size:7.2pt;">{{ $r->code }}</div>
                            <div style="font-size:6.7pt;color:#334155;margin-top:1.5px;">{{ $r->category_name }}</div>
                        </td>
                        <td>
                            <div style="font-weight:700;color:#0f172a;">{{ $r->riskUnit?->name ?? '-' }}</div>
                            <div style="font-size:6.6pt;color:#334155;margin-top:1.5px;">
                                <span class="field-label">8A:</span> {{ $r->owner ?: '-' }}
                            </div>
                            @if ($r->related_unit)
                                <div style="font-size:6.5pt;color:#475569;margin-top:1px;">
                                    <span class="field-label">8B:</span> {{ $r->related_unit }}
                                </div>
                            @endif
                            <div style="font-size:6.3pt;color:#475569;margin-top:1.5px;border-top:0.5px dashed #cbd5e1;padding-top:1.5px;">
                                <span class="field-label">RACI:</span> R={{ $r->raci_r ?: '-' }}, A={{ $r->raci_a ?: '-' }}, C={{ $r->raci_c ?: '-' }}, I={{ $r->raci_i ?: '-' }}
                            </div>
                        </td>
                        <td>
                            <div style="font-family:ui-monospace,Consolas,monospace;font-size:6.6pt;font-weight:700;color:#0F766E;">
                                {{ $r->ssDropdownLabel() }} · {{ $r->sk_code ?: $r->objective_code ?: '-' }}
                            </div>
                            @if ($r->objective)
                                <div style="font-size:6.6pt;color:#0f172a;font-weight:600;margin-top:1px;">{{ \Illuminate\Support\Str::limit($r->objective, 95) }}</div>
                            @endif
                            <div style="font-size:6.7pt;"><span class="field-label">3C:</span> {{ $r->kpi_indicator ?: '-' }}</div>
                            @if ($r->work_program)
                                <div style="margin-top:1px;font-size:6.6pt;color:#334155;"><span class="field-label">3D (RKA):</span> {{ $r->work_program }}</div>
                            @endif
                            <div style="margin-top:2px;border-top:0.5px dashed #cbd5e1;padding-top:2px;">
                                <span class="field-label">Peristiwa:</span> {{ $r->event }}
                            </div>
                        </td>
                        <td>
                            <div>
                                <span class="field-label">5. Penyebab ({{ $r->source ?: 'Internal' }}):</span> {{ $r->cause }}
                            </div>
                            <div style="margin-top:2px;border-top:0.5px dashed #cbd5e1;padding-top:2px;">
                                <span class="field-label">7. Dampak:</span> {{ $r->impact_desc ?: '-' }}
                            </div>
                        </td>
                        <td style="text-align:center;">
                            <span class="score-pill" style="background:{{ $inhBg }};color:{{ $inhFg }};">
                                {{ $r->inherent_score }} · {{ $inhLvl }}
                            </span>
                            <div style="font-family:ui-monospace,Consolas,monospace;font-size:6.7pt;color:#334155;margin-top:2px;">
                                L={{ $r->li }} x I={{ $r->ii }}
                            </div>
                        </td>
                        <td>
                            <div style="font-weight:700;color:#0f172a;">
                                {{ $r->control_availability ?? 'Ada (Formal)' }} · {{ $r->control_adequacy ?? 'Memadai' }}
                            </div>
                            <div style="font-size:6.7pt;font-weight:700;color:{{ $execPct === 0 ? '#be123c' : '#0f766e' }};margin-top:1px;">
                                {{ $execPct === 0 ? 'Belum Dijalankan (0%)' : 'Dijalankan (' . $execPct . '%)' }}
                            </div>
                            <div style="font-size:6.7pt;color:#334155;margin-top:2px;">{{ $r->control ?: '-' }}</div>
                        </td>
                        <td style="text-align:center;">
                            <span class="score-pill" style="background:{{ $resBg }};color:{{ $resFg }};">
                                {{ $resCode }} {{ $r->residual_score }} · {{ $resLvl }}
                            </span>
                            <div style="font-family:ui-monospace,Consolas,monospace;font-size:6.6pt;color:#334155;margin-top:1.5px;">
                                L={{ $r->lr }} x I={{ $r->ir }}
                            </div>
                            <div style="font-size:6.4pt;font-weight:700;margin-top:2px;color:{{ $outside ? '#be123c' : '#14532d' }};">
                                {{ $r->residual_skipped ? 'Auto-Skip' : ($outside ? 'Luar Appetite' : 'Dalam Appetite') }}
                            </div>
                        </td>
                        <td>
                            <div style="font-weight:700;color:#083a52;">Strategi: {{ Risk::normalizeOption($r->option) }}</div>
                            <div style="margin-top:1.5px;white-space:pre-line;">{{ $r->action ?: 'Pemantauan berkala melalui SOP berjalan.' }}</div>
                            <div style="font-size:6.5pt;color:#334155;margin-top:2px;">
                                <span class="field-label">PIC:</span> {{ $r->pic ?: '-' }}
                                @if ($r->due)
                                    · <span class="field-label">Target:</span> {{ $r->due->format('d/m/Y') }}
                                @endif
                            </div>
                            <div style="font-size:6.4pt;color:#475569;margin-top:1px;">
                                <span class="field-label">Pantau:</span> {{ $r->monitoring_media ?: '-' }} ({{ $r->monitoring_frequency ?: 'Triwulan' }})
                            </div>
                        </td>
                        <td style="text-align:center;">
                            <span class="score-pill" style="background:{{ $tarBg }};color:{{ $tarFg }};">
                                {{ $tarCode }} {{ $r->target_score }}
                            </span>
                            <div style="font-size:6.6pt;font-weight:600;color:#334155;margin-top:1px;">{{ $tarLvl }}</div>
                            <div style="font-family:ui-monospace,Consolas,monospace;font-size:6.6pt;color:#475569;">
                                L={{ $r->target_likelihood }} x I={{ $r->target_impact }}
                            </div>
                        </td>
                        <td style="text-align:center;">
                            <div style="font-weight:700;color:#0f172a;">{{ $r->status ?? Risk::STATUS_NOT_STARTED }}</div>
                            <div style="font-family:ui-monospace,Consolas,monospace;font-size:7pt;font-weight:700;color:#0f766e;">
                                {{ $r->realization_pct ?? 0 }}%
                            </div>
                            <div style="font-size:6.2pt;color:#334155;margin-top:1.5px;">
                                {{ $docNames ?: 'Belum ada evidence' }}
                            </div>
                        </td>
                        <td style="text-align:center;font-size:6.6pt;">
                            <div style="font-weight:700;color:{{ $r->review_status === Risk::REVIEW_APPROVED ? '#14532d' : (in_array($r->review_status, [Risk::REVIEW_REVISION, Risk::REVIEW_REJECTED], true) ? '#be123c' : '#92400e') }};">
                                {{ $r->review_status }}
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" style="padding:18px;text-align:center;color:#475569;font-size:8.5pt;">
                            Belum terdapat entri risiko pada cakupan filter ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <section style="margin-top:9px;break-inside:avoid;page-break-inside:avoid;">
            <table style="width:100%;border-collapse:collapse;">
                <tr>
                    @foreach ([
                        ['1. Peta Score Inherent Risk', 'li', 'ii'],
                        ['2. Peta Score Residual Risk', 'lr', 'ir'],
                        ['3. Peta Skor Risk After Mitigation', 'target_likelihood', 'target_impact'],
                    ] as $mIdx => [$mTitle, $lKey, $iKey])
                        <td style="width:32.4%;vertical-align:top;border:1px solid #94a3b8;padding:5px 6px;">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:3px;">
                                <span style="font-size:6.8pt;font-weight:700;color:#083a52;text-transform:uppercase;">{{ $mTitle }}</span>
                                <span style="font-size:6.2pt;color:#be123c;font-weight:700;">--- Batas Appetite</span>
                            </div>
                            <table class="pdf-matrix">
                                <thead>
                                    <tr style="background:#f1f5f9;">
                                        <th style="width:17%;">P\I</th>
                                        @foreach (range(1, 5) as $imp)
                                            <th>I={{ $imp }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach (range(5, 1) as $prob)
                                        <tr>
                                            <th style="background:#f1f5f9;">P={{ $prob }}</th>
                                            @foreach (range(1, 5) as $imp)
                                                @php
                                                    $sc = $prob * $imp;
                                                    [, $cBg, $cFg] = Risk::level($sc);
                                                    $cd = Risk::matrixCode($prob, $imp);
                                                    $ed = Risk::appetiteBoundaryEdges($prob, $imp);
                                                    $cnt = $risks->filter(fn (Risk $item) => (int) $item->$lKey === $prob && (int) $item->$iKey === $imp)->count();
                                                @endphp
                                                <td class="{{ $ed['top'] ? 'pdf-appetite-top' : '' }} {{ $ed['right'] ? 'pdf-appetite-right' : '' }}"
                                                    style="background:{{ $cBg }};color:{{ $cFg }};font-weight:{{ $cnt > 0 ? '700' : '500' }};">
                                                    <div>{{ $cd }} {{ $sc }}</div>
                                                    <div style="font-size:6.2pt;">{{ $cnt > 0 ? $cnt . ' item' : '-' }}</div>
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </td>
                        @if ($mIdx < 2)
                            <td style="width:1.4%;"></td>
                        @endif
                    @endforeach
                </tr>
            </table>

            <table class="sign-table">
                <tr>
                    <td style="width:48.5%;border:1px solid #64748b;padding:7px 10px;vertical-align:top;">
                        <div style="font-weight:700;color:#083a52;">Approved by / Disetujui oleh (Pimpinan Unit Pemilik Risiko):</div>
                        <div style="font-size:7pt;color:#475569;margin-top:1px;">Menyatakan identifikasi, penilaian kontrol, RACI, dan rencana mitigasi telah sesuai kondisi unit kerja.</div>
                        <div style="height:36px;"></div>
                        <div style="border-top:0.8px solid #64748b;padding-top:3px;display:flex;justify-content:space-between;font-size:7.3pt;color:#1e293b;">
                            <span><strong>Nama / Jabatan:</strong> {{ $risks->firstWhere('approved_by_name', '!=', null)?->approved_by_name ?? '.......................................................' }}</span>
                            <span><strong>Tanggal:</strong> {{ $risks->firstWhere('approved_at', '!=', null)?->approved_at?->format('d/m/Y') ?? '..../..../' . $docYear }}</span>
                        </div>
                    </td>
                    <td style="width:3%;"></td>
                    <td style="width:48.5%;border:1px solid #64748b;padding:7px 10px;vertical-align:top;">
                        <div style="font-weight:700;color:#083a52;">Validasi Admin / Administrator Sistem Manajemen Risiko ITPLN:</div>
                        <div style="font-size:7pt;color:#475569;margin-top:1px;">Telah ditelaah melalui Validasi Admin terhadap standar ISO 31000 dan matriks SK-6/DKU.MBU/10/2023.</div>
                        <div style="height:36px;"></div>
                        <div style="border-top:0.8px solid #64748b;padding-top:3px;display:flex;justify-content:space-between;font-size:7.3pt;color:#1e293b;">
                            <span><strong>Nama / Jabatan:</strong> {{ $risks->firstWhere('reviewer', '!=', null)?->reviewer?->name ?? '.......................................................' }}</span>
                            <span><strong>Tanggal:</strong> {{ $risks->firstWhere('reviewed_at', '!=', null)?->reviewed_at?->format('d/m/Y') ?? '..../..../' . $docYear }}</span>
                        </div>
                    </td>
                </tr>
            </table>
        </section>
    </main>

    <footer class="no-print pb-6 text-center text-xs text-slate-700">
        Dokumen Terkendali Sistem Manajemen Risiko ISO 31000 · Institut Teknologi PLN (ITPLN)
    </footer>

    @if ($autoPrint)
        <script>
            window.addEventListener('load', function () {
                if (document.fonts && document.fonts.ready) {
                    document.fonts.ready.then(function () {
                        setTimeout(function () { window.print(); }, 250);
                    });
                } else {
                    setTimeout(function () { window.print(); }, 350);
                }
            });
        </script>
    @endif
</body>
</html>
