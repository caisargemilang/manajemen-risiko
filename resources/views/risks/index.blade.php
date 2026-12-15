@php
    use App\Models\Risk;
    use App\Models\RiskObjective;

    $wizardFields = [
        1 => ['raci_r', 'raci_a', 'raci_c', 'raci_i', 'risk_unit_id', 'risk_objective_id', 'ss_code', 'sk_code', 'objective', 'objective_code', 'kpi_indicator', 'work_program', 'event', 'risk_category_id', 'category', 'cause', 'source', 'impact_desc', 'owner', 'related_unit'],
        2 => ['li', 'ii', 'control_availability', 'control_adequacy', 'control_execution', 'control', 'lr', 'ir'],
        3 => ['option', 'action', 'mitigation_actions', 'pic', 'due', 'start_date', 'monitoring_media', 'monitoring_frequency', 'status', 'evidence_file', 'evidence_url'],
        4 => ['lt', 'it', 'approved_by_name', 'approved_at'],
    ];
    $wizardStep = 1;
    foreach ($wizardFields as $step => $fields) {
        if ($errors->hasAny($fields)) {
            $wizardStep = $step;
            break;
        }
    }

    $ssCatalogMap = [];
    $ssShortMap = [];
    foreach (($ssCatalog ?? RiskObjective::OFFICIAL_SS_2026) as $ssKey => $ssInfo) {
        $normSs = RiskObjective::normalizeSsCode($ssKey);
        $ssCatalogMap[$normSs] = $ssInfo['full_name'] ?? RiskObjective::ssFullDescription($normSs);
        $ssShortMap[$normSs] = $ssInfo['short_name'] ?? RiskObjective::ssShortName($normSs);
    }

    $objectivesJs = $objectives->map(fn ($o) => [
        'id' => $o->id,
        'ss_code' => RiskObjective::normalizeSsCode($o->ss_code ?: 'SS-01'),
        'ss_short_name' => $o->ss_short_name ?: RiskObjective::ssShortName($o->ss_code),
        'ss_name' => $o->ss_name ?: RiskObjective::ssFullDescription($o->ss_code),
        'sk_code' => $o->sk_code ?: $o->code,
        'code' => $o->code,
        'name' => $o->name,
        'kpi_indicator' => $o->kpi_indicator,
        'work_programs' => $o->programOptions(),
    ])->values()->all();

    $categoryDescriptions = $categories->mapWithKeys(fn ($c) => [(string) $c->id => (string) ($c->description ?? '')])->all();

    $initialActionItems = old('mitigation_actions');
    if (! is_array($initialActionItems)) {
        if ($editingRisk && $editingRisk->mitigationActions->isNotEmpty()) {
            $initialActionItems = $editingRisk->mitigationActions->map(fn ($m) => [
                'id' => $m->id,
                'description' => $m->description,
            ])->values()->all();
        } elseif (! empty($editingRisk?->action)) {
            $splitLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $editingRisk->action) ?: [])));
            $initialActionItems = $splitLines !== []
                ? array_map(fn ($line) => ['id' => null, 'description' => preg_replace('/^\d+\.\s*/', '', $line)], $splitLines)
                : [['id' => null, 'description' => $editingRisk->action]];
        } else {
            $initialActionItems = [['id' => null, 'description' => '']];
        }
    }

    $formatDateDisplay = static function (?string $raw): string {
        $val = trim((string) $raw);
        if ($val === '') {
            return '';
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $val, $m)) {
            return $m[3] . '/' . $m[2] . '/' . $m[1];
        }

        return $val;
    };

    $normalizeIsoDate = static function (?string $raw): string {
        $val = trim((string) $raw);
        if ($val === '') {
            return '';
        }
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $val, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3]);
        }
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $val, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
        }

        return '';
    };

    $defaultObjective = $objectives->first();
    $savedRisks = $savedRisks ?? collect();
    $savedRiskIds = $savedRisks->pluck('id')->all();
    $draftRisks = $draftRisks ?? collect();
    $draftCount = (int) ($draftCount ?? $draftRisks->count());
    $hasActiveFilters = (bool) ($selectedUnit || $selectedOwnerUnit || $selectedCategory || $selectedReviewStatus || $selectedAppetite || $selectedMonitoring || $searchQuery || ($selectedCellL && $selectedCellI));
    $unitDisplayName = $lockedUnit?->name ?? auth()->user()->name;
    $defaultOwnerTitle = $lockedUnit?->head_title ?: ($unitPositions[0] ?? 'Kepala Bagian');
    $defaultSsCode = $defaultObjective ? RiskObjective::normalizeSsCode($defaultObjective->ss_code) : 'SS-01';
    $defaultSkCode = $defaultObjective ? ($defaultObjective->sk_code ?: $defaultObjective->code) : '';
    $raciUnitOptions = $raciUnitOptions ?? $riskUnits->pluck('name')->unique()->values()->all();
    $raciRoleOptions = $raciRoleOptions ?? $unitPositions;
    $allKnownRaciOptions = array_values(array_unique(array_merge($raciUnitOptions, $raciRoleOptions)));

    $wizardCleanDefaults = [
        'ssCode' => $defaultSsCode,
        'skCode' => $defaultSkCode,
        'riskObjectiveId' => (string) ($defaultObjective->id ?? ''),
        'objective' => $defaultObjective->name ?? '',
        'objectiveCode' => $defaultSkCode,
        'kpiIndicator' => '',
        'workProgram' => '',
        'event' => '',
        'cause' => '',
        'impactDesc' => '',
        'source' => 'Internal',
        'owner' => $defaultOwnerTitle,
        'relatedUnit' => 'Internal Unit Sendiri',
        'raciR' => $unitPositions[1] ?? $defaultOwnerTitle,
        'raciA' => $defaultOwnerTitle,
        'raciC' => 'Unit Kerja Terkait / Admin',
        'raciI' => 'Pimpinan Institusi / Rektorat',
        'riskCategoryId' => (string) ($categories->first()->id ?? ''),
        'li' => 3,
        'ii' => 3,
        'controlAvailability' => 'Ada (Formal)',
        'controlAdequacy' => 'Memadai',
        'controlExecution' => 100,
        'control' => '',
        'lr' => 3,
        'ir' => 3,
        'option' => 'Reducing',
        'action' => '',
        'pic' => $unitPositions[0] ?? $defaultOwnerTitle,
        'startDate' => $selectedPeriod->year . '-01-15',
        'startDateDisplay' => '15/01/' . $selectedPeriod->year,
        'dueDate' => $selectedPeriod->year . '-12-15',
        'dueDateDisplay' => '15/12/' . $selectedPeriod->year,
        'monitoringMedia' => 'Rapat Evaluasi Triwulan & Laporan Unit',
        'monitoringFrequency' => 'Triwulan',
        'status' => Risk::STATUS_NOT_STARTED,
        'evidenceLabel' => '',
        'evidenceUrl' => '',
        'lt' => 2,
        'it' => 2,
        'approvedByName' => '',
        'approvedAt' => '',
        'approvedAtDisplay' => '',
    ];

    $rawStartDate = (string) old('start_date', $editingRisk?->start_date?->format('Y-m-d') ?? ($selectedPeriod->year . '-01-15'));
    $rawDueDate = (string) old('due', $editingRisk?->due?->format('Y-m-d') ?? ($selectedPeriod->year . '-12-15'));
    $rawApprovedAt = (string) old('approved_at', $editingRisk?->approved_at?->format('Y-m-d') ?? '');

    $resolvedSsCode = RiskObjective::normalizeSsCode((string) old('ss_code', $editingRisk->ss_code ?? $wizardCleanDefaults['ssCode']));
    if ($resolvedSsCode === '') {
        $resolvedSsCode = 'SS-01';
    }

    $wizardValues = [
        'ssCode' => $resolvedSsCode,
        'skCode' => (string) old('sk_code', $editingRisk->sk_code ?? ($editingRisk->objective_code ?? $wizardCleanDefaults['skCode'])),
        'riskObjectiveId' => (string) old('risk_objective_id', $editingRisk->risk_objective_id ?? $wizardCleanDefaults['riskObjectiveId']),
        'objective' => (string) old('objective', $editingRisk->objective ?? $wizardCleanDefaults['objective']),
        'objectiveCode' => (string) old('objective_code', $editingRisk->objective_code ?? $wizardCleanDefaults['objectiveCode']),
        'kpiIndicator' => (string) old('kpi_indicator', $editingRisk->kpi_indicator ?? ''),
        'workProgram' => (string) old('work_program', $editingRisk->work_program ?? ''),
        'event' => (string) old('event', $editingRisk->event ?? ''),
        'cause' => (string) old('cause', $editingRisk->cause ?? ''),
        'impactDesc' => (string) old('impact_desc', $editingRisk->impact_desc ?? ''),
        'source' => (string) old('source', $editingRisk->source ?? 'Internal'),
        'owner' => (string) old('owner', $editingRisk->owner ?? $defaultOwnerTitle),
        'relatedUnit' => (string) old('related_unit', $editingRisk->related_unit ?? 'Internal Unit Sendiri'),
        'raciR' => (string) old('raci_r', $editingRisk->raci_r ?? ($unitPositions[1] ?? $defaultOwnerTitle)),
        'raciA' => (string) old('raci_a', $editingRisk->raci_a ?? $defaultOwnerTitle),
        'raciC' => (string) old('raci_c', $editingRisk->raci_c ?? 'Unit Kerja Terkait / Admin'),
        'raciI' => (string) old('raci_i', $editingRisk->raci_i ?? 'Pimpinan Institusi / Rektorat'),
        'riskCategoryId' => (string) old('risk_category_id', $editingRisk->risk_category_id ?? ($categories->first()->id ?? '')),
        'li' => (int) old('li', $editingRisk->li ?? 3),
        'ii' => (int) old('ii', $editingRisk->ii ?? 3),
        'controlAvailability' => (string) old('control_availability', $editingRisk->control_availability ?? 'Ada (Formal)'),
        'controlAdequacy' => (string) old('control_adequacy', $editingRisk->control_adequacy ?? 'Memadai'),
        'controlExecution' => (int) old('control_execution', $editingRisk->control_execution ?? 100),
        'control' => (string) old('control', $editingRisk->control ?? ''),
        'lr' => (int) old('lr', $editingRisk->lr ?? 3),
        'ir' => (int) old('ir', $editingRisk->ir ?? 3),
        'option' => (string) old('option', Risk::normalizeOption($editingRisk->option ?? 'Reducing')),
        'action' => (string) old('action', $editingRisk->action ?? ''),
        'pic' => (string) old('pic', $editingRisk->pic ?? ($unitPositions[0] ?? $defaultOwnerTitle)),
        'startDate' => $normalizeIsoDate($rawStartDate),
        'startDateDisplay' => $formatDateDisplay($rawStartDate),
        'dueDate' => $normalizeIsoDate($rawDueDate),
        'dueDateDisplay' => $formatDateDisplay($rawDueDate),
        'monitoringMedia' => (string) old('monitoring_media', $editingRisk->monitoring_media ?? 'Rapat Evaluasi Triwulan & Laporan Unit'),
        'monitoringFrequency' => (string) old('monitoring_frequency', $editingRisk->monitoring_frequency ?? 'Triwulan'),
        'status' => (string) old('status', $editingRisk->status ?? Risk::STATUS_NOT_STARTED),
        'evidenceLabel' => (string) old('evidence_label', $editingRisk->evidence_label ?? ''),
        'evidenceUrl' => (string) old('evidence_url', $editingRisk->evidence_url ?? ''),
        'lt' => (int) old('lt', $editingRisk?->lt ?? ($editingRisk?->target_likelihood ?? 2)),
        'it' => (int) old('it', $editingRisk?->it ?? ($editingRisk?->target_impact ?? 2)),
        'approvedByName' => (string) old('approved_by_name', $editingRisk->approved_by_name ?? ''),
        'approvedAt' => $normalizeIsoDate($rawApprovedAt),
        'approvedAtDisplay' => $formatDateDisplay($rawApprovedAt),
        'actionItems' => $initialActionItems,
    ];

    $initialSkObjectives = $objectives->filter(fn ($o) => RiskObjective::normalizeSsCode($o->ss_code ?: 'SS-01') === $wizardValues['ssCode'])->values();

    $staticRelatedUnits = [
        'Internal Unit Sendiri',
        'Lintas Seluruh Fakultas & Akademik',
        'Mitra Eksternal / Regulator / PLN Group',
    ];
    $knownRelatedUnits = array_merge($staticRelatedUnits, $riskUnits->pluck('name')->all());

    $wizardConfig = [
        'initialStep' => $wizardStep,
        'readOnlyPlanning' => ! $canEditPlanning,
        'editing' => (bool) $editingRisk,
        'objectivesCatalog' => $objectivesJs,
        'unitTotalSkBySs' => $unitTotalSkBySs ?? [],
        'ssCatalog' => $ssCatalogMap,
        'ssShortCatalog' => $ssShortMap,
        'ssKpiCatalog' => $ssKpiCatalog ?? [],
        'serverErrors' => $errors->getMessages(),
        'appetiteMatrix' => Risk::APPETITE_MATRIX,
        'matrixCodes' => Risk::MATRIX_CODES,
        'cleanDefaults' => $wizardCleanDefaults,
        'values' => $wizardValues,
    ];

    $wizardInitiallyOpen = (bool) $editingRisk || ($errors->any() && session('error_context') !== 'monitoring');
@endphp
<x-app-layout>
    <x-slot name="header">
        <div data-corp-masthead class="flex flex-wrap items-center justify-between gap-2 lg:flex-row lg:items-end lg:gap-4">
            <div class="min-w-0">
                <div class="hidden flex-wrap items-center gap-2 lg:flex">
                    <span class="font-mono text-xs font-bold uppercase tracking-wider text-[#0F766E] dark:text-teal-400">
                        Periode {{ $selectedPeriod->year }} · ISO 31000 · SK-6/DKU.MBU/10/2023
                    </span>
                    <span class="text-slate-300 dark:text-slate-600">|</span>
                    <span class="inline-flex items-center rounded border px-2 py-0.5 text-[11px] font-semibold {{ $selectedPeriod->isOpen() ? 'border-teal-300 bg-teal-50 text-teal-950 dark:border-teal-700 dark:bg-teal-950/60 dark:text-teal-200' : 'border-amber-300 bg-amber-50 text-amber-950 dark:border-amber-700 dark:bg-amber-950/60 dark:text-amber-200' }}">
                        {{ $selectedPeriod->isOpen() ? ($selectedPeriod->active_phase === 'monitoring' ? 'Fase Monitoring TW-' . $selectedPeriod->active_quarter : 'Fase Perencanaan Awal Tahun') : 'Arsip Historis (Read-Only)' }}
                    </span>
                    <span class="inline-flex items-center rounded border border-slate-300 bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        {{ $isAdmin ? 'Otoritas Admin: Konsolidasi Seluruh Unit Kerja' : 'Unit Terkunci: ' . $unitDisplayName }}
                    </span>
                </div>
                <h1 class="text-base font-bold leading-tight tracking-tight text-slate-950 dark:text-white sm:text-lg lg:mt-1 lg:text-[clamp(1.4rem,2.1vw,1.95rem)]">
                    Risk Register, Buku Unit &amp; Monitoring Evaluasi
                </h1>
                <p class="mt-0.5 hidden text-sm text-slate-700 dark:text-slate-300 lg:block">
                    {{ $isAdmin ? 'Validasi Admin, pemantauan Buku Unit lintas unit kerja ITPLN, dan pelacakan presisi riwayat revisi.' : 'Ruang kerja Buku Unit khusus ' . $unitDisplayName . ' pada periode ' . $selectedPeriod->year . ' (terisolasi dari unit lain).' }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 print:hidden">
                <form method="GET" action="{{ route('risks.index') }}" class="inline-flex items-center">
                    @if ($activeViewTab !== 'register')
                        <input type="hidden" name="view_tab" value="{{ $activeViewTab }}">
                    @endif
                    <label for="hdr_period_year" class="sr-only">Pilih Tahun Periode / Arsip</label>
                    <select id="hdr_period_year" name="period_year" onchange="this.form.submit()" class="min-h-[2.75rem] rounded-md border-slate-300 bg-white pr-8 font-mono text-xs font-bold text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        @foreach ($periods as $p)
                            <option value="{{ $p->year }}" @selected($p->id === $selectedPeriod->id)>
                                Tahun {{ $p->year }} ({{ $p->isOpen() ? 'Open' : 'Arsip Read-Only' }})
                            </option>
                        @endforeach
                    </select>
                </form>

                {{-- Menu Ekspor & Cetak ringkas pada layar < 1024px (845px) agar form wizard tampil di atas lipatan --}}
                <details class="relative lg:hidden">
                    <summary class="inline-flex min-h-[2.75rem] list-none items-center gap-1.5 rounded-md bg-[#0B2D48] px-3 py-2 text-xs font-semibold text-white hover:bg-[#082136] dark:bg-teal-700 dark:hover:bg-teal-600">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                        <span>Ekspor / PDF</span>
                    </summary>
                    <div class="absolute right-0 z-30 mt-1.5 w-52 space-y-1 rounded-lg border border-slate-300 bg-white p-1.5 shadow-xl dark:border-slate-700 dark:bg-[#0F1824]">
                        @if ($isAdmin)
                            <a href="{{ route('admin.audit-trail.index') }}" class="flex min-h-[2.5rem] items-center rounded px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-100 dark:text-slate-100 dark:hover:bg-slate-800">Audit Trail</a>
                        @endif
                        <a href="{{ route('risks.export.excel', array_merge(request()->query(), ['period_year' => $selectedPeriod->year])) }}" class="flex min-h-[2.5rem] items-center rounded px-3 py-1.5 text-xs font-semibold text-slate-900 hover:bg-slate-100 dark:text-white dark:hover:bg-slate-800">Download Report {{ $selectedPeriod->year }} (.xlsx)</a>
                        <a href="{{ route('risks.export', array_merge(request()->query(), ['period_year' => $selectedPeriod->year])) }}" class="flex min-h-[2.5rem] items-center rounded px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-100 dark:text-slate-100 dark:hover:bg-slate-800">Unduh CSV {{ $selectedPeriod->year }}</a>
                        <a href="{{ route('risks.pdf.download', array_merge(request()->query(), ['period_year' => $selectedPeriod->year])) }}" download="report-risk-register-itpln-{{ $selectedPeriod->year }}.pdf" class="flex min-h-[2.5rem] items-center rounded px-3 py-1.5 text-xs font-semibold text-rose-900 hover:bg-rose-50 dark:text-rose-200 dark:hover:bg-rose-950/40">Unduh PDF {{ $selectedPeriod->year }} (.pdf)</a>
                        <a href="{{ route('risks.pdf', array_merge(request()->query(), ['period_year' => $selectedPeriod->year])) }}" target="_blank" rel="noopener" class="flex min-h-[2.5rem] items-center rounded px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-100 dark:text-slate-100 dark:hover:bg-slate-800">Cetak PDF {{ $selectedPeriod->year }}</a>
                    </div>
                </details>

                <div class="hidden flex-wrap items-center gap-2 lg:flex">
                    @if ($isAdmin)
                        <a href="{{ route('admin.audit-trail.index') }}"
                           class="inline-flex min-h-[2.75rem] items-center rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            Audit Trail
                        </a>
                    @endif
                    <a href="{{ route('risks.export.excel', array_merge(request()->query(), ['period_year' => $selectedPeriod->year])) }}"
                       class="inline-flex min-h-[2.75rem] items-center gap-2 rounded-md bg-[#0B2D48] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#082136] dark:bg-teal-700 dark:hover:bg-teal-600">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                        <span>Download Report {{ $selectedPeriod->year }}</span>
                    </a>
                    <a href="{{ route('risks.export', array_merge(request()->query(), ['period_year' => $selectedPeriod->year])) }}"
                       class="inline-flex min-h-[2.75rem] items-center rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700">
                        <span>Unduh CSV</span>
                    </a>
                    <a href="{{ route('risks.pdf.download', array_merge(request()->query(), ['period_year' => $selectedPeriod->year])) }}"
                       download="report-risk-register-itpln-{{ $selectedPeriod->year }}.pdf"
                       class="inline-flex min-h-[2.75rem] items-center gap-1.5 rounded-md border border-rose-300 bg-rose-50 px-3.5 py-2 text-xs font-semibold text-rose-900 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200">
                        <svg class="h-4 w-4 text-rose-700 dark:text-rose-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                        <span>Unduh PDF {{ $selectedPeriod->year }} (.pdf)</span>
                    </a>
                    <a href="{{ route('risks.pdf', array_merge(request()->query(), ['period_year' => $selectedPeriod->year])) }}" target="_blank" rel="noopener"
                       class="inline-flex min-h-[2.75rem] items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700">
                        <svg class="h-4 w-4 text-rose-700 dark:text-rose-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V4h12v5M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v6H6v-6Z"/></svg>
                        <span>Cetak PDF {{ $selectedPeriod->year }}</span>
                    </a>
                </div>
            </div>
        </div>
    </x-slot>

    <div x-data="{
            mainTab: @js(session('error_context') === 'monitoring' ? 'monitoring' : $activeViewTab),
            formOpen: @js($wizardInitiallyOpen),
            monitoringClientError: '',
            deleteModal: { open: false, code: '', event: '', url: '' },
            submitAdminModal: false
         }"
         x-init="if (window.location.hash === '#form-risiko' || (formOpen && window.innerHeight <= 560)) { mainTab = 'register'; formOpen = true; $nextTick(() => document.getElementById('form-risiko')?.scrollIntoView({ behavior: 'auto', block: 'start' })); }"
         @hashchange.window="if (window.location.hash === '#form-risiko') { mainTab = 'register'; formOpen = true; $nextTick(() => document.getElementById('form-risiko')?.scrollIntoView({ behavior: 'auto', block: 'start' })); }"
         @monitoring-client-error.window="monitoringClientError = $event.detail"
         @pageshow.window="deleteModal.open = false; submitAdminModal = false"
         @pagehide.window="deleteModal.open = false; submitAdminModal = false"
         @keydown.escape.window="if (deleteModal.open) deleteModal.open = false; if (submitAdminModal) submitAdminModal = false"
         class="mx-auto max-w-7xl space-y-3 px-4 py-2.5 sm:px-6 lg:space-y-5 lg:px-8 lg:py-5">

        @if (session('ok'))
            <div x-data="riskToast" x-show="visible" x-cloak x-transition class="fixed right-4 top-20 z-50 max-w-md rounded-md border border-teal-400 bg-white px-4 py-3 text-sm font-semibold text-teal-950 shadow-lg dark:border-teal-600 dark:bg-slate-900 dark:text-teal-200 print:hidden" role="status" aria-live="polite">
                <div class="flex items-start justify-between gap-3">
                    <p>{{ session('ok') }}</p>
                    <button type="button" @click="visible = false" aria-label="Tutup pemberitahuan" class="rounded px-1.5 text-xs font-bold text-slate-600 hover:text-slate-900 dark:text-slate-300">Tutup</button>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-md border border-rose-400 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-950 dark:border-rose-700 dark:bg-rose-950/50 dark:text-rose-100 print:hidden" role="alert">
                Periksa kembali isian formulir: {{ $errors->first() }}
            </div>
        @endif
        <template x-if="monitoringClientError">
            <div class="rounded-md border border-rose-400 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-950 dark:border-rose-700 dark:bg-rose-950/50 dark:text-rose-100 print:hidden" role="alert" x-text="'Periksa kembali isian formulir: ' + monitoringClientError"></div>
        </template>

        {{-- Bagian B.3: Batasan Tanggung Jawab Pengisian untuk Admin --}}
        @if ($isAdmin)
            <section class="rounded-lg border border-slate-300 bg-white px-5 py-3.5 text-xs text-slate-700 dark:border-slate-700 dark:bg-[#0F1824] dark:text-slate-300 print:hidden">
                <strong class="text-slate-950 dark:text-white">Batas Kewenangan Validasi Admin:</strong> Pengisian data risiko merupakan kewajiban mandiri masing-masing Kepala Bagian / Pimpinan Unit Kerja. Akun Admin hanya melakukan validasi, pencatatan koreksi, buka kunci, dan audit pelaporan.
            </section>
        @endif

        {{-- STATUS ARSIP HISTORIS / FASE PENGISIAN / PERMOHONAN BUKA KUNCI --}}
        @if (! $selectedPeriod->isOpen())
            <section class="rounded-lg border-l-4 border-amber-600 bg-amber-50/80 px-5 py-4 text-xs text-amber-950 dark:border-amber-500 dark:bg-amber-950/40 dark:text-amber-100 print:hidden" role="status">
                <p class="text-sm font-bold">Mode Arsip Historis Permanen: Periode {{ $selectedPeriod->year }} (Hanya Baca / Read-Only)</p>
                <p class="mt-0.5">Seluruh catatan identifikasi risiko, matriks evaluasi 5x5, dan realisasi monitoring tahun {{ $selectedPeriod->year }} dapat ditinjau sebagai arsip kepatuhan audit dan tidak dapat diubah.</p>
            </section>
        @elseif (! $isAdmin && ! $canEditPlanning && ! $canEditMonitoring)
            <section class="rounded-lg border border-rose-300 bg-rose-50/80 p-5 dark:border-rose-800 dark:bg-rose-950/30 print:hidden">
                <div>
                    <p class="text-sm font-bold text-rose-950 dark:text-rose-100">Batas Waktu Pengisian Periode {{ $selectedPeriod->year }} Telah Berakhir (Otomatis Read-Only)</p>
                    <p class="mt-0.5 text-xs text-rose-900 dark:text-rose-200">Formulir dikunci otomatis karena melewati tenggat waktu yang ditetapkan Admin. Ajukan pembukaan kunci (Request Unlock) di bawah ini jika unit Anda memerlukan pengisian susulan atau revisi.</p>
                </div>
                <form method="POST" action="{{ route('unlock-requests.store') }}" class="mt-3 grid gap-3 sm:grid-cols-4">
                    @csrf
                    <input type="hidden" name="risk_period_id" value="{{ $selectedPeriod->id }}">
                    <div>
                        <label class="block text-xs font-semibold text-rose-950 dark:text-rose-100">Fase yang Dimohonkan</label>
                        <select name="phase" class="mt-1 min-h-[2.75rem] w-full rounded-md border-rose-300 bg-white text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            <option value="planning">Fase Perencanaan (Tahap 1 s/d 5)</option>
                            <option value="monitoring" @selected($selectedPeriod->active_phase === 'monitoring')>Fase Monitoring (Tahap 6)</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-rose-950 dark:text-rose-100">Alasan Keterlambatan / Koreksi <span class="text-rose-700">*</span></label>
                        <input type="text" name="reason" required maxlength="1500" placeholder="Jelaskan alasan pengajuan pembukaan kunci kepada Admin" class="mt-1 min-h-[2.75rem] w-full rounded-md border-rose-300 bg-white text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="inline-flex min-h-[2.75rem] w-full items-center justify-center rounded-md bg-[#0B2D48] px-4 py-2 text-xs font-semibold text-white hover:bg-[#082136] dark:bg-teal-700">
                            Ajukan Buka Kunci (Unlock)
                        </button>
                    </div>
                </form>
            </section>
        @elseif (! $isAdmin && $selectedPeriod->active_phase === 'monitoring' && ! $canEditPlanning)
            <section class="flex flex-col gap-3 rounded-lg border border-teal-400 bg-teal-50/70 px-5 py-4 text-xs text-teal-950 dark:border-teal-700 dark:bg-teal-950/40 dark:text-teal-100 sm:flex-row sm:items-center sm:justify-between print:hidden">
                <div>
                    <p class="text-sm font-bold">Fase Monitoring Berkala Aktif (Triwulan {{ $selectedPeriod->active_quarter }} Tahun {{ $selectedPeriod->year }})</p>
                    <p class="mt-0.5">Sesuai tata kelola 2 fase, data Perencanaan (Tahap 1 s/d 5) ditampilkan sebagai referensi terkunci (read-only). Silakan isi realisasi bulanan dan unggah bukti pelaksanaan pada tab <strong>Monitoring &amp; Evaluasi (Gantt 12 Bulan)</strong>.</p>
                </div>
                <button type="button" @click="mainTab = 'monitoring'" class="inline-flex min-h-[2.75rem] shrink-0 items-center rounded-md bg-[#0F766E] px-4 py-2 text-xs font-semibold text-white hover:bg-teal-800">
                    Buka Monitoring 12 Bulan
                </button>
            </section>
        @endif

        {{-- TAB NAVIGASI RUANG KERJA --}}
        <div role="tablist" aria-label="Pilih modul kerja risiko" class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2 dark:border-slate-800 print:hidden lg:gap-3 lg:pb-3">
            <div class="flex flex-wrap gap-2">
                <button type="button" role="tab" :aria-selected="(mainTab === 'register').toString()" @click="mainTab = 'register'"
                        :class="mainTab === 'register' ? 'bg-[#0B2D48] text-white dark:bg-teal-700' : 'border border-slate-300 bg-white text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200'"
                        class="inline-flex min-h-[2.75rem] items-center rounded-md px-3 py-1.5 text-xs font-semibold transition-colors lg:px-4 lg:py-2">
                    I. Risk Register 1 &amp; 2 (Buku Unit)
                </button>
                <button type="button" role="tab" :aria-selected="(mainTab === 'monitoring').toString()" @click="mainTab = 'monitoring'"
                        :class="mainTab === 'monitoring' ? 'bg-[#0B2D48] text-white dark:bg-teal-700' : 'border border-slate-300 bg-white text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200'"
                        class="inline-flex min-h-[2.75rem] items-center rounded-md px-3 py-1.5 text-xs font-semibold transition-colors lg:px-4 lg:py-2">
                    II. Monitoring &amp; Evaluasi (Gantt 12 Bulan &amp; Evidence)
                </button>
            </div>
            <p class="font-mono text-xs text-slate-600 dark:text-slate-300">
                Total: <strong>{{ $risks->count() }}</strong> entri pada periode {{ $selectedPeriod->year }}
            </p>
        </div>

        {{-- BUKTI SIMPAN BARU (DRAF BUKU UNIT) --}}
        @if ($savedRisks->isNotEmpty())
            <section class="rounded-lg border-2 border-[#0F766E] bg-white p-5 shadow-sm dark:border-teal-500 dark:bg-[#111B27] print:hidden sm:p-6" aria-labelledby="bukti-simpan-heading">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="font-mono text-xs font-bold uppercase tracking-wider text-[#0F766E] dark:text-teal-400">Draf Tersimpan di Buku Unit (Belum Dikirim ke Admin)</p>
                        <h2 id="bukti-simpan-heading" class="mt-1 text-lg font-bold text-slate-950 dark:text-white">
                            Risiko Berhasil Disimpan ({{ $savedRisks->count() }} Entri)
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-300">
                            Anda dapat menambah risiko lain terlebih dahulu, lalu tekan <strong>Kirim ke Admin</strong> untuk mengirim seluruh draf sekaligus untuk divalidasi.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="#row-{{ $savedRisks->first()->code }}" @click="mainTab = 'register'" class="inline-flex min-h-[2.75rem] items-center rounded-md border border-slate-300 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            Lihat di Buku Unit
                        </a>
                        @if (! $isAdmin && $draftCount > 0 && $selectedPeriod->isOpen())
                            <button type="button" @click="submitAdminModal = true" class="inline-flex min-h-[2.75rem] items-center rounded-md bg-[#0B2D48] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#082136] dark:bg-teal-700 dark:hover:bg-teal-600">
                                Kirim ke Admin ({{ $draftCount }} Draf)
                            </button>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        {{-- ===================================================================== --}}
        {{-- PANEL 1: FORMULIR PERENCANAAN (RR-1 & RR-2) + BUKU UNIT               --}}
        {{-- ===================================================================== --}}
        <div x-show="mainTab === 'register'" class="space-y-4 lg:space-y-6">
            @unless ($isAdmin)
                @if ($canEditPlanning || $editingRisk || $selectedPeriod->active_phase === 'monitoring')
                    <div x-show="formOpen" @unless ($wizardInitiallyOpen) x-cloak @endunless class="print:hidden">
                        <script type="application/json" id="risk-wizard-config">{!! json_encode($wizardConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
                        <form id="form-risiko"
                              method="POST"
                              enctype="multipart/form-data"
                              action="{{ $editingRisk ? route('risks.update', $editingRisk) : route('risks.store') }}"
                              @submit.prevent="submitRisk()"
                              @open-fresh-risk-wizard.window="if (!editing) resetWizard()"
                              novalidate
                              class="scroll-mt-20 rounded-lg border border-slate-300 bg-white p-2.5 dark:border-slate-800 dark:bg-[#111B27] lg:p-5"
                              style="overflow-anchor: none;"
                              x-data="riskWizard('risk-wizard-config')">
                        @csrf
                        @if ($editingRisk) @method('PUT') @endif
                        <input type="hidden" name="period_year" value="{{ $selectedPeriod->year }}">

                        {{-- Catatan Koreksi Admin Permanen saat Unit Membuka Form Edit untuk Revisi (Bagian C.1) --}}
                        @if ($editingRisk && ($editingRisk->last_admin_note || $editingRisk->review_note))
                            <div class="mb-3 rounded-md border-l-4 border-amber-600 bg-amber-50 p-3 text-xs text-amber-950 dark:border-amber-400 dark:bg-amber-950/40 dark:text-amber-100 lg:mb-4 lg:p-4">
                                <p class="font-bold">Catatan Koreksi Admin Sebelumnya (Wajib Ditindaklanjuti):</p>
                                <p class="mt-1">{{ $editingRisk->review_note ?: $editingRisk->last_admin_note }}</p>
                            </div>
                        @endif

                        {{-- Bagian D.1: Header Otomatis Tahun & Unit Kerja + Panduan Konteks Renstra/RKA & Roadmap 2026->2027 --}}
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2 dark:border-slate-800 lg:gap-3 lg:pb-4">
                            <div class="min-w-0">
                                <div class="hidden flex-wrap items-center gap-2 lg:flex">
                                    <span class="rounded bg-[#0B2D48] px-2.5 py-0.5 font-mono text-xs font-bold text-white dark:bg-teal-700">TAHUN {{ $selectedPeriod->year }}</span>
                                    <span class="rounded border border-slate-300 bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">{{ $unitDisplayName }}</span>
                                    <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                                        {{ ! $canEditPlanning ? 'Mode Referensi Terkunci (Read-Only)' : 'Pengisian Berjenjang per 1 Program Kerja RKA' }}
                                    </span>
                                </div>
                                <h2 class="text-sm font-bold leading-snug text-slate-950 dark:text-white sm:text-base lg:mt-1.5 lg:text-lg">
                                    {{ $editingRisk ? 'Revisi Risiko ' . $editingRisk->code : 'Formulir Identifikasi & Pengendalian Risiko Baru' }}
                                </h2>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5 lg:gap-2">
                                <button type="button"
                                        @click="showAllSteps = !showAllSteps"
                                        :aria-pressed="showAllSteps.toString()"
                                        class="inline-flex min-h-[2.75rem] items-center rounded-md border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 lg:px-3.5 lg:py-2">
                                    <span x-text="showAllSteps ? 'Mode Bertahap' : 'Buka Lembar Penuh'">Buka Lembar Penuh</span>
                                </button>
                                @if ($editingRisk)
                                    <a href="{{ route('risks.index', ['period_year' => $selectedPeriod->year]) }}" class="inline-flex min-h-[2.75rem] items-center rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 lg:px-3.5 lg:py-2">
                                        Batalkan
                                    </a>
                                @else
                                    <button type="button" @click="resetWizard(); formOpen = false" class="inline-flex min-h-[2.75rem] items-center rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 lg:px-3.5 lg:py-2">
                                        Batalkan
                                    </button>
                                @endif
                            </div>
                        </div>

                        {{-- 4 TAB TAHAP PERENCANAAN --}}
                        <div x-show="!showAllSteps" class="mt-2 grid grid-cols-2 gap-1.5 sm:grid-cols-4 lg:mt-3 lg:gap-2">
                            @foreach ([
                                [1, 'RR-1 (Tahap 1)', 'RACI, SS/SK & Identifikasi'],
                                [2, 'RR-2 (Tahap 2 & 3)', 'Inherent, Kontrol & Residual'],
                                [3, 'RR-2 (Tahap 4)', 'Treatment, Pemantauan & Bukti'],
                                [4, 'RR-2 (Tahap 5)', 'Skor Risk After Mitigation'],
                            ] as [$num, $tag, $title])
                                <button type="button"
                                        @click="goTo({{ $num }})"
                                        :disabled="!canGoTo({{ $num }})"
                                        class="flex min-h-[2.75rem] items-center gap-2 rounded-md border px-2.5 py-1.5 text-left text-xs font-semibold transition-colors lg:min-h-[3.25rem] lg:gap-2.5 lg:px-3 lg:py-2"
                                        :class="currentStep === {{ $num }}
                                            ? 'border-[#0B2D48] bg-[#0B2D48] text-white dark:border-teal-500 dark:bg-teal-800'
                                            : (canGoTo({{ $num }})
                                                ? 'border-slate-300 bg-white text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200'
                                                : 'border-slate-200 bg-slate-100 text-slate-500 opacity-75 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-500')">
                                    <span class="font-mono text-xs font-bold">{{ $num }}.</span>
                                    <span class="min-w-0 flex-1 leading-tight">
                                        <span class="hidden font-mono text-[10px] opacity-80 lg:block">{{ $tag }}</span>
                                        <span class="block truncate">{{ $title }}</span>
                                    </span>
                                </button>
                            @endforeach
                        </div>

                        <fieldset @disabled(! $canEditPlanning) class="mt-2.5 space-y-4 lg:mt-5 lg:space-y-6">
                            {{-- ============================================================== --}}
                            {{-- TAHAP 1: RISK REGISTER 1 (MATRIKS RACI DI AWAL + NOMOR 1 s/d 9)--}}
                            {{-- ============================================================== --}}
                            <section x-show="showAllSteps || currentStep === 1" data-step="1" class="rounded-md border border-slate-200 bg-slate-50/70 p-2.5 dark:border-slate-800 dark:bg-[#182535] lg:p-5">
                                <div class="flex flex-wrap items-baseline justify-between gap-1.5 border-b border-slate-200 pb-1.5 dark:border-slate-700 lg:block lg:pb-3">
                                    <span class="hidden font-mono text-xs font-bold uppercase text-[#0F766E] dark:text-teal-400 lg:inline">Risk Register 1 · Matriks RACI, Penetapan Konteks &amp; Identifikasi Risiko</span>
                                    <h3 class="text-xs font-bold text-slate-950 dark:text-white sm:text-sm lg:mt-0.5 lg:text-base">Formulir Identifikasi Risiko Terstruktur (Nomor 1 s/d 9)</h3>
                                    <p class="hidden text-xs text-slate-600 dark:text-slate-300 lg:block">Seluruh kolom bertanda bintang merah (<span class="font-bold text-rose-600">*</span>) wajib dilengkapi.</p>
                                </div>

                                <div class="mt-2 space-y-2.5 lg:mt-4 lg:space-y-5">
                                    {{-- NOMOR 1: MATRIKS RACI (POSISI PALING AWAL, SEMUA DROPDOWN) --}}
                                    <div class="rounded-md border border-slate-300 bg-white p-3 dark:border-slate-700 dark:bg-[#111B27] lg:p-4">
                                        <p class="text-xs font-bold text-slate-900 dark:text-white lg:text-sm">Matriks RACI</p>
                                        <div class="mt-2.5 grid gap-3 sm:grid-cols-2 lg:mt-3 lg:grid-cols-4">
                                            @foreach ([
                                                ['id' => 'f_raci_r', 'name' => 'raci_r', 'model' => 'raciR', 'val' => $wizardValues['raciR'], 'label' => '1A. Responsible (R)'],
                                                ['id' => 'f_raci_a', 'name' => 'raci_a', 'model' => 'raciA', 'val' => $wizardValues['raciA'], 'label' => '1B. Accountable (A)'],
                                                ['id' => 'f_raci_c', 'name' => 'raci_c', 'model' => 'raciC', 'val' => $wizardValues['raciC'], 'label' => '1C. Consulted (C)'],
                                                ['id' => 'f_raci_i', 'name' => 'raci_i', 'model' => 'raciI', 'val' => $wizardValues['raciI'], 'label' => '1D. Informed (I)'],
                                            ] as $raciField)
                                                <div>
                                                    <label for="{{ $raciField['id'] }}" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">
                                                        {{ $raciField['label'] }} <span class="text-rose-600 dark:text-rose-400">*</span>
                                                    </label>
                                                    <select id="{{ $raciField['id'] }}"
                                                            name="{{ $raciField['name'] }}"
                                                            x-model="{{ $raciField['model'] }}"
                                                            required
                                                            @change="clearError('{{ $raciField['name'] }}')"
                                                            class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-xs text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                        <option value="">Pilih Unit Kerja / Jabatan</option>
                                                        <optgroup label="Unit Kerja ITPLN">
                                                            @foreach ($riskUnits as $ru)
                                                                <option value="{{ $ru->name }}" @selected($raciField['val'] === $ru->name)>{{ $ru->code ? $ru->code . ' - ' : '' }}{{ $ru->name }}</option>
                                                            @endforeach
                                                        </optgroup>
                                                        <optgroup label="Jabatan Unit &amp; Peran Institusi">
                                                            @foreach ($raciRoleOptions as $roleOpt)
                                                                <option value="{{ $roleOpt }}" @selected($raciField['val'] === $roleOpt)>{{ $roleOpt }}</option>
                                                            @endforeach
                                                        </optgroup>
                                                        @if ($raciField['val'] !== '' && ! in_array($raciField['val'], $allKnownRaciOptions, true))
                                                            <option value="{{ $raciField['val'] }}" selected>{{ $raciField['val'] }}</option>
                                                        @endif
                                                    </select>
                                                    <span x-cloak x-show="errorFor('{{ $raciField['name'] }}')" x-text="errorFor('{{ $raciField['name'] }}')" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    {{-- NOMOR 2: TAHUN & UNIT KERJA OTOMATIS --}}
                                    <div class="grid gap-2.5 sm:grid-cols-4 lg:gap-4">
                                        <div>
                                            <label for="f_period_year_display" class="block text-xs font-semibold text-slate-800 dark:text-slate-200 lg:text-sm">
                                                Tahun Aktif <span class="text-rose-600 dark:text-rose-400">*</span>
                                            </label>
                                            <input id="f_period_year_display" type="text" value="{{ $selectedPeriod->year }}" readonly
                                                   class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-slate-100 font-mono text-sm font-bold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                        </div>
                                        <div class="sm:col-span-3">
                                            <label for="f_risk_unit_display" class="block text-xs font-semibold text-slate-800 dark:text-slate-200 lg:text-sm">
                                                2. Unit Kerja (Otomatis Sesuai Sesi Login) <span class="text-rose-600 dark:text-rose-400">*</span>
                                            </label>
                                            @if ($lockedUnit && (! $editingRisk || (int) $editingRisk->risk_unit_id === (int) $lockedUnit->id))
                                                <input type="hidden" name="risk_unit_id" value="{{ $lockedUnit->id }}">
                                                <input id="f_risk_unit_display" type="text" value="{{ $lockedUnit->code ? $lockedUnit->code . ' - ' : '' }}{{ $lockedUnit->name }}" readonly
                                                       class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-slate-100 font-semibold text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                            @else
                                                <select id="f_risk_unit_display" name="risk_unit_id" required @change="clearError('risk_unit_id')" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                    <option value="">Pilih Unit Kerja</option>
                                                    @foreach ($riskUnits as $riskUnit)
                                                        <option value="{{ $riskUnit->id }}" @selected((string) old('risk_unit_id', $editingRisk->risk_unit_id ?? '') === (string) $riskUnit->id)>{{ $riskUnit->name }}</option>
                                                    @endforeach
                                                </select>
                                            @endif
                                            <span x-cloak x-show="errorFor('risk_unit_id')" x-text="errorFor('risk_unit_id')" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                        </div>
                                    </div>

                                    {{-- NOMOR 3: SASARAN STRATEGIS (SS-01..SS-08), SK BERJENJANG UNIK, 2C DROPDOWN+BEBAS, 2D RKA --}}
                                    <div class="rounded-md border border-slate-300 bg-white p-3 dark:border-slate-700 dark:bg-[#111B27] lg:p-4">
                                        <p class="text-xs font-bold text-slate-900 dark:text-white lg:text-sm">
                                            3. Sasaran Strategis (SS), Sasaran Kinerja (SK), Indikator &amp; Program Kerja RKA <span class="text-rose-600 dark:text-rose-400">*</span>
                                        </p>
                                        <div class="mt-2 grid gap-3 md:grid-cols-2 lg:mt-3 lg:gap-4">
                                            <div>
                                                <label for="f_ss_code" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">
                                                    3A. Kode Sasaran Strategis (SS-01 s/d SS-08) <span class="text-rose-600 dark:text-rose-400">*</span>
                                                </label>
                                                <select id="f_ss_code" name="ss_code" x-model="ssCode" @change="onSsChange()" required
                                                        class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                    @foreach (($ssCatalog ?? RiskObjective::OFFICIAL_SS_2026) as $ssKey => $ssMeta)
                                                        <option value="{{ $ssKey }}" @selected($wizardValues['ssCode'] === $ssKey)>{{ $ssKey }} - {{ $ssMeta['short_name'] }}</option>
                                                    @endforeach
                                                </select>
                                                <p x-show="ssCatalog[ssCode]" x-text="ssCatalog[ssCode]" class="mt-1 text-[11px] leading-4 text-slate-600 dark:text-slate-400"></p>
                                                <span x-cloak x-show="errorFor('ss_code')" x-text="errorFor('ss_code')" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                            </div>

                                            <div>
                                                <label for="f_sk_code" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">
                                                    3B. Kode Sasaran Kinerja (SK Unit - 1 SK per Risiko) <span class="text-rose-600 dark:text-rose-400">*</span>
                                                </label>
                                                <select id="f_sk_code" name="sk_code" x-model="skCode" @change="syncSelectedSk(true)" required
                                                        class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                    @if ($initialSkObjectives->isEmpty())
                                                        <option data-ssr-sk value="">Tidak ada SK tersedia untuk SS ini</option>
                                                    @else
                                                        @foreach ($initialSkObjectives as $skObj)
                                                            @php $skObjCode = $skObj->sk_code ?: $skObj->code; @endphp
                                                            <option data-ssr-sk value="{{ $skObjCode }}" @selected($wizardValues['skCode'] === $skObjCode)>{{ $skObjCode }} - {{ $skObj->name }}</option>
                                                        @endforeach
                                                    @endif
                                                    <template x-if="skOptions().length === 0">
                                                        <option value="" x-text="hasUnitSkForSelectedSs() ? 'Seluruh SK pada SS ini sudah dipakai' : 'Unit ini tidak memiliki SK pada SS ini'"></option>
                                                    </template>
                                                    <template x-for="opt in skOptions()" :key="opt.sk_code">
                                                        <option :value="opt.sk_code" :selected="opt.sk_code === skCode" x-text="opt.sk_code + ' - ' + opt.name"></option>
                                                    </template>
                                                </select>
                                                <p x-show="skOptions().length === 0" x-cloak x-text="emptySkReason()" role="status" class="mt-1.5 rounded border border-amber-300 bg-amber-50 px-2.5 py-1.5 text-[11px] font-medium text-amber-950 dark:border-amber-700 dark:bg-amber-950/50 dark:text-amber-200"></p>
                                                <input type="hidden" name="risk_objective_id" value="{{ $wizardValues['riskObjectiveId'] }}" :value="selectedObjectiveId">
                                                <input type="hidden" name="objective_code" value="{{ $wizardValues['skCode'] }}" :value="skCode">
                                                <input type="hidden" name="objective" value="{{ $wizardValues['objective'] }}" :value="objectiveName">
                                                <span x-cloak x-show="errorFor('sk_code')" x-text="errorFor('sk_code')" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                            </div>

                                            <div class="md:col-span-2">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <label for="f_kpi_select" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">
                                                        3C. Indikator Kinerja Sasaran (Pilihan berdasarkan SS atau Teks Bebas) <span class="text-rose-600 dark:text-rose-400">*</span>
                                                    </label>
                                                    <button type="button" x-show="kpiHint" x-cloak @click="applyKpiHint()" class="text-[11px] font-semibold text-[#0F766E] underline underline-offset-4 dark:text-teal-300">
                                                        Salin indikator bawaan SK
                                                    </button>
                                                </div>
                                                <select id="f_kpi_select" name="kpi_indicator_choice" x-model="kpiSelectVal" @change="onKpiSelectChange()"
                                                        class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                    <option value="">Pilih Indikator Kinerja berdasarkan SS (opsional / sebagai saran)</option>
                                                    <template x-for="kpiOpt in kpiOptions()" :key="kpiOpt">
                                                        <option :value="kpiOpt" :selected="kpiSelectVal === kpiOpt" x-text="kpiOpt"></option>
                                                    </template>
                                                    <option value="__custom__">Lainnya (Isi teks bebas)</option>
                                                </select>
                                                <div x-show="kpiSuggestion" x-cloak class="mt-1.5 flex flex-wrap items-center justify-between gap-2 rounded border border-teal-200 bg-teal-50/70 px-2.5 py-1.5 text-[11px] text-teal-950 dark:border-teal-800 dark:bg-teal-950/40 dark:text-teal-200">
                                                    <span><strong>Saran indikator terpilih:</strong> <span x-text="kpiSuggestion"></span></span>
                                                    <button type="button" @click="applyKpiSuggestion()" class="shrink-0 font-bold text-[#0F766E] underline underline-offset-2 dark:text-teal-300">
                                                        Salin ke kotak
                                                    </button>
                                                </div>
                                                <label for="f_kpi_indicator" class="mt-2 block text-[11px] font-semibold text-slate-700 dark:text-slate-300">
                                                    Nilai / Uraian Indikator Kinerja (pilihan di atas tidak menimpa teks yang Anda ketik)
                                                </label>
                                                <input id="f_kpi_indicator" type="text" name="kpi_indicator" value="{{ $wizardValues['kpiIndicator'] }}" x-model="kpiIndicator" @input="kpiDirty = true; clearError('kpi_indicator')" :required="!hasValidKpiChoice()" maxlength="500"
                                                       :placeholder="kpiInputPlaceholder()"
                                                       placeholder="Ketik indikator kinerja spesifik atau biarkan kosong untuk memakai pilihan indikator di atas"
                                                       class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                <span x-cloak x-show="errorFor('kpi_indicator')" x-text="errorFor('kpi_indicator')" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                            </div>

                                            <div class="md:col-span-2">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <label for="f_work_program" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">
                                                        3D. Program Kerja Pencapaian Sasaran (RKA) <span class="text-rose-600 dark:text-rose-400">*</span>
                                                    </label>
                                                    <button type="button" x-show="workProgramHint" x-cloak @click="applyWorkProgramHint()" class="text-[11px] font-semibold text-[#0F766E] underline underline-offset-4 dark:text-teal-300">
                                                        Salin Program Kerja RKA dari SK
                                                    </button>
                                                </div>
                                                <textarea id="f_work_program" name="work_program" x-model="workProgram" rows="2" required maxlength="1000" @input="clearError('work_program')"
                                                          placeholder="Tuliskan 1 nama Program Kerja RKA unit yang sedang diidentifikasi risikonya"
                                                          class="mt-1 w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">{{ $wizardValues['workProgram'] }}</textarea>
                                                <p class="mt-1 text-xs font-semibold text-[#0F766E] dark:text-teal-300">Catatan: Program kerja disesuaikan dengan RKA.</p>
                                                <span x-cloak x-show="errorFor('work_program')" x-text="errorFor('work_program')" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="grid gap-4 md:grid-cols-2">
                                        <div class="md:col-span-2">
                                            <label for="f_event" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">
                                                4. Peristiwa Risiko (Risk Event) <span class="text-rose-600 dark:text-rose-400">*</span>
                                            </label>
                                            <textarea id="f_event" name="event" x-model="eventText" rows="2" required @input="clearError('event')" :aria-invalid="!!errorFor('event')" placeholder="Tuliskan kejadian ketidakpastian yang berpotensi menghambat pencapaian Program Kerja RKA" class="mt-1 w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-500 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:placeholder:text-slate-400">{{ $wizardValues['event'] }}</textarea>
                                            <span x-cloak x-show="errorFor('event')" x-text="errorFor('event')" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                        </div>

                                        <div>
                                            <label for="f_risk_category_id" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">
                                                5. Kategori Risiko (KR) <span class="text-rose-600 dark:text-rose-400">*</span>
                                            </label>
                                            <select id="f_risk_category_id" name="risk_category_id" x-model="categoryIdVal" required @change="clearError('risk_category_id')" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                <option value="">Pilih Kategori Risiko (KR)</option>
                                                @foreach ($categories as $cat)
                                                    <option value="{{ $cat->id }}" @selected((string) $wizardValues['riskCategoryId'] === (string) $cat->id)>{{ $cat->code }} - {{ $cat->name }}</option>
                                                @endforeach
                                            </select>
                                            <span x-cloak x-show="errorFor('risk_category_id')" x-text="errorFor('risk_category_id')" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                        </div>

                                        <div>
                                            <label for="f_source" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">
                                                7. Sumber Risiko <span class="text-rose-600 dark:text-rose-400">*</span>
                                            </label>
                                            <select id="f_source" name="source" x-model="sourceVal" required @change="clearError('source')" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                <option value="Internal" @selected($wizardValues['source'] === 'Internal')>Internal (Proses, SDM, Sistem, Sarpras Kampus)</option>
                                                <option value="Eksternal" @selected($wizardValues['source'] === 'Eksternal')>Eksternal (Regulasi, Mitra, Industri, Lingkungan)</option>
                                            </select>
                                            <span x-cloak x-show="errorFor('source')" x-text="errorFor('source')" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                        </div>

                                        <div>
                                            <label for="f_cause" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">
                                                6. Penyebab Risiko (Risk Cause) <span class="text-rose-600 dark:text-rose-400">*</span>
                                            </label>
                                            <textarea id="f_cause" name="cause" x-model="causeText" rows="2" required @input="clearError('cause')" :aria-invalid="!!errorFor('cause')" placeholder="Tuliskan akar penyebab pemicu terjadinya peristiwa risiko" class="mt-1 w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-500 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:placeholder:text-slate-400">{{ $wizardValues['cause'] }}</textarea>
                                            <span x-cloak x-show="errorFor('cause')" x-text="errorFor('cause')" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                        </div>

                                        <div>
                                            <label for="f_impact_desc" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">
                                                8. Dampak / Konsekuensi (Risk Impact) <span class="text-rose-600 dark:text-rose-400">*</span>
                                            </label>
                                            <textarea id="f_impact_desc" name="impact_desc" x-model="impactText" rows="2" required @input="clearError('impact_desc')" :aria-invalid="!!errorFor('impact_desc')" placeholder="Tuliskan dampak langsung pada kinerja layanan, keuangan, kepatuhan, atau reputasi" class="mt-1 w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-500 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:placeholder:text-slate-400">{{ $wizardValues['impactDesc'] }}</textarea>
                                            <span x-cloak x-show="errorFor('impact_desc')" x-text="errorFor('impact_desc')" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                        </div>
                                    </div>

                                    {{-- NOMOR 9: PEMILIK RISIKO (NOMENKLATUR 2026) & UNIT TERKAIT --}}
                                    <div class="rounded-md border border-slate-300 bg-white p-4 dark:border-slate-700 dark:bg-[#111B27]">
                                        <p class="text-sm font-bold text-slate-900 dark:text-white">
                                            9. Pemilik Risiko (Struktur Organisasi 2026) &amp; Unit Kerja Terkait <span class="text-rose-600 dark:text-rose-400">*</span>
                                        </p>
                                        <div class="mt-3 grid gap-4 md:grid-cols-2">
                                            <div>
                                                <label for="f_owner" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">
                                                    9A. Unit Pemilik Risiko (Jabatan Resmi 2026) <span class="text-rose-600 dark:text-rose-400">*</span>
                                                </label>
                                                <input id="f_owner" type="text" name="owner" value="{{ $wizardValues['owner'] }}" list="owner-positions-list" x-model="ownerVal" required maxlength="255" @input="clearError('owner')"
                                                       placeholder="Contoh: Kepala Bagian BPSR / Kepala Bagian BPK / Dekan FTEN"
                                                       class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                <datalist id="owner-positions-list">
                                                    @foreach ($unitPositions as $pos)
                                                        <option value="{{ $pos }}"></option>
                                                    @endforeach
                                                </datalist>
                                                <span x-cloak x-show="errorFor('owner')" x-text="errorFor('owner')" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                            </div>

                                            <div>
                                                <label for="f_related_unit" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">
                                                    9B. Unit Kerja Terkait (Lintas Bidang / Terdampak) <span class="text-rose-600 dark:text-rose-400">*</span>
                                                </label>
                                                <select id="f_related_unit" name="related_unit" x-model="relatedUnitVal" required @change="clearError('related_unit')"
                                                        class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                    <option value="Internal Unit Sendiri" @selected($wizardValues['relatedUnit'] === 'Internal Unit Sendiri')>Internal Unit Sendiri (Tidak Melibatkan Unit Lain)</option>
                                                    <option value="Lintas Seluruh Fakultas & Akademik" @selected($wizardValues['relatedUnit'] === 'Lintas Seluruh Fakultas & Akademik')>Lintas Seluruh Fakultas &amp; Akademik</option>
                                                    <option value="Mitra Eksternal / Regulator / PLN Group" @selected($wizardValues['relatedUnit'] === 'Mitra Eksternal / Regulator / PLN Group')>Mitra Eksternal / Regulator / PLN Group</option>
                                                    @foreach ($riskUnits as $ru)
                                                        <option value="{{ $ru->name }}" @selected($wizardValues['relatedUnit'] === $ru->name)>{{ $ru->code ? $ru->code . ' - ' : '' }}{{ $ru->name }}</option>
                                                    @endforeach
                                                    @if ($wizardValues['relatedUnit'] !== '' && ! in_array($wizardValues['relatedUnit'], $knownRelatedUnits, true))
                                                        <option value="{{ $wizardValues['relatedUnit'] }}" selected>{{ $wizardValues['relatedUnit'] }}</option>
                                                    @endif
                                                </select>
                                                <span x-cloak x-show="errorFor('related_unit')" x-text="errorFor('related_unit')" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                            </div>
                                        </div>
                                    </div>

                                    <details class="rounded-md border border-slate-200 bg-white px-3.5 py-2 text-xs text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                        <summary class="font-semibold text-slate-900 dark:text-white">
                                            Panduan Acuan Renstra (SS/SK), Program Kerja RKA &amp; Transisi ke API Triwulan
                                        </summary>
                                        <div class="mt-2 grid gap-2.5 lg:grid-cols-2">
                                            <p>
                                                <strong class="text-slate-900 dark:text-white">Acuan Renstra &amp; Program Kerja RKA:</strong> Risiko diidentifikasi dari <strong>Sasaran Strategis (SS)</strong>, <strong>Sasaran Kinerja (SK)</strong>, dan <strong>Program Kerja RKA</strong> unit. Setiap SK hanya dapat digunakan pada 1 entri risiko dalam periode yang sama.
                                            </p>
                                            <p>
                                                <strong class="text-slate-900 dark:text-white">Kesiapan Integrasi API Triwulan:</strong> Daftar SS dan SK saat ini bersumber dari data master RKA 2026 dan disiapkan untuk tersambung otomatis ke API sistem Triwulan tanpa mengubah alur pengisian unit.
                                            </p>
                                        </div>
                                    </details>
                                </div>
                            </section>

                            {{-- ================================================================================= --}}
                            {{-- TAHAP 2 & 3 GABUNGAN: RESUME RR-1 + SCORE INHERENT + EXISTING CONTROL + RESIDUAL  --}}
                            {{-- ================================================================================= --}}
                            <section x-show="showAllSteps || currentStep === 2" x-cloak data-step="2" class="space-y-5 rounded-md border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-[#182535] sm:p-5">
                                <div class="rounded-md border-l-4 border-[#0F766E] bg-white p-4 dark:border-teal-400 dark:bg-[#111B27]">
                                    <p class="font-mono text-[11px] font-bold uppercase tracking-wider text-[#0F766E] dark:text-teal-400">Resume Peristiwa Risiko (Konteks RR-1)</p>
                                    <p class="mt-1 text-sm font-bold text-slate-950 dark:text-white" x-text="eventText || 'Peristiwa risiko belum diisi pada RR-1'"></p>
                                    <div class="mt-2 grid gap-2 text-xs text-slate-700 dark:text-slate-300 sm:grid-cols-3">
                                        <p><strong>Sasaran (3A/3B):</strong> <span x-text="ssCode + (ssShortCatalog[ssCode] ? ' - ' + ssShortCatalog[ssCode] : '') + ' / ' + (skCode || '-')"></span></p>
                                        <p><strong>Program Kerja RKA (3D):</strong> <span x-text="workProgram || '-'"></span></p>
                                        <p><strong>Dampak (8):</strong> <span x-text="impactText || '-'"></span></p>
                                    </div>
                                </div>

                                <div class="grid gap-5 lg:grid-cols-12">
                                    <div class="rounded-md border border-slate-300 bg-white p-4 dark:border-slate-700 dark:bg-[#111B27] lg:col-span-5">
                                        <h3 class="border-b border-slate-200 pb-2 text-sm font-bold text-slate-950 dark:border-slate-700 dark:text-white">
                                            1. Score Inherent Risk
                                        </h3>

                                        <div class="mt-3 space-y-3">
                                            <div>
                                                <label for="f_li" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">10A. Likelihood Inherent (Skala 1-5) <span class="text-rose-600 dark:text-rose-400">*</span></label>
                                                <select id="f_li" name="li" required x-model.number="li" @change="clearError('li')" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                    @foreach (Risk::LIKELIHOOD as $n => $t)
                                                        <option value="{{ $n }}" @selected((int) $wizardValues['li'] === (int) $n)>{{ $n }} - {{ $t }}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div>
                                                <label for="f_ii" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">10B. Impact Inherent (Skala 1-5) <span class="text-rose-600 dark:text-rose-400">*</span></label>
                                                <select id="f_ii" name="ii" required x-model.number="ii" @change="clearError('ii')" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                    @foreach (Risk::IMPACT as $n => $t)
                                                        <option value="{{ $n }}" @selected((int) $wizardValues['ii'] === (int) $n)>{{ $n }} - {{ $t }}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="rounded-md border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-900">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Hasil Score Inherent Risk:</span>
                                                    <span class="inline-flex items-center gap-1.5 rounded border px-2.5 py-1 font-mono text-xs font-bold" :style="levelBadgeStyle(li * ii)">
                                                        <span x-text="matrixCode(li, ii) + ' ' + (li * ii)"></span>
                                                        <span>·</span>
                                                        <span x-text="level(li * ii)"></span>
                                                    </span>
                                                </div>
                                                <p class="mt-2 text-xs text-slate-700 dark:text-slate-300" x-text="response(li * ii)"></p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="rounded-md border border-slate-300 bg-white p-4 dark:border-slate-700 dark:bg-[#111B27] lg:col-span-7">
                                        <h3 class="border-b border-slate-200 pb-2 text-sm font-bold text-slate-950 dark:border-slate-700 dark:text-white">
                                            2. Existing Control (Pengendalian yang Ada)
                                        </h3>

                                        <div class="mt-3 grid gap-3 sm:grid-cols-3">
                                            <div>
                                                <label for="f_control_availability" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">11A. Keberadaan Kontrol <span class="text-rose-600 dark:text-rose-400">*</span></label>
                                                <select id="f_control_availability" name="control_availability" x-model="controlAvailability" @change="onControlAvailabilityChange()" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                    @foreach (Risk::CONTROL_AVAILABILITY as $avail)
                                                        <option value="{{ $avail }}" @selected($wizardValues['controlAvailability'] === $avail)>{{ $avail }}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div>
                                                <label for="f_control_adequacy" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">11B. Kecukupan Kontrol <span class="text-rose-600 dark:text-rose-400">*</span></label>
                                                <select id="f_control_adequacy" name="control_adequacy" x-model="controlAdequacy" @change="clearError('control_adequacy')" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                    @foreach (Risk::CONTROL_ADEQUACY as $adeq)
                                                        <option value="{{ $adeq }}" @selected($wizardValues['controlAdequacy'] === $adeq)>{{ $adeq }}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div>
                                                <label for="f_control_execution" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">11C. Dijalankan (Skala %) <span class="text-rose-600 dark:text-rose-400">*</span></label>
                                                <div class="mt-1 flex items-center gap-1.5">
                                                    <input id="f_control_execution" type="number" min="0" max="100" name="control_execution" value="{{ $wizardValues['controlExecution'] }}" x-model.number="controlExecution" :readonly="controlAvailability === 'Tidak Ada'" required class="min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white font-mono text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                    <span class="font-mono text-xs font-bold text-slate-700 dark:text-slate-300">%</span>
                                                </div>
                                                <p class="mt-1 text-[11px] italic text-slate-600 dark:text-slate-300">*Tuliskan 0% bila belum dijalankan</p>
                                                <p class="mt-0.5 text-[11px] font-semibold" :class="Number(controlExecution) === 0 ? 'text-rose-700 dark:text-rose-400' : 'text-teal-800 dark:text-teal-300'" x-text="'Status: ' + controlStatusLabel()"></p>
                                            </div>
                                        </div>

                                        <div class="mt-3">
                                            <label for="f_control" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">11D. Uraian Pengendalian / SOP yang Ada <span class="text-rose-600 dark:text-rose-400">*</span></label>
                                            <textarea id="f_control" name="control" x-model="controlText" rows="2" required @input="clearError('control')" placeholder="Sebutkan nomor SOP, kebijakan pemeriksaan, atau tulis 'Belum tersedia kontrol' jika 0%" class="mt-1 w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-500 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">{{ $wizardValues['control'] }}</textarea>
                                            <span x-cloak x-show="errorFor('control')" x-text="errorFor('control')" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                        </div>
                                    </div>
                                </div>

                                {{-- BLOK 3 INLINE: FORM RESIDUAL RISK DENGAN AUTO-SKIP --}}
                                <div x-show="requiresResidual()" x-cloak class="rounded-md border-2 border-amber-400 bg-white p-4 dark:border-amber-600 dark:bg-[#111B27]">
                                    <div class="border-b border-slate-200 pb-2 dark:border-slate-700">
                                        <h3 class="text-sm font-bold text-slate-950 dark:text-white">
                                            3. Score Residual Risk (Ditampilkan Otomatis karena Inherent Risk Menengah ke Atas / Tinggi)
                                        </h3>
                                        <p class="text-xs text-slate-600 dark:text-slate-300">Ukur tingkat risiko saat ini setelah mempertimbangkan Existing Control (tidak boleh melebihi nilai Inherent Risk).</p>
                                    </div>

                                    <div class="mt-3 grid gap-4 lg:grid-cols-12">
                                        <div class="grid gap-4 sm:grid-cols-2 lg:col-span-7">
                                            <div>
                                                <label for="f_lr" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">12A. Likelihood Residual (1-5) <span class="text-rose-600 dark:text-rose-400">*</span></label>
                                                <select id="f_lr" name="lr" :disabled="!requiresResidual()" x-model.number="lr" @change="clearError('lr')" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                    @foreach (Risk::LIKELIHOOD as $n => $t)
                                                        <option value="{{ $n }}" @selected((int) $wizardValues['lr'] === (int) $n)>{{ $n }} - {{ $t }}</option>
                                                    @endforeach
                                                </select>
                                                <span x-cloak x-show="errorFor('lr')" x-text="errorFor('lr')" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                            </div>

                                            <div>
                                                <label for="f_ir" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">12B. Impact Residual (1-5) <span class="text-rose-600 dark:text-rose-400">*</span></label>
                                                <select id="f_ir" name="ir" :disabled="!requiresResidual()" x-model.number="ir" @change="clearError('ir')" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                    @foreach (Risk::IMPACT as $n => $t)
                                                        <option value="{{ $n }}" @selected((int) $wizardValues['ir'] === (int) $n)>{{ $n }} - {{ $t }}</option>
                                                    @endforeach
                                                </select>
                                                <span x-cloak x-show="errorFor('ir')" x-text="errorFor('ir')" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                            </div>
                                        </div>

                                        <div class="rounded-md border border-slate-200 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-900 lg:col-span-5">
                                            @php
                                                $ssrResScore = (int) $wizardValues['lr'] * (int) $wizardValues['ir'];
                                                $ssrResLevel = Risk::level($ssrResScore)[0];
                                                $ssrResCode = Risk::matrixCode((int) $wizardValues['lr'], (int) $wizardValues['ir']);
                                                $ssrResAppetite = Risk::appetiteLevel((int) $wizardValues['lr'], (int) $wizardValues['ir'])
                                                    . (Risk::isOutsideAppetite((int) $wizardValues['lr'], (int) $wizardValues['ir']) ? ' (Luar Appetite)' : ' (Dalam Appetite)');
                                            @endphp
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Score Residual Risk:</span>
                                                <span class="inline-flex items-center gap-1.5 rounded border px-2.5 py-0.5 font-mono text-xs font-bold" :style="levelBadgeStyle(lr * ir)" x-text="matrixCode(lr, ir) + ' ' + (lr * ir) + ' · ' + level(lr * ir)">{{ $ssrResCode }} {{ $ssrResScore }} · {{ $ssrResLevel }}</span>
                                            </div>
                                            <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Appetite residual:</span>
                                                <span id="f_residual_appetite_badge" class="inline-flex rounded border px-2 py-0.5 text-xs font-bold" :style="appetiteBadgeStyle(lr, ir)" x-text="appetiteLabel(lr, ir)">{{ $ssrResAppetite }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <template x-if="!requiresResidual()">
                                    <div class="rounded-md border border-teal-300 bg-teal-50/70 px-4 py-3 text-xs text-teal-950 dark:border-teal-700 dark:bg-teal-950/40 dark:text-teal-100">
                                        <input type="hidden" name="lr" :value="li">
                                        <input type="hidden" name="ir" :value="ii">
                                        <p class="font-bold">Penilaian Residual Risk Dilewati Otomatis (Area Hijau / Kuning)</p>
                                        <p class="mt-0.5">Karena Score Inherent Risk bernilai rendah / dalam batas appetite (<span class="font-mono font-bold" x-text="matrixCode(li, ii) + ' ' + (li * ii)"></span>), sistem langsung melompat ke tahap <strong>Risk Treatment</strong>.</p>
                                    </div>
                                </template>
                            </section>

                            {{-- ======================================================================= --}}
                            {{-- TAHAP 3: RISK TREATMENT, MEDIA/FREKUENSI PEMANTAUAN & EVIDENCE (E.1-E.2)--}}
                            {{-- ======================================================================= --}}
                            <section x-show="showAllSteps || currentStep === 3" x-cloak data-step="3" class="space-y-5 rounded-md border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-[#182535] sm:p-5">
                                <div class="rounded-md border-l-4 border-[#0F766E] bg-white p-3.5 text-xs dark:border-teal-400 dark:bg-[#111B27]">
                                    <span class="font-mono font-bold uppercase text-[#0F766E] dark:text-teal-400">Resume Peristiwa Risiko:</span>
                                    <strong class="ml-1 text-slate-950 dark:text-white" x-text="eventText || '-'"></strong>
                                </div>

                                <div class="border-b border-slate-200 pb-3 dark:border-slate-700">
                                    <span class="font-mono text-xs font-bold uppercase text-[#0F766E] dark:text-teal-400">Risk Register 2 · Perlakuan &amp; Rencana Pemantauan</span>
                                    <h3 class="mt-0.5 text-base font-bold text-slate-950 dark:text-white">Strategi Risk Treatment, Rencana Perlakuan, Media &amp; Frekuensi Pemantauan</h3>
                                </div>

                                <div class="space-y-4">
                                    <div>
                                        <label for="f_option" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">
                                            13. Strategi Risk Treatment <span class="text-rose-600 dark:text-rose-400">*</span>
                                        </label>
                                        <select id="f_option" name="option" x-model="option" required @change="updateOption($event.target.value)" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                            @foreach (Risk::TREATMENT_OPTIONS as $optKey => $optLabel)
                                                <option value="{{ $optKey }}" @selected($wizardValues['option'] === $optKey)>{{ $optLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label for="f_action_summary" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">
                                            14A. Rencana Perlakuan (Uraian Deskriptif Strategi Penanganan)
                                        </label>
                                        <textarea id="f_action_summary" name="action" x-model="actionSummary" rows="2" @input="clearError('action')"
                                                  placeholder="Jelaskan garis besar rencana perlakuan risiko (opsional bila seluruh rincian sudah dituliskan pada butir tindakan di bawah)"
                                                  class="mt-1 w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">{{ $wizardValues['action'] }}</textarea>
                                    </div>

                                    <div class="rounded-md border border-slate-300 bg-white p-4 dark:border-slate-700 dark:bg-[#111B27]">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span id="lbl_mitigation_actions" class="block text-sm font-semibold text-slate-900 dark:text-white">
                                                        14B. Rincian Butir Tindakan Mitigasi (Terhubung ke Gantt 12 Bulan) <span x-show="!isAcceptOption()" class="text-rose-600 dark:text-rose-400">*</span>
                                                    </span>
                                                    @if ($canEditPlanning)
                                                        <span class="inline-flex items-center rounded border border-teal-300 bg-teal-50 px-2 py-0.5 text-[11px] font-semibold text-teal-900 dark:border-teal-700 dark:bg-teal-950/60 dark:text-teal-200">
                                                            Dapat Diedit
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center rounded border border-amber-300 bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-950 dark:border-amber-700 dark:bg-amber-950/60 dark:text-amber-200">
                                                            Hanya Baca (Read-Only)
                                                        </span>
                                                    @endif
                                                </div>
                                                <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-300">
                                                    {{ $canEditPlanning ? 'Ubah teks butir langsung pada kotak isian di bawah, atau tambah/hapus baris. Setiap butir menjadi baris kerja pada tab Monitoring & Evaluasi (B1 s/d B12).' : 'Terkunci mengikuti status fase perencanaan saat ini. Setiap butir terhubung ke tab Monitoring & Evaluasi (B1 s/d B12).' }}
                                                </p>
                                            </div>
                                            <button type="button" @click="addActionItem()" class="inline-flex min-h-[2.75rem] items-center rounded-md border border-[#0F766E] bg-teal-50 px-3.5 py-2 text-xs font-bold text-[#0F766E] hover:bg-teal-100 dark:border-teal-400 dark:bg-teal-950/50 dark:text-teal-200">
                                                + Tambah Tindakan
                                            </button>
                                        </div>

                                        <div class="mt-3 space-y-2.5" role="group" aria-labelledby="lbl_mitigation_actions">
                                            <template x-for="(item, idx) in actionItems" :key="idx">
                                                <div class="flex items-start gap-2">
                                                    <label :for="`f_mitigation_action_${idx + 1}`" class="sr-only" x-text="`Butir tindakan mitigasi ${idx + 1}`"></label>
                                                    <span aria-hidden="true" class="mt-2.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded bg-slate-200 font-mono text-xs font-bold text-slate-800 dark:bg-slate-800 dark:text-slate-200" x-text="idx + 1"></span>
                                                    <input type="hidden" :name="`mitigation_actions[${idx}][id]`" :value="item.id || ''">
                                                    <input type="text"
                                                           :id="`f_mitigation_action_${idx + 1}`"
                                                           :name="`mitigation_actions[${idx}][description]`"
                                                           :aria-label="`Butir tindakan mitigasi ${idx + 1}`"
                                                           :value="item.description"
                                                           x-model="item.description"
                                                           :required="!isAcceptOption() && !String(actionSummary || '').trim() && idx === 0"
                                                           @input="clearError('action')"
                                                           placeholder="Tuliskan rincian tindakan mitigasi konkret..."
                                                           class="min-h-[2.75rem] flex-1 rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                    <button type="button"
                                                            x-show="actionItems.length > 1"
                                                            @click="removeActionItem(idx)"
                                                            :aria-label="`Hapus butir tindakan mitigasi ${idx + 1}`"
                                                            class="inline-flex min-h-[2.75rem] items-center rounded-md border border-rose-300 bg-rose-50 px-3 text-xs font-semibold text-rose-800 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
                                                        Hapus
                                                    </button>
                                                </div>
                                            </template>
                                        </div>
                                        <span x-cloak x-show="errorFor('action')" x-text="errorFor('action')" class="mt-2 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                    </div>

                                    <div class="grid gap-4 md:grid-cols-2">
                                        <div>
                                            <label for="f_pic" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">
                                                15. PIC Penanggung Jawab Pelaksanaan <span x-show="!isAcceptOption()" class="text-rose-600 dark:text-rose-400">*</span>
                                            </label>
                                            <select id="f_pic" name="pic" x-model="picVal" :required="!isAcceptOption()" @change="clearError('pic')" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                <option value="">Pilih Jabatan PIC di Bawah Unit Kerja</option>
                                                @foreach ($unitPositions as $pos)
                                                    <option value="{{ $pos }}" @selected($wizardValues['pic'] === $pos)>{{ $pos }}</option>
                                                @endforeach
                                                @if ($wizardValues['pic'] !== '' && ! in_array($wizardValues['pic'], $unitPositions, true))
                                                    <option value="{{ $wizardValues['pic'] }}" selected>{{ $wizardValues['pic'] }}</option>
                                                @endif
                                            </select>
                                            <span x-cloak x-show="errorFor('pic')" x-text="errorFor('pic')" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                        </div>

                                        <div>
                                            <label for="f_status" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">
                                                16. Status Keseluruhan Risiko <span class="text-rose-600 dark:text-rose-400">*</span>
                                            </label>
                                            <select id="f_status" name="status" x-model="status" required class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                @foreach (Risk::EXECUTION_STATUSES as $st)
                                                    <option value="{{ $st }}" @selected($wizardValues['status'] === $st)>{{ $st }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div>
                                            <label for="f_start_date" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">
                                                17A. Tanggal Mulai Pelaksanaan <span x-show="!isAcceptOption()" class="text-rose-600 dark:text-rose-400">*</span>
                                            </label>
                                            <div class="mt-1 flex items-stretch gap-1.5">
                                                <input id="f_start_date" type="text" inputmode="numeric" name="start_date" value="{{ $wizardValues['startDateDisplay'] }}" x-model="startDateDisplay" @input="onDateDisplayInput('startDate', $event.target.value)" @blur="onDateDisplayBlur('startDate')" :required="!isAcceptOption()" placeholder="dd/mm/yyyy (mis. 15/01/{{ $selectedPeriod->year }})" autocomplete="off" class="min-h-[2.75rem] flex-1 rounded-md border-slate-300 bg-white font-mono text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                <div class="relative shrink-0">
                                                    <input type="date" x-ref="startDatePicker" value="{{ $wizardValues['startDate'] }}" :value="startDate" @change="onNativeDatePick('startDate', $event.target.value)" tabindex="-1" aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full opacity-0">
                                                    <button type="button" @click="openDatePicker('startDatePicker')" aria-label="Pilih Tanggal Mulai Pelaksanaan dari kalender" title="Pilih dari kalender" class="inline-flex min-h-[2.75rem] min-w-[2.75rem] items-center justify-center rounded-md border border-slate-300 bg-slate-50 text-slate-700 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18"/></svg>
                                                    </button>
                                                </div>
                                            </div>
                                            <p class="mt-1 font-mono text-[11px] text-slate-600 dark:text-slate-400">Format dd/mm/yyyy atau yyyy-mm-dd · Tersimpan: <strong x-text="formatDateId(startDate)">{{ $wizardValues['startDateDisplay'] ?: '-' }}</strong></p>
                                            <span x-cloak x-show="errorFor('start_date')" x-text="errorFor('start_date')" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                        </div>

                                        <div>
                                            <label for="f_due" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">
                                                17B. Target Waktu Selesai <span x-show="!isAcceptOption()" class="text-rose-600 dark:text-rose-400">*</span>
                                            </label>
                                            <div class="mt-1 flex items-stretch gap-1.5">
                                                <input id="f_due" type="text" inputmode="numeric" name="due" value="{{ $wizardValues['dueDateDisplay'] }}" x-model="dueDateDisplay" @input="onDateDisplayInput('dueDate', $event.target.value)" @blur="onDateDisplayBlur('dueDate')" :required="!isAcceptOption()" placeholder="dd/mm/yyyy (mis. 15/12/{{ $selectedPeriod->year }})" autocomplete="off" class="min-h-[2.75rem] flex-1 rounded-md border-slate-300 bg-white font-mono text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                <div class="relative shrink-0">
                                                    <input type="date" x-ref="dueDatePicker" value="{{ $wizardValues['dueDate'] }}" :value="dueDate" @change="onNativeDatePick('dueDate', $event.target.value)" tabindex="-1" aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full opacity-0">
                                                    <button type="button" @click="openDatePicker('dueDatePicker')" aria-label="Pilih Target Waktu Selesai dari kalender" title="Pilih dari kalender" class="inline-flex min-h-[2.75rem] min-w-[2.75rem] items-center justify-center rounded-md border border-slate-300 bg-slate-50 text-slate-700 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18"/></svg>
                                                    </button>
                                                </div>
                                            </div>
                                            <p class="mt-1 font-mono text-[11px] text-slate-600 dark:text-slate-400">Format dd/mm/yyyy atau yyyy-mm-dd · Tersimpan: <strong x-text="formatDateId(dueDate)">{{ $wizardValues['dueDateDisplay'] ?: '-' }}</strong></p>
                                            <span x-cloak x-show="errorFor('due')" x-text="errorFor('due')" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                        </div>

                                        <div>
                                            <label for="f_monitoring_media" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">
                                                18A. Media Pemantauan <span class="text-rose-600 dark:text-rose-400">*</span>
                                            </label>
                                            <input id="f_monitoring_media" type="text" name="monitoring_media" value="{{ $wizardValues['monitoringMedia'] }}" x-model="monitoringMedia" required maxlength="255" @input="clearError('monitoring_media')" placeholder="Contoh: Rapat Evaluasi, Log Sistem, Laporan Triwulan" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                            <span x-cloak x-show="errorFor('monitoring_media')" x-text="errorFor('monitoring_media')" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                        </div>

                                        <div>
                                            <label for="f_monitoring_frequency" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">
                                                18B. Frekuensi Pemantauan <span class="text-rose-600 dark:text-rose-400">*</span>
                                            </label>
                                            <select id="f_monitoring_frequency" name="monitoring_frequency" x-model="monitoringFrequency" required class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                @foreach (Risk::MONITORING_FREQUENCIES as $freq)
                                                    <option value="{{ $freq }}" @selected($wizardValues['monitoringFrequency'] === $freq)>{{ $freq }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="md:col-span-2 rounded-md border border-slate-300 bg-white p-3.5 dark:border-slate-700 dark:bg-[#111B27]">
                                            <label for="f_evidence_file" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">
                                                19. Dokumen Pendukung / Evidence (Unggah Berkas Maks. 2 MB atau Gunakan Link)
                                            </label>
                                            <div class="mt-2 grid gap-3 md:grid-cols-2">
                                                <div class="md:col-span-2">
                                                    <label for="f_evidence_label" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Keterangan Berkas / Tautan Bukti (Opsional)</label>
                                                    <input id="f_evidence_label" type="text" name="evidence_label" value="{{ $wizardValues['evidenceLabel'] }}" x-model="evidenceLabel" maxlength="255" placeholder="Contoh: Notulen Evaluasi TW-1 / Laporan Kinerja Unit" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-xs text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                    <p class="mt-1 text-[11px] text-slate-600 dark:text-slate-400">Keterangan ini akan ditampilkan langsung pada baris dokumen di halaman Document.</p>
                                                </div>
                                                <div>
                                                    <label for="f_evidence_file" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Unggah Berkas Bukti</label>
                                                    <input id="f_evidence_file" type="file" name="evidence_file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" @change="validateEvidenceInput($event)" class="mt-1 block min-h-[2.75rem] w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                    <p class="mt-1 text-[11px] text-slate-600 dark:text-slate-400">Format yang diterima: PDF, DOC, DOCX, XLS, XLSX, JPG, PNG · Ukuran maksimal 2 MB.</p>
                                                    <span x-cloak x-show="errorFor('evidence_file')" x-text="errorFor('evidence_file')" :role="errorFor('evidence_file') ? 'alert' : null" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                                </div>
                                                <div>
                                                    <label for="f_evidence_url" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Atau Gunakan Link (Google Drive / Repositori)</label>
                                                    <input id="f_evidence_url" type="url" name="evidence_url" value="{{ $wizardValues['evidenceUrl'] }}" x-model="evidenceUrl" maxlength="1000" @input="clearError('evidence_url'); clearError('evidence_file'); stepError = ''" @blur="checkEvidenceUrl()" placeholder="https://drive.google.com/file/d/..." class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-xs text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                                    <p class="mt-1 text-[11px] text-slate-600 dark:text-slate-400">Alternatif bila ukuran file &gt; 2 MB: tempelkan tautan http:// atau https:// yang dapat diakses Admin.</p>
                                                    <span x-cloak x-show="errorFor('evidence_url')" x-text="errorFor('evidence_url')" :role="errorFor('evidence_url') ? 'alert' : null" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                                </div>
                                            </div>
                                            @if ($editingRisk?->evidence_path || $editingRisk?->evidence_url)
                                                <div class="mt-2.5 flex flex-wrap items-center gap-3 border-t border-slate-200 pt-2 text-xs dark:border-slate-700">
                                                    @if ($editingRisk?->evidence_path)
                                                        <span class="text-slate-600 dark:text-slate-300">Berkas saat ini: <strong>{{ $editingRisk->evidence_original_name ?: basename($editingRisk->evidence_path) }}</strong></span>
                                                        <a href="{{ route('risks.evidence.download', ['risk' => $editingRisk, 'view' => 1]) }}" target="_blank" rel="noopener" class="font-semibold text-[#0F766E] underline dark:text-teal-300">Lihat Berkas</a>
                                                        <a href="{{ route('risks.evidence.download', ['risk' => $editingRisk]) }}" class="font-semibold text-[#0B2D48] underline dark:text-slate-200">Unduh</a>
                                                    @endif
                                                    @if ($editingRisk?->evidence_url)
                                                        <a href="{{ $editingRisk->evidence_url }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#0F766E] underline dark:text-teal-300">Buka Tautan Bukti Saat Ini</a>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </section>

                            {{-- ========================================================================================== --}}
                            {{-- TAHAP 4: SKOR RISK AFTER MITIGATION + PETA MATRIKS 5x5 PLOTTING GARIS PANAH                --}}
                            {{-- ========================================================================================== --}}
                            <section x-show="showAllSteps || currentStep === 4" x-cloak data-step="4" class="space-y-5 rounded-md border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-[#182535] sm:p-5">
                                <div class="rounded-md border-l-4 border-[#0F766E] bg-white p-3.5 text-xs dark:border-teal-400 dark:bg-[#111B27]">
                                    <span class="font-mono font-bold uppercase text-[#0F766E] dark:text-teal-400">Resume Peristiwa Risiko:</span>
                                    <strong class="ml-1 text-slate-950 dark:text-white" x-text="eventText || '-'"></strong>
                                </div>

                                <div class="border-b border-slate-200 pb-3 dark:border-slate-700">
                                    <span class="font-mono text-xs font-bold uppercase text-[#0F766E] dark:text-teal-400">Risk Register 2 · Evaluasi Akhir Perencanaan</span>
                                    <h3 class="mt-0.5 text-base font-bold text-slate-950 dark:text-white">Skor Risk After Mitigation &amp; Peta Matriks Trajektori 5x5</h3>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label for="f_lt" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">20A. Target Likelihood Setelah Mitigasi (1-5) <span class="text-rose-600 dark:text-rose-400">*</span></label>
                                        <select id="f_lt" name="lt" required x-model.number="lt" @change="clearError('lt')" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                            @foreach (Risk::LIKELIHOOD as $n => $t)
                                                <option value="{{ $n }}" @selected((int) $wizardValues['lt'] === (int) $n)>{{ $n }} - {{ $t }}</option>
                                            @endforeach
                                        </select>
                                        <span x-cloak x-show="errorFor('lt')" x-text="errorFor('lt')" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                    </div>

                                    <div>
                                        <label for="f_it" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">20B. Target Impact Setelah Mitigasi (1-5) <span class="text-rose-600 dark:text-rose-400">*</span></label>
                                        <select id="f_it" name="it" required x-model.number="it" @change="clearError('it')" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                            @foreach (Risk::IMPACT as $n => $t)
                                                <option value="{{ $n }}" @selected((int) $wizardValues['it'] === (int) $n)>{{ $n }} - {{ $t }}</option>
                                            @endforeach
                                        </select>
                                        <span x-cloak x-show="errorFor('it')" x-text="errorFor('it')" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                    </div>
                                </div>

                                <div class="grid gap-3 sm:grid-cols-3">
                                    <div class="rounded-md border border-slate-300 bg-white p-3.5 dark:border-slate-700 dark:bg-[#111B27]">
                                        <p class="text-xs font-bold text-slate-700 dark:text-slate-300">1. Score Inherent Risk</p>
                                        <p class="mt-1 font-mono text-xl font-bold text-slate-950 dark:text-white" x-text="`P=${li} x I=${ii} = ${li * ii}`"></p>
                                        <span class="mt-1 inline-block rounded border px-2 py-0.5 text-xs font-bold" :style="levelBadgeStyle(li * ii)" x-text="matrixCode(li, ii) + ' · ' + level(li * ii)"></span>
                                    </div>
                                    <div class="rounded-md border border-slate-300 bg-white p-3.5 dark:border-slate-700 dark:bg-[#111B27]">
                                        <p class="text-xs font-bold text-slate-700 dark:text-slate-300">2. Score Residual Risk</p>
                                        <p class="mt-1 font-mono text-xl font-bold text-slate-950 dark:text-white" x-text="`P=${effectiveLr()} x I=${effectiveIr()} = ${effectiveLr() * effectiveIr()}`"></p>
                                        <span class="mt-1 inline-block rounded border px-2 py-0.5 text-xs font-bold" :style="levelBadgeStyle(effectiveLr() * effectiveIr())" x-text="matrixCode(effectiveLr(), effectiveIr()) + ' · ' + level(effectiveLr() * effectiveIr())"></span>
                                    </div>
                                    <div class="rounded-md border-2 border-[#0F766E] bg-white p-3.5 dark:border-teal-400 dark:bg-[#111B27]">
                                        <p class="text-xs font-bold text-[#0F766E] dark:text-teal-300">3. Skor Risk After Mitigation</p>
                                        <p class="mt-1 font-mono text-xl font-bold text-slate-950 dark:text-white" x-text="`P=${lt} x I=${it} = ${lt * it}`"></p>
                                        <span class="mt-1 inline-block rounded border px-2 py-0.5 text-xs font-bold" :style="levelBadgeStyle(lt * it)" x-text="matrixCode(lt, it) + ' · ' + level(lt * it)"></span>
                                    </div>
                                </div>

                                <div class="rounded-lg border border-slate-300 bg-white p-4 dark:border-slate-700 dark:bg-[#111B27] sm:p-5">
                                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3 dark:border-slate-800">
                                        <div>
                                            <h4 class="text-sm font-bold text-slate-950 dark:text-white">Visualisasi Peta Matriks Risiko 5x5 (Trajektori Penurunan Eksposur)</h4>
                                            <p class="text-xs text-slate-600 dark:text-slate-300">Menghubungkan <strong>Titik 1 (Inherent)</strong> &rarr; <strong>Titik 2 (Residual)</strong> &rarr; <strong>Titik 3 (After Mitigation)</strong></p>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-3 text-xs font-semibold">
                                            <span class="inline-flex items-center gap-1.5"><span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-slate-950 font-mono text-[10px] font-bold text-white">1</span>Inherent</span>
                                            <span class="inline-flex items-center gap-1.5"><span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-[#084B66] font-mono text-[10px] font-bold text-white">2</span>Residual</span>
                                            <span class="inline-flex items-center gap-1.5"><span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-[#0F766E] font-mono text-[10px] font-bold text-white">3</span>After Mitigation</span>
                                        </div>
                                    </div>

                                    <div class="mt-4 mx-auto max-w-xl">
                                        <div class="grid grid-cols-[3.5rem_1fr] gap-2 items-center">
                                            <div class="grid grid-rows-5 gap-0 text-right pr-1 text-[11px] font-mono font-bold text-slate-700 dark:text-slate-300 h-full">
                                                @foreach (range(5, 1) as $prob)
                                                    <div class="flex items-center justify-end">P={{ $prob }}</div>
                                                @endforeach
                                            </div>

                                            <div class="relative aspect-square w-full border border-slate-500">
                                                <div class="grid h-full w-full grid-cols-5 grid-rows-5">
                                                    @foreach (range(5, 1) as $prob)
                                                        @foreach (range(1, 5) as $imp)
                                                            @php
                                                                $sc = $prob * $imp;
                                                                [, $cBg, $cFg] = Risk::level($sc);
                                                                $mCode = Risk::matrixCode($prob, $imp);
                                                                $edges = Risk::appetiteBoundaryEdges($prob, $imp);
                                                            @endphp
                                                            <div @class([
                                                                'relative flex flex-col items-start justify-start border border-slate-500/40 p-1.5 select-none',
                                                                'appetite-edge-top' => $edges['top'],
                                                                'appetite-edge-right' => $edges['right'],
                                                            ]) style="background-color: {{ $cBg }}; color: {{ $cFg }};">
                                                                <span class="font-mono text-[10px] font-bold opacity-85">{{ $mCode }} {{ $sc }}</span>
                                                            </div>
                                                        @endforeach
                                                    @endforeach
                                                </div>

                                                <svg viewBox="0 0 500 500" class="pointer-events-none absolute inset-0 h-full w-full" aria-label="Plot garis penurunan risiko pada matriks 5x5">
                                                    <defs>
                                                        <marker id="arrow-inh-res" markerWidth="10" markerHeight="10" refX="8" refY="5" orient="auto">
                                                            <path d="M0,1 L9,5 L0,9 Z" fill="#0f172a" />
                                                        </marker>
                                                        <marker id="arrow-res-tgt" markerWidth="10" markerHeight="10" refX="8" refY="5" orient="auto">
                                                            <path d="M0,1 L9,5 L0,9 Z" fill="#0f766e" />
                                                        </marker>
                                                    </defs>

                                                    <line x-show="arrowSegment('inh', 'res').visible"
                                                          :x1="arrowSegment('inh', 'res').x1"
                                                          :y1="arrowSegment('inh', 'res').y1"
                                                          :x2="arrowSegment('inh', 'res').x2"
                                                          :y2="arrowSegment('inh', 'res').y2"
                                                          stroke="#0f172a" stroke-width="3.5" stroke-dasharray="6 4"
                                                          marker-end="url(#arrow-inh-res)" />

                                                    <line x-show="arrowSegment('res', 'tgt').visible"
                                                          :x1="arrowSegment('res', 'tgt').x1"
                                                          :y1="arrowSegment('res', 'tgt').y1"
                                                          :x2="arrowSegment('res', 'tgt').x2"
                                                          :y2="arrowSegment('res', 'tgt').y2"
                                                          stroke="#0f766e" stroke-width="4"
                                                          marker-end="url(#arrow-res-tgt)" />

                                                    <g :transform="`translate(${stageCoords().inh.x}, ${stageCoords().inh.y})`">
                                                        <circle r="16" fill="#0f172a" stroke="#ffffff" stroke-width="3" />
                                                        <text text-anchor="middle" dy="4" fill="#ffffff" font-size="12" font-weight="700" font-family="ui-monospace, monospace">1</text>
                                                    </g>

                                                    <g :transform="`translate(${stageCoords().res.x}, ${stageCoords().res.y})`">
                                                        <circle r="16" fill="#084b66" stroke="#ffffff" stroke-width="3" />
                                                        <text text-anchor="middle" dy="4" fill="#ffffff" font-size="12" font-weight="700" font-family="ui-monospace, monospace">2</text>
                                                    </g>

                                                    <g :transform="`translate(${stageCoords().tgt.x}, ${stageCoords().tgt.y})`">
                                                        <circle r="16" fill="#0f766e" stroke="#ffffff" stroke-width="3" />
                                                        <text text-anchor="middle" dy="4" fill="#ffffff" font-size="12" font-weight="700" font-family="ui-monospace, monospace">3</text>
                                                    </g>
                                                </svg>
                                            </div>

                                            <div></div>
                                            <div class="grid grid-cols-5 text-center font-mono text-[11px] font-bold text-slate-700 dark:text-slate-300">
                                                @foreach (range(1, 5) as $imp)
                                                    <div>I={{ $imp }}</div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="grid gap-4 pt-2 md:grid-cols-3">
                                    <div class="md:col-span-2">
                                        <label for="f_approved_by_name" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">21A. Disetujui Oleh (Nama &amp; Jabatan Pimpinan Unit Kerja)</label>
                                        <input id="f_approved_by_name" type="text" name="approved_by_name" value="{{ $wizardValues['approvedByName'] }}" x-model="approvedByName" autocomplete="name" maxlength="255" placeholder="Contoh: Nama Pejabat (Kepala Bagian / Dekan)" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                        <p class="mt-1 text-[11px] text-slate-600 dark:text-slate-400">Opsional saat pengajuan awal; dapat diisi nama &amp; jabatan pimpinan unit kerja yang mengesahkan.</p>
                                    </div>
                                    <div>
                                        <label for="f_approved_at" class="block text-xs font-semibold text-slate-800 dark:text-slate-200">21B. Tanggal Pengesahan Unit</label>
                                        <div class="mt-1 flex items-stretch gap-1.5">
                                            <input id="f_approved_at" type="text" inputmode="numeric" name="approved_at" value="{{ $wizardValues['approvedAtDisplay'] }}" x-model="approvedAtDisplay" @input="onDateDisplayInput('approvedAt', $event.target.value)" @blur="onDateDisplayBlur('approvedAt')" placeholder="dd/mm/yyyy (opsional)" autocomplete="off" class="min-h-[2.75rem] flex-1 rounded-md border-slate-300 bg-white font-mono text-sm text-slate-900 focus:border-[#0F766E] focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                            <div class="relative shrink-0">
                                                <input type="date" x-ref="approvedAtPicker" value="{{ $wizardValues['approvedAt'] }}" :value="approvedAt" @change="onNativeDatePick('approvedAt', $event.target.value)" tabindex="-1" aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full opacity-0">
                                                <button type="button" @click="openDatePicker('approvedAtPicker')" aria-label="Pilih Tanggal Pengesahan Unit dari kalender" title="Pilih dari kalender" class="inline-flex min-h-[2.75rem] min-w-[2.75rem] items-center justify-center rounded-md border border-slate-300 bg-slate-50 text-slate-700 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-[#0F766E] dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18"/></svg>
                                                </button>
                                            </div>
                                        </div>
                                        <span x-cloak x-show="errorFor('approved_at')" x-text="errorFor('approved_at')" class="mt-1 block text-xs font-semibold text-rose-700 dark:text-rose-400"></span>
                                    </div>
                                </div>
                            </section>
                        </fieldset>

                        @if ($canEditPlanning)
                            <div class="mt-5 flex flex-col-reverse gap-3 border-t border-slate-200 pt-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <button type="button"
                                            x-show="!showAllSteps && currentStep > 1"
                                            x-cloak
                                            @click="back()"
                                            class="inline-flex min-h-[2.75rem] w-full items-center justify-center rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 sm:w-auto">
                                        Kembali
                                    </button>
                                </div>

                                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                    <p x-show="stepError" x-text="stepError" :role="stepError ? 'alert' : null" class="text-xs font-semibold text-rose-700 dark:text-rose-400"></p>

                                    <button type="button"
                                            x-show="!showAllSteps && currentStep < 4"
                                            @click.prevent="validateStep(currentStep)"
                                            class="inline-flex min-h-[2.75rem] w-full items-center justify-center rounded-md bg-[#0B2D48] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#082136] dark:bg-teal-700 dark:hover:bg-teal-600 sm:w-auto">
                                        Selanjutnya
                                    </button>

                                    <button type="submit"
                                            x-show="showAllSteps || currentStep === 4"
                                            x-cloak
                                            :disabled="saving"
                                            class="inline-flex min-h-[2.75rem] w-full items-center justify-center gap-2 rounded-md bg-[#0F766E] px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 disabled:opacity-60 sm:w-auto">
                                        <span x-show="!saving">Simpan</span>
                                        <span x-show="saving" x-cloak>Menyimpan...</span>
                                    </button>
                                </div>
                            </div>
                        @endif
                        </form>
                    </div>
                @endif
            @endunless

            {{-- BUKU UNIT DAFTAR RISIKO (Bagian F.1 & F.3: "+ Tambah Risk Baru" di tabel utama) --}}
            <section class="rounded-lg border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-[#111B27] sm:p-6" aria-labelledby="daftar-risiko-heading">
                <div class="flex flex-col gap-3 border-b border-slate-200 pb-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 id="daftar-risiko-heading" class="text-base font-bold text-slate-950 dark:text-white">
                            Buku Unit Risiko Periode {{ $selectedPeriod->year }} ({{ $risks->count() }} Entri)
                        </h2>
                        <p class="text-xs text-slate-600 dark:text-slate-300">
                            {{ $isAdmin ? 'Seluruh entri Buku Unit lintas unit kerja ITPLN dengan riwayat koreksi Admin & pelacakan perubahan presisi.' : 'Daftar risiko privat milik ' . $unitDisplayName . ' (unit lain tidak dapat mengakses data Anda).' }}
                        </p>
                    </div>
                    @if (! $isAdmin && $selectedPeriod->isOpen())
                        <div class="flex flex-wrap items-center gap-2 print:hidden">
                            @if ($canEditPlanning)
                                <button type="button"
                                        @click="if (!formOpen) { $dispatch('open-fresh-risk-wizard'); } formOpen = true; $nextTick(() => window.requestAnimationFrame(() => document.getElementById('form-risiko')?.scrollIntoView({ behavior: 'auto', block: 'start' })))"
                                        class="inline-flex min-h-[2.75rem] shrink-0 items-center justify-center gap-1.5 rounded-md bg-[#0F766E] px-4 py-2 text-xs font-bold text-white hover:bg-teal-800">
                                    <span>+ Tambah Risk Baru</span>
                                </button>
                            @endif
                            <button type="button"
                                    @click="if ({{ $draftCount }} > 0) { submitAdminModal = true; }"
                                    @disabled($draftCount === 0)
                                    title="{{ $draftCount > 0 ? 'Kirim ' . $draftCount . ' draf risiko ke Admin untuk divalidasi' : 'Tidak ada risiko berstatus Draf untuk dikirim' }}"
                                    class="inline-flex min-h-[2.75rem] shrink-0 items-center justify-center gap-1.5 rounded-md px-4 py-2 text-xs font-bold transition-colors {{ $draftCount > 0 ? 'bg-[#0B2D48] text-white hover:bg-[#082136] dark:bg-[#F5B700] dark:text-[#071B2C] dark:hover:bg-[#E0A700]' : 'cursor-not-allowed border border-slate-300 bg-slate-100 text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400' }}">
                                <span>Kirim ke Admin</span>
                                @if ($draftCount > 0)
                                    <span class="rounded-full bg-white/20 px-2 py-0.5 font-mono text-[11px] font-bold dark:bg-[#071B2C]/15">{{ $draftCount }}</span>
                                @endif
                            </button>
                        </div>
                    @endif
                </div>

                {{-- PANEL FILTER --}}
                <form method="GET" action="{{ route('risks.index') }}" class="mt-4 grid gap-3 border-b border-slate-200 pb-4 dark:border-slate-800 sm:grid-cols-2 lg:grid-cols-6">
                    <input type="hidden" name="period_year" value="{{ $selectedPeriod->year }}">
                    <input type="hidden" name="view_tab" value="register">
                    <div class="sm:col-span-2">
                        <label for="flt_q" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Cari Kode / Peristiwa / SS / SK</label>
                        <input id="flt_q" type="search" name="q" value="{{ $searchQuery }}" placeholder="Ketik kode risiko atau kata kunci..." class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                    </div>

                    @if ($isAdmin)
                        <div>
                            <label for="flt_owner_unit" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Unit Kerja</label>
                            <select id="flt_owner_unit" name="owner_unit_id" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                                <option value="">Semua unit kerja</option>
                                @foreach ($riskUnits as $riskUnit)
                                    <option value="{{ $riskUnit->id }}" @selected((string) $selectedOwnerUnit === (string) $riskUnit->id)>{{ $riskUnit->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label for="flt_category" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Kategori KR</label>
                        <select id="flt_category" name="category" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            <option value="">Semua kategori</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" @selected((string) $selectedCategory === (string) $cat->id || (string) $selectedCategory === (string) $cat->sort_order)>{{ $cat->code }} {{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="flt_review" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Status Kirim &amp; Validasi</label>
                        <select id="flt_review" name="review_status" class="mt-1 min-h-[2.75rem] w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            <option value="">Semua status</option>
                            @if (! $isAdmin)
                                <option value="{{ Risk::REVIEW_DRAFT }}" @selected($selectedReviewStatus === Risk::REVIEW_DRAFT)>Draf (Belum Dikirim)</option>
                            @endif
                            <option value="pending" @selected($selectedReviewStatus === 'pending')>Menunggu ditinjau</option>
                            @foreach ([Risk::REVIEW_PENDING, Risk::REVIEW_REVISION, Risk::REVIEW_APPROVED, Risk::REVIEW_REJECTED] as $reviewStatus)
                                <option value="{{ $reviewStatus }}" @selected($selectedReviewStatus === $reviewStatus)>{{ $reviewStatus }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-wrap items-end gap-2">
                        <button type="submit" class="inline-flex min-h-[2.75rem] items-center rounded-md bg-[#0B2D48] px-4 py-2 text-xs font-semibold text-white hover:bg-[#082136] dark:bg-teal-700">
                            Terapkan
                        </button>
                        @if ($hasActiveFilters)
                            <a href="{{ route('risks.index', ['period_year' => $selectedPeriod->year, 'view_tab' => 'register']) }}" class="inline-flex min-h-[2.75rem] items-center rounded-md border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-800 dark:border-slate-700 dark:text-slate-200">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>

                @if ($selectedAppetite || $selectedMonitoring || ($selectedCellL && $selectedCellI))
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-md border border-teal-300 bg-teal-50/70 px-3.5 py-2 text-xs text-teal-950 dark:border-teal-700 dark:bg-teal-950/40 dark:text-teal-100 print:hidden">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold">Filter Drill-Down Aktif:</span>
                            @if ($selectedMonitoring === 'overdue')
                                <span class="rounded border border-rose-300 bg-rose-50 px-2 py-0.5 font-semibold text-rose-900 dark:border-rose-700 dark:bg-rose-950/60 dark:text-rose-200">Jadwal Target Terlambat (Overdue)</span>
                            @endif
                            @if ($selectedAppetite === 'outside')
                                <span class="rounded border border-amber-300 bg-amber-50 px-2 py-0.5 font-semibold text-amber-950 dark:border-amber-700 dark:bg-amber-950/60 dark:text-amber-200">Di Luar Batas Risk Appetite</span>
                            @elseif ($selectedAppetite === 'within')
                                <span class="rounded border border-teal-300 bg-white px-2 py-0.5 font-semibold text-teal-900 dark:border-teal-700 dark:bg-slate-900 dark:text-teal-200">Dalam Batas Risk Appetite</span>
                            @endif
                            @if ($selectedCellL && $selectedCellI)
                                <span class="rounded border border-slate-300 bg-white px-2 py-0.5 font-mono font-semibold text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">Sel Matriks {{ ucfirst($selectedMapStage) }}: P={{ $selectedCellL }} x I={{ $selectedCellI }}</span>
                            @endif
                        </div>
                        <a href="{{ route('risks.index', ['period_year' => $selectedPeriod->year, 'view_tab' => 'register']) }}" class="font-semibold text-[#084B66] underline underline-offset-4 hover:text-[#0F766E] dark:text-teal-300">
                            Tampilkan Semua Entri
                        </a>
                    </div>
                @endif

                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[74rem] border-collapse text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-700 bg-[#0B2D48] text-[11px] font-bold uppercase tracking-wider text-white">
                                <th colspan="3" class="border-r border-slate-600 px-3 py-2">Risk Register 1 · Konteks, SS/SK, RACI &amp; Identifikasi</th>
                                <th colspan="5" class="border-r border-slate-600 bg-[#0F5257] px-3 py-2">Risk Register 2 · Inherent, Kontrol, Residual, Treatment &amp; After Mitigation</th>
                                <th colspan="3" class="px-3 py-2">Monitoring &amp; Validasi Admin</th>
                            </tr>
                            <tr class="border-b border-slate-300 bg-slate-100 text-[11px] font-bold text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                <th class="px-3 py-2.5">Kode &amp; KR</th>
                                <th class="px-3 py-2.5">Unit Kerja &amp; Pemilik</th>
                                <th class="px-3 py-2.5">Sasaran Strategis (SS) &amp; Sasaran Kinerja (SK)</th>
                                <th class="px-3 py-2.5">1. Inherent</th>
                                <th class="px-3 py-2.5">2. Existing Control</th>
                                <th class="px-3 py-2.5">3. Residual</th>
                                <th class="px-3 py-2.5">4. Risk Treatment</th>
                                <th class="px-3 py-2.5">5. After Mitigation</th>
                                <th class="px-3 py-2.5">Status &amp; Evidence</th>
                                <th class="px-3 py-2.5">Status Kirim &amp; Validasi</th>
                                <th class="px-3 py-2.5">{{ $isAdmin ? 'Keputusan / Buka Kunci Admin' : 'Aksi Unit' }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @forelse ($risks as $r)
                                @php
                                    [$inhLvl, $inhBg, $inhFg] = Risk::level($r->inherent_score);
                                    [$resLvl, $resBg, $resFg] = Risk::level($r->residual_score);
                                    [$tarLvl, $tarBg, $tarFg] = Risk::level($r->target_score);
                                    $outsideAppetite = Risk::isOutsideAppetite((int) $r->lr, (int) $r->ir);
                                    $resCode = Risk::matrixCode((int) $r->lr, (int) $r->ir);
                                    $justSaved = in_array($r->id, $savedRiskIds, true);
                                    $execPct = (int) ($r->control_execution ?? 0);
                                    $latestUnitDiffLog = $r->histories->first(fn ($h) => $h->actor_role === 'unit' && is_array($h->changed_fields) && count($h->changed_fields) > 0);
                                    $adminNoteHistory = $r->histories->first(fn ($h) => $h->actor_role === 'admin' && ! empty($h->note));
                                    $persistentAdminNote = $r->last_admin_note ?: ($r->review_note ?: $adminNoteHistory?->note);
                                @endphp
                                <tr id="row-{{ $r->code }}" @class([
                                    'align-top hover:bg-slate-50/70 dark:hover:bg-slate-800/40',
                                    'bg-teal-50/60 dark:bg-teal-950/30' => $justSaved,
                                ])>
                                    <td class="whitespace-nowrap px-3 py-3">
                                        <span class="block font-mono font-bold text-slate-950 dark:text-white">{{ $r->code }}</span>
                                        <span class="mt-0.5 block text-[11px] text-slate-600 dark:text-slate-300">{{ $r->category_name }}</span>
                                        @if ($justSaved)
                                            <span class="mt-1 inline-block rounded bg-[#0F766E] px-1.5 py-0.5 text-[10px] font-bold text-white">Baru disimpan</span>
                                        @endif
                                    </td>

                                    <td class="min-w-[12rem] px-3 py-3">
                                        <p class="font-semibold text-slate-900 dark:text-white">{{ $r->riskUnit?->name ?? '-' }}</p>
                                        <p class="mt-0.5 text-[11px] text-slate-600 dark:text-slate-300">Pemilik: {{ $r->owner ?: '-' }}</p>
                                        @if ($r->related_unit)
                                            <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Unit Terkait: {{ $r->related_unit }}</p>
                                        @endif
                                    </td>

                                    <td class="min-w-[18rem] max-w-sm px-3 py-3">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="inline-flex items-center rounded border border-teal-300 bg-teal-50 px-2 py-0.5 font-mono text-[11px] font-bold text-teal-950 dark:border-teal-700 dark:bg-teal-950/60 dark:text-teal-200">
                                                {{ $r->ssDropdownLabel() }}
                                            </span>
                                            <span class="inline-flex items-center rounded border border-slate-300 bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-bold text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                                {{ $r->sk_code ?: $r->objective_code ?: '-' }}
                                            </span>
                                        </div>
                                        @if ($r->objective)
                                            <p class="mt-1 text-xs font-semibold text-slate-900 dark:text-white">{{ \Illuminate\Support\Str::limit($r->objective, 110) }}</p>
                                        @endif
                                        <p class="mt-1 text-[11px] text-slate-700 dark:text-slate-300"><strong class="text-slate-900 dark:text-slate-100">Peristiwa Risiko:</strong> {{ $r->event }}</p>
                                        <details class="mt-1.5">
                                            <summary class="inline-flex min-h-[2rem] items-center rounded border border-slate-300 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-800 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                                Rincian lengkap &amp; RACI
                                            </summary>
                                            <dl class="mt-2 space-y-1.5 rounded border border-slate-200 bg-slate-50 p-2.5 text-[11px] text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                                <div><dt class="font-bold text-slate-900 dark:text-white">1. Matriks RACI:</dt><dd>R: {{ $r->raci_r ?: '-' }} | A: {{ $r->raci_a ?: '-' }} | C: {{ $r->raci_c ?: '-' }} | I: {{ $r->raci_i ?: '-' }}</dd></div>
                                                <div><dt class="font-bold text-slate-900 dark:text-white">3A. Sasaran Strategis (SS):</dt><dd>{{ $r->ssDropdownLabel() }}@if ($r->ssFullDescription()) ({{ $r->ssFullDescription() }})@endif</dd></div>
                                                <div><dt class="font-bold text-slate-900 dark:text-white">3B. Sasaran Kinerja (SK):</dt><dd>{{ $r->sk_code ?: $r->objective_code }} - {{ $r->objective }}</dd></div>
                                                @if ($r->kpi_indicator)
                                                    <div><dt class="font-bold text-slate-900 dark:text-white">3C. Indikator Kinerja:</dt><dd>{{ $r->kpi_indicator }}</dd></div>
                                                @endif
                                                @if ($r->work_program)
                                                    <div><dt class="font-bold text-slate-900 dark:text-white">3D. Program Kerja (RKA):</dt><dd>{{ $r->work_program }}</dd></div>
                                                @endif
                                                <div><dt class="font-bold text-slate-900 dark:text-white">6. Penyebab ({{ $r->source ?: 'Internal' }}):</dt><dd>{{ $r->cause }}</dd></div>
                                                <div><dt class="font-bold text-slate-900 dark:text-white">8. Dampak (Risk Impact):</dt><dd>{{ $r->impact_desc ?: '-' }}</dd></div>
                                                <div><dt class="font-bold text-slate-900 dark:text-white">Uraian Kontrol:</dt><dd>{{ $r->control ?: '-' }}</dd></div>
                                                <div><dt class="font-bold text-slate-900 dark:text-white">Pemantauan:</dt><dd>{{ $r->monitoring_media ?: '-' }} ({{ $r->monitoring_frequency ?: 'Triwulan' }})</dd></div>
                                                @if ($r->evidence_url)
                                                    <div>
                                                        <dt class="font-bold text-slate-900 dark:text-white">Tautan Dokumen Bukti (Link):</dt>
                                                        <dd><a href="{{ $r->evidence_url }}" target="_blank" rel="noopener noreferrer" class="break-all font-semibold text-[#0F766E] underline dark:text-teal-300">{{ $r->evidence_url }}</a></dd>
                                                    </div>
                                                @endif
                                                @if ($r->documents->isNotEmpty())
                                                    <div>
                                                        <dt class="font-bold text-slate-900 dark:text-white">Dokumen / Tautan Tambahan ({{ $r->documents->count() }}):</dt>
                                                        <dd class="mt-1 space-y-1">
                                                            @foreach ($r->documents as $extraDoc)
                                                                <div class="flex flex-wrap items-center gap-2">
                                                                    @if ($extraDoc->isLink())
                                                                        <a href="{{ $extraDoc->external_url }}" target="_blank" rel="noopener noreferrer" class="break-all font-semibold text-[#0F766E] underline dark:text-teal-300">{{ $extraDoc->label ?: $extraDoc->external_url }}</a>
                                                                    @else
                                                                        <a href="{{ route('documents.download', ['document' => $extraDoc, 'view' => 1]) }}" target="_blank" rel="noopener" class="font-semibold text-[#0F766E] underline dark:text-teal-300">{{ $extraDoc->displayName() }}</a>
                                                                        @if ($extraDoc->label)
                                                                            <span class="text-[11px] text-slate-600 dark:text-slate-400">({{ $extraDoc->label }})</span>
                                                                        @endif
                                                                    @endif
                                                                </div>
                                                            @endforeach
                                                        </dd>
                                                    </div>
                                                @endif
                                                <div><dt class="font-bold text-slate-900 dark:text-white">21. Pengesahan Unit:</dt><dd>{{ $r->approved_by_name ?: '-' }}@if ($r->approved_at) ({{ $r->approved_at->format('d/m/Y') }})@endif</dd></div>
                                            </dl>
                                        </details>
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-3">
                                        <span class="inline-block rounded border border-slate-400/60 px-2 py-0.5 font-mono font-bold" style="background-color:{{ $inhBg }};color:{{ $inhFg }}">
                                            {{ $r->inherent_score }} {{ $inhLvl }}
                                        </span>
                                        <span class="mt-1 block font-mono text-[11px] text-slate-600 dark:text-slate-400">L={{ $r->li }} x I={{ $r->ii }}</span>
                                    </td>

                                    <td class="min-w-[10rem] px-3 py-3 text-[11px]">
                                        <span class="block font-semibold text-slate-900 dark:text-white">{{ $r->control_availability ?? 'Ada (Formal)' }}</span>
                                        <span class="block text-slate-600 dark:text-slate-300">{{ $r->control_adequacy ?? 'Memadai' }}</span>
                                        <span class="mt-0.5 inline-block rounded bg-slate-100 px-1.5 py-0.5 font-mono font-semibold text-slate-800 dark:bg-slate-800 dark:text-slate-200">
                                            {{ $execPct === 0 ? 'Belum Dijalankan (0%)' : 'Dijalankan (' . $execPct . '%)' }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-3">
                                        <span class="inline-block rounded border border-slate-400/60 px-2 py-0.5 font-mono font-bold" style="background-color:{{ $resBg }};color:{{ $resFg }}">
                                            {{ $resCode }} {{ $r->residual_score }} · {{ $resLvl }}
                                        </span>
                                        @if ($r->residual_skipped)
                                            <span class="mt-1 block text-[10px] font-semibold text-teal-800 dark:text-teal-300">Auto-Skip (Hijau/Kuning)</span>
                                        @else
                                            <span class="mt-1 block text-[11px] font-semibold {{ $outsideAppetite ? 'text-rose-700 dark:text-rose-400' : 'text-teal-800 dark:text-teal-300' }}">
                                                {{ $outsideAppetite ? 'Luar Appetite' : 'Dalam Appetite' }}
                                            </span>
                                        @endif
                                    </td>

                                    <td class="min-w-[13rem] px-3 py-3">
                                        <span class="font-bold text-slate-900 dark:text-white">{{ Risk::normalizeOption($r->option) }}</span>
                                        @if ($r->mitigationActions->isNotEmpty())
                                            <ol class="mt-1 list-inside list-decimal space-y-0.5 text-[11px] text-slate-700 dark:text-slate-300">
                                                @foreach ($r->mitigationActions as $ma)
                                                    <li>{{ \Illuminate\Support\Str::limit($ma->description, 55) }}</li>
                                                @endforeach
                                            </ol>
                                        @elseif ($r->action)
                                            <p class="mt-0.5 text-[11px] text-slate-700 dark:text-slate-300">{{ \Illuminate\Support\Str::limit($r->action, 65) }}</p>
                                        @endif
                                        <p class="mt-1 text-[11px] font-medium text-slate-600 dark:text-slate-400">PIC: {{ $r->pic ?: '-' }}</p>
                                        <p class="text-[10px] text-slate-500 dark:text-slate-400">Frekuensi: {{ $r->monitoring_frequency ?: 'Triwulan' }}</p>
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-3">
                                        <span class="inline-block rounded border border-slate-400/60 px-2 py-0.5 font-mono font-bold" style="background-color:{{ $tarBg }};color:{{ $tarFg }}">
                                            {{ $r->target_score }} {{ $tarLvl }}
                                        </span>
                                        <span class="mt-1 block font-mono text-[11px] text-slate-600 dark:text-slate-400">L={{ $r->target_likelihood }} x I={{ $r->target_impact }}</span>
                                    </td>

                                    <td class="min-w-[10rem] px-3 py-3">
                                        <span class="inline-flex rounded border border-slate-300 bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                            {{ $r->status ?? Risk::STATUS_NOT_STARTED }} ({{ $r->realization_pct ?? 0 }}%)
                                        </span>
                                        @if ($r->due)
                                            <span class="mt-1 block font-mono text-[11px] text-slate-700 dark:text-slate-300">Target: {{ $r->due->format('d/m/Y') }}</span>
                                        @endif
                                        @if ($r->evidence_path || $r->evidence_url)
                                            <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px]">
                                                @if ($r->evidence_path)
                                                    <a href="{{ route('risks.evidence.download', ['risk' => $r, 'view' => 1]) }}" target="_blank" rel="noopener" class="font-semibold text-[#0F766E] underline dark:text-teal-300">Lihat Bukti</a>
                                                    <a href="{{ route('risks.evidence.download', ['risk' => $r]) }}" class="font-semibold text-slate-700 underline dark:text-slate-300">Unduh</a>
                                                @endif
                                                @if ($r->evidence_url)
                                                    <a href="{{ $r->evidence_url }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#0B2D48] underline dark:text-sky-300">Buka Link Bukti</a>
                                                @endif
                                            </div>
                                        @endif
                                    </td>

                                    <td class="min-w-[12rem] px-3 py-3">
                                        <span @class([
                                            'inline-flex rounded border px-2 py-0.5 text-[11px] font-bold',
                                            'border-slate-400 bg-slate-100 text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100' => $r->isDraft(),
                                            'border-amber-300 bg-amber-50 text-amber-950 dark:border-amber-700 dark:bg-amber-950/60 dark:text-amber-200' => in_array($r->review_status, [Risk::REVIEW_UNREVIEWED, Risk::REVIEW_PENDING], true),
                                            'border-rose-300 bg-rose-50 text-rose-950 dark:border-rose-700 dark:bg-rose-950/60 dark:text-rose-200' => in_array($r->review_status, [Risk::REVIEW_REVISION, Risk::REVIEW_REJECTED], true),
                                            'border-teal-300 bg-teal-50 text-teal-950 dark:border-teal-700 dark:bg-teal-950/60 dark:text-teal-200' => $r->review_status === Risk::REVIEW_APPROVED,
                                        ])>{{ $r->isDraft() ? 'Draf (Belum Dikirim)' : $r->review_status }}</span>
                                        @if ($r->submitted_at && ! $r->isDraft())
                                            <span class="mt-1 block font-mono text-[10px] text-slate-500 dark:text-slate-400">Dikirim: {{ $r->submitted_at->format('d/m/Y H:i') }}</span>
                                        @endif
                                        @if ($persistentAdminNote)
                                            <p class="mt-1 max-w-[14rem] rounded border border-slate-200 bg-slate-50 px-2 py-1 text-[11px] text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                                <strong>Catatan Admin:</strong> {{ $persistentAdminNote }}
                                            </p>
                                        @endif
                                        @if ($latestUnitDiffLog)
                                            <details class="mt-1.5">
                                                <summary class="text-[11px] font-semibold text-[#0F766E] underline dark:text-teal-300">
                                                    Elemen baru direvisi ({{ count($latestUnitDiffLog->changed_fields) }})
                                                </summary>
                                                <ul class="mt-1 space-y-1 rounded border border-teal-200 bg-teal-50/70 p-2 text-[10px] text-slate-800 dark:border-teal-800 dark:bg-teal-950/40 dark:text-slate-200">
                                                    @foreach ($latestUnitDiffLog->changed_fields as $chg)
                                                        <li>
                                                            <strong>{{ $chg['label'] ?? $chg['field'] }}:</strong>
                                                            <span class="line-through opacity-75">{{ \Illuminate\Support\Str::limit($chg['before'] ?? '-', 40) }}</span>
                                                            &rarr;
                                                            <span class="font-bold text-[#0F766E] dark:text-teal-300">{{ \Illuminate\Support\Str::limit($chg['after'] ?? '-', 45) }}</span>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </details>
                                        @endif
                                    </td>

                                    @if ($isAdmin)
                                        <td class="px-3 py-3">
                                            @if ($r->review_status !== Risk::REVIEW_APPROVED)
                                                <details class="min-w-[14rem]">
                                                    <summary class="inline-flex min-h-[2.75rem] w-full items-center justify-center rounded-md border border-[#0B2D48] bg-white px-3 py-1.5 text-xs font-semibold text-[#0B2D48] hover:bg-slate-50 dark:border-teal-400 dark:bg-slate-800 dark:text-teal-300">
                                                        Tinjau &amp; Sahkan
                                                    </summary>
                                                    <div class="mt-2 space-y-3 rounded-md border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-900">
                                                        @if ($persistentAdminNote)
                                                            <div class="rounded border border-amber-300 bg-amber-50 p-2 text-[11px] text-amber-950 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-100">
                                                                <strong>Riwayat Catatan Koreksi Sebelumnya:</strong> {{ $persistentAdminNote }}
                                                            </div>
                                                        @endif

                                                        <form method="POST" action="{{ route('risks.review', $r) }}" class="space-y-2">
                                                            @csrf
                                                            <input type="hidden" name="review_status" value="{{ Risk::REVIEW_APPROVED }}">
                                                            @if ($outsideAppetite)
                                                                <label class="block text-xs font-semibold text-slate-800 dark:text-slate-200">Justifikasi Luar Appetite <span class="text-rose-700">*</span>
                                                                    <textarea name="review_note" required maxlength="2000" rows="2" class="mt-1 w-full rounded border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100" placeholder="Wajib isi dasar penerimaan risiko luar appetite"></textarea>
                                                                </label>
                                                            @endif
                                                            <button type="submit" class="min-h-[2.75rem] w-full rounded-md bg-[#0F766E] px-3 py-1.5 text-xs font-semibold text-white hover:bg-teal-800">
                                                                Sudah Sesuai
                                                            </button>
                                                        </form>

                                                        <form method="POST" action="{{ route('risks.review', $r) }}" class="space-y-2 border-t border-slate-200 pt-2 dark:border-slate-700">
                                                            @csrf
                                                            <input type="hidden" name="review_status" value="{{ Risk::REVIEW_REVISION }}">
                                                            <label class="block text-xs font-semibold text-slate-800 dark:text-slate-200">Catatan Koreksi Admin <span class="text-rose-700">*</span>
                                                                <textarea name="review_note" required maxlength="2000" rows="2" class="mt-1 w-full rounded border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100" placeholder="Rinci elemen/angka/dokumen yang perlu diperbaiki unit"></textarea>
                                                            </label>
                                                            <button type="submit" class="min-h-[2.5rem] w-full rounded-md bg-amber-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-800">
                                                                Minta Revisi
                                                            </button>
                                                        </form>

                                                        <form method="POST" action="{{ route('risks.review', $r) }}" class="space-y-2 border-t border-slate-200 pt-2 dark:border-slate-700">
                                                            @csrf
                                                            <input type="hidden" name="review_status" value="{{ Risk::REVIEW_REJECTED }}">
                                                            <label class="block text-xs font-semibold text-slate-800 dark:text-slate-200">Alasan Penolakan <span class="text-rose-700">*</span>
                                                                <textarea name="review_note" required maxlength="2000" rows="2" class="mt-1 w-full rounded border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100" placeholder="Jelaskan alasan pengajuan ditolak"></textarea>
                                                            </label>
                                                            <button type="submit" class="min-h-[2.5rem] w-full rounded-md bg-rose-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-800">
                                                                Tolak Pengajuan
                                                            </button>
                                                        </form>
                                                    </div>
                                                </details>
                                            @else
                                                <div class="space-y-1.5 min-w-[12rem]">
                                                    <span class="inline-block text-xs font-bold text-teal-800 dark:text-teal-300">Disahkan Admin</span>
                                                    <details>
                                                        <summary class="inline-flex min-h-[2.25rem] items-center rounded border border-amber-500 bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-950 hover:bg-amber-100 dark:border-amber-600 dark:bg-amber-950/50 dark:text-amber-200">
                                                            Batalkan Validasi / Buka Kunci
                                                        </summary>
                                                        <form method="POST" action="{{ route('risks.unlock', $r) }}" class="mt-2 space-y-2 rounded border border-slate-200 bg-slate-50 p-2.5 dark:border-slate-700 dark:bg-slate-900">
                                                            @csrf
                                                            <textarea name="review_note" rows="2" placeholder="Catatan koreksi pembukaan kunci (tersimpan permanen di Audit Trail)" class="w-full rounded border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100"></textarea>
                                                            <button type="submit" class="min-h-[2.25rem] w-full rounded bg-amber-700 px-2.5 py-1 text-xs font-semibold text-white hover:bg-amber-800">
                                                                Buka Kunci Formulir
                                                            </button>
                                                        </form>
                                                    </details>
                                                </div>
                                            @endif
                                        </td>
                                    @else
                                        <td class="whitespace-nowrap px-3 py-3">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                @if ($selectedPeriod->isOpen() && ! $r->isLockedForUnitEdit())
                                                    <a href="{{ route('risks.edit', $r) }}" class="inline-flex min-h-[2.75rem] items-center rounded border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                                        Ubah
                                                    </a>
                                                    <button type="button"
                                                            @click="deleteModal = { open: true, code: @js($r->code), event: @js(\Illuminate\Support\Str::limit($r->event, 140)), url: @js(route('risks.destroy', $r)) }"
                                                            class="inline-flex min-h-[2.75rem] items-center rounded border border-rose-300 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-800 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
                                                        Hapus
                                                    </button>
                                                @else
                                                    <span class="text-[11px] font-semibold text-slate-600 dark:text-slate-400">
                                                        {{ ! $selectedPeriod->isOpen() ? 'Terkunci (Arsip)' : ($r->review_status === Risk::REVIEW_APPROVED ? 'Terkunci (Disetujui)' : 'Terkunci (Terkirim)') }}
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="px-5 py-10 text-center text-sm text-slate-600 dark:text-slate-300">
                                        Belum terdapat entri risiko yang tercatat pada Buku Unit periode {{ $selectedPeriod->year }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        {{-- ===================================================================================== --}}
        {{-- PANEL 2: MONITORING & EVALUASI (GANTT 12 BULAN TANPA KOLOM STATUS AKTUAL REDUNDAN)    --}}
        {{-- ===================================================================================== --}}
        <div x-show="mainTab === 'monitoring'" x-cloak class="space-y-6">
            <section class="rounded-lg border border-slate-300 bg-white p-5 dark:border-slate-800 dark:bg-[#111B27] sm:p-6" aria-labelledby="gantt-heading">
                <div class="flex flex-col gap-2 border-b border-slate-200 pb-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <span class="font-mono text-xs font-bold uppercase text-[#0F766E] dark:text-teal-400">Tahap 6 · Matriks Jadwal Kerja &amp; Realisasi (Model RAB B1 s/d B12)</span>
                        <h2 id="gantt-heading" class="mt-0.5 text-lg font-bold text-slate-950 dark:text-white">
                            Monitoring &amp; Evaluasi Pelaksanaan Mitigasi Periode {{ $selectedPeriod->year }}
                        </h2>
                        <p class="text-xs text-slate-600 dark:text-slate-300">
                            Centang bulan realisasi aktual (B1 s/d B12), unggah dokumen pendukung (Evidence), dan perbarui <strong>Status Keseluruhan Risiko</strong> di bawah setiap kartu risiko.
                        </p>
                    </div>
                </div>

                @forelse ($risks as $r)
                    @php
                        $actionList = $r->mitigationActions->isNotEmpty()
                            ? $r->mitigationActions
                            : collect();
                        $defaultMonths = Risk::computeTargetMonths($r->start_date?->format('Y-m-d'), $r->due?->format('Y-m-d'));
                        $editableMon = ! $isAdmin && ($canEditMonitoring || $canEditPlanning || ($selectedPeriod->isOpen() && $r->is_unlocked && ! $r->isLockedByApproval()));
                    @endphp
                    <article class="mt-5 rounded-lg border border-slate-300 bg-slate-50/50 p-4 dark:border-slate-700 dark:bg-[#162232]">
                        <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-200 pb-3 dark:border-slate-700">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded bg-[#0B2D48] px-2 py-0.5 font-mono text-xs font-bold text-white dark:bg-teal-700">{{ $r->code }}</span>
                                    <span class="text-xs font-bold text-slate-800 dark:text-slate-200">{{ $r->riskUnit?->name ?? '-' }}</span>
                                    <span class="text-xs text-slate-600 dark:text-slate-400">· {{ $r->category_name }}</span>
                                </div>
                                <h3 class="mt-1 text-sm font-bold text-slate-950 dark:text-white">{{ $r->event }}</h3>
                                <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-300">
                                    Target: <span class="font-mono font-semibold">{{ $r->start_date?->format('d/m/Y') ?? '-' }} s/d {{ $r->due?->format('d/m/Y') ?? '-' }}</span>
                                    · Media: <strong>{{ $r->monitoring_media ?: '-' }}</strong> ({{ $r->monitoring_frequency ?: 'Triwulan' }})
                                    · PIC: <strong>{{ $r->pic ?: $r->owner }}</strong>
                                </p>
                            </div>
                            <span class="rounded border border-slate-300 bg-white px-2.5 py-1 text-xs font-bold text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-white">
                                {{ $r->status ?? Risk::STATUS_NOT_STARTED }} ({{ $r->realization_pct ?? 0 }}%)
                            </span>
                        </div>

                        <form method="POST"
                              action="{{ route('risks.monitoring.update', $r) }}"
                              enctype="multipart/form-data"
                              x-data="monitoringForm({ initialError: @js((int) session('error_risk_id') === (int) $r->id && $errors->any() ? $errors->first() : '') })"
                              @submit="validateBeforeSubmit($event)"
                              class="mt-3 space-y-4">
                            @csrf
                            <template x-if="errorMsg">
                                <div role="alert" class="rounded-md border border-rose-400 bg-rose-50 px-3.5 py-2.5 text-xs font-semibold text-rose-950 dark:border-rose-700 dark:bg-rose-950/50 dark:text-rose-100" x-text="'Periksa kembali isian formulir: ' + errorMsg"></div>
                            </template>
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-[62rem] border-collapse text-xs">
                                    <thead>
                                        <tr class="text-center text-[11px] font-bold text-slate-900 dark:text-white">
                                            <th rowspan="2" class="w-64 border border-slate-300 bg-slate-100 px-3 py-2 text-left dark:border-slate-700 dark:bg-slate-800">
                                                <span>Rincian Tindakan Mitigasi</span>
                                                <span class="mt-0.5 block font-normal text-[10px] text-slate-600 dark:text-slate-300">Hanya baca di tab ini · ubah teks lewat menu Ubah pada Tab I</span>
                                            </th>
                                            <th colspan="3" class="border border-slate-300 bg-teal-100/90 px-2 py-1.5 text-teal-950 dark:border-slate-700 dark:bg-teal-950/70 dark:text-teal-200">Triwulan 1</th>
                                            <th colspan="3" class="border border-slate-300 bg-sky-100/90 px-2 py-1.5 text-sky-950 dark:border-slate-700 dark:bg-sky-950/70 dark:text-sky-200">Triwulan 2</th>
                                            <th colspan="3" class="border border-slate-300 bg-amber-100/90 px-2 py-1.5 text-amber-950 dark:border-slate-700 dark:bg-amber-950/70 dark:text-amber-200">Triwulan 3</th>
                                            <th colspan="3" class="border border-slate-300 bg-emerald-100/90 px-2 py-1.5 text-emerald-950 dark:border-slate-700 dark:bg-emerald-950/70 dark:text-emerald-200">Triwulan 4</th>
                                            <th rowspan="2" class="w-56 border border-slate-300 bg-slate-100 px-2.5 py-2 text-left dark:border-slate-700 dark:bg-slate-800">Bukti Dokumen (Evidence)</th>
                                        </tr>
                                        <tr class="text-center font-mono text-[10px] font-bold">
                                            @foreach (Risk::MONTHS as $mNum => $mMeta)
                                                @php
                                                    $qBg = match ($mMeta['quarter']) {
                                                        1 => 'bg-teal-50 text-teal-950 dark:bg-teal-950/40 dark:text-teal-200',
                                                        2 => 'bg-sky-50 text-sky-950 dark:bg-sky-950/40 dark:text-sky-200',
                                                        3 => 'bg-amber-50 text-amber-950 dark:bg-amber-950/40 dark:text-amber-200',
                                                        default => 'bg-emerald-50 text-emerald-950 dark:bg-emerald-950/40 dark:text-emerald-200',
                                                    };
                                                @endphp
                                                <th class="border border-slate-300 px-1.5 py-1 dark:border-slate-700 {{ $qBg }}">
                                                    <div>{{ $mMeta['short'] }}</div>
                                                    <div class="font-sans font-normal opacity-80">{{ $mMeta['name'] }}</div>
                                                </th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($actionList as $aIdx => $act)
                                            @php
                                                $targetM = array_map('intval', (array) ($act->target_months ?? $defaultMonths));
                                                $actualM = array_map('intval', (array) ($act->actual_months ?? []));
                                            @endphp
                                            <tr class="bg-white dark:bg-[#111B27]">
                                                <td class="border border-slate-300 px-3 py-2.5 align-top dark:border-slate-700">
                                                    <input type="hidden" name="actions[{{ $aIdx }}][id]" value="{{ $act->id }}">
                                                    <span class="font-mono text-[11px] font-bold text-[#0F766E] dark:text-teal-400">Butir {{ $aIdx + 1 }}</span>
                                                    <p class="mt-0.5 font-medium text-slate-900 dark:text-white">{{ $act->description }}</p>
                                                </td>

                                                @foreach (range(1, 12) as $m)
                                                    @php
                                                        $isPlanned = in_array($m, $targetM, true);
                                                        $isRealized = in_array($m, $actualM, true);
                                                        $qTint = match (Risk::MONTHS[$m]['quarter']) {
                                                            1 => 'bg-teal-50/40 dark:bg-teal-950/15',
                                                            2 => 'bg-sky-50/40 dark:bg-sky-950/15',
                                                            3 => 'bg-amber-50/40 dark:bg-amber-950/15',
                                                            default => 'bg-emerald-50/40 dark:bg-emerald-950/15',
                                                        };
                                                    @endphp
                                                    <td class="border border-slate-300 p-1 text-center align-middle dark:border-slate-700 {{ $qTint }}">
                                                        <div class="flex flex-col items-center justify-center gap-1 py-1 {{ $isPlanned ? 'rounded border-2 border-[#084B66] bg-[#084B66]/10 dark:border-teal-400 dark:bg-teal-400/15' : '' }}"
                                                             title="{{ $isPlanned ? 'Jadwal Target Bulan ' . $m : 'Di luar target awal' }}">
                                                            @if ($isPlanned)
                                                                <span class="font-mono text-[9px] font-bold uppercase text-[#084B66] dark:text-teal-300">Target</span>
                                                            @endif
                                                            <input type="checkbox"
                                                                   name="actions[{{ $aIdx }}][actual_months][]"
                                                                   value="{{ $m }}"
                                                                   @checked($isRealized)
                                                                   @disabled(! $editableMon)
                                                                   aria-label="Realisasi bulan {{ $m }} untuk tindakan {{ $aIdx + 1 }}"
                                                                   class="h-4 w-4 rounded border-slate-400 text-[#0F766E] focus:ring-[#0F766E]">
                                                        </div>
                                                    </td>
                                                @endforeach

                                                <td class="border border-slate-300 p-2 align-top dark:border-slate-700">
                                                    @if ($act->evidence_path)
                                                        <p class="truncate max-w-[12rem] text-[11px] font-semibold text-slate-900 dark:text-white">{{ $act->evidence_original_name ?: basename($act->evidence_path) }}</p>
                                                        <div class="mb-1 flex items-center gap-2 text-[11px]">
                                                            <a href="{{ route('risks.evidence.download', ['risk' => $r, 'action' => $act, 'view' => 1]) }}" target="_blank" rel="noopener" class="font-semibold text-[#0F766E] underline dark:text-teal-300">Lihat</a>
                                                            <a href="{{ route('risks.evidence.download', ['risk' => $r, 'action' => $act]) }}" class="font-semibold text-slate-700 underline dark:text-slate-300">Unduh</a>
                                                        </div>
                                                    @endif
                                                    @if ($act->evidence_url)
                                                        <div class="mb-1 text-[11px]">
                                                            <a href="{{ $act->evidence_url }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#0B2D48] underline dark:text-sky-300">Buka Link Bukti</a>
                                                        </div>
                                                    @endif
                                                    @if (! $act->evidence_path && ! $act->evidence_url)
                                                        <span class="mb-1 block text-[11px] text-slate-500">Belum ada berkas / link</span>
                                                    @endif
                                                    @if ($editableMon)
                                                        <input type="file" name="actions[{{ $aIdx }}][evidence_file]" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" @change="checkFile($event)" aria-label="Unggah bukti tindakan {{ $aIdx + 1 }}" class="block w-full text-[10px] text-slate-700 dark:text-slate-300">
                                                        <p class="mt-0.5 text-[10px] text-slate-600 dark:text-slate-400">PDF/DOC/XLS/JPG/PNG · Maks. 2 MB</p>
                                                        <input type="url" name="actions[{{ $aIdx }}][evidence_url]" value="{{ $act->evidence_url }}" @blur="checkUrl($event)" maxlength="1000" placeholder="Atau link (https://...)" aria-label="Tautan bukti tindakan {{ $aIdx + 1 }}" class="mt-1.5 block min-h-[2rem] w-full rounded border-slate-300 bg-white px-2 py-1 text-[10px] text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr class="bg-white dark:bg-[#111B27]">
                                                <td colspan="14" class="border border-slate-300 px-4 py-3 text-center text-xs text-slate-600 dark:border-slate-700 dark:text-slate-300">
                                                    Strategi Accepting (Pemantauan rutin SOP berjalan tanpa butir proyek mitigasi terpisah).
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <div class="grid gap-3 pt-1 sm:grid-cols-2 lg:grid-cols-5">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 dark:text-slate-200">Status Keseluruhan Risiko</label>
                                    <select name="status" @disabled(! $editableMon) class="mt-1 min-h-[2.5rem] w-full rounded-md border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                        @foreach (Risk::EXECUTION_STATUSES as $st)
                                            <option value="{{ $st }}" @selected(($r->status ?? Risk::STATUS_NOT_STARTED) === $st)>{{ $st }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 dark:text-slate-200">Realisasi Aktual (%)</label>
                                    <input type="number" min="0" max="100" name="realization_pct" value="{{ $r->realization_pct ?? 0 }}" @disabled(! $editableMon) class="mt-1 min-h-[2.5rem] w-full rounded-md border-slate-300 bg-white font-mono text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-800 dark:text-slate-200">Catatan Evaluasi &amp; Bukti Dokumen Umum</label>
                                    <input type="text" name="monitoring_note" value="{{ $r->monitoring_note }}" @disabled(! $editableMon) placeholder="Ringkasan capaian aktual triwulan berjalan" class="mt-1 min-h-[2.5rem] w-full rounded-md border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                    @if ($r->evidence_path || $r->evidence_url)
                                        <div class="mt-1 flex flex-wrap items-center gap-3 text-[11px]">
                                            @if ($r->evidence_path)
                                                <span class="font-semibold text-slate-700 dark:text-slate-300">Berkas Utama: {{ $r->evidence_original_name ?: basename($r->evidence_path) }}</span>
                                                <a href="{{ route('risks.evidence.download', ['risk' => $r, 'view' => 1]) }}" target="_blank" rel="noopener" class="font-semibold text-[#0F766E] underline dark:text-teal-300">Lihat</a>
                                                <a href="{{ route('risks.evidence.download', ['risk' => $r]) }}" class="font-semibold text-slate-800 underline dark:text-slate-200">Unduh</a>
                                            @endif
                                            @if ($r->evidence_url)
                                                <a href="{{ $r->evidence_url }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#0B2D48] underline dark:text-sky-300">Buka Link Utama</a>
                                            @endif
                                        </div>
                                    @endif
                                    @if ($editableMon)
                                        <input type="file" name="evidence_file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" @change="checkFile($event)" class="mt-1 block w-full text-[11px] text-slate-700 dark:text-slate-300">
                                        <p class="mt-1 text-[11px] text-slate-600 dark:text-slate-400">Format: PDF, DOC, DOCX, XLS, XLSX, JPG, PNG · Ukuran maksimal 2 MB.</p>
                                        <input type="url" name="evidence_url" value="{{ $r->evidence_url }}" @blur="checkUrl($event)" maxlength="1000" placeholder="Atau gunakan link dokumen (https://drive.google.com/...)" aria-label="Tautan bukti dokumen utama" class="mt-1.5 min-h-[2.25rem] w-full rounded-md border-slate-300 bg-white text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                    @endif
                                </div>
                                @if ($editableMon)
                                    <div class="flex items-end">
                                        <button type="submit" class="inline-flex min-h-[2.75rem] w-full items-center justify-center rounded-md bg-[#0F766E] px-4 py-2 text-xs font-semibold text-white hover:bg-teal-800">
                                            Simpan Monitoring
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </form>
                    </article>
                @empty
                    <p class="py-10 text-center text-sm text-slate-600 dark:text-slate-300">Belum terdapat entri risiko untuk dimonitor pada periode {{ $selectedPeriod->year }}.</p>
                @endforelse
            </section>
        </div>

        {{-- Modal Konfirmasi Hapus Risiko (Aksesibel, Pengganti confirm() Native) --}}
        <template x-if="deleteModal.open">
            <div role="dialog"
                 aria-modal="true"
                 aria-labelledby="delete-risk-modal-title"
                 class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-[1px] print:hidden"
                 @click.self="deleteModal.open = false">
                <div class="w-full max-w-md rounded-xl border border-slate-300 bg-white p-6 shadow-2xl dark:border-slate-700 dark:bg-[#0F1824]">
                    <h2 id="delete-risk-modal-title" class="text-base font-bold text-slate-950 dark:text-white">
                        Konfirmasi Hapus Entri Risiko
                    </h2>
                    <p class="mt-2 text-xs leading-5 text-slate-700 dark:text-slate-300">
                        Anda yakin ingin menghapus entri risiko <strong class="font-mono text-slate-950 dark:text-white" x-text="deleteModal.code"></strong> secara permanen dari Buku Unit?
                    </p>
                    <p x-show="deleteModal.event" class="mt-2 rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200" x-text="deleteModal.event"></p>
                    <p class="mt-2 text-[11px] text-rose-800 dark:text-rose-300">
                        Tindakan ini menghapus data risiko beserta butir mitigasi dan riwayat monitoringnya.
                    </p>

                    <div class="mt-5 flex flex-wrap justify-end gap-2">
                        <button type="button"
                                @click="deleteModal.open = false"
                                class="inline-flex min-h-[2.75rem] items-center justify-center rounded-md border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                            Batalkan
                        </button>
                        <form method="POST" :action="deleteModal.url">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="inline-flex min-h-[2.75rem] items-center justify-center rounded-md bg-rose-700 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-800">
                                Ya, Hapus Risiko
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </template>

        {{-- Modal Konfirmasi Kirim ke Admin (Pengiriman Massal Draf Unit) --}}
        @if (! $isAdmin && $selectedPeriod->isOpen())
            <template x-if="submitAdminModal">
                <div role="dialog"
                     aria-modal="true"
                     aria-labelledby="submit-admin-modal-title"
                     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-[1px] print:hidden"
                     @click.self="submitAdminModal = false">
                    <div class="w-full max-w-lg rounded-xl border border-slate-300 bg-white p-6 shadow-2xl dark:border-slate-700 dark:bg-[#0F1824]">
                        <h2 id="submit-admin-modal-title" class="text-base font-bold text-slate-950 dark:text-white">
                            Konfirmasi Kirim ke Admin ({{ $draftCount }} Risiko)
                        </h2>
                        <p class="mt-2 text-xs leading-5 text-slate-700 dark:text-slate-300">
                            Anda akan mengirimkan <strong>{{ $draftCount }} entri risiko berstatus Draf</strong> pada periode {{ $selectedPeriod->year }} sekaligus ke antrean Validasi Admin.
                        </p>
                        @if ($draftRisks->isNotEmpty())
                            <ul class="mt-3 max-h-48 space-y-1.5 overflow-y-auto rounded-md border border-slate-200 bg-slate-50 p-3 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                @foreach ($draftRisks as $dr)
                                    <li class="flex items-start gap-2">
                                        <span class="shrink-0 rounded bg-slate-200 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-900 dark:bg-slate-800 dark:text-slate-100">{{ $dr->sk_code ?: $dr->code }}</span>
                                        <span class="min-w-0 flex-1">{{ \Illuminate\Support\Str::limit($dr->event, 85) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        <p class="mt-3 text-[11px] font-medium text-amber-900 dark:text-amber-300">
                            Setelah dikirim, entri risiko terkunci dari perubahan bebas hingga ditinjau atau dikembalikan oleh Admin untuk revisi.
                        </p>

                        <div class="mt-5 flex flex-wrap justify-end gap-2">
                            <button type="button"
                                    @click="submitAdminModal = false"
                                    class="inline-flex min-h-[2.75rem] items-center justify-center rounded-md border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                                Batalkan
                            </button>
                            <form method="POST" action="{{ route('risks.submit-to-admin') }}">
                                @csrf
                                <input type="hidden" name="period_year" value="{{ $selectedPeriod->year }}">
                                <button type="submit"
                                        class="inline-flex min-h-[2.75rem] items-center justify-center rounded-md bg-[#0B2D48] px-4 py-2 text-xs font-semibold text-white hover:bg-[#082136] dark:bg-teal-700 dark:hover:bg-teal-600">
                                    Ya, Kirim {{ $draftCount }} Risiko ke Admin
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </template>
        @endif
    </div>
</x-app-layout>
