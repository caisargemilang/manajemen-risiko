<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\RiskHistory;
use App\Models\RiskUnit;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AuditTrailController extends Controller
{
    public function index(Request $request): View
    {
        $selectedUnitId = $request->query('risk_unit_id');
        $selectedAction = $request->query('action');
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));
        $searchQuery = trim((string) $request->query('q', ''));
        $hasAdminLogsTable = Schema::hasTable('admin_activity_logs');

        // 1. Ambil riwayat entri risiko (RiskHistory)
        $riskHistories = RiskHistory::with(['risk', 'riskUnit', 'actor'])
            ->when($selectedUnitId, fn ($q) => $q->where('risk_unit_id', (int) $selectedUnitId))
            ->when($selectedAction, fn ($q) => $q->where('action', $selectedAction))
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->when($searchQuery !== '', function ($q) use ($searchQuery) {
                $like = '%' . $searchQuery . '%';
                $q->where(function ($sub) use ($like) {
                    $sub->where('note', 'like', $like)
                        ->orWhereHas('risk', fn ($rq) => $rq->where('code', 'like', $like)->orWhere('event', 'like', $like))
                        ->orWhereHas('riskUnit', fn ($uq) => $uq->where('name', 'like', $like)->orWhere('code', 'like', $like));
                });
            })
            ->latest()
            ->limit(250)
            ->get()
            ->map(fn (RiskHistory $h) => (object) [
                'source' => 'risk',
                'code' => $h->risk?->code ?? 'Risiko Terhapus',
                'action_label' => $h->actionLabel(),
                'risk_unit_id' => $h->risk_unit_id,
                'riskUnit' => $h->riskUnit,
                'status_label' => $h->review_status,
                'note' => $h->note,
                'changed_fields' => is_array($h->changed_fields) ? $h->changed_fields : [],
                'actor_name' => $h->actor?->name ?? ucfirst((string) $h->actor_role),
                'created_at' => $h->created_at,
                'sort_ts' => $h->created_at?->timestamp ?? 0,
            ]);

        // 2. Ambil riwayat aktivitas administrasi & master data (AdminActivityLog)
        $adminLogs = $hasAdminLogsTable
            ? AdminActivityLog::with(['riskUnit', 'actor'])
                ->when($selectedUnitId, fn ($q) => $q->where('risk_unit_id', (int) $selectedUnitId))
                ->when($selectedAction, fn ($q) => $q->where('action', $selectedAction))
                ->when($dateFrom !== '', fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
                ->when($dateTo !== '', fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
                ->when($searchQuery !== '', function ($q) use ($searchQuery) {
                    $like = '%' . $searchQuery . '%';
                    $q->where(function ($sub) use ($like) {
                        $sub->where('note', 'like', $like)
                            ->orWhere('entity_code', 'like', $like)
                            ->orWhere('entity_type', 'like', $like)
                            ->orWhereHas('riskUnit', fn ($uq) => $uq->where('name', 'like', $like)->orWhere('code', 'like', $like));
                    });
                })
                ->latest()
                ->limit(250)
                ->get()
                ->map(fn (AdminActivityLog $a) => (object) [
                    'source' => 'admin',
                    'code' => $a->entity_code ?: strtoupper($a->entity_type),
                    'action_label' => $a->actionLabel(),
                    'risk_unit_id' => $a->risk_unit_id,
                    'riskUnit' => $a->riskUnit,
                    'status_label' => $a->status_label,
                    'note' => $a->note,
                    'changed_fields' => is_array($a->changed_fields) ? $a->changed_fields : [],
                    'actor_name' => $a->actor?->name ?? ucfirst((string) $a->actor_role),
                    'created_at' => $a->created_at,
                    'sort_ts' => $a->created_at?->timestamp ?? 0,
                ])
            : collect();

        $merged = $riskHistories
            ->concat($adminLogs)
            ->sortByDesc('sort_ts')
            ->values();

        $perPage = 25;
        $page = max(1, (int) $request->query('page', 1));
        $slice = $merged->slice(($page - 1) * $perPage, $perPage)->values();

        $histories = new LengthAwarePaginator(
            $slice,
            $merged->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        // Hitung jumlah log gabungan per unit
        $unitLogCounts = RiskHistory::query()
            ->select('risk_unit_id', DB::raw('COUNT(*) as total'))
            ->whereNotNull('risk_unit_id')
            ->groupBy('risk_unit_id')
            ->pluck('total', 'risk_unit_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        if ($hasAdminLogsTable) {
            $adminCounts = AdminActivityLog::query()
                ->select('risk_unit_id', DB::raw('COUNT(*) as total'))
                ->whereNotNull('risk_unit_id')
                ->groupBy('risk_unit_id')
                ->pluck('total', 'risk_unit_id')
                ->all();
            foreach ($adminCounts as $uid => $cnt) {
                $unitLogCounts[$uid] = ($unitLogCounts[$uid] ?? 0) + (int) $cnt;
            }
        }

        $totalAllLogs = RiskHistory::count() + ($hasAdminLogsTable ? AdminActivityLog::count() : 0);

        $riskUnits = RiskUnit::query()
            ->where(function ($q) use ($selectedUnitId): void {
                $q->where('is_active', true);
                if ($selectedUnitId) {
                    $q->orWhere('id', (int) $selectedUnitId);
                }
            })
            ->orderBy('name')
            ->get();

        $unitsWithLogs = $riskUnits
            ->filter(fn (RiskUnit $u) => ($unitLogCounts[$u->id] ?? 0) > 0)
            ->sortByDesc(fn (RiskUnit $u) => $unitLogCounts[$u->id] ?? 0)
            ->values();

        $selectedUnitModel = $selectedUnitId
            ? $riskUnits->firstWhere('id', (int) $selectedUnitId)
            : null;

        return view('admin.audit-trail.index', [
            'histories' => $histories,
            'riskUnits' => $riskUnits,
            'unitsWithLogs' => $unitsWithLogs,
            'unitLogCounts' => $unitLogCounts,
            'totalAllLogs' => $totalAllLogs,
            'selectedUnitId' => $selectedUnitId,
            'selectedUnitModel' => $selectedUnitModel,
            'selectedAction' => $selectedAction,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'searchQuery' => $searchQuery,
        ]);
    }
}
