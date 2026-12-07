<?php

namespace App\Http\Controllers;

use App\Models\RiskHistory;
use App\Models\RiskUnit;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditTrailController extends Controller
{
    public function index(Request $request): View
    {
        $selectedUnitId = $request->query('risk_unit_id');
        $selectedAction = $request->query('action');
        $searchQuery = trim((string) $request->query('q', ''));

        $histories = RiskHistory::with(['risk', 'riskUnit', 'actor'])
            ->when($selectedUnitId, fn ($q) => $q->where('risk_unit_id', (int) $selectedUnitId))
            ->when($selectedAction, fn ($q) => $q->where('action', $selectedAction))
            ->when($searchQuery !== '', function ($q) use ($searchQuery) {
                $like = '%' . $searchQuery . '%';
                $q->where(function ($sub) use ($like) {
                    $sub->where('note', 'like', $like)
                        ->orWhereHas('risk', fn ($rq) => $rq->where('code', 'like', $like)->orWhere('event', 'like', $like));
                });
            })
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.audit-trail.index', [
            'histories' => $histories,
            'riskUnits' => RiskUnit::orderBy('name')->get(),
            'selectedUnitId' => $selectedUnitId,
            'selectedAction' => $selectedAction,
            'searchQuery' => $searchQuery,
        ]);
    }
}
