<?php

namespace App\Http\Controllers;

use App\Contracts\StrategicObjectiveProvider;
use App\Models\AdminActivityLog;
use App\Models\Announcement;
use App\Models\Risk;
use App\Models\RiskCategory;
use App\Models\RiskHistory;
use App\Models\RiskMitigationAction;
use App\Models\RiskObjective;
use App\Models\RiskPeriod;
use App\Models\RiskUnit;
use App\Models\StoredEvidence;
use App\Models\SystemNotification;
use App\Models\UnlockRequest;
use App\Models\User;
use App\Services\RiskRegisterPdfDocument;
use App\Services\RiskRegisterSpreadsheet;
use App\Support\EvidenceUploadValidator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RiskController extends Controller
{
    public function __construct(private readonly StrategicObjectiveProvider $objectiveProvider)
    {
    }

    public function dashboard(Request $request)
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();
        $periods = RiskPeriod::orderByDesc('year')->get();
        $selectedPeriod = $this->resolveSelectedPeriod($request);

        $risks = Risk::with(['user', 'riskUnit', 'riskCategory', 'riskObjective', 'reviewer', 'mitigationActions'])
            ->where(function (Builder $q) use ($selectedPeriod) {
                $q->where('risk_period_id', $selectedPeriod->id)
                    ->orWhereNull('risk_period_id');
            })
            ->when($isAdmin, fn (Builder $query) => $query->where('review_status', '!=', Risk::REVIEW_DRAFT))
            ->when(! $isAdmin, fn (Builder $query) => $this->scopeQueryToUnitUser($query, $user))
            ->latest()
            ->get();

        $levels = [
            'Rendah' => 0,
            'Moderat' => 0,
            'Tinggi' => 0,
            'Ekstrem' => 0,
        ];
        $inherentLevels = $levels;
        $targetLevels = $levels;

        foreach ($risks as $risk) {
            [$resLevel] = Risk::level($risk->residual_score);
            [$inhLevel] = Risk::level($risk->inherent_score);
            [$tarLevel] = Risk::level($risk->target_score);
            $levels[$resLevel]++;
            $inherentLevels[$inhLevel]++;
            $targetLevels[$tarLevel]++;
        }

        $totalRisks = $risks->count();
        $avgInherent = $totalRisks > 0 ? round($risks->avg(fn (Risk $r) => $r->inherent_score), 1) : 0.0;
        $avgResidual = $totalRisks > 0 ? round($risks->avg(fn (Risk $r) => $r->residual_score), 1) : 0.0;
        $avgTarget = $totalRisks > 0 ? round($risks->avg(fn (Risk $r) => $r->target_score), 1) : 0.0;

        $rankedRisks = $risks->sortByDesc(fn (Risk $risk) => $risk->residual_score)->values();

        $announcements = Announcement::with('riskUnits')
            ->activeForUser($user)
            ->latest()
            ->get();

        $pendingUnlockCount = $isAdmin
            ? UnlockRequest::where('status', UnlockRequest::STATUS_PENDING)->count()
            : 0;

        $freshness = $this->buildDashboardSignature($user, $selectedPeriod);

        return view('dashboard', [
            'allRisks' => $risks,
            'rankedRisks' => $rankedRisks,
            'strategicRisks' => $rankedRisks->take(5),
            'totalRisks' => $totalRisks,
            'completedRisks' => $risks->filter(fn (Risk $r) => $r->isCompletedStatus())->count(),
            'highRisks' => $risks->filter(fn (Risk $risk) => $risk->residual_score > 9)->count(),
            'outsideAppetiteRisks' => $risks->filter(fn (Risk $risk) => Risk::isOutsideAppetite((int) $risk->lr, (int) $risk->ir))->count(),
            'overdueRisks' => $risks->filter(fn (Risk $risk) =>
                (! $risk->isAcceptOption() && $risk->due && $risk->due->lt(today()) && ! $risk->isCompletedStatus())
                || ($risk->next_review_date && $risk->next_review_date->lt(today()))
            )->count(),
            'avgInherent' => $avgInherent,
            'avgResidual' => $avgResidual,
            'avgTarget' => $avgTarget,
            'levels' => $levels,
            'inherentLevels' => $inherentLevels,
            'targetLevels' => $targetLevels,
            'recentRisks' => $risks->take(6),
            'pendingReviewCount' => $isAdmin
                ? Risk::where('risk_period_id', $selectedPeriod->id)->whereIn('review_status', Risk::PENDING_REVIEW_STATUSES)->count()
                : $risks->whereIn('review_status', [Risk::REVIEW_REVISION, Risk::REVIEW_REJECTED])->count(),
            'draftCount' => ! $isAdmin ? $risks->where('review_status', Risk::REVIEW_DRAFT)->count() : 0,
            'pendingUnlockCount' => $pendingUnlockCount,
            'announcements' => $announcements,
            'periods' => $periods,
            'selectedPeriod' => $selectedPeriod,
            'isAdmin' => $isAdmin,
            'dashboardSignature' => $freshness['signature'],
        ]);
    }

    public function dashboardFreshness(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json([
                'authenticated' => false,
                'signature' => null,
                'total_risks' => 0,
            ], 401);
        }

        if ($request->hasSession()) {
            $request->session()->reflash();
        }

        $selectedPeriod = $this->resolveSelectedPeriod($request);
        $freshness = $this->buildDashboardSignature($user, $selectedPeriod);

        return response()->json([
            'authenticated' => true,
            'signature' => $freshness['signature'],
            'total_risks' => $freshness['total_risks'],
            'period_year' => (int) $selectedPeriod->year,
            'checked_at' => now()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') . ' WIB',
        ]);
    }

    /**
     * @return array{signature: string, total_risks: int}
     */
    private function buildDashboardSignature(User $user, RiskPeriod $selectedPeriod): array
    {
        $isAdmin = $user->isAdmin();

        $riskStats = Risk::query()
            ->where(function (Builder $q) use ($selectedPeriod) {
                $q->where('risk_period_id', $selectedPeriod->id)
                    ->orWhereNull('risk_period_id');
            })
            ->when($isAdmin, fn (Builder $query) => $query->where('review_status', '!=', Risk::REVIEW_DRAFT))
            ->when(! $isAdmin, fn (Builder $query) => $this->scopeQueryToUnitUser($query, $user))
            ->selectRaw('COUNT(*) as total_count, COALESCE(MAX(id), 0) as max_id, MAX(updated_at) as max_updated')
            ->selectRaw('COALESCE(SUM(li * ii), 0) as sum_inh, COALESCE(SUM(lr * ir), 0) as sum_res, COALESCE(SUM(COALESCE(lt, lr) * COALESCE(it, ir)), 0) as sum_tgt, COALESCE(SUM(COALESCE(realization_pct, 0)), 0) as sum_real')
            ->selectRaw('SUM(CASE WHEN review_status = ? THEN 1 ELSE 0 END) as cnt_draft', [Risk::REVIEW_DRAFT])
            ->selectRaw('SUM(CASE WHEN review_status = ? THEN 1 ELSE 0 END) as cnt_approved', [Risk::REVIEW_APPROVED])
            ->selectRaw('SUM(CASE WHEN review_status = ? THEN 1 ELSE 0 END) as cnt_revision', [Risk::REVIEW_REVISION])
            ->selectRaw('SUM(CASE WHEN review_status = ? THEN 1 ELSE 0 END) as cnt_rejected', [Risk::REVIEW_REJECTED])
            ->selectRaw('SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as cnt_done', [Risk::STATUS_COMPLETED, 'Selesai'])
            ->first();

        $pendingUnlockCount = $isAdmin
            ? UnlockRequest::where('status', UnlockRequest::STATUS_PENDING)->count()
            : 0;

        $annStats = Announcement::query()
            ->activeForUser($user)
            ->selectRaw('COUNT(*) as total_count, MAX(updated_at) as max_updated')
            ->first();

        $totalRisks = (int) ($riskStats->total_count ?? 0);
        $fingerprint = implode('|', [
            'u:' . $user->id,
            'p:' . $selectedPeriod->id,
            'po:' . ($selectedPeriod->isOpen() ? '1' : '0'),
            'pp:' . ($selectedPeriod->active_phase ?? ''),
            'pq:' . ($selectedPeriod->active_quarter ?? ''),
            'pu:' . (string) $selectedPeriod->updated_at,
            'rc:' . $totalRisks,
            'rm:' . (int) ($riskStats->max_id ?? 0),
            'ru:' . (string) ($riskStats->max_updated ?? ''),
            'ri:' . (int) ($riskStats->sum_inh ?? 0),
            'rr:' . (int) ($riskStats->sum_res ?? 0),
            'rt:' . (int) ($riskStats->sum_tgt ?? 0),
            'rp:' . (int) ($riskStats->sum_real ?? 0),
            'rf:' . (int) ($riskStats->cnt_draft ?? 0),
            'ra:' . (int) ($riskStats->cnt_approved ?? 0),
            'rv:' . (int) ($riskStats->cnt_revision ?? 0),
            'rj:' . (int) ($riskStats->cnt_rejected ?? 0),
            'rd:' . (int) ($riskStats->cnt_done ?? 0),
            'ul:' . $pendingUnlockCount,
            'ac:' . (int) ($annStats->total_count ?? 0),
            'au:' . (string) ($annStats->max_updated ?? ''),
        ]);

        return [
            'signature' => sha1($fingerprint),
            'total_risks' => $totalRisks,
        ];
    }

    public function objectives(Request $request)
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();
        $periods = RiskPeriod::orderByDesc('year')->get();
        $selectedPeriod = $this->resolveSelectedPeriod($request);

        $ssCatalog = $this->objectiveProvider->getStrategicObjectives();
        $selectedSs = RiskObjective::normalizeSsCode($request->query('ss_code'));
        $searchQuery = trim((string) $request->query('q', ''));

        $unitObjectives = $isAdmin
            ? collect()
            : $this->objectiveProvider->getUnitObjectives($user->risk_unit_id, $selectedPeriod->id);

        $usedSkCodes = $isAdmin
            ? []
            : $this->objectiveProvider->getUsedSkCodes($user->risk_unit_id, $selectedPeriod->id);
        $usedLookup = array_flip($usedSkCodes);

        $filteredObjectives = $unitObjectives->filter(function (RiskObjective $obj) use ($selectedSs, $searchQuery): bool {
            if ($selectedSs !== '' && RiskObjective::normalizeSsCode($obj->ss_code) !== $selectedSs) {
                return false;
            }
            if ($searchQuery !== '') {
                $haystack = mb_strtolower(implode(' ', [
                    (string) $obj->ss_code,
                    (string) ($obj->sk_code ?: $obj->code),
                    (string) $obj->name,
                    (string) $obj->strategy,
                    (string) $obj->kpi_indicator,
                    implode(' ', $obj->programOptions()),
                ]));

                return str_contains($haystack, mb_strtolower($searchQuery));
            }

            return true;
        })->values();

        return view('objectives.index', [
            'isAdmin' => $isAdmin,
            'periods' => $periods,
            'selectedPeriod' => $selectedPeriod,
            'unit' => $user->riskUnit,
            'ssCatalog' => $ssCatalog,
            'objectives' => $filteredObjectives,
            'totalObjectives' => $unitObjectives->count(),
            'usedCount' => $unitObjectives->filter(fn (RiskObjective $o) => isset($usedLookup[strtoupper(trim((string) ($o->sk_code ?: $o->code)))]))->count(),
            'usedLookup' => $usedLookup,
            'selectedSs' => $selectedSs,
            'searchQuery' => $searchQuery,
        ]);
    }

    public function index(Request $request)
    {
        return $this->renderRegisterView($request, null);
    }

    public function edit(Request $request, Risk $risk)
    {
        $user = $request->user();
        abort_unless(! $user->isAdmin() && $this->userOwnsRisk($user, $risk), 403);

        if ($risk->isLockedForUnitEdit()) {
            return redirect()
                ->route('risks.index', ['period_year' => $risk->riskPeriod?->year])
                ->withErrors([
                    'period_lock' => 'Risiko ' . $risk->code . ' sudah dikirim ke Admin (' . $risk->review_status . ') dan terkunci hingga ditinjau atau dikembalikan untuk revisi.',
                ]);
        }

        return $this->renderRegisterView($request, $risk);
    }

    private function renderRegisterView(Request $request, ?Risk $editingRisk)
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();
        $periods = RiskPeriod::orderByDesc('year')->get();
        $selectedPeriod = $editingRisk?->riskPeriod ?? $this->resolveSelectedPeriod($request);

        $risks = $this->riskQueryForCurrentUser($request, $selectedPeriod)
            ->orderBy('risk_category_id')
            ->orderBy('category')
            ->latest()
            ->get();

        $units = $isAdmin
            ? User::where('role', User::ROLE_UNIT)->orderBy('name')->get(['id', 'name', 'risk_unit_id'])
            : collect();

        $riskUnits = RiskUnit::where(function (Builder $q) use ($editingRisk, $user) {
            $q->where('is_active', true);
            if ($editingRisk?->risk_unit_id) {
                $q->orWhere('id', $editingRisk->risk_unit_id);
            }
            if ($user->risk_unit_id) {
                $q->orWhere('id', $user->risk_unit_id);
            }
        })->orderBy('name')->get();

        $categories = RiskCategory::where(function (Builder $q) use ($editingRisk) {
            $q->where('is_active', true);
            if ($editingRisk?->risk_category_id) {
                $q->orWhere('id', $editingRisk->risk_category_id);
            }
        })->orderBy('sort_order')->orderBy('code')->get();

        $ssCatalog = $this->objectiveProvider->getStrategicObjectives();
        $ssKpiCatalog = $this->objectiveProvider->getKpiCatalogBySs();
        $usedSkCodes = $isAdmin
            ? []
            : $this->objectiveProvider->getUsedSkCodes($user->risk_unit_id, $selectedPeriod->id, $editingRisk?->id);
        $objectives = $isAdmin
            ? collect()
            : $this->objectiveProvider->getAvailableUnitObjectives(
                $user->risk_unit_id,
                $selectedPeriod->id,
                $editingRisk?->id,
                $editingRisk?->sk_code ?: $editingRisk?->objective_code
            );

        $unitTotalSkBySs = [];
        foreach (array_keys($ssCatalog) as $ssCodeKey) {
            $unitTotalSkBySs[RiskObjective::normalizeSsCode($ssCodeKey)] = 0;
        }
        if (! $isAdmin) {
            foreach ($this->objectiveProvider->getUnitObjectives($user->risk_unit_id, $selectedPeriod->id) as $uObj) {
                $norm = RiskObjective::normalizeSsCode($uObj->ss_code);
                $unitTotalSkBySs[$norm] = ($unitTotalSkBySs[$norm] ?? 0) + 1;
            }
        }

        $draftRisks = ! $isAdmin
            ? Risk::with(['riskCategory', 'riskObjective'])
                ->where(function (Builder $q) use ($selectedPeriod) {
                    $q->where('risk_period_id', $selectedPeriod->id)
                        ->orWhereNull('risk_period_id');
                })
                ->where(fn (Builder $q) => $this->scopeQueryToUnitUser($q, $user))
                ->where('review_status', Risk::REVIEW_DRAFT)
                ->orderBy('id')
                ->get()
            : collect();

        $savedRisks = collect();
        if ($request->session()->has('saved_risk_ids')) {
            $savedIds = (array) $request->session()->get('saved_risk_ids', []);
            $savedRisks = $risks->whereIn('id', $savedIds)->values();
        }

        $unitModel = $user->riskUnit ?? ($editingRisk?->riskUnit ?? $riskUnits->first());
        $unitPositions = $unitModel ? $unitModel->availablePositions() : ['Kepala Bagian', 'Kepala Subbagian', 'Koordinator Program Kerja'];

        $raciUnitOptions = $riskUnits->pluck('name')->unique()->values()->all();
        $raciRoleOptions = array_values(array_unique(array_merge(
            $unitPositions,
            [
                'Rektor ITPLN',
                'Wakil Rektor I (Bidang Akademik)',
                'Wakil Rektor II (Bidang SDM, Keuangan & Umum)',
                'Wakil Rektor III (Bidang Kemahasiswaan & Alumni)',
                'Wakil Rektor IV (Bidang Kerjasama & Usaha)',
                'Unit Kerja Terkait / Admin',
                'Pimpinan Institusi / Rektorat',
            ]
        )));

        $canEditPlanning = ! $isAdmin && (
            $selectedPeriod->canEditPlanning($user->risk_unit_id)
            || ($editingRisk && $selectedPeriod->isOpen() && ! $editingRisk->isLockedForUnitEdit())
        );
        $canEditMonitoring = ! $isAdmin && (
            $selectedPeriod->canEditMonitoring($user->risk_unit_id)
            || ($editingRisk && $selectedPeriod->isOpen() && $editingRisk->is_unlocked && ! $editingRisk->isLockedByApproval())
        );

        $pendingUnlockRequests = ! $isAdmin && $user->risk_unit_id
            ? UnlockRequest::where('risk_period_id', $selectedPeriod->id)
                ->where('risk_unit_id', $user->risk_unit_id)
                ->latest()
                ->limit(5)
                ->get()
            : collect();

        $hasRegisterFilters = $request->filled('q')
            || $request->filled('category')
            || $request->filled('owner_unit_id')
            || $request->filled('unit_id')
            || $request->filled('review_status')
            || $request->filled('appetite')
            || $request->filled('monitoring')
            || ($request->filled('cell_l') && $request->filled('cell_i'));

        $defaultViewTab = $hasRegisterFilters
            ? 'register'
            : ($selectedPeriod->active_phase === RiskPeriod::PHASE_MONITORING ? 'monitoring' : 'register');

        return view('risks.index', [
            'risks' => $risks,
            'savedRisks' => $savedRisks,
            'draftRisks' => $draftRisks,
            'draftCount' => $draftRisks->count(),
            'units' => $units,
            'riskUnits' => $riskUnits,
            'categories' => $categories,
            'ssCatalog' => $ssCatalog,
            'ssKpiCatalog' => $ssKpiCatalog,
            'usedSkCodes' => $usedSkCodes,
            'objectives' => $objectives,
            'unitTotalSkBySs' => $unitTotalSkBySs,
            'raciUnitOptions' => $raciUnitOptions,
            'raciRoleOptions' => $raciRoleOptions,
            'periods' => $periods,
            'selectedPeriod' => $selectedPeriod,
            'lockedUnit' => $user->riskUnit,
            'unitPositions' => $unitPositions,
            'canEditPlanning' => $canEditPlanning,
            'canEditMonitoring' => $canEditMonitoring,
            'pendingUnlockRequests' => $pendingUnlockRequests,
            'selectedUnit' => $isAdmin ? $request->query('unit_id') : null,
            'selectedOwnerUnit' => $isAdmin ? $request->query('owner_unit_id') : null,
            'selectedCategory' => $request->query('category'),
            'selectedReviewStatus' => $request->query('review_status'),
            'selectedAppetite' => $request->query('appetite'),
            'selectedMonitoring' => $request->query('monitoring'),
            'activeViewTab' => $request->query('view_tab', $defaultViewTab),
            'searchQuery' => $request->query('q'),
            'selectedCellL' => $request->query('cell_l'),
            'selectedCellI' => $request->query('cell_i'),
            'selectedMapStage' => $request->query('map_stage', 'residual'),
            'isAdmin' => $isAdmin,
            'editingRisk' => $editingRisk?->loadMissing(['mitigationActions', 'histories.actor']),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless(! $user->isAdmin(), 403);

        $period = $this->resolveSelectedPeriod($request);
        if (! $period->canEditPlanning($user->risk_unit_id)) {
            throw ValidationException::withMessages([
                'period_lock' => 'Sesi pengisian Fase Perencanaan periode ' . $period->year . ' sedang terkunci atau melewati tenggat waktu. Silakan ajukan pembukaan kunci (Request Unlock) kepada Admin.',
            ]);
        }

        $additional = $request->validate([
            'additional_risks' => ['sometimes', 'array', 'max:3'],
            'additional_risks.*' => ['required', 'array'],
        ])['additional_risks'] ?? [];

        $parsedPayloads = [$this->validatedRiskData($request, null, $user, $period)];
        $seenSkCodes = [];
        $primarySk = strtoupper(trim((string) ($parsedPayloads[0][0]['sk_code'] ?? '')));
        if ($primarySk !== '') {
            $seenSkCodes[$primarySk] = true;
        }
        $errors = [];
        foreach ($additional as $index => $payload) {
            try {
                $parsed = $this->validatedRiskData(new Request($payload), null, $user, $period);
                $addSk = strtoupper(trim((string) ($parsed[0]['sk_code'] ?? '')));
                if ($addSk !== '' && isset($seenSkCodes[$addSk])) {
                    $errors["additional_risks.$index.sk_code"] = ['Sasaran Kinerja ' . $addSk . ' tidak boleh dipilih dua kali dalam periode yang sama.'];
                } else {
                    if ($addSk !== '') {
                        $seenSkCodes[$addSk] = true;
                    }
                    $parsedPayloads[] = $parsed;
                }
            } catch (ValidationException $exception) {
                foreach ($exception->errors() as $field => $messages) {
                    $errors["additional_risks.$index.$field"] = $messages;
                }
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        [$codes, $ids] = DB::transaction(function () use ($parsedPayloads, $request, $user, $period): array {
            $codes = [];
            $ids = [];
            foreach ($parsedPayloads as $idx => [$riskAttributes, $actionRows]) {
                $riskAttributes['user_id'] = $user->id;
                $riskAttributes['risk_period_id'] = $period->id;
                $riskAttributes['code'] = Risk::nextCode(
                    (int) ($riskAttributes['risk_category_id'] ?: $riskAttributes['category']),
                    (int) $riskAttributes['risk_unit_id'],
                    $period->year
                );
                $riskAttributes['review_status'] = Risk::REVIEW_DRAFT;
                $riskAttributes['submitted_at'] = null;
                $created = Risk::create($riskAttributes);

                if ($idx === 0 && $request->hasFile('evidence_file')) {
                    $file = $request->file('evidence_file');
                    $created->evidence_path = StoredEvidence::storeUploadedFile(
                        $file,
                        'evidences/' . $created->id,
                        config('filesystems.evidence_disk', 'public')
                    );
                    $created->evidence_original_name = $file->getClientOriginalName();
                    $created->save();
                }

                $this->syncMitigationActions($created, $actionRows);

                RiskHistory::create([
                    'risk_id' => $created->id,
                    'risk_unit_id' => $created->risk_unit_id,
                    'actor_id' => $user->id,
                    'actor_role' => 'unit',
                    'action' => RiskHistory::ACTION_DRAFT_SAVED,
                    'review_status' => Risk::REVIEW_DRAFT,
                    'note' => 'Risiko disimpan sebagai draf di Buku Unit untuk sasaran ' . ($created->sk_code ?: $created->objective_code) . ' (belum dikirim ke Admin).',
                    'changed_fields' => [],
                ]);

                $codes[] = $created->code;
                $ids[] = $created->id;
            }

            return [$codes, $ids];
        });

        $summary = count($codes) > 1
            ? count($codes) . ' risiko (' . implode(', ', $codes) . ') berhasil disimpan sebagai draf di Buku Unit. Tekan "Kirim ke Admin" bila seluruh risiko sudah siap divalidasi.'
            : 'Risiko ' . $codes[0] . ' berhasil disimpan sebagai draf di Buku Unit. Tekan "Kirim ke Admin" bila seluruh risiko sudah siap divalidasi.';

        return redirect()->route('risks.index', ['period_year' => $period->year])
            ->with('ok', $summary)
            ->with('saved_risk_ids', $ids);
    }

    public function update(Request $request, Risk $risk)
    {
        $user = $request->user();
        abort_unless(! $user->isAdmin() && $this->userOwnsRisk($user, $risk), 403);

        $period = $risk->riskPeriod ?? RiskPeriod::current();
        $allowedByStatusOrUnlock = $period->isOpen() && ! $risk->isLockedForUnitEdit();

        if (! $period->canEditPlanning($user->risk_unit_id) && ! $allowedByStatusOrUnlock) {
            throw ValidationException::withMessages([
                'period_lock' => 'Data Tahap 1 s/d 5 berstatus terkunci (read-only) pada fase atau periode ini. Ajukan pembukaan kunci ke Admin bila memerlukan koreksi.',
            ]);
        }

        if ($risk->isLockedForUnitEdit()) {
            throw ValidationException::withMessages([
                'period_lock' => 'Risiko ' . $risk->code . ' sudah dikirim ke Admin (' . $risk->review_status . ') dan terkunci hingga ditinjau atau dikembalikan untuk revisi.',
            ]);
        }

        $beforeSnapshot = $risk->toArray();
        $beforeActions = $risk->mitigationActions()->orderBy('sort_order')->pluck('description')->values()->all();
        $priorAdminNote = $risk->last_admin_note ?: $risk->review_note;

        [$riskAttributes, $actionRows] = $this->validatedRiskData($request, $risk, $user, $period);

        DB::transaction(function () use ($request, $risk, $riskAttributes, $actionRows, $beforeSnapshot, $beforeActions, $priorAdminNote, $user): void {
            $risk->fill($riskAttributes);

            if ($request->hasFile('evidence_file')) {
                $file = $request->file('evidence_file');
                $oldPath = $risk->evidence_path;
                $risk->evidence_path = StoredEvidence::storeUploadedFile(
                    $file,
                    'evidences/' . $risk->id,
                    config('filesystems.evidence_disk', 'public')
                );
                $risk->evidence_original_name = $file->getClientOriginalName();
                if ($oldPath && $oldPath !== $risk->evidence_path) {
                    StoredEvidence::removeByPath($oldPath);
                }
            }

            if ($priorAdminNote) {
                $risk->last_admin_note = $priorAdminNote;
            }
            $risk->review_status = Risk::REVIEW_DRAFT;
            $risk->submitted_at = null;
            $risk->review_note = null;
            $risk->reviewed_by = null;
            $risk->reviewed_at = null;
            $risk->is_unlocked = false;
            $risk->unlocked_until = null;
            $risk->save();

            $this->syncMitigationActions($risk, $actionRows);

            $diff = RiskHistory::buildDiff($beforeSnapshot, $risk->fresh()->toArray());
            $afterActions = $risk->mitigationActions()->orderBy('sort_order')->pluck('description')->values()->all();
            if ($beforeActions !== $afterActions) {
                $diff[] = [
                    'field' => 'mitigation_actions',
                    'label' => '14B. Rincian Butir Tindakan Mitigasi',
                    'before' => $beforeActions !== [] ? implode(' | ', $beforeActions) : '(Kosong)',
                    'after' => $afterActions !== [] ? implode(' | ', $afterActions) : '(Kosong)',
                ];
            }
            RiskHistory::create([
                'risk_id' => $risk->id,
                'risk_unit_id' => $risk->risk_unit_id,
                'actor_id' => $user->id,
                'actor_role' => 'unit',
                'action' => RiskHistory::ACTION_DRAFT_SAVED,
                'review_status' => Risk::REVIEW_DRAFT,
                'note' => count($diff) > 0
                    ? 'Perubahan draf disimpan di Buku Unit (' . count($diff) . ' elemen diperbarui, belum dikirim ke Admin).'
                    : 'Draf risiko diperbarui di Buku Unit (belum dikirim ke Admin).',
                'changed_fields' => $diff,
            ]);
        });

        return redirect()->route('risks.index', ['period_year' => $period->year])
            ->with('ok', 'Perubahan risiko ' . $risk->code . ' berhasil disimpan sebagai draf di Buku Unit. Tekan "Kirim ke Admin" bila sudah siap divalidasi.')
            ->with('saved_risk_ids', [$risk->id]);
    }

    public function submitToAdmin(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(! $user->isAdmin(), 403);

        $period = $this->resolveSelectedPeriod($request);
        if (! $period->isOpen()) {
            return redirect()->route('risks.index', ['period_year' => $period->year])
                ->withErrors(['period_lock' => 'Periode ' . $period->year . ' berstatus Arsip/Terkunci sehingga draf tidak dapat dikirim ke Admin.']);
        }

        [$codes, $firstRisk] = DB::transaction(function () use ($user, $period): array {
            $drafts = Risk::query()
                ->where(function (Builder $q) use ($period) {
                    $q->where('risk_period_id', $period->id)
                        ->orWhereNull('risk_period_id');
                })
                ->where(fn (Builder $q) => $this->scopeQueryToUnitUser($q, $user))
                ->where('review_status', Risk::REVIEW_DRAFT)
                ->orderBy('id')
                ->get();

            if ($drafts->isEmpty()) {
                return [[], null];
            }

            $codes = [];
            $first = null;
            $now = now();

            foreach ($drafts as $draft) {
                $wasRevision = filled($draft->last_admin_note)
                    || $draft->histories()
                        ->whereIn('action', [
                            RiskHistory::ACTION_REVISION_REQUESTED,
                            RiskHistory::ACTION_REJECTED,
                            RiskHistory::ACTION_UNLOCKED,
                        ])
                        ->exists();

                $draft->review_status = Risk::REVIEW_PENDING;
                $draft->submitted_at = $now;
                $draft->review_note = null;
                $draft->reviewed_by = null;
                $draft->reviewed_at = null;
                $draft->is_unlocked = false;
                $draft->unlocked_until = null;
                $draft->save();

                RiskHistory::create([
                    'risk_id' => $draft->id,
                    'risk_unit_id' => $draft->risk_unit_id,
                    'actor_id' => $user->id,
                    'actor_role' => 'unit',
                    'action' => $wasRevision ? RiskHistory::ACTION_REVISED_BY_UNIT : RiskHistory::ACTION_SUBMITTED,
                    'review_status' => Risk::REVIEW_PENDING,
                    'note' => $wasRevision
                        ? 'Unit mengirim ulang hasil revisi ke Validasi Admin.'
                        : 'Unit mengirim draf risiko ke Validasi Admin untuk sasaran ' . ($draft->sk_code ?: $draft->objective_code) . '.',
                    'changed_fields' => [],
                ]);

                SystemNotification::resolveUnitActionsForRisk($draft->id);

                $codes[] = $draft->code;
                $first ??= $draft;
            }

            return [$codes, $first];
        });

        if ($codes === []) {
            return redirect()->route('risks.index', ['period_year' => $period->year])
                ->withErrors(['submit_admin' => 'Tidak ada risiko berstatus Draf untuk dikirim. Seluruh risiko unit Anda sudah terkirim atau belum ada draf tersimpan.']);
        }

        $unitName = $user->riskUnit?->name ?? $firstRisk?->riskUnit?->name ?? $user->name;
        SystemNotification::create([
            'for_admin' => true,
            'sender_id' => $user->id,
            'risk_id' => $firstRisk?->id,
            'type' => 'submission',
            'requires_action' => true,
            'title' => 'Pengajuan Risk Register Masuk: ' . $unitName,
            'message' => sprintf(
                'Unit %s mengirimkan %d entri risiko (%s) pada periode %d (%s WIB) untuk divalidasi.',
                $unitName,
                count($codes),
                implode(', ', $codes),
                $period->year,
                now()->format('d/m/Y H:i')
            ),
            'action_url' => route('risks.index', ['period_year' => $period->year, 'owner_unit_id' => $firstRisk?->risk_unit_id]),
        ]);

        return redirect()->route('risks.index', ['period_year' => $period->year])
            ->with('ok', sprintf('%d risiko (%s) berhasil dikirim ke Admin untuk divalidasi.', count($codes), implode(', ', $codes)));
    }

    public function updateMonitoring(Request $request, Risk $risk): RedirectResponse
    {
        $user = $request->user();
        abort_unless(! $user->isAdmin() && $this->userOwnsRisk($user, $risk), 403);

        $period = $risk->riskPeriod ?? RiskPeriod::current();
        $canMonitor = $period->canEditMonitoring($user->risk_unit_id)
            || ($period->isOpen() && $risk->is_unlocked && ! $risk->isLockedByApproval())
            || ($period->isOpen() && $period->canEditPlanning($user->risk_unit_id));

        if (! $canMonitor) {
            return redirect()->route('risks.index', [
                'period_year' => $period->year,
                'view_tab' => 'monitoring',
            ])->withErrors([
                'period_lock' => 'Sesi pengisian Monitoring sedang terkunci atau melewati batas waktu. Ajukan pembukaan kunci (Request Unlock) kepada Admin.',
            ])->with('error_context', 'monitoring')
                ->with('error_risk_id', $risk->id);
        }

        $fromDocuments = $request->input('source_page') === 'documents';

        $monPayload = $request->all();
        $monPayload['next_review_date'] = $this->normalizeDateInput($monPayload['next_review_date'] ?? null);
        $monPayload['approved_at'] = $this->normalizeDateInput($monPayload['approved_at'] ?? null);

        $monValidator = Validator::make($monPayload, [
            'status' => ['required', Rule::in(Risk::EXECUTION_STATUSES)],
            'realization_pct' => ['required', 'integer', 'between:0,100'],
            'next_review_date' => ['nullable', 'date'],
            'monitoring_note' => ['nullable', 'string', 'max:2000'],
            'approved_by_name' => ['nullable', 'string', 'max:255'],
            'approved_at' => ['nullable', 'date'],
            'evidence_label' => ['nullable', 'string', 'max:255'],
            'evidence_url' => ['nullable', 'string', 'max:1000'],
            'actions' => ['nullable', 'array'],
            'actions.*.id' => ['nullable', 'integer'],
            'actions.*.actual_months' => ['nullable', 'array'],
            'actions.*.actual_months.*' => ['integer', 'between:1,12'],
            'actions.*.realization_pct' => ['nullable', 'integer', 'between:0,100'],
            'actions.*.monitoring_note' => ['nullable', 'string', 'max:1000'],
            'actions.*.evidence_url' => ['nullable', 'string', 'max:1000'],
        ]);

        $validatedMainUrl = null;
        $validatedActionUrls = [];

        $monValidator->after(function ($v) use ($request, $fromDocuments, &$validatedMainUrl, &$validatedActionUrls): void {
            $mainErr = EvidenceUploadValidator::validateFromRequest($request, 'evidence_file');
            if ($mainErr !== null) {
                $v->errors()->add('evidence_file', $mainErr);
            }

            $mainUrlCheck = EvidenceUploadValidator::validateUrl($request->input('evidence_url'));
            if ($mainUrlCheck['error'] !== null) {
                $v->errors()->add('evidence_url', $mainUrlCheck['error']);
            } else {
                $validatedMainUrl = $mainUrlCheck['url'];
            }

            if ($fromDocuments && ! $request->hasFile('evidence_file') && $validatedMainUrl === null && $mainErr === null && $mainUrlCheck['error'] === null) {
                $v->errors()->add('evidence_file', 'Pilih berkas bukti dokumen (maksimal 2 MB) atau masukkan tautan dokumen (URL) terlebih dahulu.');
            }

            $actionIndexes = array_unique(array_merge(
                array_keys((array) $request->input('actions', [])),
                array_keys((array) $request->file('actions', []))
            ));
            foreach ($actionIndexes as $idx) {
                $actErr = EvidenceUploadValidator::validateFromRequest($request, "actions.$idx.evidence_file");
                if ($actErr !== null) {
                    $v->errors()->add("actions.$idx.evidence_file", $actErr);
                }

                $actUrlCheck = EvidenceUploadValidator::validateUrl($request->input("actions.$idx.evidence_url"));
                if ($actUrlCheck['error'] !== null) {
                    $v->errors()->add("actions.$idx.evidence_url", $actUrlCheck['error']);
                } else {
                    $validatedActionUrls[$idx] = $actUrlCheck['url'];
                }
            }
        });

        if ($monValidator->fails()) {
            if ($fromDocuments) {
                return redirect()->route('documents.index', ['period_year' => $period->year])
                    ->withErrors($monValidator)
                    ->withInput();
            }

            return redirect()->route('risks.index', [
                'period_year' => $period->year,
                'view_tab' => 'monitoring',
            ])
                ->withErrors($monValidator)
                ->with('error_context', 'monitoring')
                ->with('error_risk_id', $risk->id);
        }

        $validated = $monValidator->validated();

        $beforeSnapshot = $risk->toArray();
        $uploadedActionDocs = [];
        $linkUpdated = false;

        DB::transaction(function () use ($request, $risk, $validated, $beforeSnapshot, $user, $validatedMainUrl, $validatedActionUrls, $fromDocuments, &$uploadedActionDocs, &$linkUpdated): void {
            if ($request->hasFile('evidence_file')) {
                $file = $request->file('evidence_file');
                $oldPath = $risk->evidence_path;
                $storedPath = StoredEvidence::storeUploadedFile(
                    $file,
                    'evidences/' . $risk->id,
                    config('filesystems.evidence_disk', 'public')
                );
                $risk->evidence_path = $storedPath;
                $risk->evidence_original_name = $file->getClientOriginalName();
                if ($oldPath && $oldPath !== $storedPath) {
                    StoredEvidence::removeByPath($oldPath);
                }
            }

            if ($request->has('evidence_url')) {
                // Dari halaman Document: jika hanya unggah file tanpa mengisi URL, jangan hapus tautan lama
                if (! $fromDocuments || $validatedMainUrl !== null) {
                    if ($risk->evidence_url !== $validatedMainUrl) {
                        $linkUpdated = true;
                    }
                    $risk->evidence_url = $validatedMainUrl;
                }
            }

            if (! empty($validated['actions'])) {
                foreach ($validated['actions'] as $idx => $itemData) {
                    $actionModel = isset($itemData['id'])
                        ? $risk->mitigationActions()->whereKey($itemData['id'])->first()
                        : null;
                    if (! $actionModel) {
                        continue;
                    }

                    $actualMonths = array_values(array_unique(array_map('intval', (array) ($itemData['actual_months'] ?? []))));
                    sort($actualMonths);
                    $actionModel->actual_months = $actualMonths;
                    $actionModel->status = $validated['status'];
                    if (isset($itemData['realization_pct'])) {
                        $actionModel->realization_pct = (int) $itemData['realization_pct'];
                    }
                    if (array_key_exists('monitoring_note', $itemData)) {
                        $actionModel->monitoring_note = $itemData['monitoring_note'];
                    }
                    if (array_key_exists($idx, $validatedActionUrls) && $request->has("actions.$idx.evidence_url")) {
                        if ($actionModel->evidence_url !== $validatedActionUrls[$idx]) {
                            $linkUpdated = true;
                            $uploadedActionDocs[] = [
                                'field' => 'action_evidence_url_' . $actionModel->sort_order,
                                'label' => 'Tautan Bukti Butir #' . $actionModel->sort_order,
                                'before' => $actionModel->evidence_url ?: '(Kosong)',
                                'after' => $validatedActionUrls[$idx] ?: '(Kosong)',
                            ];
                        }
                        $actionModel->evidence_url = $validatedActionUrls[$idx];
                    }
                    if ($request->hasFile("actions.$idx.evidence_file")) {
                        $aFile = $request->file("actions.$idx.evidence_file");
                        $oldActionPath = $actionModel->evidence_path;
                        $actionModel->evidence_path = StoredEvidence::storeUploadedFile(
                            $aFile,
                            'evidences/' . $risk->id,
                            config('filesystems.evidence_disk', 'public')
                        );
                        $actionModel->evidence_original_name = $aFile->getClientOriginalName();
                        if ($oldActionPath && $oldActionPath !== $actionModel->evidence_path) {
                            StoredEvidence::removeByPath($oldActionPath);
                        }
                        $uploadedActionDocs[] = [
                            'field' => 'action_evidence_' . $actionModel->sort_order,
                            'label' => 'Bukti Dokumen Butir #' . $actionModel->sort_order,
                            'before' => '(Sebelumnya)',
                            'after' => $actionModel->evidence_original_name,
                        ];
                    }
                    $actionModel->save();
                }
            }

            $risk->status = $validated['status'];
            $risk->realization_pct = (int) $validated['realization_pct'];
            if (! empty($validated['next_review_date'])) {
                $risk->next_review_date = $validated['next_review_date'];
            }
            $risk->monitoring_note = $validated['monitoring_note'] ?? $risk->monitoring_note;
            $risk->approved_by_name = $validated['approved_by_name'] ?? $risk->approved_by_name;
            $risk->approved_at = $validated['approved_at'] ?? $risk->approved_at;
            if (! $risk->isDraft()) {
                $risk->review_status = Risk::REVIEW_PENDING;
            }
            $risk->save();

            $diff = array_merge(
                RiskHistory::buildDiff($beforeSnapshot, $risk->fresh()->toArray()),
                $uploadedActionDocs
            );

            RiskHistory::create([
                'risk_id' => $risk->id,
                'risk_unit_id' => $risk->risk_unit_id,
                'actor_id' => $user->id,
                'actor_role' => 'unit',
                'action' => ($uploadedActionDocs !== [] || $request->hasFile('evidence_file') || $linkUpdated)
                    ? RiskHistory::ACTION_EVIDENCE_UPLOADED
                    : RiskHistory::ACTION_MONITORING_UPDATED,
                'review_status' => $risk->review_status,
                'note' => 'Pembaruan realisasi monitoring (' . $risk->realization_pct . '%) dan bukti pelaksanaan.',
                'changed_fields' => $diff,
            ]);
        });

        SystemNotification::resolveUnitActionsForRisk($risk->id);

        if ($fromDocuments) {
            return redirect()->route('documents.index', ['period_year' => $period->year])
                ->with('ok', 'Bukti pelaksanaan untuk ' . $risk->code . ' berhasil disimpan.');
        }

        return redirect()->route('risks.index', ['period_year' => $period->year, 'view_tab' => 'monitoring'])
            ->with('ok', 'Laporan monitoring & bukti pelaksanaan untuk ' . $risk->code . ' berhasil disimpan.');
    }

    public function downloadEvidence(Request $request, Risk $risk, ?RiskMitigationAction $action = null): StreamedResponse|Response
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $this->userOwnsRisk($user, $risk), 403);
        abort_if($user->isAdmin() && $risk->isDraft(), 403, 'Dokumen pada risiko berstatus Draf belum dikirim ke Admin.');

        $path = $action ? $action->evidence_path : $risk->evidence_path;
        $name = $action ? $action->evidence_original_name : $risk->evidence_original_name;

        $disk = config('filesystems.evidence_disk', 'public');
        if ($path && Storage::disk($disk)->exists($path)) {
            if ($request->boolean('view')) {
                return Storage::disk($disk)->response($path, $name ?: basename($path));
            }

            return Storage::disk($disk)->download($path, $name ?: basename($path));
        }

        $stored = StoredEvidence::findByPath($path);
        abort_if(! $stored, 404, 'Berkas bukti pelaksanaan tidak ditemukan.');

        $binary = base64_decode($stored->content_base64, true);
        abort_if($binary === false, 404, 'Berkas bukti pelaksanaan tidak dapat dibaca.');

        $safeFilename = str_replace(['"', "\r", "\n"], '', $name ?: $stored->original_name ?: basename((string) $path));
        $disposition = $request->boolean('view') ? 'inline' : 'attachment';

        return response($binary, 200, [
            'Content-Type' => $stored->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => $disposition . '; filename="' . $safeFilename . '"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function review(Request $request, Risk $risk): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        abort_if($risk->isDraft(), 403, 'Risiko berstatus Draf belum dikirim oleh unit kerja untuk divalidasi.');

        $status = $request->input('review_status');
        $requiresReviewNote = in_array($status, [Risk::REVIEW_REVISION, Risk::REVIEW_REJECTED], true)
            || ($status === Risk::REVIEW_APPROVED && Risk::isOutsideAppetite((int) $risk->lr, (int) $risk->ir));

        $data = $request->validate([
            'review_status' => ['required', Rule::in([Risk::REVIEW_REVISION, Risk::REVIEW_APPROVED, Risk::REVIEW_REJECTED])],
            'review_note' => [$requiresReviewNote ? 'required' : 'nullable', 'string', 'max:2000'],
        ], [
            'review_note.required' => match ($status) {
                Risk::REVIEW_REVISION => 'Catatan koreksi Admin wajib diisi agar unit mengetahui poin perbaikan.',
                Risk::REVIEW_REJECTED => 'Alasan penolakan Admin wajib diisi agar unit mengetahui dasar pengajuan belum diterima.',
                default => 'Justifikasi penerimaan wajib diisi untuk menyetujui risiko yang berada di luar batas Risk Appetite.',
            },
        ]);

        $risk->review_status = $data['review_status'];
        $risk->review_note = $data['review_note'] ?? null;
        if (! empty($data['review_note'])) {
            $risk->last_admin_note = $data['review_note'];
        }
        $risk->reviewed_by = $request->user()->id;
        $risk->reviewed_at = now();
        if ($data['review_status'] === Risk::REVIEW_APPROVED) {
            $risk->is_unlocked = false;
            $risk->unlocked_until = null;
        }
        $risk->save();

        // Bagian C.1: Simpan catatan evaluasi & koreksi Admin secara permanen pada Audit Trail
        RiskHistory::create([
            'risk_id' => $risk->id,
            'risk_unit_id' => $risk->risk_unit_id,
            'actor_id' => $request->user()->id,
            'actor_role' => 'admin',
            'action' => match ($risk->review_status) {
                Risk::REVIEW_APPROVED => RiskHistory::ACTION_APPROVED,
                Risk::REVIEW_REJECTED => RiskHistory::ACTION_REJECTED,
                default => RiskHistory::ACTION_REVISION_REQUESTED,
            },
            'review_status' => $risk->review_status,
            'note' => $risk->review_note ?: 'Disetujui dan disahkan melalui Validasi Admin.',
            'changed_fields' => [],
        ]);

        // Bagian A.1: Setelah Admin mengeksekusi validasi, notifikasi pengajuan otomatis hilang dari lonceng Admin
        SystemNotification::resolveAdminActionsForRisk($risk->id);

        [$notifType, $requiresAction, $notifTitle, $notifMsg] = match ($risk->review_status) {
            Risk::REVIEW_APPROVED => [
                'approved',
                false,
                'Validasi Admin (Sudah Sesuai): ' . $risk->code,
                'Pengajuan risiko ' . $risk->code . ' telah ditandai Sudah Sesuai oleh Admin.' . ($risk->review_note ? ' Catatan Admin: ' . $risk->review_note : ''),
            ],
            Risk::REVIEW_REJECTED => [
                'rejected',
                true,
                'Pengajuan Risiko Ditolak Admin: ' . $risk->code,
                'Pengajuan risiko ' . $risk->code . ' belum dapat diterima. Alasan Admin: ' . $risk->review_note,
            ],
            default => [
                'revision',
                true,
                'Catatan Koreksi Admin (Perlu Revisi): ' . $risk->code,
                'Pengajuan risiko ' . $risk->code . ' memerlukan perbaikan. Catatan Admin: ' . $risk->review_note,
            ],
        };

        // Bagian A.3: Privat hanya masuk ke unit kerja tujuan
        SystemNotification::create([
            'recipient_user_id' => $risk->user_id,
            'recipient_risk_unit_id' => $risk->risk_unit_id,
            'for_admin' => false,
            'sender_id' => $request->user()->id,
            'risk_id' => $risk->id,
            'type' => $notifType,
            'requires_action' => $requiresAction,
            'title' => $notifTitle,
            'message' => $notifMsg,
            'action_url' => route('risks.index', ['period_year' => $risk->riskPeriod?->year, 'q' => $risk->code]),
        ]);

        $message = match ($risk->review_status) {
            Risk::REVIEW_APPROVED => 'Risiko ' . $risk->code . ' ditandai Sudah Sesuai (Validasi Admin).',
            Risk::REVIEW_REJECTED => 'Risiko ' . $risk->code . ' ditolak dan pemberitahuan privat telah dikirim ke unit kerja.',
            default => 'Risiko ' . $risk->code . ' dikembalikan ke unit kerja untuk revisi.',
        };

        return redirect()->route('risks.index', ['period_year' => $risk->riskPeriod?->year])->with('ok', $message);
    }

    public function unlock(Request $request, Risk $risk): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $note = trim((string) ($data['review_note'] ?? ''))
            ?: 'Kunci formulir dibuka kembali oleh Admin (Perlu Revisi) untuk koreksi data.';

        $risk->update([
            'review_status' => Risk::REVIEW_REVISION,
            'review_note' => $note,
            'last_admin_note' => $note,
            'is_unlocked' => true,
            'unlocked_until' => now()->addDays(7),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        RiskHistory::create([
            'risk_id' => $risk->id,
            'risk_unit_id' => $risk->risk_unit_id,
            'actor_id' => $request->user()->id,
            'actor_role' => 'admin',
            'action' => RiskHistory::ACTION_UNLOCKED,
            'review_status' => Risk::REVIEW_REVISION,
            'note' => $note,
            'changed_fields' => [],
        ]);

        SystemNotification::resolveAdminActionsForRisk($risk->id);

        SystemNotification::create([
            'recipient_user_id' => $risk->user_id,
            'recipient_risk_unit_id' => $risk->risk_unit_id,
            'for_admin' => false,
            'sender_id' => $request->user()->id,
            'risk_id' => $risk->id,
            'type' => 'unlocked',
            'requires_action' => true,
            'title' => 'Buka Kunci Formulir (Perlu Revisi): ' . $risk->code,
            'message' => $note,
            'action_url' => route('risks.edit', $risk),
        ]);

        return redirect()->route('risks.index', ['period_year' => $risk->riskPeriod?->year])
            ->with('ok', 'Validasi Admin untuk ' . $risk->code . ' dibuka kembali dan catatan koreksi tersimpan pada riwayat audit.');
    }

    public function requestUnlock(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(! $user->isAdmin(), 403);

        $data = $request->validate([
            'risk_period_id' => ['required', 'integer', 'exists:risk_periods,id'],
            'phase' => ['required', Rule::in([RiskPeriod::PHASE_PLANNING, RiskPeriod::PHASE_MONITORING])],
            'risk_id' => ['nullable', 'integer', 'exists:risks,id'],
            'reason' => ['required', 'string', 'max:1500'],
        ], [
            'reason.required' => 'Tuliskan alasan keterlambatan atau kebutuhan perubahan data untuk ditinjau Admin.',
        ]);

        $period = RiskPeriod::findOrFail((int) $data['risk_period_id']);
        $unitId = $user->risk_unit_id ?? RiskUnit::query()->value('id');

        $unlock = UnlockRequest::create([
            'risk_period_id' => $period->id,
            'risk_unit_id' => $unitId,
            'user_id' => $user->id,
            'risk_id' => $data['risk_id'] ?? null,
            'phase' => $data['phase'],
            'reason' => $data['reason'],
            'status' => UnlockRequest::STATUS_PENDING,
        ]);

        $unitName = $user->riskUnit?->name ?? $user->name;
        SystemNotification::create([
            'for_admin' => true,
            'sender_id' => $user->id,
            'risk_id' => $unlock->risk_id,
            'type' => 'unlock_request',
            'requires_action' => true,
            'title' => 'Permohonan Buka Kunci (Unlock): ' . $unitName,
            'message' => sprintf(
                'Unit %s mengajukan pembukaan kunci fase %s periode %d. Alasan: %s',
                $unitName,
                $data['phase'] === 'monitoring' ? 'Monitoring' : 'Perencanaan',
                $period->year,
                $data['reason']
            ),
            'action_url' => route('admin.governance.index', ['tab' => 'periods']),
        ]);

        return back()->with('ok', 'Permohonan pembukaan kunci telah dikirim secara real-time kepada Admin.');
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<int, array<string, mixed>>}
     */
    private function validatedRiskData(Request $request, ?Risk $risk, User $user, RiskPeriod $period): array
    {
        $data = $request->only([
            'category', 'risk_category_id', 'risk_unit_id', 'risk_objective_id',
            'ss_code', 'sk_code', 'objective', 'objective_code', 'kpi_indicator', 'work_program',
            'owner', 'related_unit', 'raci_r', 'raci_a', 'raci_c', 'raci_i',
            'event', 'cause', 'impact_desc', 'source',
            'control_availability', 'control_adequacy', 'control_execution', 'control',
            'li', 'ii', 'lr', 'ir', 'lt', 'it', 'option', 'action', 'pic', 'due',
            'start_date', 'monitoring_media', 'monitoring_frequency',
            'status', 'realization_pct', 'next_review_date', 'monitoring_note',
            'approved_by_name', 'approved_at', 'evidence_label', 'evidence_url',
        ]);

        $kpiTyped = trim((string) ($data['kpi_indicator'] ?? ''));
        $kpiChoice = trim((string) $request->input('kpi_indicator_choice', ''));
        if ($kpiTyped === '' && $kpiChoice !== '' && $kpiChoice !== '__custom__') {
            $data['kpi_indicator'] = $kpiChoice;
        }
        $data['evidence_label'] = trim((string) ($data['evidence_label'] ?? '')) ?: null;

        if ($request->filled('risk_unit_id')) {
            $data['risk_unit_id'] = $user->risk_unit_id && ! $request->boolean('_allow_custom_unit')
                ? ($risk?->risk_unit_id ?? $user->risk_unit_id)
                : $request->input('risk_unit_id');
        } elseif ($user->risk_unit_id) {
            $data['risk_unit_id'] = $risk?->risk_unit_id ?? $user->risk_unit_id;
        }

        // Sinkronisasi Kategori Risiko Dinamis
        $catModel = null;
        if (! empty($data['risk_category_id'])) {
            $catModel = RiskCategory::find($data['risk_category_id']);
        } elseif (! empty($data['category'])) {
            $catModel = RiskCategory::where('sort_order', (int) $data['category'])->first()
                ?? RiskCategory::find((int) $data['category']);
        }
        if ($catModel) {
            $data['risk_category_id'] = $catModel->id;
            $data['category'] = $catModel->sort_order ?: 1;
        }

        // Resolusi SS-01 s/d SS-08 dan SK unit melalui StrategicObjectiveProvider (siap diganti ke API Triwulan)
        $unitIdInt = ! empty($data['risk_unit_id']) ? (int) $data['risk_unit_id'] : null;
        $objectiveModel = $this->objectiveProvider->findObjectiveForUnit(
            $unitIdInt,
            $period->id,
            $data['sk_code'] ?? null,
            ! empty($data['risk_objective_id']) ? (int) $data['risk_objective_id'] : null
        );

        if ($objectiveModel) {
            $data['risk_objective_id'] = $objectiveModel->id;
            $data['ss_code'] = RiskObjective::normalizeSsCode(
                ! empty($data['ss_code']) ? $data['ss_code'] : ($objectiveModel->ss_code ?: 'SS-01')
            );
            $data['sk_code'] = trim((string) (! empty($data['sk_code']) ? $data['sk_code'] : ($objectiveModel->sk_code ?: $objectiveModel->code)));
            $data['objective_code'] = $data['sk_code'];
            $data['objective'] = ! empty($data['objective']) ? trim((string) $data['objective']) : $objectiveModel->name;
            $data['kpi_indicator'] = ! empty($data['kpi_indicator']) ? trim((string) $data['kpi_indicator']) : $objectiveModel->kpi_indicator;
        } else {
            $data['ss_code'] = RiskObjective::normalizeSsCode(! empty($data['ss_code']) ? $data['ss_code'] : ($risk?->ss_code ?? 'SS-01'));
            $data['sk_code'] = trim((string) (! empty($data['sk_code']) ? $data['sk_code'] : ($data['objective_code'] ?? $risk?->sk_code ?? '')));
            if ($data['sk_code'] === '') {
                $available = $this->objectiveProvider->getAvailableUnitObjectives($unitIdInt, $period->id, $risk?->id);
                $firstAvail = $available->firstWhere('ss_code', $data['ss_code']) ?? $available->first();
                if ($firstAvail) {
                    $data['risk_objective_id'] = $firstAvail->id;
                    $data['ss_code'] = RiskObjective::normalizeSsCode($firstAvail->ss_code);
                    $data['sk_code'] = $firstAvail->sk_code ?: $firstAvail->code;
                    $data['objective'] = ! empty($data['objective']) ? trim((string) $data['objective']) : $firstAvail->name;
                    $data['kpi_indicator'] = ! empty($data['kpi_indicator']) ? trim((string) $data['kpi_indicator']) : $firstAvail->kpi_indicator;
                }
            }
            $data['objective_code'] = $data['sk_code'];
            $data['objective'] = ! empty($data['objective'])
                ? trim((string) $data['objective'])
                : (RiskObjective::ssFullDescription($data['ss_code']) ?: 'Sasaran Strategis ' . $data['ss_code']);
            $data['kpi_indicator'] = ! empty($data['kpi_indicator']) ? trim((string) $data['kpi_indicator']) : ($risk?->kpi_indicator ?? 'Terjaganya sasaran kinerja layanan unit');
        }

        $data['work_program'] = ! empty($data['work_program']) ? trim((string) $data['work_program']) : ($risk?->work_program ?? 'Program kerja RKA unit kerja');
        $data['related_unit'] = ! empty($data['related_unit']) ? $data['related_unit'] : ($risk?->related_unit ?? 'Internal Unit Sendiri');
        $data['source'] = ! empty($data['source']) ? $data['source'] : 'Internal';

        // Matriks RACI (Bagian D.8)
        $unitObj = ! empty($data['risk_unit_id']) ? RiskUnit::find($data['risk_unit_id']) : null;
        $defaultOwner = $data['owner'] ?? ($unitObj?->head_title ?? 'Kepala Bagian Unit');
        $data['raci_r'] = ! empty($data['raci_r']) ? trim((string) $data['raci_r']) : ($risk?->raci_r ?? $defaultOwner);
        $data['raci_a'] = ! empty($data['raci_a']) ? trim((string) $data['raci_a']) : ($risk?->raci_a ?? ($unitObj?->head_title ?? $defaultOwner));
        $data['raci_c'] = ! empty($data['raci_c']) ? trim((string) $data['raci_c']) : ($risk?->raci_c ?? ($data['related_unit'] ?: 'Unit Terkait'));
        $data['raci_i'] = ! empty($data['raci_i']) ? trim((string) $data['raci_i']) : ($risk?->raci_i ?? 'Pimpinan Institusi / Admin');

        // Normalisasi Strategi Risk Treatment (Bagian E.1: Avoiding, Reducing, Transferring, Accepting, Sharing)
        $data['option'] = Risk::normalizeOption($request->input('option', 'Reducing'));
        $data['monitoring_media'] = ! empty($data['monitoring_media'])
            ? trim((string) $data['monitoring_media'])
            : ($risk?->monitoring_media ?? 'Rapat Evaluasi Triwulan & Laporan Unit');
        $data['monitoring_frequency'] = ! empty($data['monitoring_frequency'])
            ? $data['monitoring_frequency']
            : ($risk?->monitoring_frequency ?? 'Triwulan');

        $statusMap = [
            'Rencana' => Risk::STATUS_NOT_STARTED,
            'On Progress' => Risk::STATUS_ON_GOING,
            'Selesai' => Risk::STATUS_COMPLETED,
        ];
        $rawStatus = $request->input('status', Risk::STATUS_NOT_STARTED);
        $data['status'] = $statusMap[$rawStatus] ?? $rawStatus;

        $data['control_availability'] = $request->filled('control_availability') ? $request->input('control_availability') : 'Ada (Formal)';
        $data['control_adequacy'] = $request->filled('control_adequacy') ? $request->input('control_adequacy') : 'Memadai';
        $data['control_execution'] = $data['control_availability'] === 'Tidak Ada'
            ? 0
            : ($request->filled('control_execution') ? (int) $request->input('control_execution') : 100);
        $data['control_execution_status'] = ((int) $data['control_execution'] === 0)
            ? 'Tidak Dijalankan / Belum Dijalankan'
            : 'Dijalankan';

        $liVal = is_numeric($data['li'] ?? null) ? (int) $data['li'] : null;
        $iiVal = is_numeric($data['ii'] ?? null) ? (int) $data['ii'] : null;
        $requiresResidual = ($liVal && $iiVal) ? Risk::requiresResidualAssessment($liVal, $iiVal) : true;
        if (! $requiresResidual && $liVal && $iiVal && ! $request->boolean('_force_manual_residual')) {
            if (! $request->filled('lr')) {
                $data['lr'] = $liVal;
            }
            if (! $request->filled('ir')) {
                $data['ir'] = $iiVal;
            }
            $data['residual_skipped'] = ((int) $data['lr'] === $liVal && (int) $data['ir'] === $iiVal);
        } else {
            $data['residual_skipped'] = false;
        }

        $data['lt'] = $request->filled('lt') ? $request->input('lt') : ($data['lr'] ?? null);
        $data['it'] = $request->filled('it') ? $request->input('it') : ($data['ir'] ?? null);

        // Rencana Perlakuan & Butir Tindakan Dinamis
        $rawActions = $request->input('mitigation_actions');
        $actionRows = [];
        if (is_array($rawActions)) {
            foreach ($rawActions as $item) {
                $desc = trim((string) (is_array($item) ? ($item['description'] ?? '') : $item));
                if ($desc !== '') {
                    $actionRows[] = [
                        'id' => is_array($item) ? ($item['id'] ?? null) : null,
                        'description' => $desc,
                        'pic' => is_array($item) && ! empty($item['pic']) ? trim((string) $item['pic']) : ($data['pic'] ?? null),
                        'target_months' => is_array($item) && ! empty($item['target_months']) && is_array($item['target_months'])
                            ? array_values(array_unique(array_map('intval', $item['target_months'])))
                            : null,
                    ];
                }
            }
        }
        if ($actionRows !== []) {
            $joinedActions = implode("\n", array_map(fn ($r, $i) => ($i + 1) . '. ' . $r['description'], $actionRows, array_keys($actionRows)));
            $prevJoinedActions = null;
            if ($risk) {
                $prevList = $risk->mitigationActions()->orderBy('sort_order')->pluck('description')->values()->all();
                if ($prevList !== []) {
                    $prevJoinedActions = implode("\n", array_map(fn ($desc, $i) => ($i + 1) . '. ' . $desc, $prevList, array_keys($prevList)));
                }
            }
            $submittedSummary = trim((string) ($data['action'] ?? ''));
            if ($submittedSummary === '' || ($prevJoinedActions !== null && $submittedSummary === $prevJoinedActions)) {
                $data['action'] = $joinedActions;
            } else {
                $data['action'] = $submittedSummary;
            }
        } elseif (! empty($data['action'])) {
            $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $data['action']) ?: [])));
            foreach ($lines as $line) {
                $actionRows[] = [
                    'id' => null,
                    'description' => preg_replace('/^\d+\.\s*/', '', $line),
                    'pic' => $data['pic'] ?? null,
                    'target_months' => null,
                ];
            }
        }

        $data['start_date'] = $this->normalizeDateInput($data['start_date'] ?? null);
        $data['due'] = $this->normalizeDateInput($data['due'] ?? null);
        $data['realization_pct'] = $request->filled('realization_pct')
            ? (int) $request->input('realization_pct')
            : ($data['status'] === Risk::STATUS_COMPLETED ? 100 : ($data['status'] === Risk::STATUS_ON_GOING ? 50 : 0));
        $data['next_review_date'] = $request->filled('next_review_date')
            ? $this->normalizeDateInput($request->input('next_review_date'))
            : ($period->monitoring_deadline?->toDateString() ?? today()->addMonths(3)->toDateString());
        $data['approved_by_name'] = $request->filled('approved_by_name') ? $request->input('approved_by_name') : null;
        $data['approved_at'] = $request->filled('approved_at')
            ? $this->normalizeDateInput($request->input('approved_at'))
            : null;

        $validator = Validator::make($data, [
            'risk_category_id' => ['required', Rule::exists('risk_categories', 'id')->where(function ($q) use ($risk) {
                $q->where('is_active', true);
                if ($risk?->risk_category_id) {
                    $q->orWhere('id', $risk->risk_category_id);
                }
            })],
            'category' => ['required', 'integer', 'min:1'],
            'risk_unit_id' => ['required', Rule::exists('risk_units', 'id')->where(function ($query) use ($risk): void {
                $query->where('is_active', true);
                if ($risk?->risk_unit_id) {
                    $query->orWhere('id', $risk->risk_unit_id);
                }
            })],
            'risk_objective_id' => ['nullable', 'integer', 'exists:risk_objectives,id'],
            'ss_code' => ['required', 'string', 'max:20'],
            'sk_code' => ['required', 'string', 'max:40'],
            'objective' => ['required', 'string'],
            'objective_code' => ['required', 'string', 'max:60'],
            'kpi_indicator' => ['required', 'string', 'max:500'],
            'work_program' => ['required', 'string', 'max:1000'],
            'owner' => ['required', 'string', 'max:255'],
            'related_unit' => ['required', 'string', 'max:255'],
            'raci_r' => ['required', 'string', 'max:255'],
            'raci_a' => ['required', 'string', 'max:255'],
            'raci_c' => ['required', 'string', 'max:255'],
            'raci_i' => ['required', 'string', 'max:255'],
            'event' => ['required', 'string'],
            'cause' => ['required', 'string'],
            'impact_desc' => ['required', 'string'],
            'source' => ['required', Rule::in(['Internal', 'Eksternal'])],
            'control_availability' => ['required', Rule::in(Risk::CONTROL_AVAILABILITY)],
            'control_adequacy' => ['required', Rule::in(Risk::CONTROL_ADEQUACY)],
            'control_execution' => ['required', 'integer', 'between:0,100'],
            'control_execution_status' => ['required', 'string', 'max:60'],
            'control' => ['required', 'string'],
            'li' => ['required', 'integer', 'between:1,5'],
            'ii' => ['required', 'integer', 'between:1,5'],
            'lr' => ['required', 'integer', 'between:1,5'],
            'ir' => ['required', 'integer', 'between:1,5'],
            'residual_skipped' => ['required', 'boolean'],
            'lt' => ['required', 'integer', 'between:1,5'],
            'it' => ['required', 'integer', 'between:1,5'],
            'option' => ['required', Rule::in(array_keys(Risk::TREATMENT_OPTIONS))],
            'action' => ['required_if:option,Avoiding,Reducing,Transferring,Sharing', 'nullable', 'string'],
            'pic' => ['required_if:option,Avoiding,Reducing,Transferring,Sharing', 'nullable', 'string', 'max:255'],
            'due' => ['required_if:option,Avoiding,Reducing,Transferring,Sharing', 'nullable', 'date', 'after_or_equal:start_date'],
            'start_date' => ['nullable', 'date'],
            'monitoring_media' => ['required', 'string', 'max:255'],
            'monitoring_frequency' => ['required', Rule::in(Risk::MONITORING_FREQUENCIES)],
            'next_review_date' => ['required', 'date'],
            'monitoring_note' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(Risk::EXECUTION_STATUSES)],
            'realization_pct' => ['required', 'integer', 'between:0,100'],
            'approved_by_name' => ['nullable', 'string', 'max:255'],
            'approved_at' => ['nullable', 'date'],
            'evidence_label' => ['nullable', 'string', 'max:255'],
            'evidence_url' => ['nullable', 'string', 'max:1000'],
        ], [
            'risk_category_id.required' => 'Kategori Risiko (KR) wajib dipilih.',
            'risk_unit_id.required' => 'Unit Kerja wajib dipilih dari direktori aktif.',
            'ss_code.required' => 'Kode Sasaran Strategis (SS-01 s/d SS-08) wajib dipilih.',
            'sk_code.required' => 'Kode Sasaran Kinerja (SK) wajib dipilih.',
            'kpi_indicator.required' => 'Indikator Kinerja Sasaran (2C) wajib diisi.',
            'work_program.required' => 'Program Kerja RKA (2D) wajib diisi.',
            'event.required' => 'Peristiwa Risiko wajib diisi.',
            'cause.required' => 'Penyebab Risiko wajib diisi.',
            'source.required' => 'Sumber Risiko wajib dipilih.',
            'impact_desc.required' => 'Dampak / Konsekuensi (Risk Impact) wajib diisi.',
            'owner.required' => 'Pemilik Risiko wajib diisi.',
            'related_unit.required' => 'Unit Kerja Terkait wajib dipilih.',
            'raci_r.required' => 'Matriks RACI - Responsible (R) wajib dipilih.',
            'raci_a.required' => 'Matriks RACI - Accountable (A) wajib dipilih.',
            'raci_c.required' => 'Matriks RACI - Consulted (C) wajib dipilih.',
            'raci_i.required' => 'Matriks RACI - Informed (I) wajib dipilih.',
            'action.required_if' => 'Rencana perlakuan / tindakan mitigasi wajib diisi untuk strategi yang dipilih.',
            'pic.required_if' => 'PIC Penanggung Jawab Pelaksanaan wajib dipilih.',
            'due.required_if' => 'Target waktu selesai wajib diisi.',
            'start_date.date' => 'Format 17A Tanggal Mulai tidak valid. Gunakan dd/mm/yyyy atau yyyy-mm-dd.',
            'due.date' => 'Format 17B Target Waktu Selesai tidak valid. Gunakan dd/mm/yyyy atau yyyy-mm-dd.',
            'due.after_or_equal' => 'Target waktu selesai harus sama atau setelah tanggal mulai pelaksanaan.',
            'approved_at.date' => 'Format 21B Tanggal Pengesahan tidak valid. Gunakan dd/mm/yyyy atau yyyy-mm-dd.',
            'control.required' => 'Uraian Existing Control (Pengendalian yang Ada) wajib diisi.',
            'status.required' => 'Status keseluruhan risiko wajib dipilih.',
        ]);

        $validatedEvidenceUrl = null;
        $validator->after(function ($validator) use ($data, $request, $risk, $period, &$validatedEvidenceUrl): void {
            $evidenceError = EvidenceUploadValidator::validateFromRequest($request, 'evidence_file');
            if ($evidenceError !== null) {
                $validator->errors()->add('evidence_file', $evidenceError);
            }

            $urlCheck = EvidenceUploadValidator::validateUrl($data['evidence_url'] ?? null);
            if ($urlCheck['error'] !== null) {
                $validator->errors()->add('evidence_url', $urlCheck['error']);
            } else {
                $validatedEvidenceUrl = $urlCheck['url'];
            }

            // Aturan 1.3: SK tidak boleh dipakai dua kali oleh unit yang sama pada periode yang sama
            $skCodeVal = trim((string) ($data['sk_code'] ?? ''));
            $unitIdVal = ! empty($data['risk_unit_id']) ? (int) $data['risk_unit_id'] : null;
            if ($skCodeVal !== '' && $unitIdVal !== null) {
                if ($this->objectiveProvider->isSkCodeUsed($unitIdVal, $period->id, $skCodeVal, $risk?->id)) {
                    $validator->errors()->add(
                        'sk_code',
                        'Sasaran Kinerja ' . $skCodeVal . ' sudah digunakan oleh risiko lain pada unit dan periode ' . $period->year . '. Pilih Sasaran Kinerja (SK) lain yang masih tersedia.'
                    );
                }
            }

            $li = $data['li'] ?? null;
            $ii = $data['ii'] ?? null;
            $lr = $data['lr'] ?? null;
            $ir = $data['ir'] ?? null;
            $lt = $data['lt'] ?? null;
            $it = $data['it'] ?? null;

            if (is_numeric($li) && is_numeric($lr) && (int) $lr > (int) $li) {
                $validator->errors()->add('lr', 'Likelihood residual tidak boleh lebih besar dari likelihood inherent.');
            }
            if (is_numeric($ii) && is_numeric($ir) && (int) $ir > (int) $ii) {
                $validator->errors()->add('ir', 'Impact residual tidak boleh lebih besar dari impact inherent.');
            }
            if (is_numeric($lr) && is_numeric($lt) && (int) $lt > (int) $lr) {
                $validator->errors()->add('lt', 'Likelihood Skor Risk After Mitigation tidak boleh lebih besar dari likelihood residual.');
            }
            if (is_numeric($ir) && is_numeric($it) && (int) $it > (int) $ir) {
                $validator->errors()->add('it', 'Impact Skor Risk After Mitigation tidak boleh lebih besar dari impact residual.');
            }
        });

        $validated = $validator->validate();
        $validated['evidence_url'] = $validatedEvidenceUrl;
        if (($validated['option'] ?? null) === 'Accepting') {
            $validated['action'] = ($validated['action'] ?? null) ?: null;
            $validated['pic'] = ($validated['pic'] ?? null) ?: null;
            $validated['due'] = ($validated['due'] ?? null) ?: null;
        }

        $defaultTargetMonths = Risk::computeTargetMonths($validated['start_date'] ?? null, $validated['due'] ?? null);
        foreach ($actionRows as &$row) {
            $row['pic'] = $row['pic'] ?: ($validated['pic'] ?? $validated['owner']);
            $row['target_months'] = $row['target_months'] ?: $defaultTargetMonths;
        }
        unset($row);

        return [$validated, $actionRows];
    }

    private function syncMitigationActions(Risk $risk, array $actionRows): void
    {
        $existingById = $risk->mitigationActions()->get()->keyBy('id');
        $keptIds = [];

        foreach ($actionRows as $idx => $row) {
            $existing = ! empty($row['id']) ? $existingById->get((int) $row['id']) : null;
            if ($existing) {
                $existing->update([
                    'sort_order' => $idx + 1,
                    'description' => $row['description'],
                    'pic' => $row['pic'],
                    'target_months' => $row['target_months'],
                ]);
                $keptIds[] = $existing->id;
            } else {
                $created = $risk->mitigationActions()->create([
                    'sort_order' => $idx + 1,
                    'description' => $row['description'],
                    'pic' => $row['pic'],
                    'target_months' => $row['target_months'],
                    'actual_months' => [],
                    'status' => $risk->status ?: Risk::STATUS_NOT_STARTED,
                    'realization_pct' => (int) ($risk->realization_pct ?? 0),
                ]);
                $keptIds[] = $created->id;
            }
        }

        if ($keptIds === []) {
            $risk->mitigationActions()->delete();
        } else {
            $risk->mitigationActions()->whereNotIn('id', $keptIds)->delete();
        }
    }

    public function destroy(Request $request, Risk $risk)
    {
        $user = $request->user();
        abort_unless(! $user->isAdmin() && $this->userOwnsRisk($user, $risk), 403);
        abort_if($risk->isLockedForUnitEdit(), 403, 'Risiko yang sudah dikirim ke Admin atau telah disahkan tidak dapat dihapus.');

        $year = $risk->riskPeriod?->year;
        $code = $risk->code;
        $event = $risk->event;
        $unitId = $risk->risk_unit_id;
        $evidencePaths = collect([$risk->evidence_path])
            ->merge($risk->mitigationActions()->pluck('evidence_path'))
            ->merge($risk->documents()->pluck('file_path'))
            ->filter()
            ->unique()
            ->all();

        SystemNotification::where('risk_id', $risk->id)->delete();

        $risk->delete();

        foreach ($evidencePaths as $evPath) {
            StoredEvidence::removeByPath($evPath);
        }

        AdminActivityLog::record(
            action: 'risk_deleted',
            entityType: 'risk',
            entityCode: $code,
            note: 'Entri risiko ' . $code . ' (' . $event . ') dihapus oleh unit.',
            riskUnitId: $unitId,
            statusLabel: 'Dihapus',
            actor: $user
        );

        return redirect()->route('risks.index', ['period_year' => $year, 'view_tab' => 'register'])->with('ok', 'Risiko dihapus dari Buku Unit.');
    }

    public function exportExcel(Request $request, RiskRegisterSpreadsheet $spreadsheet): Response
    {
        $period = $this->resolveSelectedPeriod($request);
        $risks = $this->riskQueryForCurrentUser($request, $period)->get();
        $label = $request->user()->isAdmin()
            ? 'Seluruh Unit Kerja ITPLN (Periode ' . $period->year . ')'
            : ($request->user()->riskUnit?->name ?? $request->user()->name);

        $binary = $spreadsheet->generate($risks, false, $label, $period->year);
        $filename = 'report-manajemen-risiko-itpln-' . $period->year . '.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function exportBlankTemplate(Request $request, RiskRegisterSpreadsheet $spreadsheet): Response
    {
        $period = $this->resolveSelectedPeriod($request);
        if ($request->user()->isAdmin() && ! $request->boolean('blank')) {
            $risks = $this->riskQueryForCurrentUser($request, $period)->get();
            if ($risks->isNotEmpty()) {
                return $this->exportExcel($request, $spreadsheet);
            }
        }

        $binary = $spreadsheet->generate(collect(), true, 'Template Output Kosong Panduan ' . $period->year, $period->year);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="template-risk-register-itpln-' . $period->year . '.xlsx"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function printPdf(Request $request)
    {
        if ($request->boolean('download')) {
            return $this->downloadPdf($request, app(RiskRegisterPdfDocument::class));
        }

        $period = $this->resolveSelectedPeriod($request);
        $risks = $this->riskQueryForCurrentUser($request, $period)
            ->get()
            ->sortBy([
                fn (Risk $a, Risk $b) => strcmp($a->category_code, $b->category_code),
                fn (Risk $a, Risk $b) => strcmp($a->riskUnit?->name ?? '', $b->riskUnit?->name ?? ''),
            ])
            ->values();

        $isAdmin = $request->user()->isAdmin();
        $totalRisks = $risks->count();

        return view('risks.pdf', [
            'risks' => $risks,
            'selectedPeriod' => $period,
            'isAdmin' => $isAdmin,
            'totalRisks' => $totalRisks,
            'completedRisks' => $risks->filter(fn (Risk $r) => $r->isCompletedStatus())->count(),
            'outsideAppetiteRisks' => $risks->filter(fn (Risk $r) => Risk::isOutsideAppetite((int) $r->lr, (int) $r->ir))->count(),
            'approvedRisks' => $risks->where('review_status', Risk::REVIEW_APPROVED)->count(),
            'avgInherent' => $totalRisks > 0 ? round($risks->avg(fn (Risk $r) => $r->inherent_score), 1) : 0.0,
            'avgResidual' => $totalRisks > 0 ? round($risks->avg(fn (Risk $r) => $r->residual_score), 1) : 0.0,
            'avgTarget' => $totalRisks > 0 ? round($risks->avg(fn (Risk $r) => $r->target_score), 1) : 0.0,
            'scopeLabel' => $isAdmin
                ? 'Konsolidasi Seluruh Unit Kerja ITPLN (' . $period->year . ')'
                : ($request->user()->riskUnit?->name ?? $request->user()->name),
            'autoPrint' => $request->boolean('autoprint'),
        ]);
    }

    public function downloadPdf(Request $request, RiskRegisterPdfDocument $pdfGenerator): Response
    {
        $period = $this->resolveSelectedPeriod($request);
        $risks = $this->riskQueryForCurrentUser($request, $period)->get();
        $isAdmin = $request->user()->isAdmin();
        $scopeLabel = $isAdmin
            ? 'Konsolidasi Seluruh Unit Kerja ITPLN (' . $period->year . ')'
            : ($request->user()->riskUnit?->name ?? $request->user()->name);

        $binary = $pdfGenerator->generate($risks, (int) $period->year, $scopeLabel, $isAdmin);
        $filename = 'report-risk-register-itpln-' . $period->year . '.pdf';

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, max-age=0',
        ]);
    }

    public function export(Request $request)
    {
        $period = $this->resolveSelectedPeriod($request);
        $risks = $this->riskQueryForCurrentUser($request, $period)
            ->get()
            ->sortBy([
                fn (Risk $a, Risk $b) => strcmp($a->category_code, $b->category_code),
                fn (Risk $a, Risk $b) => strcmp($a->riskUnit?->name ?? '', $b->riskUnit?->name ?? ''),
            ])
            ->values();

        return response()->streamDownload(function () use ($risks, $period) {
            $o = fopen('php://output', 'w');
            fwrite($o, "\xEF\xBB\xBF");
            fputcsv($o, [
                'Tahun', 'Kode', '1. Unit Kerja', '2A. Sasaran Strategis (SS)', '2B. Sasaran Kinerja (SK)', '2C. Indikator Kinerja Sasaran', '2D. Program Kerja (RKA)',
                '3. Peristiwa Risiko', '4. Kategori Risiko (KR)', '5. Penyebab Risiko', '6. Sumber Risiko', '7. Dampak (Risk Impact)',
                '8A. Pemilik Risiko', '8B. Unit Kerja Terkait', 'RACI (R)', 'RACI (A)', 'RACI (C)', 'RACI (I)',
                'Kemungkinan Inheren', 'Dampak Inheren', 'Skor Inheren', 'Level Inheren',
                'Keberadaan Kontrol', 'Kecukupan Kontrol', 'Pelaksanaan Kontrol (%)', 'Status Kontrol', 'Uraian Pengendalian',
                'Kemungkinan Residual', 'Dampak Residual', 'Skor Residual', 'Level Residual', 'Appetite Residual (SK-6)',
                'Strategi Risk Treatment', 'Rencana Perlakuan', 'PIC', 'Tanggal Mulai', 'Target Selesai', 'Media Pemantauan', 'Frekuensi Pemantauan', 'Status Keseluruhan Risiko',
                'Target Kemungkinan', 'Target Dampak', 'Skor Risk After Mitigation', 'Level Target',
                'Realisasi (%)', 'Bukti Dokumen (Evidence)', 'Catatan Monitoring',
                'Status Validasi Admin', 'Catatan Koreksi Admin', 'Validator (Admin)', 'Waktu Validasi',
            ], ';');

            foreach ($risks as $r) {
                $docNames = collect([$r->evidence_original_name, $r->evidence_url])
                    ->merge($r->documents->map(fn ($d) => $d->displayName()))
                    ->merge($r->mitigationActions->pluck('evidence_original_name'))
                    ->merge($r->mitigationActions->pluck('evidence_url'))
                    ->filter()
                    ->implode(', ');

                fputcsv($o, [
                    $period->year, $r->code, $r->riskUnit?->name, $r->ssDropdownLabel(), ($r->sk_code ?: $r->objective_code) . ' - ' . $r->objective, $r->kpi_indicator, $r->work_program,
                    $r->event, $r->category_name, $r->cause, $r->source, $r->impact_desc,
                    $r->owner, $r->related_unit, $r->raci_r, $r->raci_a, $r->raci_c, $r->raci_i,
                    $r->li, $r->ii, $r->inherent_score, Risk::level($r->inherent_score)[0],
                    $r->control_availability ?? 'Ada (Formal)', $r->control_adequacy ?? 'Memadai', $r->control_execution ?? 100, $r->control_execution_status ?? 'Dijalankan', $r->control,
                    $r->lr, $r->ir, $r->residual_score, Risk::level($r->residual_score)[0], Risk::matrixCode((int) $r->lr, (int) $r->ir) . ' - ' . $r->residual_appetite,
                    $r->option, $r->action, $r->pic, optional($r->start_date)->format('d/m/Y'), optional($r->due)->format('d/m/Y'), $r->monitoring_media, $r->monitoring_frequency, $r->status,
                    $r->target_likelihood, $r->target_impact, $r->target_score, Risk::level($r->target_score)[0],
                    $r->realization_pct ?? 0, $docNames ?: '-', $r->monitoring_note,
                    $r->review_status, $r->review_note ?: $r->last_admin_note, $r->reviewer?->name, optional($r->reviewed_at)->format('d/m/Y H:i'),
                ], ';');
            }
            fclose($o);
        }, 'report-risiko-itpln-' . $period->year . '.csv', ['Content-Type' => 'text/csv']);
    }

    private function resolveSelectedPeriod(Request $request): RiskPeriod
    {
        if ($request->filled('period_year')) {
            $found = RiskPeriod::where('year', (int) $request->input('period_year'))->first();
            if ($found) {
                return $found;
            }
        }
        if ($request->filled('period_id')) {
            $found = RiskPeriod::find((int) $request->input('period_id'));
            if ($found) {
                return $found;
            }
        }

        return RiskPeriod::current();
    }

    private function userOwnsRisk(User $user, Risk $risk): bool
    {
        if ($risk->user_id === $user->id) {
            return true;
        }

        return $user->risk_unit_id !== null && (int) $risk->risk_unit_id === (int) $user->risk_unit_id;
    }

    private function scopeQueryToUnitUser(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $sub) use ($user): void {
            $sub->where('user_id', $user->id);
            if ($user->risk_unit_id) {
                $sub->orWhere('risk_unit_id', $user->risk_unit_id);
            }
        });
    }

    private function riskQueryForCurrentUser(Request $request, RiskPeriod $period): Builder
    {
        $user = $request->user();
        $query = Risk::with(['user', 'reviewer', 'riskUnit', 'riskCategory', 'riskObjective', 'mitigationActions', 'documents', 'histories.actor'])
            ->where(function (Builder $q) use ($period) {
                $q->where('risk_period_id', $period->id)
                    ->orWhereNull('risk_period_id');
            });

        $commonFilters = $request->validate([
            'category' => ['nullable', 'integer', 'min:1'],
            'review_status' => ['nullable', Rule::in(['pending', Risk::REVIEW_DRAFT, Risk::REVIEW_UNREVIEWED, Risk::REVIEW_PENDING, Risk::REVIEW_REVISION, Risk::REVIEW_APPROVED, Risk::REVIEW_REJECTED])],
            'appetite' => ['nullable', Rule::in(['within', 'outside'])],
            'monitoring' => ['nullable', Rule::in(['overdue'])],
            'q' => ['nullable', 'string', 'max:120'],
            'cell_l' => ['nullable', 'integer', 'between:1,5'],
            'cell_i' => ['nullable', 'integer', 'between:1,5'],
            'map_stage' => ['nullable', Rule::in(['inherent', 'residual', 'target'])],
        ]);

        if (! $user->isAdmin()) {
            $this->scopeQueryToUnitUser($query, $user);
        } else {
            $adminFilters = $request->validate([
                'unit_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', User::ROLE_UNIT)],
                'owner_unit_id' => ['nullable', 'integer', Rule::exists('risk_units', 'id')],
            ]);

            $query
                ->where('review_status', '!=', Risk::REVIEW_DRAFT)
                ->when($adminFilters['unit_id'] ?? null, fn (Builder $q, $unitId) => $q->where('user_id', $unitId))
                ->when($adminFilters['owner_unit_id'] ?? null, fn (Builder $q, $ownerUnitId) => $q->where('risk_unit_id', $ownerUnitId));
        }

        return $query
            ->when($commonFilters['category'] ?? null, function (Builder $q, int $catVal): void {
                $q->where(function (Builder $sub) use ($catVal) {
                    $sub->where('category', $catVal)->orWhere('risk_category_id', $catVal);
                });
            })
            ->when($commonFilters['q'] ?? null, function (Builder $q, string $term): void {
                $like = '%' . trim($term) . '%';
                $q->where(function (Builder $sub) use ($like): void {
                    $sub->where('code', 'like', $like)
                        ->orWhere('ss_code', 'like', $like)
                        ->orWhere('sk_code', 'like', $like)
                        ->orWhere('event', 'like', $like)
                        ->orWhere('objective', 'like', $like)
                        ->orWhere('work_program', 'like', $like)
                        ->orWhere('owner', 'like', $like);
                });
            })
            ->when(($commonFilters['cell_l'] ?? null) && ($commonFilters['cell_i'] ?? null), function (Builder $q) use ($commonFilters): void {
                $stage = $commonFilters['map_stage'] ?? 'residual';
                $lCol = $stage === 'inherent' ? 'li' : ($stage === 'target' ? 'lt' : 'lr');
                $iCol = $stage === 'inherent' ? 'ii' : ($stage === 'target' ? 'it' : 'ir');
                $q->where($lCol, (int) $commonFilters['cell_l'])->where($iCol, (int) $commonFilters['cell_i']);
            })
            ->when($commonFilters['appetite'] ?? null, function (Builder $q, string $appetite): void {
                $pairs = [];
                foreach (Risk::APPETITE_MATRIX as $likelihood => $impacts) {
                    foreach ($impacts as $impact => $level) {
                        if (($appetite === 'outside') === in_array($level, ['Tinggi', 'Ekstrem'], true)) {
                            $pairs[] = [$likelihood, $impact];
                        }
                    }
                }

                $q->where(function (Builder $sub) use ($pairs): void {
                    foreach ($pairs as [$likelihood, $impact]) {
                        $sub->orWhere(fn (Builder $pair) => $pair->where('lr', $likelihood)->where('ir', $impact));
                    }
                });
            })
            ->when($commonFilters['monitoring'] ?? null, fn (Builder $q) => $this->applyOverdueMonitoringFilter($q))
            ->when($commonFilters['review_status'] ?? null, function (Builder $q, string $status): void {
                if ($status === 'pending') {
                    $q->whereIn('review_status', Risk::PENDING_REVIEW_STATUSES);
                } else {
                    $q->where('review_status', $status);
                }
            });
    }

    private function normalizeDateInput(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $trimmed, $m)) {
            $y = (int) $m[1];
            $mo = (int) $m[2];
            $d = (int) $m[3];

            return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : $trimmed;
        }

        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $trimmed, $m)) {
            $d = (int) $m[1];
            $mo = (int) $m[2];
            $y = (int) $m[3];

            return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : $trimmed;
        }

        return $trimmed;
    }

    private function applyOverdueMonitoringFilter(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->where(function (Builder $query): void {
                $query->whereDate('due', '<', today())
                    ->where(fn (Builder $status) => $status
                        ->whereNotIn('status', [Risk::STATUS_COMPLETED, 'Selesai'])
                        ->orWhereNull('status'))
                    ->where(fn (Builder $opt) => $opt
                        ->whereNotIn('option', ['Accepting', 'Terima'])
                        ->orWhereNull('option'));
            })->orWhereDate('next_review_date', '<', today());
        });
    }
}
