<?php

namespace App\Http\Controllers;

use App\Models\Risk;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

class RiskController extends Controller
{
    public function dashboard()
    {
        $risks = Risk::with('user')->latest()->get();
        $levels = [
            'Sangat rendah' => 0,
            'Rendah' => 0,
            'Moderat' => 0,
            'Tinggi' => 0,
            'Ekstrem' => 0,
        ];

        foreach ($risks as $risk) {
            [$level] = Risk::level($risk->residual_score);
            $levels[$level]++;
        }

        $attentionRisks = $risks
            ->filter(fn (Risk $risk) => $risk->residual_score > 9)
            ->sortByDesc('residual_score')
            ->take(5);

        return view('dashboard', [
            'totalRisks' => $risks->count(),
            'highRisks' => $risks->filter(fn (Risk $risk) => $risk->residual_score > 9)->count(),
            'overdueRisks' => $risks->filter(fn (Risk $risk) => $risk->due && $risk->due->lt(today()))->count(),
            'levels' => $levels,
            'attentionRisks' => $attentionRisks,
            'recentRisks' => $risks->take(5),
        ]);
    }

    public function index()
    {
        $request = request();
        $risks = $this->riskQueryForCurrentUser($request)->latest()->get();
        $isAdmin = auth()->user()->isAdmin();
        $units = $isAdmin
            ? User::where('role', User::ROLE_UNIT)->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('risks.index', [
            'risks' => $risks,
            'units' => $units,
            'selectedUnit' => $isAdmin ? $request->query('unit_id') : null,
            'isAdmin' => $isAdmin,
            'editingRisk' => null,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(! $request->user()->isAdmin(), 403);

        $d = $this->validatedRiskData($request);
        $d['user_id'] = $request->user()->id;
        $d['code'] = Risk::nextCode((int) $d['category']);
        Risk::create($d);

        return redirect()->route('risks.index')->with('ok', 'Risiko tersimpan: ' . $d['code']);
    }

    public function edit(Risk $risk)
    {
        abort_unless(! auth()->user()->isAdmin() && $risk->user_id === auth()->id(), 403);

        return view('risks.index', [
            'risks' => $this->riskQueryForCurrentUser(request())->latest()->get(),
            'units' => collect(),
            'selectedUnit' => null,
            'isAdmin' => false,
            'editingRisk' => $risk,
        ]);
    }

    public function update(Request $request, Risk $risk)
    {
        abort_unless(! $request->user()->isAdmin() && $risk->user_id === $request->user()->id, 403);

        $risk->update($this->validatedRiskData($request));

        return redirect()->route('risks.index')->with('ok', 'Risiko diperbarui: ' . $risk->code);
    }

    private function validatedRiskData(Request $request): array
    {
        return $request->validate([
            'category' => ['required', Rule::in(array_keys(Risk::CATEGORIES))],
            'owner' => 'required|string|max:255',
            'objective' => 'required|string',
            'event' => 'required|string',
            'cause' => 'required|string',
            'source' => ['required', Rule::in(['Internal', 'Eksternal'])],
            'control' => 'nullable|string',
            'li' => 'required|integer|between:1,5',
            'ii' => 'required|integer|between:1,5',
            'lr' => 'required|integer|between:1,5',
            'ir' => 'required|integer|between:1,5',
            'option' => ['required', Rule::in(['Mitigasi', 'Terima', 'Alihkan', 'Hindari'])],
            'action' => 'nullable|string',
            'pic' => 'nullable|string|max:255',
            'due' => 'nullable|date',
        ]);
    }

    public function destroy(Risk $risk)
    {
        abort_unless(! auth()->user()->isAdmin() && $risk->user_id === auth()->id(), 403);
        $risk->delete();

        return redirect()->route('risks.index')->with('ok', 'Risiko dihapus.');
    }

    /** Ekspor CSV (dibuka di Excel, pemisah titik koma) */
    public function export()
    {
        $risks = $this->riskQueryForCurrentUser(request())->orderBy('code')->get();

        return response()->streamDownload(function () use ($risks) {
            $o = fopen('php://output', 'w');
            fwrite($o, "\xEF\xBB\xBF");
            fputcsv($o, ['Kode', 'Unit', 'Risk Owner', 'Sasaran', 'Risk Event', 'Risk Cause', 'Kategori', 'Sumber',
                'Existing Control', 'L Inherent', 'I Inherent', 'Skor Inherent', 'L Residual', 'I Residual',
                'Skor Residual', 'Level Residual', 'Opsi', 'Tindakan', 'PIC', 'Target'], ';');
            foreach ($risks as $r) {
                fputcsv($o, [$r->code, $r->user->name, $r->owner, $r->objective, $r->event, $r->cause,
                    $r->category_name, $r->source, $r->control, $r->li, $r->ii, $r->inherent_score, $r->lr, $r->ir,
                    $r->residual_score, Risk::level($r->residual_score)[0], $r->option, $r->action, $r->pic,
                    optional($r->due)->format('Y-m-d')], ';');
            }
            fclose($o);
        }, 'risk-register-itpln.csv', ['Content-Type' => 'text/csv']);
    }

    private function riskQueryForCurrentUser(Request $request): Builder
    {
        $user = $request->user();
        $query = Risk::with('user');

        if (! $user->isAdmin()) {
            return $query->where('user_id', $user->id);
        }

        $filters = $request->validate([
            'unit_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', User::ROLE_UNIT)],
        ]);

        return $query->when($filters['unit_id'] ?? null, fn (Builder $query, $unitId) => $query->where('user_id', $unitId));
    }
}
