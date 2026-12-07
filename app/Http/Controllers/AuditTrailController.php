<?php

namespace App\Http\Controllers;

use App\Models\RiskHistory;
use App\Models\RiskUnit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        $histories = RiskHistory::with(['risk', 'riskUnit', 'actor'])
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
            ->paginate(25)
            ->withQueryString();

        $unitLogCounts = RiskHistory::query()
            ->select('risk_unit_id', DB::raw('COUNT(*) as total'))
            ->whereNotNull('risk_unit_id')
            ->groupBy('risk_unit_id')
            ->pluck('total', 'risk_unit_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        $totalAllLogs = RiskHistory::count();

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
